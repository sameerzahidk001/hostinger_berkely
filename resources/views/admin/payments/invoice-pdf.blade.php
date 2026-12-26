<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <title>Invoice PDF</title>
    <style>
        @page {
            margin: 15mm;
        }

        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            color: #333;
            font-size: 14px;
            line-height: 1.6;
        }

        .invoice-container {
            background: #fff;
        }

        .row {
            display: block;
            width: 100%;
        }

        .clearfix {
            display: table;
            width: 100%;
        }

        .clearfix::after {
            content: "";
            display: table;
            clear: both;
        }

        .left,
        .right {
            display: table-cell;
            float: none;
            vertical-align: top;
        }

        .left {
            width: 60%;
        }

        .right {
            width: 40%;
            vertical-align: bottom;
            text-align: right;
        }

        .meta-row {
            display: table;
            width: 100%;
            margin: 6px 0 12px;
        }
        .meta-row .col {
            display: table-cell;
            width: 33.33%;
            vertical-align: middle;
        }

        h1,
        h4 {
            margin: 0 0 8px 0;
        }

        .muted {
            color: #666;
        }

        .mb-0 {
            margin-bottom: 0px;
        }

        .mb-5 {
            margin-bottom: 5px;
        }

        .mb-10 {
            margin-bottom: 10px;
        }

        .mb-15 {
            margin-bottom: 15px;
        }

        .mb-20 {
            margin-bottom: 20px;
        }

        .mb-25 {
            margin-bottom: 25px;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            font-size: 12.5px;
        }

        th,
        td {
            padding: 8px 10px;
            border: 1px solid #ccc;
            text-align: left;
            vertical-align: top;
        }

        th {
            background: #000435;
            color: #fff;
        }

        ul {
            margin: 5px 0 0 18px;
            padding: 0;
        }

        .summary {
            width: 45%;
            margin-left: auto;
            font-size: 13px;
            text-align: right;
        }

        .summary p {
            margin: 2px 0;
        }

        .words {
            font-style: italic;
            text-align: right;
            font-size: 13px;
            margin-top: 10px;
        }

        .footer {
            border-top: 1px solid #eee;
            padding-top: 8px;
            margin-top: 12px;
            font-size: 9px;
            color: #777;
            text-align: center;
        }

        .feature-list {
            list-style: none;
            margin: 5px 0 0 0;
            padding: 0;
        }

        .feature-list li {
            margin: 0 0 2px 0;
            padding: 0;
        }

        .payment-terms {
            page-break-inside: avoid;
            break-inside: avoid;
            margin-top: 12px;
        }

        .payment-terms h1,
        .payment-terms h2,
        .payment-terms h3,
        .payment-terms h4,
        .payment-terms p,
        .payment-terms strong {
            page-break-after: avoid;
            break-after: avoid;
        }

        /* Logo image in PDF – keep it small */
        .logo {
            width: 220px;
        }
    </style>
</head>

<body>
    @php
        // Safely prepare frequently used values
        $invoiceNo = 'INV-' . str_pad($payments->id, 6, '0', STR_PAD_LEFT);

        // Dates
        $invoiceDate = $payments->created_at ? \Carbon\Carbon::parse($payments->created_at)->format('d M Y') : 'N/A';
        $lastInstallment = $installments->sortBy('due_date')->last();
        $dueDate = ($lastInstallment && $lastInstallment->due_date) ? \Carbon\Carbon::parse($lastInstallment->due_date)->format('d M Y') : 'N/A';

        // Money
        $displayCurrency = payment_display_currency($payments);
        $settlingAed = (float) ($payments->price ?? 0);
        $displayAmount = payment_display_amount_from_aed($payments, $settlingAed);

        $price = $settlingAed;
        $taxPercentage = (float) ($coursefee?->tax_percentage ?? 0);
        if ($displayCurrency === 'AED') {
            $taxAmount = ($settlingAed * $taxPercentage) / 100;
            $summarySubtotal = $settlingAed;
            $summaryTotal = $summarySubtotal + $taxAmount;
        } else {
            $taxAmount = ($displayAmount * $taxPercentage) / 100;
            $summarySubtotal = $displayAmount;
            $summaryTotal = $summarySubtotal + $taxAmount;
        }
        $totalAmount = $summaryTotal;
        $balanceDueAed = (float) $installments->sum('remaining_amount');
        $balanceDue = payment_display_amount_from_aed($payments, $balanceDueAed);

        $money = fn($n) => $displayCurrency . ' ' . number_format((float) $n, 2);

        $lineAmount = $displayCurrency === 'AED' ? $settlingAed : $displayAmount;

        $words = null;
        if (class_exists('NumberFormatter')) {
            $formatter = new \NumberFormatter('en', \NumberFormatter::SPELLOUT);
            $words = ucfirst($formatter->format($displayCurrency === 'AED' ? $totalAmount : $displayAmount));
        }
      @endphp

    <div class="invoice-container">

        {{-- Header --}}
        <div class="clearfix mb-15">
            <div class="left" style="width:55%;">
                {{-- Use public_path so DomPDF can find the image without remote HTTP --}}
                @php $invoiceBrand = invoice_document_branding($payments, true); @endphp
                @if (!empty($invoiceBrand['logo_path']))
                    <img class="logo mb-10" src="{{ $invoiceBrand['logo_path'] }}" alt="Logo">
                @endif
                <div class="muted">
                    <div class="mb-0">{{ $invoiceBrand['company'] }}</div>
                    @if($invoiceBrand['address'] !== '')
                        <div class="mb-0">{{ $invoiceBrand['address'] }}</div>
                    @endif
                    @if($invoiceBrand['phone'] !== '')
                        <div class="mb-0">Mob: {{ $invoiceBrand['phone'] }}</div>
                    @endif
                    <div class="mb-0">Email: {{ $invoiceBrand['email'] }}</div>
                </div>
            </div>
            <div class="right text-right" style="width:45%;">
                <h1 style="margin: 0 0 4px;">Invoice</h1>
                <div><strong>Invoice#</strong> {{ $invoiceNo }}</div>
                <div style="margin-top: 6px;"><strong>Balance Due:</strong><br>{{ $money($balanceDue) }}</div>
            </div>
        </div>

        {{-- Student / Bill-to --}}
        <div class="clearfix mb-20">
            <div class="left" style="width:55%;">
                <h4>{{ $invoiceBrand['party_label'] ?? 'Student Details' }}</h4>
                <div class="mb-0"><strong>Name:</strong> {{ $user->name }}</div>
                <div class="mb-0">Nationality: {{ $user->displayNationality() }}</div>
                <div class="mb-0">Country, City: {{ $user->displayCountryName() }}, {{ trim((string) $user->city) !== '' ? trim((string) $user->city) : '—' }}</div>
                <div class="mb-0"><strong>Email:</strong> {{ $user->email }}</div>
                <div class="mb-0"><strong>Phone:</strong> {{ $user->mobile_number }}</div>
                <div class="mb-0"><strong>Address:</strong> {{ $user->address }}</div>
            </div>
            <div class="right text-right" style="width: 45%">
                <div class="mb-0"><strong>Invoice Date:</strong> {{ $invoiceDate }}</div>
                <div class="mb-0"><strong>Due Date:</strong> {{ $dueDate }}</div>
            </div>
        </div>

        {{-- Line items --}}
        <table>
            <thead>
                <tr>
                    <th style="width:40px;">#</th>
                    <th>Training Program & Description</th>
                    <th style="width:110px;">Amount</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>1</td>
                    <td>
                        <strong>{{ $programTitle ?? ($course->title ?? 'Program') }}</strong><br>
                        {{ $coursefee?->package_name ?? '' }}<br>
                        @if (!empty($coursefee?->short_description))
                            {{ $coursefee->short_description }}<br>
                        @endif
                        @if (!empty($coursefee?->key_point))
                            {{ $coursefee->key_point }}<br>
                        @endif
                        @php
                            $includeItems = [];
                            if (!empty($coursefee?->package_feature) && is_array($coursefee->package_feature)) {
                                $includeItems = $coursefee->package_feature;
                            } elseif (!empty($coursefee?->package_includes) && is_array($coursefee->package_includes)) {
                                $includeItems = $coursefee->package_includes;
                            } elseif (!empty($coursefee?->package_includes) && is_string($coursefee->package_includes)) {
                                echo '<strong>' . e($coursefee->package_includes) . '</strong>';
                            }
                        @endphp
                        @if (!empty($includeItems))
                            <ul class="feature-list">
                                @foreach ($includeItems as $feature)
                                    @php $featureText = trim(strip_tags((string) $feature)); @endphp
                                    @if ($featureText !== '')
                                        <li>• {{ $featureText }}</li>
                                    @endif
                                @endforeach
                            </ul>
                        @endif
                    </td>
                    <td>{{ $money($lineAmount) }}</td>
                </tr>
            </tbody>
        </table>

        <div class="summary">
            <p><strong>Sub Total:</strong> {{ $money($summarySubtotal) }}</p>
            <p><strong>Total:</strong> {{ $money($summaryTotal) }}</p>
        </div>

        @if($words)
            <div class="words"><strong>Total in Words:</strong> {{ $words }}</div>
        @endif

        {{-- Installment schedule (if more than 1) --}}
        @if ($installments->count() > 1)
            <table class="mb-10" style="margin-top:10px;">
                <thead>
                    <tr>
                        <th style="width:40px;">#</th>
                        <th style="width:110px;">Due Date</th>
                        <th>Due Amount</th>
                        <th style="width:125px;">Payment Date</th>
                        <th style="width:90px;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($installments as $index => $inst)
                        @if($inst->user)
                            @php
                                $dueAmtAed = (float) ($inst->remaining_amount + $inst->paid_amount);
                                $dueAmt = payment_display_amount_from_aed($payments, $dueAmtAed);
                                $dueDateRow = $inst->due_date ? \Carbon\Carbon::parse($inst->due_date)->format('d M Y') : 'N/A';
                                $paidDateRow = $inst->paid_date ?: 'N/A';
                            @endphp
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td>{{ $dueDateRow }}</td>
                                <td>{{ $money($dueAmt) }}</td>
                                <td>{{ $paidDateRow }}</td>
                                <td>{{ ucfirst($inst->status) }}</td>
                            </tr>
                        @endif
                    @endforeach
                    <tr>
                        <td colspan="2" class="text-right"><strong>Total Paid</strong></td>
                        <td colspan="3"><strong>{{ $money(payment_display_amount_from_aed($payments, (float) $installments->sum('paid_amount'))) }}</strong></td>
                    </tr>
                </tbody>
            </table>
        @endif

        {{-- Payment instructions / terms (keep heading + bank details together) --}}
        @php $invoiceTerms = invoice_terms_html($payments); @endphp
        @if(trim(strip_tags($invoiceTerms)) !== '')
            <div class="payment-terms">
                {!! $invoiceTerms !!}
            </div>
        @endif

        {{-- Footer --}}
        @include('partials.invoice-document-footer-pdf')

    </div>
</body>

</html>