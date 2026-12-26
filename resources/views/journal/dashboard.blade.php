@extends('layouts.app')
@section('title', 'Journal dashboard')
@section('content')
@php
    use App\Services\JournalWorkflow;
    $statusBadge = function ($status) {
        return match ((string) $status) {
            'published', 'accepted' => 'jd-badge-green',
            'submitted', 'under_review' => 'jd-badge-blue',
            'revision' => 'jd-badge-amber',
            'rejected', 'withdrawn' => 'jd-badge-red',
            default => 'jd-badge-gray',
        };
    };
@endphp
@include('journal.portal._styles')
<div class="jd-shell">
    <section class="jd-hero">
        <p class="jd-kicker">Berkeley Journal</p>
        <h1>Journal workspace</h1>
        <p>Track submissions, reviews, subscriptions, and published research from one place.</p>
        @if(!empty($roleNames))
            <div class="jd-roles">
                @foreach($roleNames as $roleName)
                    <span class="jd-role">{{ role_display_name($roleName) }}</span>
                @endforeach
            </div>
        @endif
    </section>

    @if(session('status'))
        <div class="jd-alert jd-alert-ok">{{ session('status') }}</div>
    @endif

    <div class="jd-stats">
        <div class="jd-stat">
            <div class="jd-stat-num">{{ $stats['my_manuscripts'] }}</div>
            <div class="jd-stat-label">My submissions</div>
        </div>
        <div class="jd-stat">
            <div class="jd-stat-num">{{ $stats['pending_reviews'] }}</div>
            <div class="jd-stat-label">Reviews to do</div>
        </div>
        <div class="jd-stat">
            <div class="jd-stat-num">{{ $stats['editorial_queue'] }}</div>
            <div class="jd-stat-label">Editorial queue</div>
        </div>
        <div class="jd-stat">
            <div class="jd-stat-num">{{ $stats['published'] }}</div>
            <div class="jd-stat-label">Published articles</div>
        </div>
    </div>

    <section class="jd-card">
        <div class="jd-card-head">
            <h2>Publication pipeline</h2>
        </div>
        <p class="jd-muted" style="margin-bottom:14px;">Draft, submit, editor screen, peer review, revision or accept, then publish.</p>
        <div class="jd-pipeline">
            @foreach(\App\Services\JournalWorkflow::PIPELINE as $status)
                <div class="jd-pipe">
                    <div class="jd-pipe-num">{{ $pipeline[$status] ?? 0 }}</div>
                    <div class="jd-pipe-label">{{ JournalWorkflow::statusLabel($status) }}</div>
                </div>
            @endforeach
        </div>
    </section>

    <section class="jd-card">
        <div class="jd-card-head">
            <h2>Subscriptions</h2>
            <a href="{{ route('journal.subscriptions.index') }}" class="jd-link">All subscriptions</a>
        </div>
        @php
            $activeSub = collect($userSubscriptions ?? [])->first(fn ($row) => method_exists($row, 'isActive') && $row->isActive());
            $pendingSub = collect($userSubscriptions ?? [])->first(fn ($row) => ($row->status ?? '') === 'pending');
        @endphp
        <div class="jd-sub-status">
            @if($activeSub)
                <strong>{{ optional($activeSub->type)->name ?: 'Annual subscription' }}</strong>
                <div class="jd-muted">Active until {{ optional($activeSub->ends_at)->format('d M Y') ?: '—' }}</div>
            @elseif($pendingSub)
                <strong>{{ optional($pendingSub->type)->name ?: 'Annual subscription' }}</strong>
                <div class="jd-muted">Payment pending. Choose the package below to pay.</div>
            @else
                <div class="jd-muted">No active journal subscription yet.</div>
            @endif
        </div>
        @include('journal.public._subscription-cards', ['cardConfig' => ['title' => '']])
    </section>

    <div class="jd-grid">
        @if($isAuthor)
        <section class="jd-card">
            <div class="jd-card-head">
                <h2>My manuscripts</h2>
                <a href="{{ route('journal.manuscripts.index') }}" class="jd-link">All</a>
            </div>
            <ul class="jd-list">
                @forelse($myManuscripts as $ms)
                    <li>
                        <div class="jd-item-copy">
                            <a href="{{ route('journal.manuscripts.show', $ms->id) }}" class="jd-item-title">{{ $ms->title }}</a>
                            <div class="jd-item-meta">
                                <span class="jd-badge {{ $statusBadge($ms->status) }}">{{ JournalWorkflow::statusLabel($ms->status) }}</span>
                                @if(method_exists($ms, 'feePayLabel'))
                                    <span>Submission @include('journal.manuscripts._fee-status', ['feeRow' => $ms, 'feeStage' => 'submission', 'showPayLink' => true, 'payButton' => true])</span>
                                    <span>Processing @include('journal.manuscripts._fee-status', ['feeRow' => $ms, 'feeStage' => 'processing', 'showPayLink' => true, 'payButton' => true])</span>
                                @endif
                            </div>
                        </div>
                        <div class="jd-actions" style="margin:0;">
                            @if(method_exists($ms, 'canChangePublishingPackage') && $ms->canChangePublishingPackage())
                                <button type="button" class="jd-btn jd-btn-gold jd-btn-sm js-choose-package" data-id="{{ $ms->id }}" data-title="{{ $ms->title }}" data-package="{{ method_exists($ms, 'packageLabel') ? $ms->packageLabel() : '' }}">Change Package</button>
                            @elseif(method_exists($ms, 'canChoosePublishingPackage') && $ms->canChoosePublishingPackage())
                                <button type="button" class="jd-btn jd-btn-gold jd-btn-sm js-choose-package" data-id="{{ $ms->id }}" data-title="{{ $ms->title }}" data-package="{{ method_exists($ms, 'packageLabel') ? $ms->packageLabel() : '' }}">Choose package</button>
                            @endif
                            @if(in_array($ms->status, ['draft', 'revision'], true))
                                <a href="{{ route('journal.manuscripts.edit', $ms->id) }}" class="jd-link">Edit</a>
                            @endif
                        </div>
                    </li>
                @empty
                    <li class="jd-muted">No submissions yet.</li>
                @endforelse
            </ul>
        </section>
        @endif

        @if($isReviewer)
        <section class="jd-card">
            <div class="jd-card-head">
                <h2>Review assignments</h2>
                <a href="{{ route('journal.reviews.index') }}" class="jd-link">All</a>
            </div>
            <ul class="jd-list">
                @forelse($pendingReviews as $rev)
                    <li>
                        <div class="jd-item-copy">
                            <a href="{{ route('journal.reviews.show', $rev->id) }}" class="jd-item-title">{{ optional($rev->manuscript)->title ?: 'Manuscript' }}</a>
                            <div class="jd-item-meta"><span class="jd-badge jd-badge-blue">{{ ucfirst(str_replace('_', ' ', $rev->status)) }}</span></div>
                        </div>
                        <a href="{{ route('journal.reviews.show', $rev->id) }}" class="jd-link">Open</a>
                    </li>
                @empty
                    <li class="jd-muted">No pending review invitations.</li>
                @endforelse
            </ul>
        </section>
        @endif

        @if($isEditor || $isStaff)
        <section class="jd-card jd-span-2">
            <div class="jd-card-head">
                <h2>Editorial queue</h2>
                <a href="{{ route('journal.editorial.index') }}" class="jd-link">Full queue</a>
            </div>
            <div class="jd-table-wrap">
                <table class="jd-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Manuscript ID</th>
                            <th>Research Title</th>
                            <th>Main Category</th>
                            <th>Subject</th>
                            <th>Author</th>
                            <th>Editor</th>
                            <th>Reviewer</th>
                            <th>Package</th>
                            <th>Submission fee</th>
                            <th>Processing fee</th>
                            <th>Stage</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($editorialQueue as $row)
                        @php
                            $reviewerNames = collect($row->reviews ?? [])
                                ->reject(fn ($rev) => ($rev->status ?? '') === 'declined')
                                ->map(fn ($rev) => trim((string) optional($rev->reviewer)->name))
                                ->filter()
                                ->unique()
                                ->implode(', ');
                        @endphp
                        <tr>
                            <td>{{ optional($row->submitted_at ?: $row->created_at)->format('Y-m-d') ?: '—' }}</td>
                            <td>{{ method_exists($row, 'publicCode') ? $row->publicCode() : $row->id }}</td>
                            <td>{{ $row->title }}</td>
                            <td>{{ optional($row->discipline ?: optional($row->subject)->discipline)->name ?: '—' }}</td>
                            <td>{{ optional($row->subject)->name ?: '—' }}</td>
                            <td>{{ optional($row->author)->name ?: '—' }}</td>
                            <td>{{ optional($row->editor)->name ?: 'Unassigned' }}</td>
                            <td>{{ $reviewerNames !== '' ? $reviewerNames : 'Unassigned' }}</td>
                            <td>{{ method_exists($row, 'packageLabel') ? $row->packageLabel() : '—' }}</td>
                            <td>@include('journal.manuscripts._fee-status', ['feeRow' => $row, 'feeStage' => 'submission'])</td>
                            <td>@include('journal.manuscripts._fee-status', ['feeRow' => $row, 'feeStage' => 'processing'])</td>
                            <td><span class="jd-badge {{ $statusBadge($row->status) }}">{{ JournalWorkflow::statusLabel($row->status) }}</span></td>
                            <td><a href="{{ route('journal.editorial.show', $row->id) }}" class="jd-link">Manage</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="13" class="jd-muted">No manuscripts in the editorial queue.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>
        @endif

        <section class="jd-card {{ ($isEditor || $isStaff) ? 'jd-span-2' : '' }}">
            <div class="jd-card-head">
                <h2>Published articles</h2>
                <a href="{{ route('journal.articles.search') }}" class="jd-link">Search</a>
            </div>
            <ul class="jd-list">
                @forelse($recentPublished as $article)
                    <li>
                        @include('journal.public._article-listing', ['article' => $article])
                    </li>
                @empty
                    <li class="jd-muted">No published articles yet.</li>
                @endforelse
            </ul>
            @if($isStaff)
                <div class="jd-actions" style="margin:14px 0 0;">
                    <a href="{{ route('journal.policies') }}" class="jd-link">Policies ({{ $stats['policies_published'] }})</a>
                    <a href="{{ route('journal.news.index') }}" class="jd-link">News &amp; events ({{ $stats['news_published'] }})</a>
                    <a href="{{ route('journal.publish') }}" class="jd-link">Publish page</a>
                </div>
            @endif
        </section>
    </div>
</div>
@if(!empty($isAuthor))
    @include('journal.manuscripts._package-picker')
@endif
@endsection
