@php
    $portalLinkStyle = $portalLinkStyle ?? 'inline';
    $portalShow = $portalShow ?? ['school', 'events', 'journal'];
    $portalNewTab = ! empty($portalNewTab);
    $portalSwitchLabel = ! empty($portalSwitchLabel);
    $portalTarget = $portalNewTab ? '_blank' : null;
    $portalRel = $portalNewTab ? 'noopener' : null;
    $portalLabels = [
        'school' => $portalSwitchLabel ? 'Switch to School Dashboard' : 'School Dashboard',
        'events' => $portalSwitchLabel ? 'Switch to Events Dashboard' : 'Events Dashboard',
        'journal' => $portalSwitchLabel ? 'Switch to Journal Dashboard' : 'Journal Dashboard',
    ];
    $portalHrefs = [
        'school' => route('user.home'),
        'events' => route('events.dashboard'),
        'journal' => route('journal.dashboard'),
    ];
@endphp
@if($portalLinkStyle === 'sidebar')
    @if($portalSwitchLabel)
        <li class="nav-header" style="padding:12px 20px 4px;color:#a7b1c2;font-size:11px;text-transform:uppercase;letter-spacing:.04em;">Switch to these dashboards</li>
    @endif
    @foreach($portalShow as $portalKey)
        @if(isset($portalHrefs[$portalKey]))
            <li>
                <a href="{{ $portalHrefs[$portalKey] }}" @if($portalTarget) target="{{ $portalTarget }}" rel="{{ $portalRel }}" @endif>
                    <i class="fa fa-exchange"></i> <span class="nav-label">{{ $portalSwitchLabel ? str_replace('Switch to ', '', $portalLabels[$portalKey]) : $portalLabels[$portalKey] }}</span>
                </a>
            </li>
        @endif
    @endforeach
@else
    @if($portalSwitchLabel)
        <span class="portal-switch-label" style="{{ $portalSwitchLabelStyle ?? 'font-size:12px;opacity:.9;white-space:nowrap;' }}">Switch to these dashboards</span>
    @endif
    @foreach($portalShow as $portalKey)
        @if(isset($portalHrefs[$portalKey]))
            <a href="{{ $portalHrefs[$portalKey] }}" class="{{ $portalLinkClass ?? '' }}" style="{{ $portalLinkInline ?? '' }}" @if($portalTarget) target="{{ $portalTarget }}" rel="{{ $portalRel }}" @endif>{{ $portalSwitchLabel ? str_replace('Switch to ', '', $portalLabels[$portalKey]) : $portalLabels[$portalKey] }}</a>
        @endif
    @endforeach
@endif
