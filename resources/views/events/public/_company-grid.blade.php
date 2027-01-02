@php
    /** @var \Illuminate\Support\Collection|\App\Models\EventPartner[] $companies */
    $companies = $companies ?? collect();
    $companyBoxStyle = 'border:1px solid #e0c98a;border-radius:16px;padding:18px 16px;background:#fff;box-sizing:border-box;';
@endphp
@if($companies->isNotEmpty())
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6 {{ $gridClass ?? '' }}">
        @foreach($companies as $partner)
            @php
                $href = $partner->websiteHref();
                $bio = $partner->bioText();
                $companyName = trim((string) $partner->company_name);
                $sectionLabel = trim((string) ($partner->section_label ?? ''));
            @endphp
            <div class="event-company-box flex flex-col items-center text-center" style="{{ $companyBoxStyle }}">
                @if($partner->logoUrl())
                    @if($href)
                        <a href="{{ $href }}" target="_blank" rel="noopener noreferrer" class="block mb-3 no-underline">
                            <img src="{{ $partner->logoUrl() }}" alt="{{ $companyName }}" class="max-h-16 max-w-full object-contain mx-auto">
                        </a>
                    @else
                        <img src="{{ $partner->logoUrl() }}" alt="{{ $companyName }}" class="max-h-16 max-w-full object-contain mx-auto mb-3">
                    @endif
                @endif
                @if($sectionLabel !== '')
                    <div class="text-gray-600 text-xs mt-2 mb-0">{{ $sectionLabel }}</div>
                @endif
                @if($companyName !== '')
                    @if($href)
                        <a href="{{ $href }}" target="_blank" rel="noopener noreferrer" class="text-[#000435] font-medium underline text-sm">{{ $companyName }}</a>
                    @else
                        <span class="text-[#000435] font-medium text-sm">{{ $companyName }}</span>
                    @endif
                @endif
                @if($bio !== '')
                    <p class="text-gray-600 text-sm mt-2 mb-0 leading-snug">{{ $bio }}</p>
                @endif
            </div>
        @endforeach
    </div>
@endif
