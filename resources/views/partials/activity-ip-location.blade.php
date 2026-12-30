@php
    $activityIpLocation = function_exists('activity_ip_location_display')
        ? activity_ip_location_display($activity ?? null, $allowLookup ?? true)
        : ['ip' => '—', 'location' => '—'];
@endphp
<td class="activity-ip-location" @if(!empty($sortValue)) data-sort="{{ $sortValue }}" @else data-sort="{{ $activityIpLocation['ip'] }}" @endif style="white-space:nowrap;{{ $cellStyle ?? '' }}">
    <div>IP: {{ $activityIpLocation['ip'] }}</div>
    <div>Location: {{ $activityIpLocation['location'] }}</div>
</td>
