@php
    $faqs = collect($faqs ?? [])->filter(function ($faq) {
        $question = trim(strip_tags((string) ($faq['question'] ?? '')));
        $answer = trim(strip_tags((string) ($faq['answer'] ?? '')));

        return $question !== '' || $answer !== '';
    })->values();
    $heading = trim((string) ($title ?? ''));
@endphp
@if($faqs->isNotEmpty())
<section class="flex flex-col min-h-[53px] px-6 bg-[#f5f5f5] py-[44px] items-center min-[1200px]:px-[72px]">
    <div class="w-[100%] md:w-[75%]">
        @if($heading !== '')
            <h2 class="text-2xl font-bold text-[#000435] mb-4">{{ $heading }}</h2>
        @endif
        @foreach($faqs as $faq)
            <div class="mx-auto grid mt-2 max-w-4xl divide-y divide-neutral-200 space-y-2">
                <div class="p-4 bg-white">
                    <details class="group">
                        <summary class="flex cursor-pointer list-none items-center justify-between font-medium">
                            <span>{!! $faq['question'] ?? '' !!}</span>
                            <span class="transition group-open:rotate-180">
                                <svg fill="none" height="24" shape-rendering="geometricPrecision" stroke="currentColor"
                                    stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                    viewBox="0 0 24 24" width="24">
                                    <path d="M6 9l6 6 6-6"></path>
                                </svg>
                            </span>
                        </summary>
                        <div class="group-open:animate-fadeIn mt-3 text-neutral-600">
                            {!! render_cms_html($faq['answer'] ?? '') !!}
                        </div>
                    </details>
                </div>
            </div>
        @endforeach
    </div>
</section>
@endif
