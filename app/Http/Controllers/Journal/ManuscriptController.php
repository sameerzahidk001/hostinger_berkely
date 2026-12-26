<?php

namespace App\Http\Controllers\Journal;

use App\Http\Controllers\Controller;
use App\Models\JournalDiscipline;
use App\Models\JournalManuscript;
use App\Models\JournalPeerReview;
use App\Models\JournalManuscriptType;
use App\Models\JournalResearchMethodology;
use App\Models\JournalResearchMethodologyGroup;
use App\Models\JournalSubject;
use App\Models\JournalSubSubject;
use App\Services\JournalSetupService;
use App\Services\JournalWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ManuscriptController extends Controller
{
    public function __construct()
    {
        app(JournalSetupService::class)->ensureAll();
    }

    public function index()
    {
        $user = Auth::user();
        if ((JournalWorkflow::isEditor($user) || JournalWorkflow::isStaff($user)) && ! JournalWorkflow::isAuthor($user)) {
            return redirect()->route('journal.editorial.index');
        }
        if (JournalWorkflow::isReviewer($user) && ! JournalWorkflow::isAuthor($user)) {
            return redirect()->route('journal.reviews.index');
        }

        $this->requireAuthor();

        $rows = JournalManuscript::query()
            ->with(['discipline', 'subject.discipline'])
            ->where('author_user_id', Auth::id())
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->get();
        $publishingPackages = class_exists(\App\Services\JournalPublishingPaymentService::class)
            ? \App\Services\JournalPublishingPaymentService::activePackages()
            : collect();

        return view('journal.manuscripts.index', compact('rows', 'publishingPackages'));
    }

    public function create()
    {
        $this->requireAuthor();
        return view('journal.manuscripts.form', $this->formData(new JournalManuscript(['status' => 'draft', 'language' => 'English'])));
    }

    public function store(Request $request)
    {
        $this->requireAuthor();
        $data = $this->validated($request);
        $data = $this->withDiscipline($data);
        $data['author_user_id'] = Auth::id();
        $data['slug'] = JournalManuscript::makeSlug($data['title']);
        $data['access_mode'] = $data['access_mode'] ?? 'open';
        $data['corresponding_author_name'] = trim((string) ($data['corresponding_author_name'] ?? '')) ?: Auth::user()->name;
        $data['corresponding_author_email'] = trim((string) ($data['corresponding_author_email'] ?? '')) ?: Auth::user()->email;

        if ($request->boolean('submit_now')) {
            if ($error = $this->submissionFieldError($data, $request, null)) {
                return back()->withInput()->withErrors(['submission' => $error]);
            }
            if (! $request->boolean('ethics_confirmed')) {
                return back()->withInput()->withErrors(['ethics_confirmed' => 'Confirm ethics before submitting.']);
            }
            $data['status'] = 'submitted';
            $data['submitted_at'] = now();
        } else {
            $data['status'] = 'draft';
        }

        if ($request->hasFile('pdf_file')) {
            $data['pdf_path'] = $this->storePdf($request->file('pdf_file'));
        }

        $row = JournalManuscript::create($data);
        $packageRedirect = $this->applyPublishingPackage($request, $row, $request->boolean('submit_now'));
        if ($packageRedirect) {
            return $packageRedirect;
        }

        if ($row->status === 'submitted' && class_exists(\App\Services\JournalUserMailer::class)) {
            \App\Services\JournalUserMailer::sendManuscriptNotice($row, 'submitted');
        }

        return redirect()->route('journal.manuscripts.show', $row->id)
            ->with('status', $row->status === 'submitted'
                ? 'Manuscript submitted to the editorial office.'
                : 'Draft saved. Submit when ready for editorial screening.');
    }

    public function show(string $id)
    {
        $row = JournalManuscript::query()
            ->with(['subject.discipline', 'discipline', 'subSubject', 'publishingPackage', 'reviews' => fn ($q) => $q->where('status', 'completed'), 'issue'])
            ->findOrFail($id);

        $user = Auth::user();
        $isOwner = (int) $row->author_user_id === (int) Auth::id();
        if (! $isOwner && ! JournalWorkflow::isEditor($user) && ! JournalWorkflow::isStaff($user)) {
            abort(403);
        }

        $timeline = JournalWorkflow::timelineFor($row->status);
        $publishingPackages = class_exists(\App\Services\JournalPublishingPaymentService::class)
            ? \App\Services\JournalPublishingPaymentService::activePackages()
            : collect();

        return view('journal.manuscripts.show', compact('row', 'isOwner', 'timeline', 'publishingPackages'));
    }

    public function file(string $id)
    {
        return $this->servePdf($id, false);
    }

    public function downloadFile(string $id)
    {
        return $this->servePdf($id, true);
    }

    public function edit(string $id)
    {
        $this->requireAuthor();
        $row = JournalManuscript::query()
            ->where('author_user_id', Auth::id())
            ->whereIn('status', ['draft', 'revision'])
            ->findOrFail($id);
        return view('journal.manuscripts.form', $this->formData($row));
    }

    public function update(Request $request, string $id)
    {
        $this->requireAuthor();
        $row = JournalManuscript::query()
            ->where('author_user_id', Auth::id())
            ->whereIn('status', ['draft', 'revision'])
            ->findOrFail($id);

        $data = $this->withDiscipline($this->validated($request));
        if ($request->boolean('submit_now')) {
            if ($error = $this->submissionFieldError($data, $request, $row)) {
                return back()->withInput()->withErrors(['submission' => $error]);
            }
            if (! $request->boolean('ethics_confirmed')) {
                return back()->withInput()->withErrors(['ethics_confirmed' => 'Confirm ethics before submitting.']);
            }
            // Resubmission after revision returns to under_review if it was previously reviewed.
            $data['status'] = $row->status === 'revision' ? 'under_review' : 'submitted';
            $data['submitted_at'] = $row->submitted_at ?: now();
            $data['decision_at'] = null;
        }
        if ($request->hasFile('pdf_file')) {
            $data['pdf_path'] = $this->storePdf($request->file('pdf_file'));
        }

        $row->fill($data)->save();
        $packageRedirect = $this->applyPublishingPackage($request, $row, $request->boolean('submit_now'));
        if ($packageRedirect) {
            return $packageRedirect;
        }

        if ($request->boolean('submit_now') && class_exists(\App\Services\JournalUserMailer::class)) {
            \App\Services\JournalUserMailer::sendManuscriptNotice($row, 'submitted');
        }

        return redirect()->route('journal.manuscripts.show', $row->id)
            ->with('status', $request->boolean('submit_now')
                ? 'Manuscript resubmitted for editorial / peer review.'
                : 'Draft updated.');
    }

    public function withdraw(string $id)
    {
        $this->requireAuthor();
        $row = JournalManuscript::query()
            ->where('author_user_id', Auth::id())
            ->whereIn('status', ['draft', 'submitted', 'revision'])
            ->findOrFail($id);

        $row->status = 'withdrawn';
        $row->save();

        return redirect()->route('journal.manuscripts.index')
            ->with('status', 'Manuscript withdrawn.');
    }

    private function requireAuthor(): void
    {
        if (! JournalWorkflow::isAuthor(Auth::user())) {
            abort(403, 'Only journal authors can manage manuscript submissions.');
        }
    }

    private function validated(Request $request): array
    {
        $plainMax = function (string $label, int $max) {
            return function (string $attribute, $value, $fail) use ($label, $max) {
                $text = html_entity_decode(strip_tags((string) $value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                if (mb_strlen(trim($text)) > $max) {
                    $fail($label . ' must be ' . $max . ' characters or fewer.');
                }
            };
        };

        return $request->validate([
            'title' => 'required|string|max:500',
            'abstract' => ['nullable', 'string', $plainMax('Abstract', 5000)],
            'keywords' => 'nullable|string|max:500',
            'subject_id' => 'nullable|integer',
            'discipline_id' => 'nullable|integer',
            'sub_subject_id' => 'nullable|integer',
            'sub_subject_ids' => 'nullable|array',
            'sub_subject_ids.*' => 'integer',
            'manuscript_type' => 'nullable|string|max:120',
            'research_methodology' => 'nullable|string|max:120',
            'research_methodologies' => 'nullable|array',
            'research_methodologies.*' => 'string|max:180',
            'language' => 'nullable|string|max:80',
            'access_mode' => 'nullable|in:open,locked',
            'corresponding_author_name' => 'nullable|string|max:180',
            'corresponding_author_email' => 'nullable|email|max:180',
            'orcid' => 'nullable|string|max:40',
            'html_body' => ['nullable', 'string', $plainMax('Manuscript body', 50000)],
            'references_text' => ['nullable', 'string', $plainMax('References', 20000)],
            'ai_disclosure' => ['nullable', 'string', $plainMax('AI disclosure', 2000)],
            'conflict_of_interest' => ['nullable', 'string', $plainMax('Conflict of interest', 2000)],
            'ethics_confirmed' => 'nullable|boolean',
            'pdf_file' => 'nullable|file|mimes:pdf|max:20480',
        ]) + [
            'ethics_confirmed' => $request->boolean('ethics_confirmed'),
        ];
    }

    private function withDiscipline(array $data): array
    {
        if (empty($data['discipline_id']) && ! empty($data['subject_id'])) {
            $subject = JournalSubject::query()->find($data['subject_id']);
            if ($subject && ! empty($subject->discipline_id)) {
                $data['discipline_id'] = $subject->discipline_id;
            }
        }
        if (! \Illuminate\Support\Facades\Schema::hasColumn('journal_manuscripts', 'discipline_id')) {
            unset($data['discipline_id']);
        }
        if (! \Illuminate\Support\Facades\Schema::hasColumn('journal_manuscripts', 'access_mode')) {
            unset($data['access_mode']);
        }
        foreach (['sub_subject_id', 'sub_subject_ids', 'manuscript_type', 'research_methodology', 'research_methodologies', 'language'] as $column) {
            if (! \Illuminate\Support\Facades\Schema::hasColumn('journal_manuscripts', $column)) {
                unset($data[$column]);
            }
        }

        $subjectId = (int) ($data['subject_id'] ?? 0);
        $disciplineId = (int) ($data['discipline_id'] ?? 0);
        if ($subjectId && $disciplineId) {
            $subject = JournalSubject::query()->find($subjectId);
            if (! $subject || (int) $subject->discipline_id !== $disciplineId) {
                $data['subject_id'] = null;
                $subjectId = 0;
            }
        }

        $subIds = array_values(array_unique(array_filter(array_map('intval', (array) ($data['sub_subject_ids'] ?? [])))));
        if ($subIds === [] && ! empty($data['sub_subject_id'])) {
            $subIds = [(int) $data['sub_subject_id']];
        }
        if ($subIds !== [] && $subjectId && class_exists(JournalSubSubject::class)) {
            $subIds = JournalSubSubject::query()
                ->whereIn('id', $subIds)
                ->where('subject_id', $subjectId)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
        } elseif ($subjectId === 0) {
            $subIds = [];
        }
        if (array_key_exists('sub_subject_ids', $data) || \Illuminate\Support\Facades\Schema::hasColumn('journal_manuscripts', 'sub_subject_ids')) {
            $data['sub_subject_ids'] = $subIds;
        }
        $data['sub_subject_id'] = $subIds[0] ?? null;

        $methods = array_values(array_unique(array_filter(array_map('trim', (array) ($data['research_methodologies'] ?? [])))));
        if ($methods === [] && ! empty($data['research_methodology'])) {
            $methods = [trim((string) $data['research_methodology'])];
        }
        $joined = implode(', ', $methods);
        if (\Illuminate\Support\Facades\Schema::hasColumn('journal_manuscripts', 'research_methodologies')) {
            $data['research_methodologies'] = $joined !== '' ? $joined : null;
        } else {
            unset($data['research_methodologies']);
        }
        $data['research_methodology'] = $methods[0] ?? null;

        return $data;
    }

    private function submissionFieldError(array $data, Request $request, ?JournalManuscript $row): ?string
    {
        if (empty($data['discipline_id'])) {
            return 'Select a Main Category.';
        }
        if (empty($data['subject_id'])) {
            return 'Select a Subject.';
        }
        $subIds = (array) ($data['sub_subject_ids'] ?? []);
        if ($subIds === [] && empty($data['sub_subject_id'])) {
            return 'Select at least one Sub-Subject.';
        }
        if (trim((string) ($data['title'] ?? '')) === '') {
            return 'Enter a Research Title.';
        }
        if (trim((string) ($data['manuscript_type'] ?? '')) === '') {
            return 'Select a Manuscript Type.';
        }
        $methods = trim((string) ($data['research_methodologies'] ?? $data['research_methodology'] ?? ''));
        if ($methods === '') {
            return 'Select at least one Research Methodology.';
        }
        $hasPdf = $request->hasFile('pdf_file') || trim((string) ($row->pdf_path ?? '')) !== '';
        if (! $hasPdf) {
            return 'Upload the manuscript PDF.';
        }
        if ($this->packagesRequired() && ! ($row && method_exists($row, 'isSubmissionFeePaid') && $row->isSubmissionFeePaid())) {
            $packageId = (int) $request->input('publishing_package_id', $row->publishing_package_id ?? 0);
            $packageOk = $packageId > 0 && \App\Models\JournalPublishingPackage::query()->where('is_active', true)->where('id', $packageId)->exists();
            if (! $packageOk) {
                return 'Select a publishing package.';
            }
        }

        return null;
    }

    private function packagesRequired(): bool
    {
        return class_exists(\App\Services\JournalPublishingPaymentService::class)
            && \App\Services\JournalPublishingPaymentService::activePackages()->isNotEmpty();
    }

    private function applyPublishingPackage(Request $request, JournalManuscript $row, bool $submitNow)
    {
        if (! class_exists(\App\Services\JournalPublishingPaymentService::class)) {
            return null;
        }
        if (method_exists($row, 'isSubmissionFeePaid') && $row->isSubmissionFeePaid()) {
            return null;
        }

        $packageId = (int) $request->input('publishing_package_id', $row->publishing_package_id ?? 0);
        if ($packageId <= 0) {
            return null;
        }

        $package = \App\Models\JournalPublishingPackage::query()->where('is_active', true)->find($packageId);
        if (! $package) {
            return null;
        }

        \App\Services\JournalPublishingPaymentService::applyPackage($row, $package);
        $row->refresh();

        if ($submitNow && method_exists($row, 'duePaymentStage') && $row->duePaymentStage() === 'submission') {
            if (class_exists(\App\Services\JournalUserMailer::class)) {
                \App\Services\JournalUserMailer::sendManuscriptNotice($row, 'submitted');
            }

            return redirect()->route('journal.manuscripts.checkout', $row->id)
                ->with('status', 'Manuscript submitted. Complete the submission fee payment.');
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(JournalManuscript $row): array
    {
        $subjects = JournalSubject::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
        $disciplines = JournalDiscipline::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
        $subSubjects = class_exists(JournalSubSubject::class) && JournalSubSubject::ensureTable()
            ? JournalSubSubject::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get()
            : collect();
        $manuscriptTypes = class_exists(JournalManuscriptType::class) && JournalManuscriptType::ensureTable()
            ? JournalManuscriptType::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get()
            : collect();
        $methodologyGroups = class_exists(JournalResearchMethodologyGroup::class) && JournalResearchMethodologyGroup::ensureTable()
            ? JournalResearchMethodologyGroup::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get()
            : collect();
        $methodologies = class_exists(JournalResearchMethodology::class) && JournalResearchMethodology::ensureTable()
            ? JournalResearchMethodology::query()->with('group')->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get()
            : collect();
        $publishingPackages = class_exists(\App\Services\JournalPublishingPaymentService::class)
            ? \App\Services\JournalPublishingPaymentService::activePackages()
            : collect();

        return compact('row', 'subjects', 'disciplines', 'subSubjects', 'manuscriptTypes', 'methodologies', 'methodologyGroups', 'publishingPackages');
    }

    private function servePdf(string $id, bool $download)
    {
        $row = JournalManuscript::query()->findOrFail($id);
        if (! $this->canAccessPdf($row)) {
            abort(403, 'You cannot open this manuscript file.');
        }

        $full = method_exists($row, 'pdfAbsolutePath') ? $row->pdfAbsolutePath() : null;
        if (! $full) {
            abort(404, 'Manuscript file is not available.');
        }

        $name = method_exists($row, 'pdfDownloadName') ? $row->pdfDownloadName() : basename($full);
        if ($download) {
            return response()->download($full, $name, ['Content-Type' => 'application/pdf']);
        }

        return response()->file($full, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . str_replace('"', '', $name) . '"',
        ]);
    }

    private function canAccessPdf(JournalManuscript $row): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }
        if ((int) $row->author_user_id === (int) $user->id) {
            return true;
        }
        if (JournalWorkflow::isEditor($user) || JournalWorkflow::isStaff($user)) {
            return true;
        }
        if (! JournalWorkflow::isReviewer($user) || ! class_exists(JournalPeerReview::class)) {
            return false;
        }

        return JournalPeerReview::query()
            ->where('manuscript_id', $row->id)
            ->where('reviewer_user_id', $user->id)
            ->where('status', '!=', 'declined')
            ->exists();
    }

    private function storePdf($file): string
    {
        $name = 'journal-ms-' . time() . '-' . preg_replace('/[^a-zA-Z0-9._-]/', '', $file->getClientOriginalName());
        $dir = public_path('uploads/journal');
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        public_upload_move($file, $dir, $name);

        return 'uploads/journal/' . $name;
    }
}
