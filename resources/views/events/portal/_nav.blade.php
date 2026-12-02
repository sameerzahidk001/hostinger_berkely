@php
    $eventRoles = auth()->user()?->roles()->pluck('name')->map(fn ($n) => normalize_role_key($n))->filter(fn ($n) => is_event_role_name($n))->values() ?? collect();
@endphp
<nav class="mb-8 border border-gray-200 bg-white px-4 py-3 flex flex-wrap gap-3 text-sm">
    <a href="{{ route('events.dashboard') }}" class="no-underline {{ request()->routeIs('events.dashboard') ? 'font-semibold text-[#000435]' : 'text-[#1c5fb8]' }}">Dashboard</a>
    <a href="{{ route('events.profile.edit') }}" class="no-underline {{ request()->routeIs('events.profile.*') ? 'font-semibold text-[#000435]' : 'text-[#1c5fb8]' }}">My profile</a>
    <a href="{{ route('events.speakers.show', auth()->id()) }}" class="no-underline text-[#1c5fb8]" target="_blank">Public profile</a>
    <a href="{{ route('events.index') }}" class="no-underline text-[#1c5fb8]">Browse events</a>
    <a href="{{ route('events.index') }}" class="no-underline text-[#1c5fb8]">Events home</a>
    <span class="text-gray-400">|</span>
    <span class="text-gray-600">{{ $eventRoles->map(fn ($r) => \App\Services\EventRoleService::label($r))->implode(', ') }}</span>
</nav>
