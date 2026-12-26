@php
    $portalLinkStyle = $portalLinkStyle ?? 'inline';
    $portalShow = $portalShow ?? ['school', 'events', 'journal', 'consulting'];
    $portalNewTab = ! empty($portalNewTab);
    $portalSwitchLabel = ! empty($portalSwitchLabel);
    $portalTarget = $portalNewTab ? '_blank' : null;
    $portalRel = $portalNewTab ? 'noopener' : null;
    $portalLabels = [
        'school' => $portalSwitchLabel ? 'Switch to School Dashboard' : 'School Dashboard',
        'events' => $portalSwitchLabel ? 'Switch to Events Dashboard' : 'Events Dashboard',
        'journal' => $portalSwitchLabel ? 'Switch to Journal Dashboard' : 'Journal Dashboard',
        'consulting' => $portalSwitchLabel ? 'Switch to Consulting Dashboard' : 'Consulting Dashboard',
    ];
    if (! empty($portalItemLabels) && is_array($portalItemLabels)) {
        $portalLabels = array_merge($portalLabels, $portalItemLabels);
    }
    $portalSwitchHeading = $portalSwitchHeading ?? ($portalSwitchLabel ? 'Switch to' : '');
    $portalHeadingColor = $portalHeadingColor ?? '#a7b1c2';
    $portalHrefs = [
        'school' => route('user.home'),
        'events' => route('events.dashboard'),
        'journal' => route('journal.dashboard'),
        'consulting' => route('consulting.dashboard'),
    ];
@endphp
@if($portalLinkStyle === 'sidebar')
    @if($portalSwitchHeading !== '')
        <li class="portal-switch-heading" style="padding:14px 20px 6px;color:{{ $portalHeadingColor }};font-size:12px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;">{{ $portalSwitchHeading }}</li>
    @endif
    @foreach($portalShow as $portalKey)
        @if(isset($portalHrefs[$portalKey]))
            <li>
                <a href="{{ $portalHrefs[$portalKey] }}" @if($portalTarget) target="{{ $portalTarget }}" rel="{{ $portalRel }}" @endif>
                    <i class="fa fa-exchange"></i> <span class="nav-label">{{ $portalLabels[$portalKey] }}</span>
                </a>
            </li>
        @endif
    @endforeach
@else
    @if($portalSwitchHeading !== '')
        <span class="portal-switch-label" style="{{ $portalSwitchLabelStyle ?? 'font-size:12px;opacity:.9;white-space:nowrap;' }}">{{ $portalSwitchHeading }}</span>
    @endif
    @foreach($portalShow as $portalKey)
        @if(isset($portalHrefs[$portalKey]))
            <a href="{{ $portalHrefs[$portalKey] }}" class="{{ $portalLinkClass ?? '' }}" style="{{ $portalLinkInline ?? '' }}" @if($portalTarget) target="{{ $portalTarget }}" rel="{{ $portalRel }}" @endif>{{ $portalSwitchLabel && empty($portalItemLabels) ? str_replace('Switch to ', '', $portalLabels[$portalKey]) : $portalLabels[$portalKey] }}</a>
        @endif
    @endforeach
@endif
