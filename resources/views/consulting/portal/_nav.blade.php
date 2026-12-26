<nav class="mb-8 border border-gray-200 bg-white px-4 py-3 flex flex-wrap gap-4 text-sm">
    <a href="{{ route('consulting.dashboard') }}" class="no-underline {{ request()->routeIs('consulting.dashboard') ? 'font-semibold text-[#000435]' : 'text-[#1c5fb8]' }}">Dashboard</a>
    <a href="{{ route('consulting.payments') }}" class="no-underline {{ request()->routeIs('consulting.payments') ? 'font-semibold text-[#000435]' : 'text-[#1c5fb8]' }}">Payments</a>
    <a href="{{ route('consulting.history') }}" class="no-underline {{ request()->routeIs('consulting.history') ? 'font-semibold text-[#000435]' : 'text-[#1c5fb8]' }}">History</a>
    <a href="{{ url('/consulting') }}" class="no-underline text-[#1c5fb8]">Consulting home</a>
    <form method="POST" action="{{ route('logout') }}" class="m-0">
        @csrf
        <button type="submit" class="bg-transparent border-0 p-0 text-[#1c5fb8] cursor-pointer underline">Log out</button>
    </form>
    <span style="display:inline-flex;flex-wrap:wrap;align-items:center;gap:8px 14px;margin-left:8px;padding-left:14px;border-left:1px solid #d1d5db;">
        @include('layouts.partials.portal-dashboard-links', ['portalShow' => ['school', 'events', 'journal'], 'portalNewTab' => true, 'portalSwitchLabel' => true, 'portalSwitchHeading' => 'Switch to', 'portalSwitchLabelStyle' => 'font-size:12px;color:#c9a227;white-space:nowrap;', 'portalLinkInline' => 'color:#1c5fb8;text-decoration:none;'])
    </span>
</nav>
