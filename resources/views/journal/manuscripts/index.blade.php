@extends('layouts.app')
@section('title', 'My manuscripts')
@section('content')
@php use App\Services\JournalWorkflow; @endphp
<div class="container mx-auto px-4 pb-16 max-w-6xl" style="padding-top:28px;">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">My manuscripts</h1>
        <a href="{{ route('journal.manuscripts.create') }}" class="bg-[#000435] text-white px-4 py-2 no-underline">Submit new</a>
    </div>
    @if(session('status'))<div class="mb-4 p-3 bg-green-50 border border-green-200">{{ session('status') }}</div>@endif
    <div style="overflow-x:auto;">
    <table class="w-full border-collapse border border-gray-200 text-sm">
        <thead>
            <tr class="bg-gray-50">
                <th class="border p-2 text-left">Date</th>
                <th class="border p-2 text-left">Manuscript ID</th>
                <th class="border p-2 text-left">Research Title</th>
                <th class="border p-2 text-left">Main Category</th>
                <th class="border p-2 text-left">Subject</th>
                <th class="border p-2 text-left">Sub-Subject</th>
                <th class="border p-2 text-left">Manuscript Type</th>
                <th class="border p-2 text-left">Package</th>
                <th class="border p-2 text-left">Payment</th>
                <th class="border p-2 text-left">Stage</th>
                <th class="border p-2"></th>
            </tr>
        </thead>
        <tbody>
        @forelse($rows as $row)
            <tr>
                <td class="border p-2 whitespace-nowrap">{{ optional($row->submitted_at ?: $row->created_at)->format('Y-m-d') ?: '—' }}</td>
                <td class="border p-2 whitespace-nowrap">{{ $row->publicCode() }}</td>
                <td class="border p-2">{{ $row->title }}</td>
                <td class="border p-2">{{ optional($row->discipline ?: optional($row->subject)->discipline)->name ?: '—' }}</td>
                <td class="border p-2">{{ optional($row->subject)->name ?: '—' }}</td>
                <td class="border p-2">{{ $row->subSubjectLabel() ?: '—' }}</td>
                <td class="border p-2">{{ $row->manuscript_type ?: '—' }}</td>
                <td class="border p-2">{{ method_exists($row, 'packageLabel') ? $row->packageLabel() : '—' }}</td>
                <td class="border p-2">{{ method_exists($row, 'paymentDetailsLabel') ? $row->paymentDetailsLabel() : '—' }}</td>
                <td class="border p-2">{{ JournalWorkflow::statusLabel($row->status) }}</td>
                <td class="border p-2 text-center"><a href="{{ route('journal.manuscripts.show', $row->id) }}" class="text-[#1c5fb8] underline">View</a></td>
            </tr>
        @empty
            <tr><td colspan="11" class="border p-4 text-center text-gray-500">No manuscripts yet.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
    <p class="mt-4"><a href="{{ route('journal.dashboard') }}">← Dashboard</a></p>
</div>
@endsection
