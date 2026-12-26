@php
    $footerPayment = $payment ?? $payments ?? ($installment->payment ?? null);
    $footer = invoice_document_branding($footerPayment, true)['footer'];
@endphp
<div class="footer">
    @if(trim(strip_tags((string) ($footer['usa'] ?? ''))) !== '')
        <div>{!! $footer['usa'] !!}</div>
    @endif
    @if(trim(strip_tags((string) ($footer['uk'] ?? ''))) !== '')
        <div>{!! $footer['uk'] !!}</div>
    @endif
    @if(trim(strip_tags((string) ($footer['middle_east'] ?? ''))) !== '')
        <div>{!! $footer['middle_east'] !!}</div>
    @endif
    <div>
        <strong>E:</strong> {{ $footer['email'] }} &nbsp; | &nbsp;
        <strong>W:</strong> {{ $footer['website'] }}
    </div>
    @if(trim(strip_tags((string) ($footer['presence'] ?? ''))) !== '')
        <div><strong>Presence:</strong> {!! $footer['presence'] !!}</div>
    @endif
</div>
