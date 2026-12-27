@php
    $gallerySections = collect();
    if (method_exists($row, 'publicGallerySections')) {
        try {
            $gallerySections = $row->publicGallerySections;
        } catch (\Throwable $e) {
            $gallerySections = collect();
        }
    }
    $unsectioned = ($row->publicGalleryItems ?? collect())->filter(fn ($item) => empty($item->section_id));
@endphp
<style>
    .event-gallery-grid { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:18px; }
    .event-gallery-strip { display:flex; gap:10px; overflow-x:auto; padding-bottom:6px; }
    .event-gallery-strip a, .event-gallery-strip img { height:140px; width:auto; max-width:220px; object-fit:cover; display:block; }
    .event-gallery-featured-main { margin-bottom:18px; }
    .event-gallery-featured-main img { width:100%; max-height:420px; object-fit:cover; display:block; }
    .event-gallery-card { background:#fff; }
    .event-gallery-thumb { position:relative; background:#111; aspect-ratio:16/9; overflow:hidden; }
    .event-gallery-thumb img, .event-gallery-thumb video { width:100%; height:100%; object-fit:cover; display:block; }
    .event-gallery-play { position:absolute; inset:0; display:flex; align-items:center; justify-content:center; }
    .event-gallery-play span { width:58px; height:40px; border-radius:10px; background:#ff0000; color:#fff; display:flex; align-items:center; justify-content:center; font-size:18px; }
    .event-gallery-quote { font-style:italic; color:#333; margin:10px 0 6px; }
    .event-gallery-name { font-weight:700; color:#000435; }
    .event-gallery-role { color:#555; font-size:14px; }
    .event-gallery-section-heading { font-size:1.5rem; font-weight:700; color:#000435; margin:0 0 1rem; }
    @media (max-width: 991px) { .event-gallery-grid { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 575px) { .event-gallery-grid { grid-template-columns:1fr; } }
</style>
<section class="mb-12" id="gallery">
    <h2 class="{{ $sectionHeading }} mb-6">{{ $sectionNumbers['gallery'] ?? '' }}. Gallery</h2>
    @if($gallerySections->isEmpty() && $unsectioned->isEmpty())
        <p class="text-gray-500">Gallery will be added after the event.</p>
    @else
        @foreach($gallerySections as $section)
            @php $items = $section->publicItems; @endphp
            @continue($items->isEmpty())
            <div class="{{ $loop->first ? '' : 'mt-10' }} mb-8">
                <h3 class="event-gallery-section-heading">{{ $section->heading }}</h3>
                @if($section->isPhotos())
                    @if($section->styleKey() === 'strip')
                        <div class="event-gallery-strip">
                            @foreach($items as $item)
                                <a href="{{ $item->mediaUrl() }}" target="_blank" rel="noopener">
                                    <img src="{{ $item->thumbUrl() ?: $item->mediaUrl() }}" alt="{{ $item->title }}" loading="lazy">
                                </a>
                            @endforeach
                        </div>
                    @elseif($section->styleKey() === 'featured')
                        @php $first = $items->first(); $rest = $items->slice(1); @endphp
                        @if($first)
                            <a href="{{ $first->mediaUrl() }}" target="_blank" rel="noopener" class="event-gallery-featured-main block">
                                <img src="{{ $first->thumbUrl() ?: $first->mediaUrl() }}" alt="{{ $first->title }}" loading="lazy">
                            </a>
                        @endif
                        @if($rest->isNotEmpty())
                            <div class="event-gallery-grid">
                                @foreach($rest as $item)
                                    <a href="{{ $item->mediaUrl() }}" target="_blank" rel="noopener">
                                        <img src="{{ $item->thumbUrl() ?: $item->mediaUrl() }}" alt="{{ $item->title }}" class="w-full h-40 object-cover" loading="lazy">
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    @else
                        <div class="event-gallery-grid">
                            @foreach($items as $item)
                                <a href="{{ $item->mediaUrl() }}" target="_blank" rel="noopener">
                                    <img src="{{ $item->thumbUrl() ?: $item->mediaUrl() }}" alt="{{ $item->title }}" class="w-full h-40 object-cover" loading="lazy">
                                </a>
                            @endforeach
                        </div>
                    @endif
                @else
                    <div class="event-gallery-grid">
                        @foreach($items as $item)
                            @php
                                $thumb = $item->thumbUrl();
                                $mediaUrl = $item->mediaUrl();
                                $embed = $item->youtubeEmbedUrl();
                                $personName = $item->personName();
                                $personTitle = $item->personTitle();
                                $html = trim((string) ($item->description ?: $item->caption ?: ''));
                            @endphp
                            <article class="event-gallery-card" @if($embed) data-gallery-card @endif>
                                <div class="event-gallery-thumb">
                                    @if($item->media_type === 'video' && $embed)
                                        <button type="button" class="absolute inset-0 w-full h-full border-0 p-0 cursor-pointer bg-transparent" data-gallery-yt data-embed="{{ $embed }}" aria-label="Play {{ $item->title ?: 'video' }}" style="position:absolute;inset:0;width:100%;height:100%;border:0;padding:0;background:transparent;cursor:pointer;">
                                            @if($thumb)
                                                <img src="{{ $thumb }}" alt="{{ $item->title }}" loading="lazy">
                                            @endif
                                            <span class="event-gallery-play"><span>▶</span></span>
                                        </button>
                                        <div class="hidden w-full h-full" data-gallery-frame style="display:none;width:100%;height:100%;"></div>
                                    @elseif($item->media_type === 'video' && $item->isDirectVideoFile())
                                        <video src="{{ $mediaUrl }}" controls preload="metadata" @if($thumb) poster="{{ $thumb }}" @endif></video>
                                    @elseif($item->media_type === 'video')
                                        <a href="{{ $mediaUrl }}" target="_blank" rel="noopener" class="block w-full h-full no-underline relative" style="display:block;width:100%;height:100%;position:relative;">
                                            @if($thumb)
                                                <img src="{{ $thumb }}" alt="{{ $item->title }}" loading="lazy">
                                            @else
                                                <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:#fff;">Watch video</div>
                                            @endif
                                            <span class="event-gallery-play"><span>▶</span></span>
                                        </a>
                                    @else
                                        <a href="{{ $mediaUrl }}" target="_blank" rel="noopener">
                                            <img src="{{ $thumb ?: $mediaUrl }}" alt="{{ $item->title }}" loading="lazy">
                                        </a>
                                    @endif
                                </div>
                                @if($item->title)
                                    <div class="event-gallery-quote">“{{ $item->title }}”</div>
                                @endif
                                @if($html !== '')
                                    <div class="prose max-w-none text-sm mb-2">{!! $html !!}</div>
                                @endif
                                @if($personName !== '')
                                    <div class="event-gallery-name">{{ $personName }}</div>
                                @endif
                                @if($personTitle !== '')
                                    <div class="event-gallery-role">{{ $personTitle }}</div>
                                @endif
                            </article>
                        @endforeach
                    </div>
                @endif
            </div>
        @endforeach

        @if($unsectioned->isNotEmpty())
            <div class="{{ $gallerySections->isNotEmpty() ? 'mt-10' : '' }} mb-8">
                @if($gallerySections->isNotEmpty())
                    <h3 class="event-gallery-section-heading">Gallery</h3>
                @endif
                <div class="event-gallery-grid">
                    @foreach($unsectioned as $item)
                        <article class="event-gallery-card">
                            <div class="event-gallery-thumb">
                                @if($item->media_type === 'video')
                                    <a href="{{ $item->mediaUrl() }}" target="_blank" rel="noopener" class="block w-full h-full no-underline relative" style="display:block;width:100%;height:100%;position:relative;">
                                        @if($item->thumbUrl())
                                            <img src="{{ $item->thumbUrl() }}" alt="{{ $item->title }}" loading="lazy">
                                        @else
                                            <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:#fff;">{{ $item->title ?: 'Watch video' }}</div>
                                        @endif
                                        <span class="event-gallery-play"><span>▶</span></span>
                                    </a>
                                @else
                                    <a href="{{ $item->mediaUrl() }}" target="_blank" rel="noopener">
                                        <img src="{{ $item->thumbUrl() ?: $item->mediaUrl() }}" alt="{{ $item->title }}" loading="lazy">
                                    </a>
                                @endif
                            </div>
                            @if($item->title || $item->caption)
                                <div class="p-3 text-sm text-gray-600">
                                    @if($item->title)<div class="font-semibold text-[#000435]">{{ $item->title }}</div>@endif
                                    {{ $item->caption }}
                                </div>
                            @endif
                        </article>
                    @endforeach
                </div>
            </div>
        @endif
    @endif
</section>
<script>
    (function () {
        document.querySelectorAll('[data-gallery-yt]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var card = btn.closest('[data-gallery-card]');
                if (!card) return;
                var wrap = card.querySelector('[data-gallery-frame]');
                var embed = btn.getAttribute('data-embed');
                if (!wrap || !embed) return;
                btn.style.display = 'none';
                wrap.style.display = 'block';
                wrap.innerHTML = '<iframe src="' + embed + '" title="Gallery video" style="border:0;display:block;width:100%;height:100%;" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe>';
            });
        });
    })();
</script>
