@php
    $featureHtml = trim((string) ($features ?? ''));
    $featureHtml = preg_replace('/(<li[^>]*>)\s*[-*•]\s+/i', '$1', $featureHtml) ?? $featureHtml;
    $hasHtml = $featureHtml !== '' && $featureHtml !== strip_tags($featureHtml);
    $featureLines = [];
    if (! $hasHtml && $featureHtml !== '') {
        foreach (preg_split('/\r\n|\r|\n/', $featureHtml) ?: [] as $line) {
            $line = trim((string) $line);
            $line = preg_replace('/^[-*•]\s+/', '', $line) ?? $line;
            if ($line !== '') {
                $featureLines[] = $line;
            }
        }
    }
@endphp
@if($featureHtml !== '')
    <style>
        .event-package-features { margin: 6px 0 0; color: #4b5563; font-size: 14px; }
        .event-package-features ul,
        .event-package-features ol { margin: 0; padding-left: 20px; }
        .event-package-features ul { list-style: disc outside; }
        .event-package-features ol { list-style: decimal outside; }
        .event-package-features li { display: list-item; margin: 0; line-height: 1.3; }
    </style>
    <div class="event-package-features">
        @if($hasHtml)
            {!! function_exists('render_cms_html') ? render_cms_html($featureHtml) : $featureHtml !!}
        @elseif(count($featureLines) > 1)
            <ul>
                @foreach($featureLines as $featureLine)
                    <li>{{ $featureLine }}</li>
                @endforeach
            </ul>
        @else
            <p style="margin:0;">{{ $featureLines[0] ?? $featureHtml }}</p>
        @endif
    </div>
@endif
