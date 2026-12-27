@extends('admin.layout.app')
@section('title', 'Agenda — ' . $row->title)
@section('content')
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-10">
        <h2>Agenda</h2>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.events.index') }}">Events</a></li>
            <li><a href="{{ route('admin.events.edit', $row->id) }}">{{ $row->title }}</a></li>
            <li class="active"><strong>Agenda</strong></li>
        </ol>
    </div>
    <div class="col-lg-2" style="text-align:right;padding-top:18px;">
        <a href="{{ route('admin.events.edit', $row->id) }}" class="btn btn-white btn-sm">Back to event</a>
    </div>
</div>
<div class="wrapper wrapper-content">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())
        <div class="alert alert-danger"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif
    @include('admin.events.partials.section-tabs', ['row' => $row, 'activeTab' => 'agenda'])
    @include('admin.events.partials.agenda', ['event' => $row, 'speakerChoices' => $speakerChoices ?? collect()])
</div>
@endsection
@include('admin.partials.type-find-selects')
