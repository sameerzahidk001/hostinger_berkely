@extends('admin.layout.app')

@section('title', 'Payment Invoice')

@section('content')
    <style>
        @media print {
            @page {
                size: A4;
                margin: 0;
            }

            body {
                margin: 0 !important;
                padding: 0 !important;
                color-adjust: exact;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .invoice-container {
                margin: 0 !important;
                padding: 0 !important;
                width: 100%;
                max-width: 100%;
                box-shadow: none !important;
                border: none !important;
                page-break-after: auto;
            }

            .print-btn {
                display: none !important;
            }
        }


        .invoice-container {
            background: #fff;
            padding: 24px 20px;
            margin: 20px auto;
            border: 1px solid #e0e0e0;
            box-shadow: 0 0 25px rgba(0, 0, 0, 0.06);
            font-size: 14px;
            line-height: 20px;
            font-family: 'Segoe UI', 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #333;
            max-width: 800px;
        }

        .invoice-section {
            margin-bottom: 12px;
        }

        .invoice-section h4 {
            font-size: 18px;
            margin-bottom: 12px;
            padding-bottom: 6px;
            color: #555;
        }

        .invoice-section p {
            margin-bottom: 8px;
        }

        .invoice-footer {
            border-top: 1px solid #eee;
            padding-top: 15px;
            margin-top: 15px;
            font-size: 12px;
            text-align: center;
            color: #777;
        }

        .summary {
            text-align: right;
            font-size: 13px;
            margin: 10px 0;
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

        .print-btn {
            text-align: center;
            margin-top: 30px;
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
        }

        th {
            background: #000435;
            color: #fff;
        }
    </style>

    @php
        $displayCurrency = payment_display_currency($payments);
        $settlingAed = (float) ($payments->price ?? 0);
        $displayAmount = payment_display_amount_from_aed($payments, $settlingAed);
        $taxPercentage = (float) ($coursefee->tax_percentage ?? 0);

        if ($displayCurrency === 'AED') {
            $taxAmount = ($settlingAed * $taxPercentage) / 100;
            $summarySubtotal = $settlingAed;
            $summaryTotal = $summarySubtotal + $taxAmount;
        } else {
            $taxAmount = ($displayAmount * $taxPercentage) / 100;
            $summarySubtotal = $displayAmount;
            $summaryTotal = $summarySubtotal + $taxAmount;
        }

        $balanceDueAed = (float) $installments->sum('remaining_amount');
        $money = fn($n) => $displayCurrency . ' ' . number_format((float) $n, 2);
        $moneyAdmin = function (float $displayValue, float $aedValue) use ($displayCurrency) {
            if ($displayCurrency === 'AED') {
                return e($displayCurrency . ' ' . number_format($displayValue, 2));
            }

            return e($displayCurrency . ' ' . number_format($displayValue, 2))
                . ' <span class="text-muted">(AED ' . number_format($aedValue, 2) . ')</span>';
        };
    @endphp

    <div class="wrapper wrapper-content animated fadeInRight">
        <div class="print-btn text-center" style="margin-top: 20px;">
            <button class="btn btn-primary" onclick="window.print();">
                <i class="fa fa-download"></i> Print Invoice
            </button>
        </div>
        <div class="row">
            <div class="col-lg-12">
                <div class="invoice-container">
                    <!-- Your invoice content starts -->

                    <div class="invoice-header" style="display: table; width: 100%; margin-bottom: 8px;">
                        <div style="display: table-cell; width: 55%; vertical-align: top;">
                            @php $invoiceBrand = invoice_document_branding($payments); @endphp
                            @if($invoiceBrand['logo_src'] !== '')
                                <img src="{{ $invoiceBrand['logo_src'] }}" alt="Logo"
                                    style="width: 170px; height: auto; margin: 0 0 4px;">
                            @endif
                            <p style="margin: 0 0 2px;"><strong>{{ $invoiceBrand['company'] }}</strong></p>
                            @if($invoiceBrand['address'] !== '')
                                <p style="margin: 0 0 2px;">{{ $invoiceBrand['address'] }}</p>
                            @endif
                            @if($invoiceBrand['phone'] !== '')
                                <p style="margin: 0 0 2px;">Mob: {{ $invoiceBrand['phone'] }}</p>
                            @endif
                            <p style="margin: 0;">Email: {{ $invoiceBrand['email'] }}</p>
                        </div>
                        <div style="display: table-cell; width: 45%; vertical-align: top; text-align: right;">
                            <h1 style="margin: 0 0 4px; font-size: 28px; line-height: 1.1;">Invoice</h1>
                            <p style="margin: 0;"><strong>Invoice#</strong>
                                INV-{{ str_pad($payments->id, 6, '0', STR_PAD_LEFT) }}</p>
                            <p style="margin: 6px 0 0;"><strong>Balance Due:</strong><br>{!! $moneyAdmin(payment_display_amount_from_aed($payments, $balanceDueAed), $balanceDueAed) !!}</p>
                        </div>
                    </div>

                    <div class="invoice-section" style="display: table; width: 100%; margin-top: 36px; margin-bottom: 10px;">
                        <div style="display: table-cell; width: 50%; vertical-align: top;">
                            <h4 style="margin: 0px">{{ $invoiceBrand['party_label'] }}:</h4>
                            <p style="margin: 0px"><strong>Name:</strong> {{ $user->name }}</p>
                            <p style="margin: 0px">Nationality: {{ $user->displayNationality() }}</p>
                            <p style="margin: 0px">Country, City: {{ $user->displayCountryName() }}, {{ trim((string) $user->city) !== '' ? trim((string) $user->city) : '—' }}</p>
                            <p style="margin: 0px"><strong>Email:</strong> {{ $user->email }}</p>
                            <p style="margin: 0px"><strong>Phone:</strong> {{ $user->mobile_number }}</p>
                            <p style="margin: 0px"><strong>Address:</strong> {{ $user->address }}</p>
                        </div>
                        <div style="display: table-cell; width: 50%; vertical-align: top; text-align: right;">
                            <p style="margin: 0px"><strong>Invoice Date:</strong>
                                {{ \Carbon\Carbon::parse($payments->created_at)->format('d M Y') ?? 'N/A' }}</p>
                            <p style="margin: 0px"><strong>Due Date:</strong>
                                {{ \Carbon\Carbon::parse($installments->last()->due_date)->format('d M Y') ?? 'N/A' }}
                            </p>
                        </div>
                    </div>

                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Training Program & Description</th>
                                <th>Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $installment = $installments->first();
                                $paymentType = $installment->payment_method ?? '';
                            @endphp
                            <tr>
                                <td>1</td>
                                <td>
                                    {{ $course->title }}<br>
                                    {{ $coursefee->package_name }}<br>
                                    @if ($coursefee->short_description)
                                        {{ $coursefee->short_description }}<br>
                                    @endif
                                    @if ($coursefee->key_point)
                                        {{ $coursefee->key_point ?? '' }}<br>
                                    @endif
                                    @if ($coursefee->package_includes)
                                        <strong>{{ $coursefee->package_includes }}</strong>
                                    @endif
                                    <ul style="list-style: none; margin: 5px 0 0 0; padding: 0;">
                                        @if(!empty($coursefee->package_feature))
                                            @foreach ($coursefee->package_feature as $feature)
                                                @php $featureText = trim(strip_tags((string) $feature)); @endphp
                                                @if ($featureText !== '')
                                                    <li style="margin: 0 0 2px;">• {{ $featureText }}</li>
                                                @endif
                                            @endforeach
                                        @endif
                                    </ul>
                                </td>
                                <td>{!! $moneyAdmin($displayAmount, $settlingAed) !!}</td>
                            </tr>
                        </tbody>
                    </table>

                    <div class="summary">
                        <p><strong>Sub Total:</strong> {!! $moneyAdmin($summarySubtotal, $settlingAed) !!}</p>
                        <p><strong>Total:</strong> {!! $moneyAdmin($summaryTotal, $settlingAed + ($settlingAed * $taxPercentage) / 100) !!}</p>
                    </div>

                    @php
                        $words = null;
                        if (class_exists('NumberFormatter')) {
                            $formatter = new \NumberFormatter('en', \NumberFormatter::SPELLOUT);
                            $words = ucfirst($formatter->format($displayCurrency === 'AED' ? $summaryTotal : $displayAmount));
                        }
                    @endphp

                    @if($words)
                        <div class="words">
                            <strong>Total in Words:</strong> {{ $words }}
                        </div>
                    @endif
                    @if ($installments->count() > 1)
                        <table>
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Due Date</th>
                                    <th>Due Amount</th>
                                    <th>Payment Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($installments as $index => $installment)
                                    @if($installment->user)
                                        <tr>
                                            <td>{{ $index + 1 }}</td>
                                            <td>{{ \Carbon\Carbon::parse($installment->due_date)->format('d M Y') }}</td>
                                            <td>{!! format_payment_aed_amount_admin($payments, (float) ($installment->remaining_amount + $installment->paid_amount)) !!}</td>
                                            <td>{{ $installment->paid_date ?? 'N/A' }}</td>
                                            <td>{{ ucfirst($installment->status) }}</td>
                                        </tr>
                                    @endif
                                @endforeach
                                <tr>
                                    <td colspan="2" class="text-right"><strong>Total Paid</strong></td>
                                    <td colspan="1">
                                        <strong>{!! format_payment_aed_amount_admin($payments, (float) $installments->sum('paid_amount')) !!}</strong>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    @endif

                    <div class="invoice-section payment-terms" style="margin-top: 30px; page-break-inside: avoid;">
                        <div class="footer-text">
                            {!! invoice_terms_html($payments) !!}
                        </div>
                    </div>

                    <div class="invoice-footer">
                        @include('partials.invoice-document-footer')
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script')

@endpush