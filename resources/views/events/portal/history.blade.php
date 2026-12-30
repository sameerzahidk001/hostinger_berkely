@extends('layouts.app')
@section('title', 'Events History')
@section('content')
@include('events.portal._nav')
<div class="container mx-auto px-4 pb-16" style="padding-top:24px;max-width:1100px;">
    <h1 class="text-3xl font-bold text-[#000435] mb-2">History</h1>
    <p class="text-gray-600 mb-4">Your Events activity history.</p>
    <p style="margin:0 0 16px;color:#6b7280;font-size:13px;">
        <strong>Time zone:</strong>
        {{ function_exists('viewer_timezone') ? viewer_timezone() : config('app.timezone') }}
        @if(function_exists('viewer_timezone_label'))
            ({{ viewer_timezone_label() }})
        @endif
    </p>
    <form method="GET" action="{{ route('events.history') }}" style="display:flex;flex-wrap:wrap;gap:12px;align-items:end;margin-bottom:18px;">
        <div>
            <label style="display:block;font-size:13px;margin-bottom:4px;">From</label>
            <input type="date" name="date_from" value="{{ request('date_from') }}" style="border:1px solid #d1d5db;padding:8px 10px;">
        </div>
        <div>
            <label style="display:block;font-size:13px;margin-bottom:4px;">To</label>
            <input type="date" name="date_to" value="{{ request('date_to') }}" style="border:1px solid #d1d5db;padding:8px 10px;">
        </div>
        <div>
            <button type="submit" style="background:#000435;color:#fff;border:0;padding:8px 14px;cursor:pointer;">Filter</button>
            <a href="{{ route('events.history') }}" style="margin-left:8px;color:#1c5fb8;">Clear</a>
        </div>
    </form>
    <div style="background:#fff;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden;">
        <table style="width:100%;border-collapse:collapse;">
            <thead>
                <tr style="background:#f8fafc;text-align:left;">
                    <th style="padding:10px 12px;">Date &amp; Time</th>
                    <th style="padding:10px 12px;">Activity</th>
                    <th style="padding:10px 12px;">Item</th>
                    <th style="padding:10px 12px;">Link</th>
                    <th style="padding:10px 12px;">IP / Location</th>
                </tr>
            </thead>
            <tbody>
                @forelse($activities as $activity)
                    @php
                        $actionLabel = function_exists('activity_action_label') ? activity_action_label($activity->action) : $activity->action;
                    @endphp
                    <tr style="border-top:1px solid #e5e7eb;">
                        <td style="padding:10px 12px;white-space:nowrap;">{{ function_exists('format_in_viewer_tz') ? format_in_viewer_tz($activity->created_at) : $activity->created_at?->format('d M Y g:i A') }}</td>
                        <td style="padding:10px 12px;">
                            @if(!empty($activity->url))
                                <a href="{{ $activity->url }}" target="_blank" rel="noopener" style="color:#1c5fb8;text-decoration:underline;">{{ $actionLabel }}</a>
                            @else
                                {{ $actionLabel }}
                            @endif
                        </td>
                        <td style="padding:10px 12px;">{{ $activity->item ?: '—' }}</td>
                        <td style="padding:10px 12px;">
                            @if(!empty($activity->url))
                                <a href="{{ $activity->url }}" target="_blank" rel="noopener" style="color:#1c5fb8;">Open</a>
                            @else
                                —
                            @endif
                        </td>
                        @include('partials.activity-ip-location', ['activity' => $activity, 'cellStyle' => 'padding:10px 12px;'])
                    </tr>
                @empty
                    <tr><td colspan="5" style="padding:16px 12px;color:#6b7280;">No Events activity recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:16px;">{{ $activities->links() }}</div>
</div>
@endsection
