@php
    $grid = $columns == 1 ? 'grid-cols-1 xl:grid-cols-1' : 
    ($columns == 2 ? 'grid-cols-1 md:grid-cols-2' : 
    ($columns == 3 ? 'grid-cols-1 md:grid-cols-2 xl:grid-cols-3' : 
    ($columns == 4 ? 'grid-cols-1 md:grid-cols-2 xl:grid-cols-4' : 
    ($columns == 5 ? 'grid-cols-1 md:grid-cols-2 xl:grid-cols-5' : ''))));
@endphp
<section id="section-{{ $id }}" class="page-section overlay-cards-section card-hidden px-4 md:px-6 min-[1200px]:px-8 w-full show" style="background: {{ section_bg_color($background) }}">
    <div class="grid place-content-center gap-8 {{ $grid }}">
        @foreach ($cards as $card)
            @php
                $hasImage = ! empty($card['image']);
                $cardBg = card_bg_color($card['background'] ?? null, $hasImage, '#ffffff');
            @endphp
            <div class="relative overflow-hidden group h-[320px] sm:h-[400px] md:h-[500px]" data-cms-card style="background-color: {{ $cardBg }};">
            @if ($hasImage)
                <img src="{{ $card['image'] }}"
                    alt="{{ image_alt($card['image_alt'] ?? null, $card['title'] ?? 'Card image') }}"
                    class="h-full transition-all delay-300 duration-400 ease-in w-full absolute group-hover:scale-105 object-cover"
                    onerror="window.cmsCardImageError&&window.cmsCardImageError(this)">
            @endif
            @if ($hasImage)
                <div class="card-image-gradient absolute bottom-0 w-full z-30 pointer-events-none" style="height: 100%; background: linear-gradient(to bottom, transparent 0%, rgba(0, 0, 0, 0.25) 45%, rgba(0, 0, 0, 0.85) 100%);"></div>
            @endif
                
                <div class="card-image-overlay absolute px-4 py-8 z-50 gap-4 flex flex-col justify-end h-full w-full bottom-0" @if($hasImage) style="background: linear-gradient(to top, rgba(0, 0, 0, 0.55) 0%, rgba(0, 0, 0, 0.2) 55%, transparent 100%);" @endif>
                    <span class="text-[20px] sm:text-[24px] md:text-[32px] font-canela {{ $hasImage ? 'text-white' : 'text-dark' }}" style="color: {{ $color }}">{{ $card['title'] }}</span>
                    <div class="hidden font-semibold group-hover:block text-[18px] cms-html {{ $hasImage ? 'text-white' : 'text-dark' }}" style="color: {{ $color }}">{!! render_cms_html($card['description'] ?? '') !!}</div>
                    @if(cms_card_has_url($card))
                    <a href="{{ $card['url'] }}" class="flex items-center gap-2" target="{{ $card['url_target'] == '0' ? '_blank' : '' }}">
                        <div class="flex group-hover:bg-secondary justify-center items-center rounded-full bg-primary min-h-10 min-w-10 max-h-10 max-w-10">
                            <img src="{{ asset('frontend/images/svgs/arrow-right.svg') }}" class="w-[28px] h-4" alt="">
                        </div>
                        <h2 class="font-bold text-[18px] {{ $hasImage ? 'text-white' : 'text-dark' }}" style="color: {{ $color }}">{{ $card['buttonText'] }}</h2>
                    </a>
                    @endif
                </div>
                
            </div>
        @endforeach
    </div>
</section>