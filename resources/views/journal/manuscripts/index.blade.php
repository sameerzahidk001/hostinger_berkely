@extends('layouts.app')
@section('title', 'My manuscripts')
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
        <h1>My manuscripts</h1>
        <p>Pay the submission fee after you submit. The processing fee is due after acceptance.</p>
    </section>
    <div class="jd-actions">
        <a href="{{ route('journal.manuscripts.create') }}" class="jd-btn">Submit new</a>
        <a href="{{ route('journal.dashboard') }}" class="jd-btn jd-btn-light">Dashboard</a>
    </div>
    @if(session('status'))<div class="jd-alert jd-alert-ok">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="jd-alert jd-alert-fail">{{ $errors->first() }}</div>@endif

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
                        <th>Sub-Subject</th>
                        <th>Manuscript Type</th>
                        <th>Package</th>
                        <th>Submission fee</th>
                        <th>Processing fee</th>
                        <th>Stage</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                @forelse($rows as $row)
                    @php
                        $canChoose = method_exists($row, 'canChoosePublishingPackage') && $row->canChoosePublishingPackage();
                        $canChange = method_exists($row, 'canChangePublishingPackage') && $row->canChangePublishingPackage();
                    @endphp
                    <tr>
                        <td>{{ optional($row->submitted_at ?: $row->created_at)->format('Y-m-d') ?: '—' }}</td>
                        <td>{{ $row->publicCode() }}</td>
                        <td>{{ $row->title }}</td>
                        <td>{{ optional($row->discipline ?: optional($row->subject)->discipline)->name ?: '—' }}</td>
                        <td>{{ optional($row->subject)->name ?: '—' }}</td>
                        <td>{{ $row->subSubjectLabel() ?: '—' }}</td>
                        <td>{{ $row->manuscript_type ?: '—' }}</td>
                        <td>
                            {{ method_exists($row, 'packageLabel') ? $row->packageLabel() : '—' }}
                            @if($canChange)
                                <div style="margin-top:6px;">
                                    <button type="button" class="jd-btn jd-btn-gold jd-btn-sm js-choose-package" data-id="{{ $row->id }}" data-title="{{ $row->title }}" data-package="{{ method_exists($row, 'packageLabel') ? $row->packageLabel() : '' }}">Change Package</button>
                                </div>
                            @elseif($canChoose)
                                <div style="margin-top:6px;">
                                    <button type="button" class="jd-btn jd-btn-gold jd-btn-sm js-choose-package" data-id="{{ $row->id }}" data-title="{{ $row->title }}" data-package="{{ method_exists($row, 'packageLabel') ? $row->packageLabel() : '' }}">Choose package</button>
                                </div>
                            @endif
                        </td>
                        <td>@include('journal.manuscripts._fee-status', ['feeRow' => $row, 'feeStage' => 'submission', 'showPayLink' => true, 'payButton' => true])</td>
                        <td>@include('journal.manuscripts._fee-status', ['feeRow' => $row, 'feeStage' => 'processing', 'showPayLink' => true, 'payButton' => true])</td>
                        <td><span class="jd-badge {{ $statusBadge($row->status) }}">{{ JournalWorkflow::statusLabel($row->status) }}</span></td>
                        <td><a href="{{ route('journal.manuscripts.show', $row->id) }}" class="jd-link">View</a></td>
                    </tr>
                @empty
                    <tr><td colspan="12" class="jd-muted">No manuscripts yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@include('journal.manuscripts._package-picker')
@endsection
