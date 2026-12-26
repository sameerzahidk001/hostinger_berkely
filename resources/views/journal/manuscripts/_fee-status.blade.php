@php
    $feeStage = $feeStage ?? 'submission';
    $feeRow = $feeRow ?? $row ?? null;
    $showPayLink = ! empty($showPayLink);
    $paid = $feeStage === 'processing'
        ? (method_exists($feeRow, 'isProcessingFeePaid') && $feeRow->isProcessingFeePaid())
        : (method_exists($feeRow, 'isSubmissionFeePaid') && $feeRow->isSubmissionFeePaid());
    $due = method_exists($feeRow, 'duePaymentStage') && $feeRow->duePaymentStage() === $feeStage;
    $label = method_exists($feeRow, 'feePayLabel') ? $feeRow->feePayLabel($feeStage) : '—';
@endphp
<span class="jd-badge {{ $paid ? 'jd-badge-green' : ($due ? 'jd-badge-amber' : 'jd-badge-gray') }}">{{ $label }}</span>
@if($showPayLink && $due)
    <div style="margin-top:6px;"><a href="{{ route('journal.manuscripts.checkout', $feeRow->id) }}" class="jd-link">Pay now</a></div>
@endif
