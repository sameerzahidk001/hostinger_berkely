@php
    $footerPayment = $payment ?? $payments ?? ($installment->payment ?? null);
    $footer = invoice_document_branding($footerPayment)['footer'];
@endphp
<div class="invoice-document-footer">
    @if(trim(strip_tags((string) ($footer['usa'] ?? ''))) !== '')
        <p style="margin: 0 0 2px;">{!! $footer['usa'] !!}</p>
    @endif
    @if(trim(strip_tags((string) ($footer['uk'] ?? ''))) !== '')
        <p style="margin: 0 0 2px;">{!! $footer['uk'] !!}</p>
    @endif
    @if(trim(strip_tags((string) ($footer['middle_east'] ?? ''))) !== '')
        <p style="margin: 0 0 2px;">{!! $footer['middle_east'] !!}</p>
    @endif
    <p style="margin: 0 0 2px;">
        <strong>E:</strong> {{ $footer['email'] }} &nbsp; | &nbsp;
        <strong>W:</strong> {{ $footer['website'] }}
    </p>
    @if(trim(strip_tags((string) ($footer['presence'] ?? ''))) !== '')
        <p style="margin: 0;"><strong>Presence:</strong> {!! $footer['presence'] !!}</p>
    @endif
</div>
