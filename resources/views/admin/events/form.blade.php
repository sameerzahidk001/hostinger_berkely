@extends('admin.layout.app')
@section('title', $row->exists ? 'Edit event' : 'Add event')
@push('style')
<style>
.event-form-nav { display:flex; flex-wrap:wrap; gap:8px; margin-bottom:16px; }
.event-form-nav a { display:inline-block; padding:6px 10px; border:1px solid #e7eaec; background:#fff; color:#676a6c; }
.event-form-section { margin-bottom:16px; }
.event-form-section .ibox-title h5 { font-size:15px; }
.event-form-actions { position:sticky; bottom:0; background:#fff; border-top:1px solid #e7eaec; padding:12px 0 4px; margin-top:8px; z-index:5; }
</style>
@endpush
@section('content')
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-10">
        <h2>{{ $row->exists ? 'Edit event' : 'Add event' }}</h2>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.events.index') }}">Events</a></li>
            <li class="active"><strong>{{ $row->exists ? $row->title : 'New' }}</strong></li>
        </ol>
    </div>
</div>
<div class="wrapper wrapper-content">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())
        <div class="alert alert-danger"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <div class="event-form-nav">
        <a href="#event-basic">1. Basic details</a>
        <a href="#event-description">2. Description</a>
        <a href="#event-datetime">3. Date and time</a>
        <a href="#event-location">4. Type and location</a>
        <a href="#event-listing">5. Listing card</a>
        <a href="#event-apply">6. Registrations</a>
        <a href="#event-contact">7. Contact</a>
        <a href="#event-display">8. Public page</a>
        @if($row->exists)
            <a href="#agenda-link">9. Agenda</a>
            <a href="#livestreams">10. Livestream Gallery</a>
            <a href="#gallery">11. Gallery</a>
            <a href="#packages">12. Packages</a>
            <a href="#partners">13. Sponsors / Exhibitors / Event by</a>
        @endif
    </div>

    <form method="POST" id="event-admin-form" action="{{ $row->exists ? route('admin.events.update', $row->id) : route('admin.events.store') }}" enctype="multipart/form-data">
        @csrf
        @if($row->exists) @method('PUT') @endif

        <div class="ibox event-form-section" id="event-basic">
            <div class="ibox-title"><h5>1. Basic details</h5></div>
            <div class="ibox-content">
                <div class="row">
                    <div class="col-md-8 form-group">
                        <label>Title *</label>
                        <input name="title" class="form-control" required value="{{ old('title', $row->title) }}">
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Status</label>
                        <select name="status" class="form-control js-type-find">
                            @foreach(['draft','published','archived'] as $st)
                                <option value="{{ $st }}" @selected(old('status', $row->status ?: 'published') === $st)>{{ ucfirst($st) }}</option>
                            @endforeach
                        </select>
                        <p class="help-block" style="margin-bottom:0;">Must be <strong>Published</strong> to show on public /events.</p>
                    </div>
                </div>
                <div class="form-group">
                    <label>Subtitle</label>
                    <input name="subtitle" class="form-control" value="{{ old('subtitle', $row->subtitle) }}">
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label>Topics</label>
                    <p class="text-muted" style="margin-top:0;">Select one or more topics for this event (e.g. CFO, HR, CIMA). Used for public topic cards.</p>
                    <div class="row">
                        @forelse(($topics ?? collect()) as $topic)
                            <div class="col-md-4" style="margin-bottom:6px;">
                                <label style="font-weight:normal;">
                                    <input type="checkbox" name="topic_ids[]" value="{{ $topic->id }}"
                                        {{ in_array((int) $topic->id, array_map('intval', $selectedTopicIds ?? []), true) ? 'checked' : '' }}>
                                    {{ $topic->name }}
                                    @unless($topic->is_active)<span class="text-muted">(inactive)</span>@endunless
                                </label>
                            </div>
                        @empty
                            <div class="col-md-12">
                                <p class="text-muted">No topics yet. <a href="{{ route('admin.events.topics.index') }}">Add topics</a> first.</p>
                            </div>
                        @endforelse
                    </div>
                    @if(($topics ?? collect())->isNotEmpty())
                        <p class="help-block"><a href="{{ route('admin.events.topics.index') }}">Manage topics</a></p>
                    @endif
                </div>
            </div>
        </div>

        <div class="ibox event-form-section" id="event-description">
            <div class="ibox-title"><h5>2. Description</h5></div>
            <div class="ibox-content">
                <div class="form-group">
                    <label>Short summary</label>
                    <textarea name="summary" class="form-control text-editor" rows="4">{!! old('summary', $row->summary) !!}</textarea>
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label>Overview body</label>
                    <textarea name="body" class="form-control text-editor" rows="8">{!! old('body', $row->body) !!}</textarea>
                </div>
            </div>
        </div>

        @php
            $selectedTimezone = old('timezone', $row->timezone ?: config('app.timezone'));
            $timezoneGroups = [];
            foreach (\DateTimeZone::listIdentifiers() as $timezoneId) {
                $region = str_contains($timezoneId, '/') ? strstr($timezoneId, '/', true) : 'Other';
                $timezoneGroups[$region][] = $timezoneId;
            }
            if ($selectedTimezone && ! in_array($selectedTimezone, \DateTimeZone::listIdentifiers(), true)) {
                $timezoneGroups['Current'][] = $selectedTimezone;
            }
            $eventLocalValue = function (string $field) use ($row, $selectedTimezone) {
                if (old($field) !== null) {
                    return old($field);
                }
                $value = $row->{$field} ?? null;
                if (! $value) {
                    return '';
                }

                return $value->copy()->timezone($selectedTimezone)->format('Y-m-d\\TH:i');
            };
        @endphp
        <div class="ibox event-form-section" id="event-datetime">
            <div class="ibox-title"><h5>3. Date and time</h5></div>
            <div class="ibox-content">
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label>Starts at</label>
                        <input type="datetime-local" name="starts_at" class="form-control"
                               value="{{ $eventLocalValue('starts_at') }}">
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Ends at</label>
                        <input type="datetime-local" name="ends_at" class="form-control"
                               value="{{ $eventLocalValue('ends_at') }}">
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Timezone</label>
                        <select name="timezone" class="form-control js-type-find" id="event-timezone" data-placeholder="Type to find timezone">
                            @foreach ($timezoneGroups as $region => $timezoneIds)
                                <optgroup label="{{ $region }}">
                                    @foreach ($timezoneIds as $timezoneId)
                                        <option value="{{ $timezoneId }}" @selected($selectedTimezone === $timezoneId)>{{ $timezoneId }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>
                </div>
                @php
                    $registrationsEnabledForDates = old('registrations_enabled', $row->registrationsEnabled()) ? true : false;
                @endphp
                <div class="row event-registrations-related" style="{{ $registrationsEnabledForDates ? '' : 'display:none;' }}">
                    <div class="col-md-4 form-group">
                        <label>Registration opens (<span class="event-timezone-label">{{ $selectedTimezone }}</span>)</label>
                        <input type="datetime-local" name="registration_open_at" id="event-registration-open-at" class="form-control"
                               value="{{ $eventLocalValue('registration_open_at') }}">
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Registration closes (<span class="event-timezone-label">{{ $selectedTimezone }}</span>)</label>
                        <input type="datetime-local" name="registration_close_at" id="event-registration-close-at" class="form-control"
                               value="{{ $eventLocalValue('registration_close_at') }}">
                    </div>
                    <div class="col-md-4 form-group" style="margin-bottom:0;">
                        <label>Time zone</label>
                        <input type="text" class="form-control event-timezone-label" value="{{ $selectedTimezone }}" readonly>
                        <p class="help-block">Registration opens and closes use the event timezone. Open time must be earlier than close time. Close time must be earlier than the event start time.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="ibox event-form-section" id="event-location">
            <div class="ibox-title"><h5>4. Type and location</h5></div>
            <div class="ibox-content">
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label>Event type *</label>
                        <select name="event_type" class="form-control js-type-find" required>
                            @php
                                $eventTypeChoices = \App\Models\Event::typeOptions(true);
                                $currentEventType = old('event_type', $row->resolvedEventType());
                                if ($currentEventType && ! isset($eventTypeChoices[$currentEventType])) {
                                    $allEventTypes = \App\Models\Event::typeOptions(false);
                                    $eventTypeChoices[$currentEventType] = $allEventTypes[$currentEventType] ?? $currentEventType;
                                }
                            @endphp
                            @foreach($eventTypeChoices as $k => $label)
                                <option value="{{ $k }}" @selected($currentEventType === $k)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Venue name <span class="text-muted">(physical)</span></label>
                        <input name="venue" class="form-control" value="{{ old('venue', $row->venue) }}" placeholder="e.g. Dusit Thani Hotel">
                    </div>
                    <div class="col-md-2 form-group">
                        <label>City</label>
                        <input name="city" class="form-control" value="{{ old('city', $row->city) }}">
                    </div>
                    <div class="col-md-2 form-group">
                        <label>Country</label>
                        <input name="country" class="form-control" value="{{ old('country', $row->country) }}">
                    </div>
                </div>
                <p class="help-block">Leave venue, city, and country empty for an online conference.</p>
                <div class="row">
                    <div class="col-md-6 form-group" style="margin-bottom:0;">
                        <label>Venue address</label>
                        <input name="venue_address" class="form-control" value="{{ old('venue_address', $row->venue_address ?? '') }}" placeholder="Sheikh Zayed Road, Dubai">
                        <p class="help-block">Street / area line shown on public cards and the Venue section.</p>
                    </div>
                    <div class="col-md-6 form-group" style="margin-bottom:0;">
                        <label>Google Map location</label>
                        <input name="venue_map_url" class="form-control" value="{{ old('venue_map_url', $row->venue_map_url ?? '') }}" placeholder="Paste Google Maps share link or embed URL">
                        <p class="help-block">Used for the Venue tab map embed. Leave blank to auto-map from the address.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="ibox event-form-section" id="event-listing">
            <div class="ibox-title"><h5>5. Listing card</h5></div>
            <div class="ibox-content">
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Featured image (listing cards)</label>
                        <input type="file" name="featured_image" class="form-control" accept="image/*">
                        <p class="help-block" style="margin-bottom:6px;">Shown at the top of public event cards. Recommended landscape image.</p>
                        @if($row->bannerUrl())
                            <img src="{{ $row->bannerUrl() }}" alt="Featured" style="max-width:100%;max-height:140px;object-fit:cover;border:1px solid #e7eaec;">
                            <label class="checkbox-inline" style="display:block;margin-top:8px;">
                                <input type="checkbox" name="remove_featured_image" value="1"> Remove current featured image
                            </label>
                        @endif
                        <label class="help-block" style="margin-top:10px;">Or media path / URL</label>
                        <input name="banner_image" class="form-control" value="{{ old('banner_image', $row->banner_image) }}" placeholder="images/events/my-event.jpg">
                    </div>
                    <div class="col-md-3 form-group">
                        <label>CPD Credits</label>
                        <input name="cpd_credits" class="form-control" value="{{ old('cpd_credits', $row->cpd_credits ?? '') }}" placeholder="e.g. 4 CPD hours">
                        <p class="help-block">Shown on public listing cards as <strong>CPD:</strong></p>
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Participants</label>
                        <input type="number" name="capacity" class="form-control" min="1" value="{{ old('capacity', $row->capacity) }}" placeholder="e.g. 100">
                        <p class="help-block">Shown on the public event card as <strong>100 Participants</strong>.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="ibox event-form-section" id="event-apply">
            <div class="ibox-title"><h5>6. Registrations</h5></div>
            <div class="ibox-content">
                @php
                    $registrationsEnabled = old('registrations_enabled', $row->registrationsEnabled()) ? true : false;
                @endphp
                <label class="checkbox-inline" style="margin-bottom:12px;">
                    <input type="checkbox" name="registrations_enabled" id="event-registrations-enabled" value="1" {{ $registrationsEnabled ? 'checked' : '' }}>
                    Enable registrations
                </label>
                <p class="help-block">If enabled, registrations are available for this event. If not, registration details are hidden everywhere. New events have this enabled.</p>
                <div id="event-registrations-details" style="{{ $registrationsEnabled ? '' : 'display:none;' }}">
                <div class="form-group" style="margin-top:0;">
                    <label style="display:block;margin-bottom:8px;">Registration options (Event Manager)</label>
                    <p class="text-muted" style="margin-top:0;">Enable only the registration paths this event needs. Leave sponsor/exhibit/award off when not offered.</p>
                    @foreach(\App\Models\Event::APPLY_OPTIONS as $key => $label)
                        @php $col = 'allow_apply_'.$key; $default = $key === 'award' ? false : true; @endphp
                        <label class="checkbox-inline" style="margin-right:14px;">
                            <input type="checkbox" name="{{ $col }}" value="1" {{ old($col, $row->{$col} ?? $default) ? 'checked' : '' }}>
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
                @include('admin.events._special-tickets')
                @include('admin.events._apply-membership-rules')
                </div>
            </div>
        </div>

        <div class="ibox event-form-section" id="event-contact">
            <div class="ibox-title"><h5>7. Contact</h5></div>
            <div class="ibox-content">
                <p class="text-muted">Choose members or speakers. The public Contact tab shows each selected person as a card with photo, email, and phone.</p>
                @php
                    $selectedMemberIds = array_map('intval', old('contact_member_ids', $row->contactMemberIds()));
                    $selectedSpeakerIds = array_map('intval', old('contact_speaker_ids', $row->contactSpeakerIds()));
                @endphp
                <input type="text" id="event-contact-member-filter" class="form-control" placeholder="Filter members or speakers by name, email, or phone" style="margin-bottom:8px;max-width:420px;">
                <p style="margin:8px 0 4px;"><strong>Members</strong></p>
                @if(($memberChoices ?? collect())->isNotEmpty())
                    <div id="event-contact-member-list" style="max-height:220px;overflow:auto;border:1px solid #e7eaec;padding:8px;margin-bottom:12px;">
                        @foreach($memberChoices as $member)
                            @php
                                $memberEmail = trim((string) ($member->email ?? ''));
                                $memberPhone = trim((string) ($member->mobile_number ?? ''));
                                $memberHaystack = strtolower(trim($member->name . ' ' . $memberEmail . ' ' . $memberPhone));
                            @endphp
                            <label class="event-contact-member-option" data-search="{{ $memberHaystack }}" style="display:block;margin:0 0 6px;font-weight:normal;">
                                <input type="checkbox" name="contact_member_ids[]" value="{{ $member->id }}"
                                    {{ in_array((int) $member->id, $selectedMemberIds, true) ? 'checked' : '' }}>
                                {{ $member->name }}
                                <span class="text-muted">
                                    @if($memberEmail !== '') — {{ $memberEmail }}@endif
                                    @if($memberPhone !== '') · {{ $memberPhone }}@endif
                                </span>
                            </label>
                        @endforeach
                    </div>
                @else
                    <p class="text-muted">No event members yet. Members appear here after they register on the Events site.</p>
                @endif
                <p style="margin:8px 0 4px;"><strong>Speakers</strong></p>
                @if(($contactSpeakerChoices ?? collect())->isNotEmpty())
                    <div id="event-contact-speaker-list" style="max-height:220px;overflow:auto;border:1px solid #e7eaec;padding:8px;margin-bottom:12px;">
                        @foreach($contactSpeakerChoices as $speaker)
                            @php
                                $speakerEmail = trim((string) (optional($speaker->user)->email ?? ''));
                                $speakerPhone = trim((string) (optional($speaker->user)->mobile_number ?? ''));
                                $speakerHaystack = strtolower(trim($speaker->name . ' ' . $speaker->job_title . ' ' . $speaker->organisation . ' ' . $speakerEmail . ' ' . $speakerPhone));
                            @endphp
                            <label class="event-contact-member-option" data-search="{{ $speakerHaystack }}" style="display:block;margin:0 0 6px;font-weight:normal;">
                                <input type="checkbox" name="contact_speaker_ids[]" value="{{ $speaker->id }}"
                                    {{ in_array((int) $speaker->id, $selectedSpeakerIds, true) ? 'checked' : '' }}>
                                {{ $speaker->name }}
                                <span class="text-muted">
                                    @if(trim((string) $speaker->job_title) !== '') — {{ $speaker->job_title }}@endif
                                    @if($speakerEmail !== '') · {{ $speakerEmail }}@endif
                                    @if($speakerPhone !== '') · {{ $speakerPhone }}@endif
                                </span>
                            </label>
                        @endforeach
                    </div>
                @else
                    <p class="text-muted">No speakers yet. Add speakers in the speaker library first.</p>
                @endif
                <div class="form-group" style="margin-bottom:0;">
                    <label>Contact notes</label>
                    <textarea name="contact_notes" class="form-control" rows="2" maxlength="2000" placeholder="Office hours, preferred contact method, etc.">{{ old('contact_notes', $row->contact_notes ?? '') }}</textarea>
                </div>
            </div>
        </div>

        <div class="ibox event-form-section" id="event-display">
            <div class="ibox-title"><h5>8. Public page</h5></div>
            <div class="ibox-content">
                <label class="checkbox-inline"><input type="checkbox" name="show_speakers" value="1" {{ old('show_speakers', $row->show_speakers) ? 'checked' : '' }}> Show Speakers card</label>
                <label class="checkbox-inline" style="margin-left:12px;"><input type="checkbox" name="show_agenda" value="1" {{ old('show_agenda', $row->show_agenda) ? 'checked' : '' }}> Show Agenda card</label>
                <label class="checkbox-inline" style="margin-left:12px;"><input type="checkbox" name="show_gallery" value="1" {{ old('show_gallery', $row->show_gallery) ? 'checked' : '' }}> Show Gallery</label>
                <p class="help-block" style="margin-top:6px;">These two boxes show the Agenda &amp; speakers section on the public event page. New events already have both ticked. Add the time slots on the Agenda page after the event is saved.</p>
                @unless($row->exists)
                    <p class="text-muted" style="margin-bottom:0;">After you create the event, you can add Agenda, packages, partners, gallery, and livestream links.</p>
                @endunless
                <div class="event-form-actions">
                    <button class="btn btn-primary">{{ $row->exists ? 'Save event' : 'Create event' }}</button>
                    <a href="{{ route('admin.events.index') }}" class="btn btn-white">Back</a>
                </div>
            </div>
        </div>
    </form>

    @if($row->exists)
        <p id="agenda-link" style="margin-bottom:16px;">
            <a href="{{ route('admin.events.edit', $row->id) }}" class="btn btn-primary btn-sm">Event details</a>
            <a href="{{ route('admin.events.agenda.edit', $row->id) }}" class="btn btn-white btn-sm">Agenda</a>
        </p>
        @include('admin.events.partials.livestreams', ['event' => $row])
        @include('admin.events.partials.gallery', ['event' => $row, 'speakerChoices' => $speakerChoices ?? collect(), 'memberChoices' => $memberChoices ?? collect()])
        @include('admin.events.partials.packages', ['event' => $row])
        @include('admin.events.partials.partners', ['event' => $row])
        <form method="POST" action="{{ route('admin.events.destroy', $row->id) }}" onsubmit="return confirm('Delete this event and its agenda?');">
            @csrf @method('DELETE')
            <button class="btn btn-danger btn-sm">Delete event</button>
        </form>
    @endif
</div>
<script>
(function () {
    var filter = document.getElementById('event-contact-member-filter');
    if (filter) {
        filter.addEventListener('input', function () {
            var needle = (filter.value || '').toLowerCase();
            document.querySelectorAll('.event-contact-member-option').forEach(function (row) {
                var hay = row.getAttribute('data-search') || '';
                row.style.display = !needle || hay.indexOf(needle) !== -1 ? 'block' : 'none';
            });
        });
    }
    var registrationsToggle = document.getElementById('event-registrations-enabled');
    var registrationsDetails = document.getElementById('event-registrations-details');
    if (registrationsToggle && registrationsDetails) {
        var syncRegistrationsDetails = function () {
            registrationsDetails.style.display = registrationsToggle.checked ? '' : 'none';
            document.querySelectorAll('.event-registrations-related').forEach(function (row) {
                row.style.display = registrationsToggle.checked ? '' : 'none';
            });
        };
        registrationsToggle.addEventListener('change', syncRegistrationsDetails);
        syncRegistrationsDetails();
    }
    var eventForm = document.getElementById('event-admin-form');
    var registrationOpenAt = document.getElementById('event-registration-open-at');
    var registrationCloseAt = document.getElementById('event-registration-close-at');
    if (eventForm && registrationOpenAt && registrationCloseAt) {
        eventForm.addEventListener('submit', function (event) {
            var registrationsOn = !registrationsToggle || registrationsToggle.checked;
            if (!registrationsOn || !registrationOpenAt.value || !registrationCloseAt.value) {
                return;
            }
            if (registrationOpenAt.value >= registrationCloseAt.value) {
                event.preventDefault();
                alert('Registration open date must be earlier than the registration close time.');
                registrationOpenAt.focus();
            }
        });
    }
    var tzSelect = document.getElementById('event-timezone');
    if (!tzSelect) return;
    var syncTimezoneLabels = function () {
        var tz = tzSelect.value || '';
        document.querySelectorAll('.event-timezone-label').forEach(function (el) {
            if (el.tagName === 'INPUT') {
                el.value = tz;
            } else {
                el.textContent = tz;
            }
        });
    };
    tzSelect.addEventListener('change', syncTimezoneLabels);
    if (window.jQuery) {
        window.jQuery(tzSelect).on('change', syncTimezoneLabels);
    }
    syncTimezoneLabels();
})();
</script>
@include('admin.partials.type-find-selects')
@endsection
