@extends('layouts.app')
@section('title', 'Editorial — ' . $row->title)
@section('content')
@php
    use App\Services\JournalWorkflow;
    $statusClass = match ((string) $row->status) {
        'published', 'accepted' => 'jd-badge-green',
        'submitted', 'under_review' => 'jd-badge-blue',
        'revision' => 'jd-badge-amber',
        'rejected', 'withdrawn' => 'jd-badge-red',
        default => 'jd-badge-gray',
    };
    $payClass = method_exists($row, 'isPaid') && $row->isPaid() ? 'jd-badge-green' : 'jd-badge-amber';
@endphp
@include('journal.portal._styles')
@include('journal.public._form-card-styles')
<div class="jd-shell">
    @if(session('status'))<div class="jd-alert jd-alert-ok">{{ session('status') }}</div>@endif
    @if(session('fail'))<div class="jd-alert jd-alert-fail">{{ session('fail') }}</div>@endif

    <p style="margin:0 0 12px;"><a href="{{ route('journal.editorial.index') }}" class="jd-link">← Queue</a></p>

    <section class="jd-hero">
        <p class="jd-kicker">Submitted manuscript {{ method_exists($row, 'publicCode') ? $row->publicCode() : $row->id }}</p>
        <h1>{{ $row->title }}</h1>
        <p>{{ JournalWorkflow::statusHelp($row->status) }}</p>
        <div class="jd-roles">
            <span class="jd-badge {{ $statusClass }}">{{ JournalWorkflow::statusLabel($row->status) }}</span>
            @if(method_exists($row, 'paymentStatusLabel'))
                <span class="jd-badge {{ $payClass }}">{{ $row->paymentStatusLabel() }}</span>
            @endif
            <span class="jd-role">Author: {{ optional($row->author)->name ?: '—' }}</span>
            <span class="jd-role">Editor: {{ optional($row->editor)->name ?: 'Unassigned' }}</span>
        </div>
    </section>

    <section class="jd-card">
        <div class="jd-card-head"><h2>Submission details</h2></div>
        <div class="jd-meta-grid">
            <div class="jd-meta"><span>Main Category</span><strong>{{ optional($row->discipline ?: optional($row->subject)->discipline)->name ?: '—' }}</strong></div>
            <div class="jd-meta"><span>Subject</span><strong>{{ optional($row->subject)->name ?: '—' }}</strong></div>
            <div class="jd-meta"><span>Sub-Subject</span><strong>{{ $row->subSubjectLabel() ?: '—' }}</strong></div>
            <div class="jd-meta"><span>Manuscript Type</span><strong>{{ $row->manuscript_type ?: '—' }}</strong></div>
            <div class="jd-meta"><span>Research Methodology</span><strong>{{ $row->methodologyLabel() ?: '—' }}</strong></div>
            <div class="jd-meta"><span>Language</span><strong>{{ $row->language ?: '—' }}</strong></div>
            <div class="jd-meta"><span>Keywords</span><strong>{{ $row->keywords ?: '—' }}</strong></div>
            <div class="jd-meta"><span>Submitted</span><strong>{{ optional($row->submitted_at ?: $row->created_at)->format('Y-m-d') ?: '—' }}</strong></div>
            <div class="jd-meta"><span>Publishing package</span><strong>{{ method_exists($row, 'packageLabel') ? $row->packageLabel() : '—' }}</strong></div>
            <div class="jd-meta"><span>Submission fee</span><strong>{{ method_exists($row, 'feePayLabel') ? $row->feePayLabel('submission') : '—' }}</strong></div>
            <div class="jd-meta"><span>Processing fee</span><strong>{{ method_exists($row, 'feePayLabel') ? $row->feePayLabel('processing') : '—' }}</strong></div>
            <div class="jd-meta"><span>Payment</span><strong>{{ method_exists($row, 'paymentDetailsLabel') ? $row->paymentDetailsLabel() : '—' }}</strong></div>
        </div>
    </section>

    @include('journal.manuscripts._file-actions', ['manuscript' => $row])

    @if((method_exists($row, 'needsPublishingPayment') && $row->needsPublishingPayment()) || (method_exists($row, 'isPaymentPending') && $row->isPaymentPending()))
        <form method="POST" action="{{ route('journal.editorial.update', $row->id) }}" class="jd-actions">
            @csrf @method('PUT')
            <input type="hidden" name="action" value="remind_payment">
            <button class="jd-btn jd-btn-gold">Remind author to pay</button>
        </form>
    @endif

    <div class="jd-timeline">
        @foreach($timeline as $step)
            <span class="jd-step {{ !empty($step['current']) ? 'is-current' : (!empty($step['done']) ? 'is-done' : '') }}">{{ $step['label'] }}</span>
        @endforeach
    </div>

    <section class="jd-card">
        <div class="jd-card-head"><h2>Abstract</h2></div>
        <div class="jd-abstract">{!! function_exists('journal_rich_html') ? journal_rich_html($row->abstract) : e($row->abstract) !!}</div>
    </section>

    <div class="jd-actions">
        <form method="POST" action="{{ route('journal.editorial.update', $row->id) }}">
            @csrf @method('PUT')
            <button name="action" value="assign_self" class="jd-btn">Assign me as editor</button>
        </form>
        <form method="POST" action="{{ route('journal.editorial.update', $row->id) }}" class="jd-actions" style="margin:0;">
            @csrf @method('PUT')
            <input type="hidden" name="action" value="assign_editor">
            <select name="editor_user_id" class="js-type-find" required data-placeholder="Type to find reviewer, editor, or editorial team" style="min-width:220px;border:1px solid #d1d5db;border-radius:10px;padding:9px 10px;">
                <option value="">Assign editor</option>
                @foreach(($editors ?? []) as $editorOption)
                    <option value="{{ $editorOption->id }}" @selected((int) $row->editor_user_id === (int) $editorOption->id)>{{ $editorOption->name }} ({{ $editorOption->email }})</option>
                @endforeach
            </select>
            <button class="jd-btn">Assign editor</button>
        </form>
        @if($row->status === 'submitted')
            <form method="POST" action="{{ route('journal.editorial.update', $row->id) }}" onsubmit="return confirm('Desk-reject this submission?');">
                @csrf @method('PUT')
                <input type="hidden" name="action" value="screen_reject">
                <input type="hidden" name="decision_notes" value="Desk rejected after editorial screening.">
                <button class="jd-btn jd-btn-danger">Desk reject</button>
            </form>
        @endif
    </div>

    @if(! in_array($row->status, ['published', 'rejected', 'withdrawn'], true))
        <section class="jd-card">
            <div class="jd-card-head"><h2>1. Invite peer reviewers</h2></div>
            <form method="POST" action="{{ route('journal.editorial.update', $row->id) }}" class="jd-actions" style="margin:0;">
                @csrf @method('PUT')
                <input type="hidden" name="action" value="invite_reviewer">
                <select name="reviewer_user_id" class="js-type-find" required data-placeholder="Type to find reviewer, editor, or editorial team" style="flex:1;min-width:220px;border:1px solid #d1d5db;border-radius:10px;padding:9px 10px;">
                    <option value="">Select reviewer, editor, or editorial team</option>
                    @foreach($reviewers as $r)
                        <option value="{{ $r->id }}">{{ $r->name }} ({{ $r->email }})</option>
                    @endforeach
                </select>
                <button class="jd-btn">Invite</button>
            </form>
        </section>
    @endif

    <section class="jd-card">
        <div class="jd-card-head"><h2>Reviews received</h2></div>
        <ul class="jd-list">
            @forelse($row->reviews as $rev)
                <li>
                    <div>
                        <div class="jd-item-title">{{ optional($rev->reviewer)->name }} — {{ $rev->status }}@if($rev->recommendation) ({{ $rev->recommendation }})@endif</div>
                        @if($rev->comments_to_editor)
                            <p class="jd-abstract" style="margin:8px 0 0;white-space:pre-wrap;"><span class="font-medium">To editor:</span> {{ $rev->comments_to_editor }}</p>
                        @endif
                        @if($rev->comments_to_author)
                            <p class="jd-abstract" style="margin:8px 0 0;white-space:pre-wrap;"><span class="font-medium">To author:</span> {{ $rev->comments_to_author }}</p>
                        @endif
                    </div>
                </li>
            @empty
                <li class="jd-muted">None yet.</li>
            @endforelse
        </ul>
    </section>

    @if(count($decisions))
        <section class="jd-card">
            <div class="jd-card-head"><h2>2. Editorial decision</h2></div>
            <form method="POST" action="{{ route('journal.editorial.update', $row->id) }}" class="space-y-3">
                @csrf @method('PUT')
                <input type="hidden" name="action" value="decide">
                <div>
                    <label class="block text-sm mb-1">Decision</label>
                    <select name="status" class="js-type-find" required data-placeholder="Type to find decision" style="width:100%;border:1px solid #d1d5db;border-radius:10px;padding:9px 10px;">
                        @foreach($decisions as $d)
                            <option value="{{ $d }}">{{ JournalWorkflow::statusLabel($d === 'under_review' ? 'under_review' : $d) }}{{ $d === 'under_review' ? ' (send back to peer review)' : '' }}</option>
                        @endforeach
                    </select>
                </div>
                @if(in_array('published', $decisions, true))
                    <div>
                        <label class="block text-sm mb-1">Issue (optional)</label>
                        <select name="issue_id" class="js-type-find" data-placeholder="Type to find issue" style="width:100%;border:1px solid #d1d5db;border-radius:10px;padding:9px 10px;">
                            <option value="">— None —</option>
                            @foreach($issues as $issue)
                                <option value="{{ $issue->id }}" @selected((int)$row->issue_id === (int)$issue->id)>{{ $issue->title }} (Vol {{ $issue->volume }} / {{ $issue->number }})</option>
                            @endforeach
                        </select>
                    </div>
                    <input name="doi" placeholder="DOI (only if registered)" value="{{ $row->doi }}" style="width:100%;border:1px solid #d1d5db;border-radius:10px;padding:9px 10px;">
                @endif
                <textarea name="decision_notes" rows="3" placeholder="Decision notes (visible to author for revision/reject)" style="width:100%;border:1px solid #d1d5db;border-radius:10px;padding:9px 10px;">{{ $row->decision_notes }}</textarea>
                <button class="jd-btn">Save decision</button>
            </form>
        </section>
    @elseif($row->status === 'published')
        <section class="jd-card">
            <p class="jd-muted" style="margin:0;">This article is published.
                <a href="{{ route('journal.articles.show', $row->slug) }}" class="jd-link">View public page</a>
            </p>
        </section>
    @endif
</div>
@include('journal.portal._type-find')
@endsection
