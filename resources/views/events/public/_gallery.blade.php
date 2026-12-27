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
    $photoLightboxAttrs = function ($item, $group, $class = '') {
        $src = $item->mediaUrl();
        $caption = trim((string) ($item->title ?: $item->caption ?: ''));
        $classAttr = trim('js-event-gallery-lightbox ' . $class);

        return 'href="' . e($src) . '" class="' . e($classAttr) . '" data-lightbox-src="' . e($src) . '" data-lightbox-group="' . e($group) . '" data-lightbox-caption="' . e($caption) . '"';
    };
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
    .js-event-gallery-lightbox { cursor:pointer; }
    .event-gallery-lightbox { position:fixed; inset:0; z-index:9999; background:rgba(0,0,0,.88); display:flex; align-items:center; justify-content:center; padding:48px 64px 56px; box-sizing:border-box; }
    .event-gallery-lightbox[hidden] { display:none; }
    .event-gallery-lightbox-figure { margin:0; max-width:min(1100px, 92vw); max-height:86vh; display:flex; flex-direction:column; align-items:center; }
    .event-gallery-lightbox-figure img { max-width:100%; max-height:78vh; width:auto; height:auto; object-fit:contain; display:block; background:#111; }
    .event-gallery-lightbox-caption { color:#fff; font-size:15px; margin-top:12px; text-align:center; max-width:100%; }
    .event-gallery-lightbox-close, .event-gallery-lightbox-prev, .event-gallery-lightbox-next { position:absolute; border:0; background:rgba(255,255,255,.14); color:#fff; cursor:pointer; }
    .event-gallery-lightbox-close { top:16px; right:16px; width:42px; height:42px; border-radius:50%; font-size:28px; line-height:1; }
    .event-gallery-lightbox-prev, .event-gallery-lightbox-next { top:50%; transform:translateY(-50%); width:44px; height:64px; border-radius:8px; font-size:32px; line-height:1; }
    .event-gallery-lightbox-prev { left:12px; }
    .event-gallery-lightbox-next { right:12px; }
    .event-gallery-lightbox-close:hover, .event-gallery-lightbox-prev:hover, .event-gallery-lightbox-next:hover { background:rgba(255,255,255,.28); }
    @media (max-width: 991px) { .event-gallery-grid { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 575px) {
        .event-gallery-grid { grid-template-columns:1fr; }
        .event-gallery-lightbox { padding:56px 12px 48px; }
        .event-gallery-lightbox-prev, .event-gallery-lightbox-next { width:36px; height:52px; font-size:26px; }
    }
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
                                <a {!! $photoLightboxAttrs($item, 'section-'.$section->id) !!}>
                                    <img src="{{ $item->thumbUrl() ?: $item->mediaUrl() }}" alt="{{ $item->title }}" loading="lazy">
                                </a>
                            @endforeach
                        </div>
                    @elseif($section->styleKey() === 'featured')
                        @php $first = $items->first(); $rest = $items->slice(1); @endphp
                        @if($first)
                            <a {!! $photoLightboxAttrs($first, 'section-'.$section->id, 'event-gallery-featured-main block') !!}>
                                <img src="{{ $first->thumbUrl() ?: $first->mediaUrl() }}" alt="{{ $first->title }}" loading="lazy">
                            </a>
                        @endif
                        @if($rest->isNotEmpty())
                            <div class="event-gallery-grid">
                                @foreach($rest as $item)
                                    <a {!! $photoLightboxAttrs($item, 'section-'.$section->id) !!}>
                                        <img src="{{ $item->thumbUrl() ?: $item->mediaUrl() }}" alt="{{ $item->title }}" class="w-full h-40 object-cover" loading="lazy">
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    @else
                        <div class="event-gallery-grid">
                            @foreach($items as $item)
                                <a {!! $photoLightboxAttrs($item, 'section-'.$section->id) !!}>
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
                                        <a {!! $photoLightboxAttrs($item, 'section-'.$section->id) !!}>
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
                                    <a {!! $photoLightboxAttrs($item, 'unsectioned') !!}>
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
<div class="event-gallery-lightbox" id="event-gallery-lightbox" hidden role="dialog" aria-modal="true" aria-label="Gallery picture">
    <button type="button" class="event-gallery-lightbox-close" data-gallery-lightbox-close aria-label="Close picture">&times;</button>
    <button type="button" class="event-gallery-lightbox-prev" data-gallery-lightbox-prev aria-label="Previous picture">&#8249;</button>
    <button type="button" class="event-gallery-lightbox-next" data-gallery-lightbox-next aria-label="Next picture">&#8250;</button>
    <figure class="event-gallery-lightbox-figure">
        <img src="" alt="" data-gallery-lightbox-image>
        <figcaption class="event-gallery-lightbox-caption" data-gallery-lightbox-caption></figcaption>
    </figure>
</div>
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

        var box = document.getElementById('event-gallery-lightbox');
        if (!box) return;
        var image = box.querySelector('[data-gallery-lightbox-image]');
        var caption = box.querySelector('[data-gallery-lightbox-caption]');
        var prevBtn = box.querySelector('[data-gallery-lightbox-prev]');
        var nextBtn = box.querySelector('[data-gallery-lightbox-next]');
        var items = [];
        var index = 0;
        var lastFocus = null;

        function groupItems(group) {
            return Array.prototype.slice.call(document.querySelectorAll('.js-event-gallery-lightbox[data-lightbox-group="' + group + '"]'));
        }

        function show(i) {
            if (!items.length) return;
            index = (i + items.length) % items.length;
            var link = items[index];
            var src = link.getAttribute('data-lightbox-src') || link.getAttribute('href') || '';
            var text = link.getAttribute('data-lightbox-caption') || '';
            image.src = src;
            image.alt = text;
            caption.textContent = text;
            caption.style.display = text ? 'block' : 'none';
            var many = items.length > 1;
            prevBtn.style.display = many ? 'block' : 'none';
            nextBtn.style.display = many ? 'block' : 'none';
        }

        function openFrom(link) {
            items = groupItems(link.getAttribute('data-lightbox-group') || '');
            index = Math.max(0, items.indexOf(link));
            lastFocus = link;
            show(index);
            box.hidden = false;
            document.body.style.overflow = 'hidden';
            box.querySelector('[data-gallery-lightbox-close]').focus();
        }

        function closeBox() {
            if (box.hidden) return;
            box.hidden = true;
            image.removeAttribute('src');
            document.body.style.overflow = '';
            if (lastFocus && typeof lastFocus.focus === 'function') lastFocus.focus();
        }

        document.querySelectorAll('.js-event-gallery-lightbox').forEach(function (link) {
            link.addEventListener('click', function (event) {
                if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) return;
                event.preventDefault();
                openFrom(link);
            });
        });

        box.addEventListener('click', function (event) {
            if (event.target === box) closeBox();
        });
        box.querySelector('[data-gallery-lightbox-close]').addEventListener('click', closeBox);
        prevBtn.addEventListener('click', function () { show(index - 1); });
        nextBtn.addEventListener('click', function () { show(index + 1); });
        document.addEventListener('keydown', function (event) {
            if (box.hidden) return;
            if (event.key === 'Escape') closeBox();
            if (event.key === 'ArrowLeft') show(index - 1);
            if (event.key === 'ArrowRight') show(index + 1);
        });
    })();
</script>
