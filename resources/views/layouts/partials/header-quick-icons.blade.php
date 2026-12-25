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
    $accountTitle = 'My Account';
    $accountPhotoUrl = null;
    if (auth()->check()) {
        $accountUser = auth()->user();
        $fullName = trim((string) ($accountUser->name ?? ''));
        $accountTitle = $fullName !== '' ? $fullName : 'Account';
        $firstName = $fullName !== '' ? (preg_split('/\s+/', $fullName)[0] ?? $fullName) : '';
        $accountLabel = $firstName !== '' ? $firstName : 'Account';
        if (($pathRoot === 'journal' || (function_exists('path_auth_prefix') && path_auth_prefix() === 'journal')) && $fullName !== '') {
            $accountLabel = $fullName;
        }
        $imagePath = function_exists('normalize_profile_image_path')
            ? normalize_profile_image_path($accountUser->image ?? $accountUser->avatar ?? null)
            : trim((string) ($accountUser->image ?? ''));
        $defaultImages = ['images/profiles/user.png', 'admin/images/logo.png', 'user.png'];
        if ($imagePath && ! in_array($imagePath, $defaultImages, true)) {
            if (function_exists('restore_public_upload_if_missing')) {
                restore_public_upload_if_missing($imagePath);
            }
            $accountPhotoUrl = function_exists('media_url') ? media_url($imagePath) : null;
        }
    }
@endphp
<a href="{{ $accountUrl }}" class="header-quick-icon{{ auth()->check() ? ' is-signed-in' : '' }}" title="{{ $accountTitle }}" aria-label="{{ $accountTitle }}">
    <span class="header-quick-icon-box{{ $accountPhotoUrl ? ' has-photo' : '' }}">
        @if($accountPhotoUrl)
            <img src="{{ $accountPhotoUrl }}" alt="" class="header-quick-icon-photo">
        @else
            <i class="fa fa-user" aria-hidden="true"></i>
        @endif
    </span>
    <span class="header-quick-icon-label">{{ $accountLabel }}</span>
</a>
@if(auth()->check() && ($pathRoot === 'journal' || (function_exists('path_auth_prefix') && path_auth_prefix() === 'journal')))
    <span class="journal-header-identity">
        @if(function_exists('journal_author_code'))
            <span>{{ journal_author_code(auth()->user()) }}</span>
        @endif
        <a href="{{ route('journal.logout') }}">Log out</a>
    </span>
@endif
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
