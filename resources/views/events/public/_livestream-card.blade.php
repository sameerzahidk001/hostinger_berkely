@php
    $thumb = $stream->resolvedThumbnailUrl();
    $embed = method_exists($stream, 'playerEmbedUrl') ? $stream->playerEmbedUrl() : $stream->youtubeEmbedUrl();
    $watchUrl = $stream->watchUrl();
    $streamTitle = $stream->title ?: $stream->platformLabel() . ' livestream';
@endphp
<article class="event-livestream-stage" data-livestream-card>
    <div class="event-livestream-frame">
        @if($embed)
            <button type="button"
                data-yt-play
                data-embed="{{ $embed }}"
                aria-label="Play {{ $streamTitle }}"
                style="position:absolute;inset:0;width:100%;height:100%;border:0;padding:0;cursor:pointer;background:transparent;">
                @if($thumb)
                    <img src="{{ $thumb }}" alt="{{ $streamTitle }}" loading="lazy">
                @else
                    <div style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;color:#fff;font-size:16px;">{{ $stream->platformLabel() }}</div>
                @endif
                <span style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;">
                    <span style="display:inline-flex;align-items:center;justify-content:center;width:72px;height:72px;border-radius:999px;background:#c41e3a;color:#fff;font-size:28px;box-shadow:0 8px 20px rgba(0,0,0,0.28);">▶</span>
                </span>
            </button>
            <div class="hidden" data-yt-frame-wrap style="position:absolute;inset:0;"></div>
        @else
            <a href="{{ $watchUrl }}" target="_blank" rel="noopener noreferrer" style="position:absolute;inset:0;display:block;text-decoration:none;">
                @if($thumb)
                    <img src="{{ $thumb }}" alt="{{ $streamTitle }}" loading="lazy">
                @else
                    <div style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;color:#fff;font-size:16px;">{{ $stream->platformLabel() }} stream</div>
                @endif
                <span style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;">
                    <span style="display:inline-flex;align-items:center;justify-content:center;width:72px;height:72px;border-radius:999px;background:#c41e3a;color:#fff;font-size:28px;">▶</span>
                </span>
            </a>
        @endif
    </div>
    <div class="event-livestream-meta">
        <p class="text-xs uppercase tracking-wide text-crimson font-semibold mb-1">{{ $stream->platformLabel() }}</p>
        <h3 class="text-lg font-semibold text-[#000435] mb-3">{{ $streamTitle }}</h3>
        <a href="{{ $watchUrl }}" target="_blank" rel="noopener noreferrer"
           class="inline-block text-center bg-crimson text-white px-4 py-2 no-underline text-sm font-semibold">Watch</a>
    </div>
</article>
