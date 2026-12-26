<?php

namespace App\Http\Controllers\Journal;

use App\Http\Controllers\Controller;
use App\Models\JournalIssue;
use App\Models\JournalManuscript;
use App\Models\JournalPeerReview;
use App\Models\Role;
use App\Models\User;
use App\Services\JournalSetupService;
use App\Services\JournalWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EditorialController extends Controller
{
    public function __construct()
    {
        app(JournalSetupService::class)->ensureAll();
    }

    public function index(Request $request)
    {
        $this->requireEditor();

        $status = trim((string) $request->query('status', ''));
        $query = JournalManuscript::query()
            ->with(['author', 'subject.discipline', 'discipline', 'editor', 'reviews.reviewer', 'publishingPackage'])
            ->whereIn('status', ['submitted', 'under_review', 'revision', 'accepted']);

        if ($status !== '' && in_array($status, ['submitted', 'under_review', 'revision', 'accepted'], true)) {
            $query->where('status', $status);
        }

        $rows = $query
            ->orderByRaw("CASE status WHEN 'submitted' THEN 1 WHEN 'under_review' THEN 2 WHEN 'revision' THEN 3 WHEN 'accepted' THEN 4 ELSE 5 END")
            ->orderByDesc('id')
            ->get();

        return view('journal.editorial.index', compact('rows', 'status'));
    }

    public function show(string $id)
    {
        $this->requireEditor();

        $row = JournalManuscript::query()
            ->with(['author', 'subject.discipline', 'discipline', 'subSubject', 'reviews.reviewer', 'issue', 'editor', 'publishingPackage'])
            ->findOrFail($id);

        $assignableRoleIds = Role::query()
            ->whereIn('name', ['journal_author', 'journal_reviewer', 'journal_editor', 'journal_editorial'])
            ->pluck('id');
        $reviewers = User::query()
            ->whereHas('roles', fn ($q) => $q->whereIn('roles.id', $assignableRoleIds))
            ->where('id', '!=', (int) $row->author_user_id)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
        $editors = User::query()
            ->whereHas('roles', fn ($q) => $q->whereIn('roles.id', $assignableRoleIds))
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        $issues = JournalIssue::query()->orderByDesc('id')->get();
        $decisions = JournalWorkflow::allowedDecisions($row->status);
        $timeline = JournalWorkflow::timelineFor($row->status);

        return view('journal.editorial.show', compact('row', 'reviewers', 'editors', 'issues', 'decisions', 'timeline'));
    }

    public function update(Request $request, string $id)
    {
        $this->requireEditor();

        $row = JournalManuscript::query()->findOrFail($id);
        $action = $request->input('action');

        if ($action === 'assign_self' || $action === 'assign_editor') {
            $editorId = $action === 'assign_self'
                ? (int) Auth::id()
                : (int) $request->validate(['editor_user_id' => 'required|integer|exists:users,id'])['editor_user_id'];
            $editor = User::query()->findOrFail($editorId);
            if (function_exists('attach_journal_role')) {
                attach_journal_role($editor, 'journal_editor');
            }
            $row->editor_user_id = $editor->id;
            if ($row->status === 'submitted') {
                $row->status = 'under_review';
            }
            $row->save();

            return back()->with('status', $editor->name . ' is assigned as editor. Status moved to peer review when it was newly submitted.');
        }

        if ($action === 'screen_reject') {
            if ($row->status !== 'submitted') {
                return back()->with('fail', 'Desk reject is only for newly submitted manuscripts.');
            }
            $row->status = 'rejected';
            $row->decision_notes = $request->input('decision_notes') ?: 'Desk rejected after editorial screening.';
            $row->decision_at = now();
            $row->editor_user_id = $row->editor_user_id ?: Auth::id();
            $row->save();

            return back()->with('status', 'Manuscript desk-rejected.');
        }

        if ($action === 'remind_payment') {
            $needsPay = (method_exists($row, 'needsPublishingPayment') && $row->needsPublishingPayment())
                || (method_exists($row, 'isPaymentPending') && $row->isPaymentPending());
            if (! $needsPay) {
                return back()->with('fail', 'Payment reminder is only for submitted manuscripts with payment pending.');
            }
            if (class_exists(\App\Services\JournalUserMailer::class)) {
                \App\Services\JournalUserMailer::sendPaymentReminder($row);
            }

            return back()->with('status', 'Payment reminder emailed to the author.');
        }

        if ($action === 'invite_reviewer') {
            $data = $request->validate([
                'reviewer_user_id' => 'required|integer|exists:users,id',
            ]);
            if ((int) $data['reviewer_user_id'] === (int) $row->author_user_id) {
                return back()->with('fail', 'The manuscript author cannot be invited as a reviewer.');
            }
            $reviewer = User::query()->findOrFail($data['reviewer_user_id']);
            if (function_exists('attach_journal_role')) {
                attach_journal_role($reviewer, 'journal_reviewer');
            }
            $review = JournalPeerReview::query()->firstOrCreate(
                [
                    'manuscript_id' => $row->id,
                    'reviewer_user_id' => $data['reviewer_user_id'],
                ],
                [
                    'status' => 'invited',
                    'invited_at' => now(),
                ]
            );
            if (in_array($row->status, ['submitted', 'revision'], true)) {
                $row->status = 'under_review';
            }
            $row->editor_user_id = $row->editor_user_id ?: Auth::id();
            $row->save();

            if ($review->wasRecentlyCreated && class_exists(\App\Services\JournalUserMailer::class)) {
                \App\Services\JournalUserMailer::sendReviewerInvite($row, $review);
            }

            return back()->with('status', 'Reviewer invited. Manuscript is under peer review.');
        }

        if ($action === 'decide') {
            $allowed = JournalWorkflow::allowedDecisions($row->status);
            if ($allowed === []) {
                return back()->with('fail', 'No editorial decisions are available for this status.');
            }
            $data = $request->validate([
                'status' => 'required|in:' . implode(',', $allowed),
                'decision_notes' => 'nullable|string',
                'doi' => 'nullable|string|max:120',
                'issue_id' => 'nullable|integer',
            ]);

            $row->status = $data['status'];
            $row->decision_notes = $data['decision_notes'] ?? $row->decision_notes;
            $row->decision_at = now();
            if (! empty($data['doi'])) {
                $row->doi = $data['doi'];
            }
            if (! empty($data['issue_id'])) {
                $row->issue_id = $data['issue_id'];
            }
            if ($data['status'] === 'published') {
                if (method_exists($row, 'isProcessingFeePaid') && ! $row->isProcessingFeePaid()) {
                    return back()->with('fail', 'Processing fee must be paid before this manuscript can be published.');
                }
                $row->published_at = $row->published_at ?: now();
            }
            $row->editor_user_id = $row->editor_user_id ?: Auth::id();
            $row->save();

            if ($row->status === 'accepted' && class_exists(\App\Services\JournalPublishingPaymentService::class)) {
                \App\Services\JournalPublishingPaymentService::markProcessingDue($row);
                $row->refresh();
            }

            if (in_array($row->status, ['revision', 'accepted', 'published'], true) && class_exists(\App\Services\JournalUserMailer::class)) {
                \App\Services\JournalUserMailer::sendManuscriptNotice($row, $row->status);
            }
            if ($row->status === 'accepted'
                && method_exists($row, 'duePaymentStage')
                && $row->duePaymentStage() === 'processing'
                && class_exists(\App\Services\JournalUserMailer::class)) {
                \App\Services\JournalUserMailer::sendPaymentReminder($row);
            }

            return back()->with('status', 'Editorial decision saved: ' . JournalWorkflow::statusLabel($row->status));
        }

        return back()->with('fail', 'Unknown action.');
    }

    private function requireEditor(): void
    {
        $user = Auth::user();
        if (! JournalWorkflow::isEditor($user) && ! JournalWorkflow::isStaff($user)) {
            abort(403, 'Editorial access required.');
        }
    }
}
