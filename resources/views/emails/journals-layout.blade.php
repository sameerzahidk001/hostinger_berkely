<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $subject ?? 'Berkeley Journal' }}</title>
    <style>
        body {
            background-color: #f4f4f4;
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
        }
        .container {
            width: 100%;
            max-width: 600px;
            margin: 40px auto;
            background: #ffffff;
            border-radius: 8px;
            box-shadow: 0px 4px 10px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        .header {
            background: #000435;
            color: #ffffff;
            text-align: center;
            padding: 22px 20px 18px;
            font-size: 22px;
            font-weight: bold;
        }
        .logo {
            max-width: 240px;
            height: auto;
        }
        .content {
            padding: 20px;
            font-size: 16px;
            color: #333;
        }
        .footer {
            text-align: center;
            padding: 15px;
            font-size: 14px;
            color: #777;
            border-top: 1px solid #ddd;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            @php
                $emailLogo = $journalLogoPath ?? null;
                if (! is_string($emailLogo) || ! is_file($emailLogo) || filesize($emailLogo) <= 32) {
                    $emailLogo = null;
                    $branding = function_exists('resolve_site_path_branding')
                        ? resolve_site_path_branding('journal')
                        : null;
                    $candidates = [];
                    foreach ([
                        trim((string) ($branding->footer_logo ?? '')),
                        trim((string) ($branding->logo ?? '')),
                    ] as $logo) {
                        if ($logo === '') {
                            continue;
                        }
                        $candidates[] = str_contains($logo, '/')
                            ? public_path(ltrim($logo, '/'))
                            : public_path('images/' . ltrim($logo, '/'));
                    }
                    $candidates[] = public_path('images/journal/berkeley-journal-logo-wht.png');
                    foreach ($candidates as $logoPath) {
                        if (is_string($logoPath) && is_file($logoPath) && filesize($logoPath) > 32) {
                            $emailLogo = $logoPath;
                            break;
                        }
                    }
                }
            @endphp
            @if($emailLogo && isset($message))
                <img src="{{ $message->embed($emailLogo) }}" alt="Berkeley Journal" class="logo">
                <br>
            @endif
            {{ $subject ?? 'Berkeley Journal' }}
        </div>

        <div class="content">
            {!! $body !!}
        </div>

        <div class="footer">
            Berkeley Journal
        </div>
    </div>
</body>
</html>
