@php
    $pathRoot = explode('/', trim(request()->path(), '/'))[0] ?? '';
    $accountUrl = route('login');
    if (auth()->check()) {
        if ($pathRoot === 'events' || (function_exists('path_auth_prefix') && path_auth_prefix() === 'events')) {
            $accountUrl = route('events.dashboard');
        } elseif ($pathRoot === 'consulting' || (function_exists('path_auth_prefix') && path_auth_prefix() === 'consulting')) {
            $accountUrl = route('consulting.dashboard');
        } elseif ($pathRoot === 'journal' || (function_exists('path_auth_prefix') && path_auth_prefix() === 'journal')) {
            $accountUrl = route('journal.dashboard');
        } elseif (function_exists('is_event_user') && is_event_user(auth()->user()) && function_exists('path_auth_prefix') && path_auth_prefix() === 'events') {
            $accountUrl = route('events.dashboard');
        } else {
            $accountUrl = route('user.home');
        }
    } elseif (function_exists('path_login_url')) {
        $accountUrl = path_login_url();
    }
    $cartCount = cart_item_count();
    $hideCart = in_array($pathRoot, ['events', 'journal', 'consulting'], true);
    $accountLabel = 'My Account';
    if (auth()->check()) {
        $accountLabel = trim((string) (auth()->user()->name ?? ''));
        if ($accountLabel === '') {
            $accountLabel = 'Account';
        }
    }
@endphp
<a href="{{ $accountUrl }}" class="header-quick-icon{{ auth()->check() ? ' is-signed-in' : '' }}" title="{{ $accountLabel }}" aria-label="{{ $accountLabel }}">
    <span class="header-quick-icon-box">
        <i class="fa fa-user" aria-hidden="true"></i>
    </span>
    <span class="header-quick-icon-label">{{ $accountLabel }}</span>
</a>
@unless($hideCart)
<a href="{{ route('cart.index') }}" class="header-quick-icon" title="Cart" aria-label="Cart">
    <span class="header-quick-icon-box">
        <i class="fa fa-shopping-cart" aria-hidden="true"></i>
        @if($cartCount > 0)
            <span class="header-quick-icon-badge">{{ $cartCount }}</span>
        @endif
    </span>
    <span class="header-quick-icon-label">Cart</span>
</a>
@endunless
