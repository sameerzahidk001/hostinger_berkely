<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
@php
  $landscape = $template && method_exists($template, 'paperOrientation') && $template->paperOrientation() === 'landscape';
  $schoolCertificate = true;
  $eventCertificate = $template && strtolower(trim((string) ($template->module ?? ''))) === 'events';
  $pageW = $landscape ? '297mm' : '210mm';
  $pageH = $landscape ? '210mm' : '297mm';
  $landscapeSignerTop = (!empty($signerLeftSrc) || !empty($signerRightSrc)) ? '133.5mm' : '152.1mm';
@endphp
<style>
  @page { size: A4 {{ $landscape ? 'landscape' : 'portrait' }}; margin: 0; }
  * { box-sizing: border-box; }
  img { border: 0; }
  html, body {
    font-family: DejaVu Serif, DejaVu Sans, serif;
    color: #1f1f1f;
    margin: 0;
    padding: 0;
    width: {{ $pageW }};
    height: {{ $pageH }};
  }
  .page {
    position: relative;
    width: {{ $pageW }};
    height: {{ $pageH }};
    overflow: hidden;
    page-break-after: avoid;
    page-break-inside: avoid;
  }
  .bg {
    position: absolute;
    top: 0;
    left: 0;
    width: {{ $pageW }};
    height: {{ $pageH }};
    border: 0;
    z-index: 0;
  }
  .logo {
    position: absolute;
    top: {{ $eventCertificate ? ($landscape ? '13.2mm' : '17.6mm') : ($schoolCertificate ? ($landscape ? '13.2mm' : '12mm') : ($landscape ? '8mm' : '10mm')) }};
    left: 0;
    width: {{ $pageW }};
    text-align: center;
    z-index: 2;
  }
  .logo img {
    width: {{ $landscape ? '78mm' : '70mm' }};
    height: {{ $landscape ? '20mm' : '22mm' }};
    display: inline-block;
    background: transparent;
    border: 0;
  }
  .heading, .certify, .student, .body-text, .course, .meta, .date, .seal, .signer, .verify, .cert-no {
    z-index: 2;
  }
  .heading {
    position: absolute;
    top: {{ $eventCertificate ? ($landscape ? '37mm' : '44.4mm') : ($landscape ? ($schoolCertificate ? '37mm' : '40.5mm') : ($schoolCertificate ? '40.8mm' : '54mm')) }};
    left: 18mm;
    right: 18mm;
    text-align: center;
    color: {{ optional($template)->primary_color ?: '#1e3a5f' }};
    text-transform: uppercase;
    letter-spacing: 2px;
  }
  .heading .h1 { font-size: {{ $landscape ? '26px' : '32px' }}; font-weight: bold; margin: 0; }
  .heading .h2 { font-size: {{ $landscape ? '16px' : '18px' }}; font-weight: bold; margin: 4px 0 0; letter-spacing: 3px; }
  .certify {
    position: absolute;
    top: {{ $eventCertificate ? ($landscape ? '53mm' : '74.8mm') : ($landscape ? ($schoolCertificate ? '53mm' : '50.2mm') : ($schoolCertificate ? '71.4mm' : '73.5mm')) }};
    left: 18mm;
    right: 18mm;
    text-align: center;
    font-size: 13px;
    color: #4b5563;
  }
  .student {
    position: absolute;
    top: {{ $eventCertificate ? ($landscape ? '60mm' : '86.4mm') : ($landscape ? ($schoolCertificate ? '60mm' : '56.5mm') : ($schoolCertificate ? '83mm' : '80mm')) }};
    left: 18mm;
    right: 18mm;
    text-align: center;
    font-size: {{ $landscape ? '26px' : '24px' }};
    font-weight: bold;
    color: #1e3a5f;
  }
  .body-text {
    position: absolute;
    top: {{ $eventCertificate ? ($landscape ? '72.6mm' : '101.6mm') : ($landscape ? ($schoolCertificate ? '72.6mm' : '70mm') : ($schoolCertificate ? '98.3mm' : '98mm')) }};
    left: {{ $landscape ? '36mm' : '28mm' }};
    right: {{ $landscape ? '36mm' : '28mm' }};
    text-align: center;
    font-size: 12px;
    line-height: 1.45;
    color: #4b5563;
  }
  .course {
    position: absolute;
    top: {{ $eventCertificate ? ($landscape ? '85.7mm' : '123.2mm') : ($landscape ? ($schoolCertificate ? '85.7mm' : '82mm') : ($schoolCertificate ? '120.6mm' : '120mm')) }};
    left: 18mm;
    right: 18mm;
    text-align: center;
    color: #1e3a5f;
  }
  .course .main { font-size: {{ $landscape ? '18px' : '19px' }}; font-weight: bold; margin: 0; }
  .course .award { font-size: {{ $landscape ? '16px' : '17px' }}; font-weight: bold; margin: 0; color: #1e3a5f; }
  .course .lead { font-size: 12px; margin: {{ $eventCertificate ? ($landscape ? '0.3mm 0 0.4mm' : '0.8mm 0 1mm') : '1.2mm 0 1.4mm' }}; color: #4b5563; }
  .course .sub { font-size: 12px; margin: 4px 0 0; color: #374151; }
  .course.event .sub { margin-top: 2px; }
  .course .detail { font-size: 11px; margin: {{ $eventCertificate && $landscape ? '0.7mm' : '0.7mm' }} 0 0; line-height: 1.2; color: #374151; }
  .credit-row.three { margin-left: auto; margin-right: auto; }
  .credit-row.three td { width: 32%; }
  .meta {
    position: absolute;
    top: {{ $eventCertificate ? ($landscape ? '111.5mm' : '168.5mm') : ($landscape ? ($schoolCertificate ? '105mm' : '102mm') : ($schoolCertificate ? '144mm' : '144mm')) }};
    left: {{ $landscape ? '28mm' : '22mm' }};
    right: {{ $landscape ? '28mm' : '22mm' }};
    text-align: center;
    font-size: 12px;
    color: #374151;
    line-height: 1.55;
  }
  .detail-line {
    text-align: center;
    font-size: 13px;
    color: #111;
    margin: 0;
    line-height: 1.55;
  }
  .credit-row {
    width: 100%;
    border-collapse: collapse;
    margin-top: 1mm;
    border-top: 0.6px solid #c5a46a;
    border-bottom: 0.6px solid #c5a46a;
  }
  .credit-row td {
    width: 24%;
    text-align: center;
    font-size: 10px;
    color: #8a8175;
    padding: 2.4mm 2mm 2.6mm;
    vertical-align: middle;
    font-family: DejaVu Serif, DejaVu Sans, serif;
  }
  .credit-row td.div {
    width: 1.2%;
    padding: 0;
    vertical-align: middle;
    text-align: center;
  }
  .credit-row td.div span {
    display: inline-block;
    width: 0.7px;
    height: 8mm;
    background: #c3b49a;
  }
  .credit-row strong {
    display: block;
    margin-top: 1.2mm;
    font-size: {{ $landscape ? '13px' : '11px' }};
    color: #1e3a5f;
    font-weight: bold;
    white-space: nowrap;
  }
  @if($eventCertificate && $landscape)
  .credit-row td { padding: 1.2mm 2mm 1.2mm; }
  .credit-row td.div span { height: 6mm; }
  .credit-row strong { margin-top: 0.6mm; }
  @endif
  .award-date {
    margin-top: {{ $eventCertificate ? ($landscape ? '1mm' : '4mm') : ($landscape ? ($schoolCertificate ? '1.5mm' : '4mm') : ($schoolCertificate ? '10mm' : '5mm')) }};
    text-align: center;
    font-size: 12px;
    color: #4b5563;
    font-family: DejaVu Serif, DejaVu Sans, serif;
  }
  .cpe-note {
    margin-top: 1.5mm;
    text-align: center;
    font-size: 8px;
    color: #6b7280;
  }
  .seal {
    position: absolute;
    top: {{ $eventCertificate && ! $landscape ? '207.3mm' : ($schoolCertificate ? ($landscape ? '144.2mm' : '193.3mm') : ($landscape ? '142mm' : '188mm')) }};
    left: 0;
    width: {{ $pageW }};
    text-align: center;
  }
  .seal img { height: {{ $landscape ? '24mm' : '28mm' }}; background: transparent; border: 0; }
  .sig-art {
    position: absolute;
    top: {{ $landscape ? '133.5mm' : ($eventCertificate ? '210mm' : ($schoolCertificate ? '193mm' : '201mm')) }};
    width: {{ $landscape ? '70mm' : '62mm' }};
    height: {{ $landscape ? '18mm' : '16mm' }};
    text-align: center;
  }
  .sig-art.left { left: {{ $landscape ? '28mm' : '22mm' }}; }
  .sig-art.right { right: {{ $landscape ? '28mm' : '22mm' }}; }
  .sig-art img { height: {{ $landscape ? '16mm' : '16mm' }}; max-width: 52mm; background: transparent; border: 0; }
  .signer {
    position: absolute;
    top: {{ $landscape ? $landscapeSignerTop : ($eventCertificate ? '229.3mm' : ($schoolCertificate ? '212.3mm' : '216.2mm')) }};
    width: {{ $landscape ? '70mm' : '62mm' }};
    text-align: center;
  }
  .signer.left { left: {{ $landscape ? '28mm' : '22mm' }}; }
  .signer.right { right: {{ $landscape ? '28mm' : '22mm' }}; }
  .signer img { height: 14mm; max-width: 48mm; background: transparent; border: 0; }
  .signer .line { border-top: 0.8px solid #c5a46a; margin: {{ $landscape ? '1.2mm 14mm 1.5mm' : '0 12mm 1.6mm' }}; height: auto; }
  .signer .name { font-size: 11px; font-style: italic; margin-top: 0; }
  .signer .role { font-size: 9px; color: #4b5563; }
  .verify-cover {
    position: absolute;
    left: 20mm;
    right: 20mm;
    top: 243.5mm;
    height: 36mm;
    background: #ffffff;
  }
  .verify {
    position: absolute;
    left: {{ $landscape ? '16mm' : '20mm' }};
    right: {{ $landscape ? '16mm' : '20mm' }};
    bottom: {{ $landscape ? '12mm' : ($schoolCertificate ? '17.4mm' : '20mm') }};
    height: {{ $landscape ? '26mm' : '30mm' }};
    border-top: 0.6px solid #c5a46a;
  }
  .verify-title {
    font-size: 10px;
    font-weight: bold;
    letter-spacing: 1px;
    text-transform: uppercase;
    margin: {{ $landscape ? '2.2mm 0 1.4mm 4mm' : '3mm 0 2mm 6mm' }};
  }
  .verify-meta {
    font-size: 9px;
    color: #374151;
    margin-left: {{ $landscape ? '4mm' : '6mm' }};
    line-height: {{ $landscape ? '1.4' : '1.45' }};
    width: {{ $landscape ? '195mm' : '128mm' }};
  }
  .qr {
    position: absolute;
    right: 8mm;
    top: {{ $landscape ? '2.4mm' : '4.2mm' }};
    width: 24mm;
    text-align: center;
  }
  .qr img { width: 22mm; height: 22mm; }
  .qr-caption {
    position: absolute;
    right: 34mm;
    top: {{ $landscape ? '7mm' : '9mm' }};
    width: 28mm;
    text-align: right;
    font-size: 8px;
    line-height: 1.25;
    color: #6b7280;
  }
</style>
</head>
<body>
@php
  $heading = $template ? $template->headingText() : 'CERTIFICATE OF COMPLETION';
  $headingMain = 'CERTIFICATE';
  $headingSub = 'OF COMPLETION';
  if (stripos($heading, ' of ') !== false) {
      $bits = preg_split('/\s+of\s+/i', $heading, 2);
      $headingMain = $bits[0] ?? $headingMain;
      $headingSub = isset($bits[1]) ? 'OF ' . $bits[1] : $headingSub;
  }
  $awarded = optional($certificate->completion_date)->format('d F Y') ?: optional($certificate->issued_at)->format('d F Y');
  $credits = function_exists('certificate_credit_display')
    ? certificate_credit_display($certificate)
    : ['total_hours' => $certificate->total_hours ?? '', 'cpd_credits' => $certificate->cpd_hours ?? '', 'cpe_credits' => $certificate->cpe_credits ?? ''];
  $duration = trim((string) ($certificate->programme_duration ?? ''));
@endphp
  <div class="page">
    @if(!empty($bgSrc))
      <img class="bg" src="{{ $bgSrc }}" alt="">
    @endif

    @if(!empty($logoSrc))
      <div class="logo"><img src="{{ $logoSrc }}" alt=""></div>
    @endif

    <div class="heading">
      @if($landscape)
        <p class="h1">{{ $headingMain }} {{ $headingSub }}</p>
      @else
        <p class="h1">{{ $headingMain }}</p>
        <p class="h2">{{ $headingSub }}</p>
      @endif
    </div>

    @if($schoolCertificate)
      <div class="certify">{{ $template ? $template->certifyText() : 'This is to certify' }}</div>
    @endif
    <div class="student">{{ $certificate->student_name }}</div>
    <div class="body-text">{{ $template ? $template->bodyText() : 'having attended and successfully completed the training programme, has been awarded this certificate in' }}</div>

    <div class="course{{ $eventCertificate ? ' event' : '' }}">
      @if($eventCertificate && trim((string) ($certificate->award_title ?? '')) !== '')
        <p class="award">{{ $certificate->award_title }}</p>
      @endif
      @if($eventCertificate && trim((string) ($certificate->award_line ?? '')) !== '')
        <p class="lead">{{ $certificate->award_line }}</p>
      @endif
      <p class="main">{{ $certificate->course_title }}</p>
      @if(! $eventCertificate && $certificate->course_subtitle)
        <p class="sub">{{ $certificate->course_subtitle }}</p>
      @endif
      @if($eventCertificate)
        @if(trim((string) ($certificate->event_type_label ?? '')) !== '')
          <p class="detail">Event Type: {{ $certificate->event_type_label }}</p>
        @endif
        @if(trim((string) ($certificate->event_date_label ?? '')) !== '')
          <p class="detail">Event Date: {{ $certificate->event_date_label }}</p>
        @endif
        @if(!empty($certificate->event_venue_label))
          <p class="detail">Venue: {{ $certificate->event_venue_label }}</p>
        @endif
      @endif
    </div>

    <div class="meta">
      <table class="credit-row{{ $eventCertificate ? ' three' : '' }}">
        <tr>
          @if($eventCertificate)
          <td>Duration (Total Hours)<strong>{{ ($credits['total_hours'] ?? '') !== '' ? $credits['total_hours'] : '—' }}</strong></td>
          <td class="div"><span></span></td>
          <td>CPD<strong>{{ ($credits['cpd_credits'] ?? '') !== '' ? $credits['cpd_credits'] : '—' }}</strong></td>
          <td class="div"><span></span></td>
          <td>CPE<strong>{{ ($credits['cpe_credits'] ?? '') !== '' ? $credits['cpe_credits'] : '—' }}</strong></td>
          @else
          <td>Programme Duration<strong>{{ $duration !== '' ? $duration : '—' }}</strong></td>
          <td class="div"><span></span></td>
          <td>Learning Hours<strong>{{ ($credits['total_hours'] ?? '') !== '' ? $credits['total_hours'] : '—' }}</strong></td>
          <td class="div"><span></span></td>
          <td>CPD Hours<strong>{{ ($credits['cpd_credits'] ?? '') !== '' ? $credits['cpd_credits'] : '—' }}</strong></td>
          <td class="div"><span></span></td>
          <td>CPE Credits<strong>{{ ($credits['cpe_credits'] ?? '') !== '' ? $credits['cpe_credits'] : '—' }}</strong></td>
          @endif
        </tr>
      </table>
      <div class="award-date">Awarded on {{ $awarded }}</div>
    </div>

    @if(!empty($sealSrc))
      <div class="seal"><img src="{{ $sealSrc }}" alt=""></div>
    @endif

    @if(!$landscape && !empty($signerLeftSrc))
      <div class="sig-art left"><img src="{{ $signerLeftSrc }}" alt=""></div>
    @endif
    @if(!$landscape && !empty($signerRightSrc))
      <div class="sig-art right"><img src="{{ $signerRightSrc }}" alt=""></div>
    @endif

    <div class="signer left">
      @if($landscape && !empty($signerLeftSrc))
        <img src="{{ $signerLeftSrc }}" alt="">
      @endif
      <div class="line"></div>
      <div class="name">{{ $template->signer_left_name ?? '' }}</div>
      <div class="role">{{ $template->signer_left_title ?? '' }}</div>
    </div>
    <div class="signer right">
      @if($landscape && !empty($signerRightSrc))
        <img src="{{ $signerRightSrc }}" alt="">
      @endif
      <div class="line"></div>
      <div class="name">{{ $template->signer_right_name ?? '' }}</div>
      <div class="role">{{ $template->signer_right_title ?? '' }}</div>
    </div>

    <div class="verify">
      <div class="verify-title">{{ $template->verify_heading ?: 'CERTIFICATE VERIFICATION' }}</div>
      <div class="verify-meta">
        {{ $eventCertificate ? 'MEMBER ID' : 'STUDENT ID' }}: {{ $certificate->student_number ?: '—' }}
        &nbsp;&nbsp;&nbsp;
        CERTIFICATION ID: {{ $certificate->certificate_code }}<br>
        {{ $template->footer_org_line ?: 'Berkeley School of Business, Arts & Sciences Ltd. | UKPRN: 10101119' }}<br>
        Email: {{ $template->footer_email ?: 'Registrar@eduberkeley.com' }}
        &nbsp;|&nbsp;
        Web: {{ $template->footer_website ?: 'www.eduberkeley.com' }}<br>
        Scan QR code or visit {{ url($eventCertificate ? '/events/ecert-verify' : '/ecert-verify') }} to authenticate e-Certificate
      </div>
      @if(!empty($qrSrc))
        <div class="qr-caption">Scan to visit<br>Verification page</div>
        <div class="qr"><img src="{{ $qrSrc }}" alt="Verify QR"></div>
      @endif
    </div>
  </div>
</body>
</html>
