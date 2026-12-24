@extends('layouts.app')
@section('title', ($speaker->name ?? 'Member') . ' — Member profile')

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
        color: #fff; padding: 56px 24px 88px; display: flex; align-items: center; justify-content: center; flex-wrap: wrap;
        box-shadow: 0 10px 40px rgba(0,0,0,.2); margin-top: 12px;
    }
    .event-hero-container { display: flex; align-items: center; justify-content: center; max-width: 560px; width: 100%; }
    .event-hero-container .events-membership-card { width: 100%; }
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
            @include('events.portal._membership-card', ['user' => $speaker])
        </div>
    </div>

    <div class="event-speaker-about">
        @if($jobTitle !== '' || $organisation !== '' || $websiteUrl !== '' || $hasBio)
            <div class="event-profile-section">
                <h3>Professional Career</h3>
                <div class="section-body">
                    @if($jobTitle !== '')
                        <p><strong>Designation:</strong> {{ $jobTitle }}</p>
                    @endif
                    @if($organisation !== '')
                        <p><strong>Company Name:</strong> {{ $organisation }}</p>
                    @endif
                    @if($websiteUrl !== '')
                        <p><a href="{{ $websiteUrl }}" target="_blank" rel="noopener">{{ $websiteUrl }}</a></p>
                    @endif
                    @if($hasBio)
                        <div>{!! $speaker->short_description !!}</div>
                    @endif
                </div>
            </div>
        @endif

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

        @if(!$hasAbout && !$hasExperience && $educationList === [] && $proQualList === [] && $expertiseList === [] && !$hasBio && $jobTitle === '' && $organisation === '')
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
