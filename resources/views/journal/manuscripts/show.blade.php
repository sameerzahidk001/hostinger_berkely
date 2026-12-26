@extends('layouts.app')
@section('title', $row->title)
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
<div class="jd-shell jd-shell-wide">
    @if(session('status'))<div class="jd-alert jd-alert-ok">{{ session('status') }}</div>@endif

    <section class="jd-hero">
        <p class="jd-kicker">Manuscript {{ $row->publicCode() }}</p>
        <h1>{{ $row->title }}</h1>
        <p>{{ JournalWorkflow::statusHelp($row->status) }}</p>
        <div class="jd-roles">
            <span class="jd-badge {{ $statusClass }}">{{ JournalWorkflow::statusLabel($row->status) }}</span>
            @if(method_exists($row, 'paymentStatusLabel'))
                <span class="jd-badge {{ $payClass }}">{{ $row->paymentStatusLabel() }}</span>
            @endif
            @if($row->doi)<span class="jd-role">DOI {{ $row->doi }}</span>@endif
            @if($row->published_at)<span class="jd-role">Published {{ $row->published_at->format('Y-m-d') }}</span>@endif
        </div>
    </section>

    <div class="jd-ms-split">
    <div class="jd-ms-main">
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
        </div>
    </section>

    <div class="jd-timeline">
        @foreach($timeline as $step)
            <span class="jd-step {{ !empty($step['current']) ? 'is-current' : (!empty($step['done']) ? 'is-done' : '') }}">{{ $step['label'] }}</span>
        @endforeach
    </div>

    <section class="jd-card">
        <div class="jd-card-head"><h2>Payment</h2></div>
        <div class="jd-meta-grid">
            <div class="jd-meta" style="grid-column:1 / -1;">
                <span>Publishing package</span>
                <strong class="jd-fee-line">
                    {{ method_exists($row, 'packageLabel') ? $row->packageLabel() : '—' }}
                    @if($isOwner && method_exists($row, 'canChangePublishingPackage') && $row->canChangePublishingPackage())
                        <button type="button" class="jd-btn jd-btn-gold jd-btn-sm js-choose-package" data-id="{{ $row->id }}" data-title="{{ $row->title }}" data-package="{{ method_exists($row, 'packageLabel') ? $row->packageLabel() : '' }}">Change Package</button>
                    @elseif($isOwner && method_exists($row, 'canChoosePublishingPackage') && $row->canChoosePublishingPackage())
                        <button type="button" class="jd-btn jd-btn-gold jd-btn-sm js-choose-package" data-id="{{ $row->id }}" data-title="{{ $row->title }}" data-package="{{ method_exists($row, 'packageLabel') ? $row->packageLabel() : '' }}">Choose package</button>
                    @endif
                </strong>
            </div>
            <div class="jd-meta"><span>Submission fee</span><strong>@include('journal.manuscripts._fee-status', ['feeRow' => $row, 'feeStage' => 'submission', 'showPayLink' => $isOwner, 'payButton' => true])</strong></div>
            <div class="jd-meta"><span>Processing fee</span><strong>@include('journal.manuscripts._fee-status', ['feeRow' => $row, 'feeStage' => 'processing', 'showPayLink' => $isOwner, 'payButton' => true])</strong></div>
            <div class="jd-meta"><span>Payment status</span><strong>{{ method_exists($row, 'paymentStatusLabel') ? $row->paymentStatusLabel() : '—' }}</strong></div>
        </div>
    </section>

    @include('journal.manuscripts._file-actions', ['manuscript' => $row])

    <section class="jd-card">
        <div class="jd-card-head"><h2>Abstract</h2></div>
        <div class="jd-abstract">{!! function_exists('journal_rich_html') ? journal_rich_html($row->abstract) : e($row->abstract) !!}</div>
    </section>

    <div class="jd-actions">
        @if($isOwner && in_array($row->status, ['draft', 'revision'], true))
            <a href="{{ route('journal.manuscripts.edit', $row->id) }}" class="jd-btn">{{ $row->status === 'revision' ? 'Revise & resubmit' : 'Edit draft' }}</a>
        @endif
        @if($row->status === 'published')
            <a href="{{ route('journal.articles.show', $row->slug) }}" class="jd-btn">View published article</a>
        @endif
        @if($isOwner && in_array($row->status, ['draft', 'submitted', 'revision'], true))
            <form method="POST" action="{{ route('journal.manuscripts.withdraw', $row->id) }}" onsubmit="return confirm('Withdraw this manuscript?');">
                @csrf
                <button class="jd-btn jd-btn-danger">Withdraw</button>
            </form>
        @endif
    </div>
    </div>

    <aside class="jd-ms-notes">
        @if($row->decision_notes && in_array($row->status, ['revision', 'rejected', 'accepted', 'published'], true))
            <section class="jd-card">
                <div class="jd-card-head"><h2>Editorial notes</h2></div>
                <p class="jd-abstract" style="white-space:pre-wrap;margin:0;">{{ $row->decision_notes }}</p>
            </section>
        @endif

        <section class="jd-card">
            <div class="jd-card-head"><h2>Peer-review feedback</h2></div>
            <ul class="jd-list">
                @forelse($row->reviews as $rev)
                    <li>
                        <div>
                            <div class="jd-item-title">{{ ucfirst(str_replace('_', ' ', (string) $rev->recommendation)) ?: 'Completed' }}</div>
                            @if($rev->comments_to_author)
                                <p class="jd-abstract" style="margin:8px 0 0;white-space:pre-wrap;">{{ $rev->comments_to_author }}</p>
                            @endif
                        </div>
                    </li>
                @empty
                    <li class="jd-muted">No completed reviews yet.</li>
                @endforelse
            </ul>
        </section>
    </aside>
    </div>
</div>
@if($isOwner)
    @include('journal.manuscripts._package-picker')
@endif
@endsection
