@php
    $buttonCount = 0;
    if (!empty($solidButtonUrl) && !empty($solidButtonText)) {
        $buttonCount++;
    }
    if (!empty($outlineButtonUrl) && !empty($outlineButtonText)) {
        $buttonCount++;
    }

    $buttonWidth = $buttonCount === 1 ? 'w-full md:w-1/2' : 'w-full';

    $fixedTitle = $title ?? null;
    $fixedSubtitle = $subtitle ?? null;

    $fallbackBannerImage = asset('frontend/images/jpg/60.jpg');
    $useFallbackImage = empty($image) && (request()->is('courses') || stripos((string) $fixedTitle, 'executive') !== false);
    $resolvedImage = !empty($image) ? $image : ($useFallbackImage ? $fallbackBannerImage : '');
    $resolvedBannerBg = banner_bg_color($backgroundColor ?? null);
    $bannerIsArabic = (bool) preg_match('/\p{Arabic}/u', trim(strip_tags((string) ($fixedTitle . ' ' . $fixedSubtitle . ' ' . ($description ?? '')))));
    $hasImage = !empty($resolvedImage);
    $bannerSplit = $split ?? '50-50';
    $isImageHeavy = $bannerSplit === '30-70';
@endphp

{{-- Equal-height flex columns. Default 50/50; homepage can pass split="30-70". --}}
<section
    class="cms-banner-section {{ $isImageHeavy ? 'cms-banner-30-70' : '' }} flex flex-col-reverse md:flex-row md:items-stretch relative min-h-0 md:min-h-[491px] overflow-hidden"
    style="background-color: {{ $resolvedBannerBg }}"
    id="section-{{$id}}"
>
    <div class="cms-banner-copy-col relative z-20 flex text-white min-[1200px]:pl-[72px] md:pr-12 py-[30px] px-6 {{ $hasImage ? ($isImageHeavy ? 'w-full' : 'w-full md:w-1/2') : 'w-full max-w-5xl' }} m-0 flex-col justify-center{{ $bannerIsArabic ? ' arabic-copy' : '' }}">
        @if (isset($breadcrumb) && count($breadcrumb) > 0)
            <nav aria-label="Breadcrumb" class="items-center gap-1 flex flex-wrap text-[11px] md:text-[12px] text-white/70 font-normal leading-tight tracking-wide mb-3 md:mb-4">
                @foreach ($breadcrumb as $index => $crumb)
                    @if ($index !== 0)
                        <span aria-hidden="true" class="text-primary_orange opacity-90 px-0.5">›</span>
                    @endif
                    @if ($index < count($breadcrumb) - 1)
                        <a href="{{ $crumb['url'] }}" class="hover:text-white hover:underline">{{ $crumb['title'] }}</a>
                    @else
                        @php
                            $crumbLabel = trim((string) ($crumb['title'] ?? ''));
                            if (mb_strlen($crumbLabel) > 48) {
                                $crumbLabel = rtrim(mb_substr($crumbLabel, 0, 45)) . '…';
                            }
                        @endphp
                        <span class="text-white/90">{{ $crumbLabel }}</span>
                    @endif
                @endforeach
            </nav>
        @endif

        @php
            $bannerTitleText = trim(strip_tags((string) ($fixedTitle ?? '')));
            $bannerSubtitleText = trim(strip_tags((string) ($fixedSubtitle ?? '')));
            $bannerDescriptionText = trim(strip_tags((string) ($description ?? '')));
        @endphp
        @if ($bannerTitleText !== '' || $bannerSubtitleText !== '')
            <div class="flex flex-col gap-2 mt-1 mb-4 md:mb-8">
                @if ($bannerSubtitleText !== '')
                    <h2 class="text-[20px] leading-8 text-primary_orange">{{ $fixedSubtitle }}</h2>
                @endif
                @if ($bannerTitleText !== '')
                    <h1 class="text-[36px] sm:text-[42px] md:text-[48px] leading-[1.2] font-canela break-words pt-1" style="color: {{ $color ?: '#ffffff' }}">{{ $fixedTitle }}</h1>
                @endif
            </div>
        @endif
        @if ($bannerDescriptionText !== '')
            <div class="cms-html" style="color: {{ $color }}">{!! render_cms_html($description) !!}</div>
        @endif

        @if (!empty($solidButtonUrl) || !empty($outlineButtonUrl))
            <div class="flex gap-4 sm:gap-6 mt-6 md:mt-8">
                @if (!empty($solidButtonUrl) && !empty($solidButtonText))
                    <a href="{{ $solidButtonUrl }}"
                        class="text-center border py-4 px-3 {{ $buttonWidth }} border-primary_orange bg-primary_orange hover:text-dark text-[20px] leading-[20px] font-semibold transition-all delay-300 duration-300"
                        target="{{ $solidUrlTarget == '0' ? '_blank' : '' }}">
                        {{ $solidButtonText }}
                    </a>
                @endif

                @if (!empty($outlineButtonUrl) && !empty($outlineButtonText))
                    <a href="{{ $outlineButtonUrl }}"
                        class="text-center border py-4 px-3 {{ $buttonWidth }} border-primary_orange hover:bg-primary_orange hover:text-dark text-[20px] leading-[20px] font-semibold transition-all delay-300 duration-300"
                        target="{{ $outlineUrlTarget == '0' ? '_blank' : '' }}">
                        {{ $outlineButtonText }}
                    </a>
                @endif
            </div>
        @endif
    </div>

    @if ($hasImage)
        <div class="cms-banner-media-col relative w-full {{ $isImageHeavy ? '' : 'md:w-1/2' }} min-h-[280px] md:min-h-0 self-stretch overflow-hidden pointer-events-none">
            {!! optimized_image_tag($resolvedImage, image_alt($altText ?? null, $fixedTitle ?? 'Banner image'), [
                'width' => 1200,
                'height' => 800,
                'loading' => 'eager',
                'class' => 'absolute inset-0 w-full h-full object-cover object-center',
                'sizes' => $isImageHeavy ? '(max-width: 768px) 100vw, 70vw' : '(max-width: 768px) 100vw, 50vw',
            ]) !!}
        </div>
    @endif
</section>
