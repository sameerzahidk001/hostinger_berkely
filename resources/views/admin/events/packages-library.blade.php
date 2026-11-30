@extends('admin.layout.app')
@section('title', 'Package templates')
@section('content')
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-8">
        <h2>Sponsor / exhibitor package templates</h2>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.events.index') }}">Events</a></li>
            <li class="active"><strong>Package library</strong></li>
        </ol>
    </div>
</div>
<div class="wrapper wrapper-content">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif

    <div class="ibox">
        <div class="ibox-title"><h5>+ Add template</h5></div>
        <div class="ibox-content">
            <form method="POST" action="{{ route('admin.events.packages.templates.store') }}">
                @csrf
                <div class="row">
                    <div class="col-md-2 form-group">
                        <label>Kind</label>
                        <select name="kind" class="form-control"><option value="sponsor">Sponsorship</option><option value="exhibitor">Exhibitor</option></select>
                    </div>
                    <div class="col-md-3 form-group"><label>Name</label><input name="name" class="form-control" required></div>
                    <div class="col-md-2 form-group">
                        <label>Currency</label>
                        <select name="currency" class="form-control">@foreach(\App\Models\Event::CURRENCIES as $c)<option>{{ $c }}</option>@endforeach</select>
                    </div>
                    <div class="col-md-2 form-group"><label>Amount</label><input type="number" step="0.01" min="0" name="amount" class="form-control" value="0"></div>
                </div>
                <div class="form-group"><label>Features</label><textarea name="features" class="form-control" rows="2"></textarea></div>
                <button class="btn btn-primary btn-sm">Save template</button>
            </form>
        </div>
    </div>

    <div class="ibox">
        <div class="ibox-title"><h5>Templates</h5></div>
        <div class="ibox-content">
            @forelse($templates as $tpl)
                <div style="border:1px solid #eee;padding:12px;margin-bottom:10px;">
                    <strong>{{ $tpl->name }}</strong>
                    <span class="label label-primary">{{ ucfirst($tpl->kind) }}</span>
                    — {{ $tpl->feeLabel() }}
                    <form method="POST" action="{{ route('admin.events.packages.copy', $tpl->id) }}" class="form-inline" style="margin-top:8px;">
                        @csrf
                        <select name="event_id" class="form-control input-sm" required>
                            <option value="">Copy to event…</option>
                            @foreach(\App\Models\Event::query()->orderByDesc('id')->limit(100)->get(['id','title']) as $ev)
                                <option value="{{ $ev->id }}">{{ $ev->title }}</option>
                            @endforeach
                        </select>
                        <button class="btn btn-white btn-sm">Copy</button>
                    </form>
                </div>
            @empty
                <p class="text-muted mb-0">No templates yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
