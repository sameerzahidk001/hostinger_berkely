@extends('layouts.app')
@section('title', 'Review assignments')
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
<div class="jd-shell jd-shell-wide">
    <section class="jd-hero">
        <p class="jd-kicker">Berkeley Journal</p>
        <h1>Review assignments</h1>
        <p>Open a manuscript to accept the invitation and submit the peer-review report.</p>
    </section>
    <p style="margin:0 0 12px;"><a href="{{ route('journal.dashboard') }}" class="jd-link">← Dashboard</a></p>
    @if(session('status'))<div class="jd-alert jd-alert-ok">{{ session('status') }}</div>@endif
    <section class="jd-card">
        <div class="jd-table-wrap jd-table-fit">
            <table class="jd-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Manuscript ID</th>
                        <th>Research Title</th>
                        <th>Main Category</th>
                        <th>Subject</th>
                        <th>Author</th>
                        <th>Review status</th>
                        <th>Stage</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                @forelse($rows as $row)
                    @php $ms = $row->manuscript; @endphp
                    <tr>
                        <td>{{ optional(optional($ms)->submitted_at ?: optional($ms)->created_at)->format('Y-m-d') ?: '—' }}</td>
                        <td>{{ $ms && method_exists($ms, 'publicCode') ? $ms->publicCode() : '—' }}</td>
                        <td>{{ optional($ms)->title ?: '—' }}</td>
                        <td>{{ optional(optional($ms)->discipline ?: optional(optional($ms)->subject)->discipline)->name ?: '—' }}</td>
                        <td>{{ optional(optional($ms)->subject)->name ?: '—' }}</td>
                        <td>{{ optional(optional($ms)->author)->name ?: '—' }}</td>
                        <td>{{ ucfirst(str_replace('_', ' ', (string) $row->status)) }}</td>
                        <td>
                            @if($ms)
                                <span class="jd-badge {{ $statusBadge($ms->status) }}">{{ JournalWorkflow::statusLabel($ms->status) }}</span>
                            @else
                                —
                            @endif
                        </td>
                        <td><a href="{{ route('journal.reviews.show', $row->id) }}" class="jd-link">Open</a></td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="jd-muted">No assignments.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
