@extends('admin.layout.app')
@section('title', $row->exists ? 'Edit ticket type' : 'Add ticket type')
@section('content')
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-10">
        <h2>{{ $row->exists ? 'Edit ticket type' : 'Add ticket type' }}</h2>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.events.ticket-types.index') }}">Ticket Types</a></li>
            <li class="active"><strong>{{ $row->exists ? $row->name : 'Add' }}</strong></li>
        </ol>
    </div>
</div>
<div class="wrapper wrapper-content">
    @if($errors->any())
        <div class="alert alert-danger"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif
    <div class="ibox">
        <div class="ibox-content">
            <form method="POST" action="{{ $row->exists ? route('admin.events.ticket-types.update', $row->id) : route('admin.events.ticket-types.store') }}" enctype="multipart/form-data">
                @csrf
                @if($row->exists)
                    @method('PUT')
                @endif
                <div class="form-group">
                    <label>Ticket Type name *</label>
                    <input name="name" class="form-control" required value="{{ old('name', $row->name) }}" maxlength="180">
                </div>
                <div class="form-group">
                    <label>Badge upload</label>
                    <input type="file" name="badge_image" class="form-control" accept="image/*">
                    <p class="help-block" style="margin-top:6px;">Upload the ticket badge. Image must be 200 KB or smaller. Tickets print at lanyard size, 4 × 6 inches.</p>
                    @php $badgeUrl = $row->exists && method_exists($row, 'badgeUrl') ? $row->badgeUrl() : null; @endphp
                    @if($badgeUrl)
                        <div style="margin-top:8px;">
                            <img src="{{ $badgeUrl }}" alt="Ticket badge" style="height:72px;width:auto;max-width:160px;object-fit:contain;background:#f8f8f8;padding:4px;border:1px solid #e7eaec;">
                            <label class="checkbox-inline" style="display:block;margin-top:6px;">
                                <input type="checkbox" name="remove_badge_image" value="1"> Remove badge
                            </label>
                        </div>
                    @endif
                </div>
                <button class="btn btn-primary">{{ $row->exists ? 'Save ticket type' : 'Add ticket type' }}</button>
                <a href="{{ route('admin.events.ticket-types.index') }}" class="btn btn-white">Back</a>
            </form>
        </div>
    </div>
</div>
@endsection
