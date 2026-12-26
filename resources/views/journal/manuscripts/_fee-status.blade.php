@php
    $feeStage = $feeStage ?? 'submission';
    $feeRow = $feeRow ?? $row ?? null;
    $showPayLink = ! empty($showPayLink);
    $payButton = ! empty($payButton);
    $paid = $feeStage === 'processing'
        ? (method_exists($feeRow, 'isProcessingFeePaid') && $feeRow->isProcessingFeePaid())
        : (method_exists($feeRow, 'isSubmissionFeePaid') && $feeRow->isSubmissionFeePaid());
    $due = method_exists($feeRow, 'duePaymentStage') && $feeRow->duePaymentStage() === $feeStage;
    if ($feeStage === 'processing' && $feeRow) {
        $due = method_exists($feeRow, 'isSubmissionFeePaid') && $feeRow->isSubmissionFeePaid()
            && method_exists($feeRow, 'isAcceptedForProcessingFee') && $feeRow->isAcceptedForProcessingFee()
            && method_exists($feeRow, 'isProcessingFeePaid') && ! $feeRow->isProcessingFeePaid();
    }
    $label = method_exists($feeRow, 'feePayLabel') ? $feeRow->feePayLabel($feeStage) : '—';
@endphp
<span class="jd-fee-line">
    <span class="jd-badge {{ $paid ? 'jd-badge-green' : ($due ? 'jd-badge-amber' : 'jd-badge-gray') }}">{{ $label }}</span>
    @if($showPayLink && $due)
        <a href="{{ route('journal.manuscripts.checkout', $feeRow->id) }}" class="jd-btn jd-btn-gold jd-btn-sm">Pay Now</a>
    @endif
</span>
