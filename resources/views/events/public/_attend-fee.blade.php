@php
    $feeEvent = $feeEvent ?? $event ?? $row ?? null;
    $feeBreakdown = $feeEvent && method_exists($feeEvent, 'attendFeeBreakdown')
        ? $feeEvent->attendFeeBreakdown()
        : ['mode' => 'fixed', 'amount' => $feeEvent ? $feeEvent->attendFeeLabel() : '—', 'rows' => []];
    $feeEachLine = ! empty($feeEachLine);
    $feeLabel = trim((string) ($feeLabel ?? 'Joining fee'));
    if ($feeLabel === '') {
        $feeLabel = 'Joining fee';
    }
    $showFeeLines = ! empty($feeBreakdown['rows']) && ($feeEachLine || (($feeBreakdown['mode'] ?? 'fixed') === 'membership'));
@endphp
<div class="event-attend-fee" style="margin:0 0 10px;color:#1f2937;font-size:14px;line-height:1.3;">
    <strong>{{ $feeLabel }}:</strong>
    @if($showFeeLines)
        <div style="margin-top:4px;">
            @foreach($feeBreakdown['rows'] as $feeRow)
                <div style="display:flex;align-items:center;gap:6px;margin:0 0 3px;">
                    @if(!empty($feeRow['badge']))
                        <img src="{{ $feeRow['badge'] }}" alt="{{ $feeRow['name'] }}" style="width:22px;height:22px;object-fit:contain;flex:0 0 22px;">
                    @endif
                    <span>{{ $feeRow['name'] }}: <strong>{{ $feeRow['fee'] }}</strong></span>
                </div>
            @endforeach
        </div>
    @else
        <div style="display:flex;align-items:center;flex-wrap:wrap;gap:4px;margin-top:4px;">
            @foreach(($feeBreakdown['rows'] ?? []) as $feeRow)
                @if(!empty($feeRow['badge']))
                    <img src="{{ $feeRow['badge'] }}" alt="{{ $feeRow['name'] }}" title="{{ $feeRow['name'] }}" style="width:22px;height:22px;object-fit:contain;">
                @endif
            @endforeach
            <strong>{{ $feeBreakdown['amount'] ?? '—' }}</strong>
        </div>
    @endif
</div>
