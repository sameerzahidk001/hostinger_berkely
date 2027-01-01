@extends('admin.layout.app')
@section('title', 'Event certificate templates')
@section('content')
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-8">
        <h2>Event certificate templates</h2>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.events.hub') }}">Events Hub</a></li>
            <li class="active"><strong>Templates</strong></li>
        </ol>
    </div>
    <div class="col-lg-4" style="padding-top:20px;text-align:right;">
        <a href="{{ route('admin.events.certificates.create-template') }}" class="btn btn-primary btn-sm">+ Template</a>
        <a href="{{ route('admin.events.certificates.index') }}" class="btn btn-white btn-sm">Issued certificates</a>
    </div>
</div>
<div class="wrapper wrapper-content">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if(session('fail'))<div class="alert alert-danger">{{ session('fail') }}</div>@endif
    <div class="ibox">
        <div class="ibox-content table-responsive">
            <table class="table table-bordered">
                <thead><tr><th>ID</th><th>Name</th><th>Type</th><th>Active</th><th></th></tr></thead>
                <tbody>
                @forelse($templates as $t)
                    <tr>
                        <td>{{ $t->id }}</td>
                        <td>{{ $t->name }}</td>
                        <td>{{ $t->cert_type ?: '—' }}</td>
                        <td>{{ $t->is_active ? 'Yes' : 'No' }}</td>
                        <td>
                            <a href="{{ route('admin.events.certificates.edit-template', $t->id) }}" class="btn btn-xs btn-primary">Edit</a>
                            <form method="POST" action="{{ route('admin.events.certificates.destroy-template', $t->id) }}" style="display:inline;" onsubmit="return confirm('Delete this template?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-xs btn-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-muted text-center">No event templates yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
