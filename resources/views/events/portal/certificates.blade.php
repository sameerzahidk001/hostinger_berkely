@extends('layouts.app')
@section('title', 'My Certificates')
@section('content')
@include('events.portal._nav')
<div class="container mx-auto px-4 pb-16" style="padding-top:24px;max-width:960px;">
    <h1 class="text-3xl font-bold text-[#000435] mb-2">My Certificates</h1>
    <p class="text-gray-600 mb-6">Certificates issued for your event participation.</p>
    @if(session('fail'))
        <div class="mb-6 p-3 bg-red-50 border border-red-200 text-red-800">{{ session('fail') }}</div>
    @endif
    <div style="background:#fff;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden;">
        <table style="width:100%;border-collapse:collapse;">
            <thead>
                <tr style="background:#f8fafc;text-align:left;">
                    <th style="padding:10px 12px;">Certification ID</th>
                    <th style="padding:10px 12px;">Event</th>
                    <th style="padding:10px 12px;">Type</th>
                    <th style="padding:10px 12px;">Issued</th>
                    <th style="padding:10px 12px;">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($certificates as $row)
                    <tr style="border-top:1px solid #e5e7eb;">
                        <td style="padding:10px 12px;"><code>{{ $row->certificate_code }}</code></td>
                        <td style="padding:10px 12px;">{{ $row->event_title }}</td>
                        <td style="padding:10px 12px;">{{ $row->cert_type ?: 'Attendance' }}</td>
                        <td style="padding:10px 12px;">{{ optional($row->issued_at)->format('d M Y') ?: '—' }}</td>
                        <td style="padding:10px 12px;">
                            <a href="{{ route('events.certificates.download', $row->id) }}" class="text-[#1c5fb8] underline">PDF</a>
                            ·
                            <a href="{{ $row->verifyUrl() }}" target="_blank" rel="noopener" class="text-[#1c5fb8] underline">Verify</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="padding:16px 12px;color:#6b7280;">No certificates issued yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
