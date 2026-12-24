@extends('layouts.app')
@section('title', ($speaker->name ?? 'Profile') . ' — Events')

@section('content')
@if(!empty($profilePending))
<div class="container mx-auto px-4 pt-[90px] pb-2 max-w-3xl">
    <div class="p-3 bg-amber-50 border border-amber-200 text-amber-900 text-sm">
        This profile is not public yet (pending staff approval). Only you and admin/content writers can see this preview.
    </div>
</div>
@endif
<style>
    .event-speaker-profile { width: 100%; min-height: 100vh; color: #fff; display: flex; flex-direction: column; align-items: center; overflow-x: hidden; margin-bottom: 40px; padding-top: 28px; }
    .event-speaker-hero {
        width: 100%;
        background: linear-gradient(135deg, #000435 0%, #001a4d 42%, #000000 100%);
        color: #fff; padding: 80px 40px; display: flex; align-items: center; justify-content: center; flex-wrap: wrap;
        box-shadow: 0 10px 40px rgba(0,0,0,.2); margin-top: 12px;
    }
    .event-hero-container { display: flex; align-items: center; justify-content: center; gap: 50px; flex-wrap: wrap; max-width: 1200px; width: 100%; }
    .event-profile-img { width: 200px; height: 200px; border-radius: 50%; overflow: hidden; border: 5px solid #fff; margin: 0 auto; display: flex; justify-content: center; align-items: center; box-shadow: 0 8px 20px rgba(0,0,0,.25); flex-shrink: 0; }
    .event-profile-img img { width: 100%; height: 100%; object-fit: cover; }
    .event-hero-info { flex: 1; min-width: 300px; }
    .event-hero-kicker { font-size: 18px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: #fff; margin: 0 0 8px; opacity: .95; }
    .event-hero-info h3 { font-size: 42px; font-weight: 700; margin-bottom: 14px; color: #fff; display: flex; align-items: center; gap: 5px; }
    .event-hero-meta { font-size: 16px; margin: 6px 0; opacity: .95; line-height: 1.5; }
    .event-hero-professional { font-size: 16px; line-height: 1.55; opacity: .96; margin-top: 8px; max-width: 720px; }
    .event-hero-professional p { margin: 0 0 8px; color: #fff; }
    .event-linkedin svg { width: 32px; height: 32px; fill: #0A66C2; }
    .event-speaker-about {
        background: #fff; color: #222; width: 100%; max-width: 1200px; margin-top: -40px; border-radius: 20px;
        box-shadow: 0 6px 30px rgba(0,0,0,.1); padding: 50px 60px; position: relative; z-index: 10;
    }
    .event-profile-section { background: #f9f9f9; border-radius: 12px; padding: 20px 24px; border-left: 6px solid #e6a60b; margin-bottom: 20px; }
    .event-profile-section:last-child { margin-bottom: 0; }
    .event-profile-section h3 { color: #bc1701; font-size: 14px; font-weight: 700; margin: 0 0 10px; text-transform: uppercase; letter-spacing: .5px; }
    .event-profile-section .section-body { font-size: 16px; color: #00435a; font-weight: 500; line-height: 1.7; }
    .event-profile-section .section-body p { margin: 0 0 .75em; color: #222; font-weight: 400; }
    .event-profile-section ul { margin: 0; padding-left: 1.4em; color: #00435a; list-style: disc !important; }
    .event-profile-section ul.two-col-list { display: grid; grid-template-columns: 1fr 1fr; gap: 4px 28px; }
    .event-profile-location { display: flex; align-items: center; justify-content: center; gap: 6px; margin-top: 10px; font-size: 15px; }
    .event-profile-location-icon { width: 20px; height: 20px; fill: #fff; }
    .event-profile-block { display: flex; flex-direction: column; align-items: center; }
    .event-appearances { width: 100%; max-width: 1200px; margin-top: 40px; color: #222; padding: 0 16px 40px; }
    .event-appearances h2 { color: #00435a; font-size: 24px; font-weight: 700; margin-bottom: 16px; }
    .event-appearance-card { background: #fff; border: 1px solid #eee; border-radius: 12px; padding: 16px 18px; margin-bottom: 12px; }
    @media (max-width: 768px) {
        .event-hero-container { flex-direction: column; text-align: center; }
        .event-speaker-about { padding: 30px 20px; }
        .event-profile-section ul.two-col-list { grid-template-columns: 1fr; }
        .event-hero-info h3 { font-size: 32px; justify-content: center; }
    }
</style>

@php
    \App\Models\User::ensureInstructorExtraColumns();
    $educationList = method_exists($speaker, 'educationList') ? $speaker->educationList() : [];
    $proQualList = method_exists($speaker, 'professionalQualificationsList') ? $speaker->professionalQualificationsList() : [];
    $expertiseList = method_exists($speaker, 'expertiseList') ? $speaker->expertiseList() : [];
    $eventProfile = method_exists($speaker, 'eventProfile') ? $speaker->eventProfile() : [];
    $jobTitle = (string) ($eventProfile['job_title'] ?? '');
    $organisation = (string) ($eventProfile['organisation'] ?? '');
    $websiteUrl = (string) ($eventProfile['website_url'] ?? '');
    $plainProfileText = static function (?string $html): string {
        $plain = trim(html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $plain = preg_replace('/[\s\x{00A0}•·\.\-\*_]+/u', '', $plain) ?? $plain;

        return $plain;
    };
    $hasBio = $plainProfileText($speaker->short_description ?? null) !== '';
    $hasAbout = $plainProfileText($speaker->long_description ?? null) !== '';
    $hasExperience = $plainProfileText($speaker->experience ?? null) !== ''
        || $plainProfileText($speaker->executive_experience ?? null) !== '';
    $photo = class_exists(\App\Models\EventSpeaker::class)
        ? \App\Models\EventSpeaker::resolvePhotoUrl($speaker->image ?? null)
        : displayable_media_url($speaker->image);
    if (! $photo && class_exists(\App\Models\EventSpeaker::class)) {
        $linkedSpeaker = \App\Models\EventSpeaker::query()->where('user_id', $speaker->id)->orderByDesc('id')->first();
        $photo = $linkedSpeaker ? $linkedSpeaker->photoUrl() : null;
    }
    $photo = $photo ?: asset('/images/profiles/user.png');
    $profileName = function_exists('display_person_name') ? display_person_name((string) $speaker->name) : (string) $speaker->name;
    $countryName = method_exists($speaker, 'displayCountryName') ? $speaker->displayCountryName() : (optional($speaker->countryarray)->name ?? '');
    if ($countryName === '—') { $countryName = ''; }
@endphp

<section class="event-speaker-profile">
    <div class="event-speaker-hero">
        <div class="event-hero-container">
            <div class="event-profile-block">
                <div class="event-profile-img">
                    <img src="{{ $photo }}" alt="{{ $speaker->name }}">
                </div>
                @if(!empty($speaker->city) || $countryName !== '')
                    <p class="event-profile-location">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 640" class="event-profile-location-icon"><path d="M128 252.6C128 148.4 214 64 320 64C426 64 512 148.4 512 252.6C512 371.9 391.8 514.9 341.6 569.4C329.8 582.2 310.1 582.2 298.3 569.4C248.1 514.9 127.9 371.9 127.9 252.6zM320 320C355.3 320 384 291.3 384 256C384 220.7 355.3 192 320 192C284.7 192 256 220.7 256 256C256 291.3 284.7 320 320 320z"/></svg>
                        <span>{{ $speaker->city ?? '' }}{{ !empty($speaker->city) && $countryName !== '' ? ', ' : '' }}{{ $countryName }}</span>
                    </p>
                @endif
            </div>
            <div class="event-hero-info">
                <p class="event-hero-kicker">
                    @if(!empty($roleLabels))
                        {{ implode(' · ', $roleLabels) }}
                    @else
                        Events profile
                    @endif
                </p>
                <h3>
                    {{ $profileName }}
                    @if($speaker->linkedin)
                        <a href="{{ $speaker->linkedin }}" target="_blank" rel="noopener" class="event-linkedin" title="LinkedIn">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 640"><path d="M512 96L127.9 96C110.3 96 96 110.5 96 128.3L96 511.7C96 529.5 110.3 544 127.9 544L512 544C529.6 544 544 529.5 544 511.7L544 128.3C544 110.5 529.6 96 512 96zM231.4 480L165 480L165 266.2L231.5 266.2L231.5 480L231.4 480zM198.2 160C219.5 160 236.7 177.2 236.7 198.5C236.7 219.8 219.5 237 198.2 237C176.9 237 159.7 219.8 159.7 198.5C159.7 177.2 176.9 160 198.2 160zM480.3 480L413.9 480L413.9 376C413.9 351.2 413.4 319.3 379.4 319.3C344.8 319.3 339.5 346.3 339.5 374.2L339.5 480L273.1 480L273.1 266.2L336.8 266.2L336.8 295.4L337.7 295.4C346.6 278.6 368.3 260.9 400.6 260.9C467.8 260.9 480.3 305.2 480.3 362.8L480.3 480z"/></svg>
                        </a>
                    @endif
                </h3>
                @if($jobTitle !== '' || $organisation !== '')
                    <p class="event-hero-meta">
                        @if($jobTitle !== '')<strong>{{ $jobTitle }}</strong>@endif
                        @if($jobTitle !== '' && $organisation !== '') · @endif
                        @if($organisation !== ''){{ $organisation }}@endif
                    </p>
                @endif
                @if($websiteUrl !== '')
                    <p class="event-hero-meta"><a href="{{ $websiteUrl }}" class="text-white underline" target="_blank" rel="noopener">{{ $websiteUrl }}</a></p>
                @endif
                @if($hasBio)
                    <div class="event-hero-professional">{!! $speaker->short_description !!}</div>
                @endif
            </div>
        </div>
    </div>

    <div class="event-speaker-about">
        @if($hasAbout)
            <div class="event-profile-section">
                <h3>About</h3>
                <div class="section-body">{!! $speaker->long_description !!}</div>
            </div>
        @endif

        @if($educationList !== [])
            <div class="event-profile-section">
                <h3>Academic Qualifications</h3>
                <div class="section-body"><ul>@foreach($educationList as $item)<li>{{ $item }}</li>@endforeach</ul></div>
            </div>
        @endif

        @if($proQualList !== [])
            <div class="event-profile-section">
                <h3>Professional Qualifications &amp; Certifications</h3>
                <div class="section-body"><ul>@foreach($proQualList as $item)<li>{{ $item }}</li>@endforeach</ul></div>
            </div>
        @endif

        @if($plainProfileText($speaker->experience ?? null) !== '')
            <div class="event-profile-section">
                <h3>Experience</h3>
                <div class="section-body">{!! $speaker->experience !!}</div>
            </div>
        @endif

        @if($plainProfileText($speaker->executive_experience ?? null) !== '')
            <div class="event-profile-section">
                <h3>Industry highlights</h3>
                <div class="section-body">{!! $speaker->executive_experience !!}</div>
            </div>
        @endif

        @if($expertiseList !== [])
            <div class="event-profile-section">
                <h3>Specialisations</h3>
                <div class="section-body"><ul class="two-col-list">@foreach($expertiseList as $item)<li>{{ $item }}</li>@endforeach</ul></div>
            </div>
        @endif

        @if(!$hasAbout && !$hasExperience && $educationList === [] && $proQualList === [] && $expertiseList === [] && !$hasBio)
            <p class="text-gray-500 mb-0">Profile details coming soon.</p>
        @endif
    </div>

    @if(($speakingAt ?? collect())->isNotEmpty())
        <div class="event-appearances">
            <h2>Speaking at</h2>
            @foreach($speakingAt as $slot)
                <div class="event-appearance-card">
                    <div class="font-semibold text-[#000435]">{{ optional($slot->event)->title ?: 'Event' }}</div>
                    @if(optional($slot->event)->starts_at)
                        <div class="text-sm text-[#1c5fb8]">{{ optional($slot->event)->dateRangeLabel() }}</div>
                    @endif
                    @if($slot->job_title || $slot->organisation)
                        <div class="text-sm text-gray-600">{{ collect([$slot->job_title, $slot->organisation])->filter()->implode(' · ') }}</div>
                    @endif
                    @if(optional($slot->event)->slug)
                        <a href="{{ route('events.show', $slot->event->slug) }}" class="text-sm text-[#1c5fb8] underline">View event</a>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</section>
@endsection
