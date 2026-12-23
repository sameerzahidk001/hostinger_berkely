@php
    $reviewUser = $review->user;
    $reviewName = optional($reviewUser)->name ?: 'Member';
    $reviewPhoto = $reviewUser ? (string) (\App\Models\EventSpeaker::resolvePhotoUrl($reviewUser->image) ?: '') : '';
    $reviewWebsite = $reviewUser ? trim((string) $reviewUser->eventProfile('website_url', '')) : '';
    $reviewLinkedin = trim((string) optional($reviewUser)->linkedin);
    $reviewInstagram = $reviewUser ? trim((string) $reviewUser->eventProfile('instagram_url', '')) : '';
    if ($reviewLinkedin === '' && $reviewWebsite !== '' && str_contains(strtolower($reviewWebsite), 'linkedin.com')) {
        $reviewLinkedin = $reviewWebsite;
    }
    if ($reviewInstagram === '' && $reviewWebsite !== '' && str_contains(strtolower($reviewWebsite), 'instagram.com')) {
        $reviewInstagram = $reviewWebsite;
    }
    $reviewInitial = mb_strtoupper(mb_substr($reviewName, 0, 1));
    $starCount = max(0, min(5, (int) $review->stars));
@endphp
<style>
    .event-review-card {
        display: flex;
        gap: 14px;
        border: 1px solid #e5e7eb;
        background: #fff;
        padding: 16px;
        margin-bottom: 12px;
    }
    .event-review-photo {
        width: 64px;
        height: 64px;
        flex: 0 0 64px;
        border-radius: 50%;
        overflow: hidden;
        background: #000435;
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
    }
    .event-review-photo img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    .event-review-stars { color: #f8961f; letter-spacing: 1px; margin: 0 0 6px; }
    .event-review-links { display: flex; gap: 8px; margin-top: 8px; }
    .event-review-links a {
        width: 28px;
        height: 28px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 4px;
    }
    .event-review-links a.linkedin { background: #0A66C2; }
    .event-review-links a.instagram { background: #E1306C; }
    .event-review-links svg { width: 16px; height: 16px; }
</style>
<article class="event-review-card">
    <div class="event-review-photo">
        @if($reviewPhoto !== '')
            <img src="{{ $reviewPhoto }}" alt="{{ $reviewName }}">
        @else
            {{ $reviewInitial }}
        @endif
    </div>
    <div style="min-width:0;flex:1;">
        <p class="mb-1 font-semibold text-[#000435]" style="margin:0 0 4px;">{{ $reviewName }}</p>
        <p class="event-review-stars" aria-label="{{ $starCount }} out of 5 stars">
            @for($star = 1; $star <= 5; $star++)
                <span style="color: {{ $star <= $starCount ? '#f8961f' : '#d1d5db' }};">★</span>
            @endfor
        </p>
        @if($review->comment)
            <p class="text-gray-700 mb-0 whitespace-pre-line" style="margin:0;">{{ $review->comment }}</p>
        @endif
        <p style="margin:8px 0 0;color:#6b7280;font-size:13px;">{{ $reviewWhen($review) }}</p>
        @if($reviewLinkedin !== '' || $reviewInstagram !== '')
            <div class="event-review-links">
                @if($reviewLinkedin !== '')
                    <a href="{{ $reviewLinkedin }}" class="linkedin" target="_blank" rel="noopener" title="LinkedIn" aria-label="LinkedIn">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="#fff" d="M20.45 20.45h-3.55v-5.57c0-1.33-.03-3.04-1.85-3.04-1.85 0-2.14 1.45-2.14 2.94v5.67H9.36V9h3.41v1.56h.05c.47-.9 1.63-1.85 3.36-1.85 3.6 0 4.27 2.37 4.27 5.45v6.29zM5.34 7.43a2.06 2.06 0 1 1 0-4.12 2.06 2.06 0 0 1 0 4.12zM7.12 20.45H3.56V9h3.56v11.45zM22.22 0H1.77C.79 0 0 .77 0 1.72v20.56C0 23.23.79 24 1.77 24h20.45c.98 0 1.78-.77 1.78-1.72V1.72C24 .77 23.2 0 22.22 0z"/></svg>
                    </a>
                @endif
                @if($reviewInstagram !== '')
                    <a href="{{ $reviewInstagram }}" class="instagram" target="_blank" rel="noopener" title="Instagram" aria-label="Instagram">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="#fff" d="M7 3h10a4 4 0 0 1 4 4v10a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V7a4 4 0 0 1 4-4zm10 1.8H7A2.2 2.2 0 0 0 4.8 7v10A2.2 2.2 0 0 0 7 19.2h10a2.2 2.2 0 0 0 2.2-2.2V7A2.2 2.2 0 0 0 17 4.8zM12 8.2A3.8 3.8 0 1 1 8.2 12 3.8 3.8 0 0 1 12 8.2zm0 1.6A2.2 2.2 0 1 0 14.2 12 2.2 2.2 0 0 0 12 9.8zm4.55-2.95a.95.95 0 1 1-.95.95.95.95 0 0 1 .95-.95z"/></svg>
                    </a>
                @endif
            </div>
        @endif
    </div>
</article>
