@php
    $crossPath = strtolower(trim((string) ($crossPath ?? ($pathPrefix ?? ''))));
    if ($crossPath === '' || $crossPath === 'academic-journal') {
        $crossPath = $crossPath === 'academic-journal' ? 'journal' : 'school';
    }
    $crossSites = [
        'school' => [
            'label' => 'Berkeley School of Business',
            'home' => url('/'),
            'login' => url('/login'),
            'register' => url('/register'),
            'portal' => 'Berkeley School of Business',
        ],
        'events' => [
            'label' => 'Berkeley Events',
            'home' => url('/events'),
            'login' => function_exists('path_login_url') ? path_login_url('events') : url('/events/login'),
            'register' => function_exists('path_register_url') ? path_register_url('events') : url('/events/register'),
            'portal' => 'Berkeley Events',
        ],
        'journal' => [
            'label' => 'Berkeley Journal',
            'home' => url('/journal'),
            'login' => function_exists('path_login_url') ? path_login_url('journal') : url('/journal/login'),
            'register' => function_exists('path_register_url') ? path_register_url('journal') : url('/journal/register'),
            'portal' => 'Berkeley Journal',
        ],
        'consulting' => [
            'label' => 'Berkeley Consulting',
            'home' => url('/consulting'),
            'login' => function_exists('path_login_url') ? path_login_url('consulting') : url('/consulting/login'),
            'register' => function_exists('path_register_url') ? path_register_url('consulting') : url('/consulting/register'),
            'portal' => 'Berkeley Consulting',
        ],
    ];
    if (! isset($crossSites[$crossPath])) {
        $crossPath = 'school';
    }
    $currentSite = $crossSites[$crossPath];
    $otherLinks = [];
    foreach ($crossSites as $key => $site) {
        if ($key === $crossPath) {
            continue;
        }
        $otherLinks[] = '<a href="' . e($site['home']) . '" target="_blank" rel="noopener">' . e($site['label']) . '</a>';
    }
    $otherList = implode(' or ', $otherLinks);
@endphp
<div class="cross-path-note" style="margin:0 0 16px;color:#111827;font-size:15px;line-height:1.5;">
    <p style="margin:0 0 8px;font-weight:700;">Already registered with {!! $otherList !!}?</p>
    <p style="margin:0;">
        You can <a href="{{ $currentSite['login'] }}">Sign In</a> to {{ $currentSite['portal'] }} using your existing login credentials.
        Otherwise, please <a href="{{ $currentSite['register'] }}">sign up</a> below to create a new account.
    </p>
</div>
