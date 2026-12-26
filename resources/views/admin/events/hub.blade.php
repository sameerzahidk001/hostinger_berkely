@extends('admin.layout.app')
@section('title', 'Events Hub')
@section('content')
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-10">
        <h2>Events Hub</h2>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.home') }}">Home</a></li>
            <li class="active"><strong>Events</strong></li>
        </ol>
    </div>
    <div class="col-lg-2" style="padding-top: 20px; text-align: right;">
        <a href="{{ route('admin.events.create') }}" class="btn btn-primary btn-sm">+ Create event</a>
    </div>
</div>
<div class="wrapper wrapper-content">
    <div class="row">
        <div class="col-md-4">
            <div class="ibox">
                <div class="ibox-title"><h5>Events</h5></div>
                <div class="ibox-content">
                    <p class="text-muted">Create and edit conferences, workshops, and awards events.</p>
                    <p>
                        <a class="btn btn-primary btn-sm" href="{{ route('admin.events.create') }}">Create event</a>
                        <a class="btn btn-white btn-sm" href="{{ route('admin.events.index') }}">All events</a>
                    </p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="ibox">
                <div class="ibox-title"><h5>Event types</h5></div>
                <div class="ibox-content">
                    <p class="text-muted">Add or edit conference types used on event forms, filters, and cards.</p>
                    <p>
                        <a class="btn btn-primary btn-sm" href="{{ route('admin.events.types.index') }}">Manage event types</a>
                    </p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="ibox">
                <div class="ibox-title"><h5>Topics / subjects</h5></div>
                <div class="ibox-content">
                    <p class="text-muted">Manage topic tags used on events and the public topics pages.</p>
                    <p>
                        <a class="btn btn-primary btn-sm" href="{{ route('admin.events.topics.index') }}">Manage topics</a>
                    </p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="ibox">
                <div class="ibox-title"><h5>Registrations</h5></div>
                <div class="ibox-content">
                    <p class="text-muted">Registered attendees, sponsors, exhibitors, and payment status.</p>
                    <p>
                        <a class="btn btn-primary btn-sm" href="{{ route('admin.events.registrations') }}">View registrations</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-4">
            <div class="ibox">
                <div class="ibox-title"><h5>Public profiles</h5></div>
                <div class="ibox-content">
                    <p class="text-muted">Approve event-user profiles before they appear on the public site.</p>
                    <p>
                        <a class="btn btn-primary btn-sm" href="{{ route('admin.events.profiles.index', ['status' => 'pending']) }}">Review pending</a>
                        <a class="btn btn-white btn-sm" href="{{ route('admin.events.profiles.index') }}">All profiles</a>
                    </p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="ibox">
                <div class="ibox-title"><h5>Speakers &amp; event users</h5></div>
                <div class="ibox-content">
                    <p class="text-muted">User accounts for speakers, attendees, sponsors, exhibitors, nominees.</p>
                    <p>
                        <a class="btn btn-primary btn-sm" href="{{ route('users', ['type' => 'event_speaker']) }}">Speakers</a>
                        <a class="btn btn-white btn-sm" href="{{ route('users', ['type' => 'event_attendee']) }}">Attendees</a>
                    </p>
                    <p>
                        <a class="btn btn-link btn-sm" href="{{ route('users', ['type' => 'event_sponsor']) }}">Sponsors</a>
                        <a class="btn btn-link btn-sm" href="{{ route('users', ['type' => 'event_exhibitor']) }}">Exhibitors</a>
                        <a class="btn btn-link btn-sm" href="{{ route('users.create', ['section' => 'events']) }}">Add event user</a>
                    </p>
                    <p style="margin-top:8px;margin-bottom:0;">
                        <a class="btn btn-primary btn-sm" href="{{ route('admin.events.speaker-library.index') }}">Speaker list</a>
                    </p>
                    <p class="text-muted" style="margin-top:8px;margin-bottom:0;">
                        Add speakers once, then choose them for a time slot on the event page.
                    </p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="ibox">
                <div class="ibox-title"><h5>Ticket Types</h5></div>
                <div class="ibox-content">
                    <p class="text-muted">Create ticket types and badges, then choose them on membership types.</p>
                    <p>
                        <a class="btn btn-primary btn-sm" href="{{ route('admin.events.ticket-types.index') }}">Ticket Types</a>
                    </p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="ibox">
                <div class="ibox-title"><h5>Companies</h5></div>
                <div class="ibox-content">
                    <p class="text-muted">Add sponsor, exhibitor, and partner companies once, then choose them on each event.</p>
                    <p>
                        <a class="btn btn-primary btn-sm" href="{{ route('admin.events.companies.index') }}">Company list</a>
                    </p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="ibox">
                <div class="ibox-title"><h5>Packages &amp; fees</h5></div>
                <div class="ibox-content">
                    <p class="text-muted">Create sponsor and exhibitor packages once, then choose them on each event.</p>
                    <p>
                        <a class="btn btn-primary btn-sm" href="{{ route('admin.events.packages.index') }}">Package templates</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-4">
            <div class="ibox">
                <div class="ibox-title"><h5>Event certificates</h5></div>
                <div class="ibox-content">
                    <p class="text-muted">Templates and certificates for event-registered users (Attendance, CPD, Speaker, etc.).</p>
                    <p>
                        <a class="btn btn-primary btn-sm" href="{{ route('admin.events.certificates.create') }}">Issue certificate</a>
                        <a class="btn btn-white btn-sm" href="{{ route('admin.events.certificates.templates') }}">Templates</a>
                        <a class="btn btn-link btn-sm" href="{{ route('admin.events.certificates.index') }}">Issued</a>
                        <a class="btn btn-link btn-sm" href="{{ route('admin.events.certificates.verify-logs') }}">Verify log</a>
                    </p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="ibox">
                <div class="ibox-title"><h5>Reviews</h5></div>
                <div class="ibox-content">
                    <p class="text-muted">Approve star ratings and comments before they appear publicly. Push a review to Testimonials when it should appear on the testimonial page.</p>
                    <p>
                        <a class="btn btn-primary btn-sm" href="{{ route('admin.events.reviews.index', ['published' => 0]) }}">Pending reviews</a>
                        <a class="btn btn-white btn-sm" href="{{ route('admin.events.reviews.index', ['published' => '']) }}">All reviews</a>
                        <a class="btn btn-link btn-sm" href="{{ route('admin.events.testimonials.index') }}">Testimonials</a>
                    </p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="ibox">
                <div class="ibox-title"><h5>History</h5></div>
                <div class="ibox-content">
                    <p class="text-muted">Activity history for all Events users and admin actions.</p>
                    <p>
                        <a class="btn btn-primary btn-sm" href="{{ route('admin.events.history') }}">Open History</a>
                    </p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="ibox">
                <div class="ibox-title"><h5>Public site</h5></div>
                <div class="ibox-content">
                    <p class="text-muted">Public listings, apply forms, and checkout.</p>
                    <p>
                        <a class="btn btn-primary btn-sm" href="{{ route('events.index') }}" target="_blank">Open /events</a>
                        @if($branding)
                            <a class="btn btn-white btn-sm" href="{{ route('admin.path-branding.edit', $branding->id) }}">Path branding</a>
                        @endif
                    </p>
                    @if($branding)
                        <ul class="list-unstyled text-muted" style="margin-bottom:0;font-size:12px;">
                            <li>Prefix: <code>/{{ $branding->path_prefix }}</code></li>
                            <li>Menu group: <code>{{ $branding->menu_group ?: '—' }}</code></li>
                            <li>Status: {{ $branding->is_active ? 'Active' : 'Off' }}</li>
                        </ul>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
