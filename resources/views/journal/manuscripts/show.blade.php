@extends('layouts.app')
@section('title', $row->title)
@section('content')
@php use App\Services\JournalWorkflow; @endphp
<div class="container mx-auto px-4 pb-16 max-w-3xl" style="padding-top:28px;">
    @if(session('status'))<div class="mb-4 p-3 bg-green-50 border border-green-200">{{ session('status') }}</div>@endif

    <p class="text-sm text-gray-500 mb-1">Manuscript ID: {{ $row->publicCode() }}</p>
    <h1 class="text-2xl font-bold mb-2">{{ $row->title }}</h1>
    <p class="text-gray-600 mb-2">
        <strong>{{ JournalWorkflow::statusLabel($row->status) }}</strong>
        @if(method_exists($row, 'paymentStatusLabel') && $row->paymentStatusLabel() !== '—')
            · <strong>{{ $row->paymentStatusLabel() }}</strong>
        @endif
        @if($row->doi) · DOI {{ $row->doi }} @endif
        @if($row->published_at) · Published {{ $row->published_at->format('Y-m-d') }} @endif
    </p>
    <p class="text-sm text-gray-500 mb-4">{{ JournalWorkflow::statusHelp($row->status) }}</p>
    <div class="mb-6 text-sm text-gray-700 space-y-1">
        <p class="mb-1"><strong>Main Category:</strong> {{ optional($row->discipline ?: optional($row->subject)->discipline)->name ?: '—' }}</p>
        <p class="mb-1"><strong>Subject:</strong> {{ optional($row->subject)->name ?: '—' }}</p>
        <p class="mb-1"><strong>Sub-Subject:</strong> {{ $row->subSubjectLabel() ?: '—' }}</p>
        <p class="mb-1"><strong>Manuscript Type:</strong> {{ $row->manuscript_type ?: '—' }}</p>
        <p class="mb-1"><strong>Research Methodology:</strong> {{ $row->methodologyLabel() ?: '—' }}</p>
        <p class="mb-1"><strong>Keywords:</strong> {{ $row->keywords ?: '—' }}</p>
        <p class="mb-1"><strong>Language:</strong> {{ $row->language ?: '—' }}</p>
        <p class="mb-1"><strong>Publishing package:</strong> {{ method_exists($row, 'packageLabel') ? $row->packageLabel() : '—' }}</p>
        <p class="mb-1"><strong>Processing fee:</strong> {{ $row->processing_fee !== null ? (strtoupper((string) ($row->payment_currency ?: '')) . ' ' . number_format((float) $row->processing_fee, 2)) : '—' }}</p>
        <p class="mb-1"><strong>Publishing fee:</strong> {{ $row->publishing_fee !== null ? (strtoupper((string) ($row->payment_currency ?: '')) . ' ' . number_format((float) $row->publishing_fee, 2)) : '—' }}</p>
        <p class="mb-0"><strong>Payment:</strong> {{ method_exists($row, 'paymentDetailsLabel') ? $row->paymentDetailsLabel() : '—' }}</p>
    </div>
    @if($isOwner && method_exists($row, 'isPaymentPending') && $row->isPaymentPending())
        <p class="mb-6"><a href="{{ route('journal.manuscripts.checkout', $row->id) }}" class="inline-block bg-[#000435] text-white px-4 py-2 no-underline">Pay publishing package</a></p>
    @endif

    <div class="flex flex-wrap gap-2 mb-8">
        @foreach($timeline as $step)
            <span class="text-xs px-2 py-1 border {{ $step['current'] ? 'bg-[#000435] text-white border-[#000435]' : ($step['done'] ? 'bg-green-50 border-green-200 text-green-800' : 'bg-gray-50 border-gray-200 text-gray-500') }}">
                {{ $step['label'] }}
            </span>
        @endforeach
    </div>

    <h2 class="font-semibold mb-2">Abstract</h2>
    <div class="mb-6">{!! function_exists('journal_rich_html') ? journal_rich_html($row->abstract) : e($row->abstract) !!}</div>

    @if($row->decision_notes && in_array($row->status, ['revision', 'rejected', 'accepted', 'published'], true))
        <div class="mb-6 p-4 border border-amber-200 bg-amber-50 text-sm">
            <strong>Editorial notes</strong>
            <p class="mt-2 mb-0 whitespace-pre-wrap">{{ $row->decision_notes }}</p>
        </div>
    @endif

    @if($isOwner && in_array($row->status, ['draft', 'revision'], true))
        <a href="{{ route('journal.manuscripts.edit', $row->id) }}" class="inline-block bg-[#000435] text-white px-4 py-2 no-underline mb-3">{{ $row->status === 'revision' ? 'Revise & resubmit' : 'Edit draft' }}</a>
    @endif

    @if($isOwner && in_array($row->status, ['draft', 'submitted', 'revision'], true))
        @include('journal.public._form-card-styles')
        <form method="POST" action="{{ route('journal.manuscripts.withdraw', $row->id) }}" class="journal-form-card inline-block ml-2" onsubmit="return confirm('Withdraw this manuscript?');">
            @csrf
            <button class="border border-gray-300 px-4 py-2 text-sm">Withdraw</button>
        </form>
    @endif

    @if($row->status === 'published')
        <p class="mt-4"><a href="{{ route('journal.articles.show', $row->slug) }}" class="text-[#1c5fb8] underline">View published article</a></p>
    @endif

    <h2 class="text-lg font-semibold mt-8 mb-2">Peer-review feedback</h2>
    <ul class="list-none m-0 p-0 space-y-3">
        @forelse($row->reviews as $rev)
            <li class="border border-gray-200 p-3 text-sm">
                <div class="font-medium">{{ ucfirst(str_replace('_', ' ', (string) $rev->recommendation)) ?: 'Completed' }}</div>
                @if($rev->comments_to_author)
                    <p class="mt-2 mb-0 whitespace-pre-wrap text-gray-700">{{ $rev->comments_to_author }}</p>
                @endif
            </li>
        @empty
            <li class="text-sm text-gray-500">No completed reviews yet.</li>
        @endforelse
    </ul>
</div>
@endsection
