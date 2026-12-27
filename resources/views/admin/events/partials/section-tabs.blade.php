@php
    $activeTab = $activeTab ?? 'details';
@endphp
<p class="event-section-tabs" style="margin-bottom:16px;">
    <a href="{{ route('admin.events.edit', $row->id) }}" class="btn btn-sm {{ $activeTab === 'details' ? 'btn-primary' : 'btn-white' }}">Event details</a>
    <a href="{{ route('admin.events.agenda.edit', $row->id) }}" class="btn btn-sm {{ $activeTab === 'agenda' ? 'btn-primary' : 'btn-white' }}">Agenda</a>
    <a href="{{ route('admin.events.livestreams.edit', $row->id) }}" class="btn btn-sm {{ $activeTab === 'livestreams' ? 'btn-primary' : 'btn-white' }}">Livestream Gallery</a>
    <a href="{{ route('admin.events.gallery.edit', $row->id) }}" class="btn btn-sm {{ $activeTab === 'gallery' ? 'btn-primary' : 'btn-white' }}">Gallery</a>
</p>
