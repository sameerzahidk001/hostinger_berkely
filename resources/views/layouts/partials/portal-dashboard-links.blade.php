@php
    $portalLinkStyle = $portalLinkStyle ?? 'inline';
    $portalShow = $portalShow ?? ['school', 'events', 'journal'];
@endphp
@if($portalLinkStyle === 'sidebar')
    @if(in_array('school', $portalShow, true))
        <li class="{{ request()->routeIs('user.home') ? 'active' : '' }}">
            <a href="{{ route('user.home') }}"><i class="fa fa-graduation-cap"></i> <span class="nav-label">School Dashboard</span></a>
        </li>
    @endif
    @if(in_array('events', $portalShow, true))
        <li class="{{ request()->routeIs('events.dashboard') ? 'active' : '' }}">
            <a href="{{ route('events.dashboard') }}"><i class="fa fa-calendar"></i> <span class="nav-label">Events Dashboard</span></a>
        </li>
    @endif
    @if(in_array('journal', $portalShow, true))
        <li class="{{ request()->routeIs('journal.dashboard') ? 'active' : '' }}">
            <a href="{{ route('journal.dashboard') }}"><i class="fa fa-book"></i> <span class="nav-label">Journal Dashboard</span></a>
        </li>
    @endif
@else
    @if(in_array('school', $portalShow, true))
        <a href="{{ route('user.home') }}" class="{{ $portalLinkClass ?? '' }}" style="{{ $portalLinkInline ?? '' }}">School Dashboard</a>
    @endif
    @if(in_array('events', $portalShow, true))
        <a href="{{ route('events.dashboard') }}" class="{{ $portalLinkClass ?? '' }}" style="{{ $portalLinkInline ?? '' }}">Events Dashboard</a>
    @endif
    @if(in_array('journal', $portalShow, true))
        <a href="{{ route('journal.dashboard') }}" class="{{ $portalLinkClass ?? '' }}" style="{{ $portalLinkInline ?? '' }}">Journal Dashboard</a>
    @endif
@endif
