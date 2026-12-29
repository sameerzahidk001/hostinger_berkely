@php
    $feeEvent = $feeEvent ?? $event ?? $row ?? null;
    $feeBreakdown = $feeEvent && method_exists($feeEvent, 'attendFeeBreakdown')
        ? $feeEvent->attendFeeBreakdown()
        : ['mode' => 'fixed', 'amount' => $feeEvent ? $feeEvent->attendFeeLabel() : '—', 'rows' => []];
    $feeEachLine = ! empty($feeEachLine);
    $feeLabel = trim((string) ($feeLabel ?? 'Member Joining Fee'));
    if ($feeLabel === '') {
        $feeLabel = 'Member Joining Fee';
    }
    $showFeeLines = ! empty($feeBreakdown['rows']);
@endphp
<div class="event-attend-fee" style="margin:0 0 10px;color:#1f2937;font-size:14px;line-height:1.3;">
    <strong>{{ $feeLabel }}:</strong>
    @if($showFeeLines)
        <div style="margin-top:4px;font-size:12px;font-weight:400;line-height:1.35;">
            @foreach($feeBreakdown['rows'] as $feeRow)
                @php
                    $feeRowName = trim((string) ($feeRow['name'] ?? ''));
                    $feeRowName = preg_replace('/\bMembership\b/iu', 'Member', $feeRowName) ?: $feeRowName;
                @endphp
                <div style="display:flex;align-items:center;gap:6px;margin:0 0 3px;">
                    @if(!empty($feeRow['badge']))
                        <img src="{{ $feeRow['badge'] }}" alt="{{ $feeRowName }}" style="width:18px;height:18px;object-fit:contain;flex:0 0 18px;">
                    @endif
                    <span style="font-weight:400;">{{ $feeRowName }}: {{ $feeRow['fee'] }}</span>
                </div>
            @endforeach
        </div>
    @else
        <div style="display:flex;align-items:center;flex-wrap:wrap;gap:4px;margin-top:4px;">
            @foreach(($feeBreakdown['rows'] ?? []) as $feeRow)
                @php
                    $feeRowName = trim((string) ($feeRow['name'] ?? ''));
                    $feeRowName = preg_replace('/\bMembership\b/iu', 'Member', $feeRowName) ?: $feeRowName;
                @endphp
                @if(!empty($feeRow['badge']))
                    <img src="{{ $feeRow['badge'] }}" alt="{{ $feeRowName }}" title="{{ $feeRowName }}" style="width:22px;height:22px;object-fit:contain;">
                @endif
            @endforeach
            <span style="font-weight:400;">{{ $feeBreakdown['amount'] ?? '—' }}</span>
        </div>
    @endif
</div>
