@extends('layouts.app')
@section('title', 'Editorial queue')
@section('content')
@php use App\Services\JournalWorkflow; @endphp
<div class="container mx-auto px-4 pt-[100px] pb-16 max-w-6xl">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
        <h1 class="text-2xl font-bold mb-0">Editorial queue</h1>
        <a href="{{ route('journal.dashboard') }}" class="text-sm text-[#1c5fb8] underline">← Dashboard</a>
    </div>
    @include('journal.public._form-card-styles')
    <div class="journal-form-card flex flex-wrap gap-2 mb-6 text-sm">
        <a href="{{ route('journal.editorial.index') }}" class="px-3 py-1 border {{ $status === '' ? 'bg-[#000435] text-white' : '' }}">All active</a>
        @foreach(['submitted','under_review','revision','accepted'] as $st)
            <a href="{{ route('journal.editorial.index', ['status' => $st]) }}" class="px-3 py-1 border {{ $status === $st ? 'bg-[#000435] text-white' : '' }}">{{ JournalWorkflow::statusLabel($st) }}</a>
        @endforeach
    </div>
    <div style="overflow-x:auto;">
    <table class="w-full border text-sm">
        <thead>
            <tr class="bg-gray-50">
                <th class="border p-2 text-left">Date</th>
                <th class="border p-2 text-left">Manuscript ID</th>
                <th class="border p-2 text-left">Research Title</th>
                <th class="border p-2 text-left">Main Category</th>
                <th class="border p-2 text-left">Subject</th>
                <th class="border p-2">Author</th>
                <th class="border p-2">Editor</th>
                <th class="border p-2">Reviewer</th>
                <th class="border p-2">Package</th>
                <th class="border p-2">Submission fee</th>
                <th class="border p-2">Processing fee</th>
                <th class="border p-2">Stage</th>
                <th class="border p-2"></th>
            </tr>
        </thead>
        <tbody>
        @forelse($rows as $row)
            @php
                $reviewerNames = collect($row->reviews ?? [])
                    ->reject(fn ($rev) => ($rev->status ?? '') === 'declined')
                    ->map(fn ($rev) => trim((string) optional($rev->reviewer)->name))
                    ->filter()
                    ->unique()
                    ->implode(', ');
            @endphp
            <tr>
                <td class="border p-2 whitespace-nowrap">{{ optional($row->submitted_at ?: $row->created_at)->format('Y-m-d') ?: '—' }}</td>
                <td class="border p-2 whitespace-nowrap">{{ method_exists($row, 'publicCode') ? $row->publicCode() : $row->id }}</td>
                <td class="border p-2">{{ $row->title }}</td>
                <td class="border p-2">{{ optional($row->discipline ?: optional($row->subject)->discipline)->name ?: '—' }}</td>
                <td class="border p-2">{{ optional($row->subject)->name ?: '—' }}</td>
                <td class="border p-2 text-center">{{ optional($row->author)->name }}</td>
                <td class="border p-2 text-center">{{ optional($row->editor)->name ?: 'Unassigned' }}</td>
                <td class="border p-2 text-center">{{ $reviewerNames !== '' ? $reviewerNames : 'Unassigned' }}</td>
                <td class="border p-2">{{ method_exists($row, 'packageLabel') ? $row->packageLabel() : '—' }}</td>
                <td class="border p-2">{{ method_exists($row, 'feePayLabel') ? $row->feePayLabel('submission') : '—' }}</td>
                <td class="border p-2">{{ method_exists($row, 'feePayLabel') ? $row->feePayLabel('processing') : '—' }}</td>
                <td class="border p-2 text-center">{{ JournalWorkflow::statusLabel($row->status) }}</td>
                <td class="border p-2 text-center"><a href="{{ route('journal.editorial.show', $row->id) }}" class="text-[#1c5fb8] underline">Manage</a></td>
            </tr>
        @empty
            <tr><td colspan="13" class="border p-4 text-center text-gray-500">Queue empty for this filter.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>
@endsection
