@extends('layouts.app')
@section('title', trim((string) ($membershipHeading ?? '')) !== '' ? $membershipHeading : 'Memberships')
@section('content')
<style>
    .events-public-memberships {
        width: 100%;
        box-sizing: border-box;
        padding: 88px 1.5rem 4rem;
    }
    .events-public-memberships.has-banner {
        padding-top: 28px;
    }
    @media (min-width: 1200px) {
        .events-public-memberships {
            padding-left: 72px;
            padding-right: 72px;
        }
    }
    .events-public-memberships h1 {
        margin: 0 0 8px;
        color: #000435;
        font-size: 32px;
        font-weight: 700;
    }
    .events-public-memberships .intro {
        margin: 0 0 20px;
        color: #4b5563;
    }
    .events-membership-upgrade-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 16px;
    }
    @media (min-width: 768px) {
        .events-membership-upgrade-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (min-width: 1100px) {
        .events-membership-upgrade-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
    }
    .events-membership-upgrade-card {
        position: relative;
        border: 1px solid #c9a227;
        background: #fff;
        padding: 22px 20px 20px;
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        min-height: 100%;
        border-radius: 18px;
        box-shadow: 0 10px 24px rgba(0, 4, 53, 0.08);
        overflow: hidden;
    }
    .events-membership-upgrade-card h3 {
        margin: 0 56px 10px 0;
        color: #000435;
        font-size: 26px;
        line-height: 1.2;
        font-weight: 700;
    }
    .events-membership-upgrade-badge {
        position: absolute;
        top: 14px;
        right: 14px;
        width: 48px;
        height: 48px;
        object-fit: contain;
        display: block;
    }
    .events-membership-upgrade-card .fee {
        color: #000435;
        font-weight: 700;
        margin-bottom: 10px;
        font-size: 16px;
    }
    .events-membership-upgrade-card .features { flex: 1; margin-bottom: 16px; width: 100%; }
    .events-membership-upgrade-card .features ul,
    .events-membership-upgrade-card .features ol {
        margin: 0;
        padding-left: 20px;
    }
    .events-membership-upgrade-card .features ul { list-style: disc outside; }
    .events-membership-upgrade-card .features ol { list-style: decimal outside; }
    .events-membership-upgrade-card .features li {
        display: list-item;
        margin: 0;
        line-height: 1.2;
    }
    .events-membership-upgrade-card.is-standard {
        border-color: #2f6fbf;
        background: linear-gradient(165deg, #eaf3ff 0%, #8eb6ea 55%, #3d7cc4 100%);
        color: #000435;
    }
    .events-membership-upgrade-card.is-silver {
        border-color: #8e99a6;
        background: linear-gradient(165deg, #f7f8fa 0%, #d5dbe3 58%, #c3cad3 100%);
        color: #24303a;
    }
    .events-membership-upgrade-card.is-silver h3,
    .events-membership-upgrade-card.is-silver .fee { color: #24303a; }
    .events-membership-upgrade-card.is-gold {
        border-color: #c9a227;
        background: linear-gradient(165deg, #fff8e4 0%, #f3d27a 55%, #e0b84a 100%);
        color: #3d2a08;
    }
    .events-membership-upgrade-card.is-gold h3,
    .events-membership-upgrade-card.is-gold .fee { color: #3d2a08; }
    .events-membership-upgrade-card.is-platinum {
        border-color: #d7dee8;
        background: linear-gradient(165deg, #4b5565 0%, #2a3140 52%, #171c26 100%);
        color: #f4f7fb;
        box-shadow: 0 12px 28px rgba(15, 20, 30, 0.28);
    }
    .events-membership-upgrade-card.is-platinum h3,
    .events-membership-upgrade-card.is-platinum .fee,
    .events-membership-upgrade-card.is-platinum .features,
    .events-membership-upgrade-card.is-platinum .features li { color: #f4f7fb; }
    .events-membership-upgrade-card .buy {
        display: inline-block;
        align-self: flex-start;
        background: #000435;
        color: #fff;
        text-decoration: none;
        padding: 8px 14px;
        border-radius: 8px;
        font-weight: 700;
    }
    .events-membership-upgrade-card.is-platinum .buy {
        background: #d4b15a;
        color: #171c26;
    }
</style>
@php
    $pageMembershipHeading = trim((string) ($membershipHeading ?? ''));
    $pageMembershipIntro = (string) ($membershipIntro ?? '');
    $membershipCardsRendered = false;
@endphp
@foreach(collect($cmsSections ?? []) as $section)
    @if(($section->section_type ?? '') === 'event-memberships')
        @php $membershipCardsRendered = true; @endphp
        <div class="events-public-memberships{{ !empty($hasCmsBanner) ? ' has-banner' : '' }}">
            <h1>{{ $pageMembershipHeading !== '' ? $pageMembershipHeading : 'Memberships' }}</h1>
            @if(trim(strip_tags($pageMembershipIntro)) !== '')
                <div class="intro">{!! function_exists('render_cms_html') ? render_cms_html($pageMembershipIntro) : $pageMembershipIntro !!}</div>
            @endif
            <div class="events-membership-upgrade-grid">
                @forelse(($types ?? collect()) as $type)
                    @php
                        $typeToneKey = strtolower(trim(($type->slug ?? '') . ' ' . ($type->name ?? '')));
                        $typeTone = 'default';
                        if (str_contains($typeToneKey, 'platinum')) {
                            $typeTone = 'platinum';
                        } elseif (str_contains($typeToneKey, 'gold')) {
                            $typeTone = 'gold';
                        } elseif (str_contains($typeToneKey, 'silver')) {
                            $typeTone = 'silver';
                        } elseif (str_contains($typeToneKey, 'standard')) {
                            $typeTone = 'standard';
                        }
                        $badgeUrl = method_exists($type, 'badgeUrl') ? $type->badgeUrl() : null;
                    @endphp
                    <div class="events-membership-upgrade-card{{ $typeTone !== 'default' ? ' is-' . $typeTone : '' }}">
                        @if($badgeUrl)
                            <img src="{{ $badgeUrl }}" alt="{{ $type->name }} badge" class="events-membership-upgrade-badge">
                        @endif
                        <h3>{{ $type->name }}</h3>
                        <div class="fee">{{ \App\Services\EventMembershipService::feeLabel($type) }} / year</div>
                        <div class="features">
                            @if($type->features)
                                {!! $type->features !!}
                            @else
                                <p class="mb-0">Benefits will appear here.</p>
                            @endif
                        </div>
                        <a class="buy" href="{{ route('path.register', 'events') }}">Buy</a>
                    </div>
                @empty
                    <p>No membership types are available yet.</p>
                @endforelse
            </div>
        </div>
    @else
        @include('events.public._cms-sections', ['cmsSections' => collect([$section]), 'hasCmsBanner' => $hasCmsBanner ?? false])
    @endif
@endforeach
@if(! $membershipCardsRendered)
<div class="events-public-memberships{{ !empty($hasCmsBanner) ? ' has-banner' : '' }}">
    <h1>{{ $pageMembershipHeading !== '' ? $pageMembershipHeading : 'Memberships' }}</h1>
    @if(trim(strip_tags($pageMembershipIntro)) !== '')
        <div class="intro">{!! function_exists('render_cms_html') ? render_cms_html($pageMembershipIntro) : $pageMembershipIntro !!}</div>
    @endif
    <div class="events-membership-upgrade-grid">
        @forelse(($types ?? collect()) as $type)
            @php
                $typeToneKey = strtolower(trim(($type->slug ?? '') . ' ' . ($type->name ?? '')));
                $typeTone = 'default';
                if (str_contains($typeToneKey, 'platinum')) {
                    $typeTone = 'platinum';
                } elseif (str_contains($typeToneKey, 'gold')) {
                    $typeTone = 'gold';
                } elseif (str_contains($typeToneKey, 'silver')) {
                    $typeTone = 'silver';
                } elseif (str_contains($typeToneKey, 'standard')) {
                    $typeTone = 'standard';
                }
                $badgeUrl = method_exists($type, 'badgeUrl') ? $type->badgeUrl() : null;
            @endphp
            <div class="events-membership-upgrade-card{{ $typeTone !== 'default' ? ' is-' . $typeTone : '' }}">
                @if($badgeUrl)
                    <img src="{{ $badgeUrl }}" alt="{{ $type->name }} badge" class="events-membership-upgrade-badge">
                @endif
                <h3>{{ $type->name }}</h3>
                <div class="fee">{{ \App\Services\EventMembershipService::feeLabel($type) }} / year</div>
                <div class="features">
                    @if($type->features)
                        {!! $type->features !!}
                    @else
                        <p class="mb-0">Benefits will appear here.</p>
                    @endif
                </div>
                <a class="buy" href="{{ route('path.register', 'events') }}">Buy</a>
            </div>
        @empty
            <p>No membership types are available yet.</p>
        @endforelse
    </div>
</div>
@endif
@endsection
