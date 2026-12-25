@extends('admin.layout.app')
@section('title', 'Journal Subscriptions')
@section('content')
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-12"><h2>Annual journal subscriptions</h2></div>
</div>
<div class="wrapper wrapper-content">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    <div class="ibox"><div class="ibox-content">
        <form method="POST" action="{{ route('admin.journal.subscriptions.store') }}" style="margin-bottom:16px;">
            @csrf
            <div class="row">
                <div class="col-md-3 form-group"><label>Name</label><input name="name" class="form-control" required></div>
                <div class="col-md-2 form-group"><label>Price</label><input name="price" class="form-control" value="250"></div>
                <div class="col-md-1 form-group"><label>Currency</label><input name="currency" class="form-control" value="GBP"></div>
                <div class="col-md-2 form-group"><label>Days</label><input name="duration_days" class="form-control" value="365"></div>
                <div class="col-md-1 form-group"><label>Order</label><input name="sort_order" class="form-control" value="0"></div>
                <div class="col-md-3 form-group"><label>&nbsp;</label><div><label><input type="checkbox" name="is_active" value="1" checked> Active</label></div></div>
            </div>
            <div class="form-group">
                <label>Features</label>
                <textarea name="features" class="form-control text-editor" rows="4"></textarea>
            </div>
            <button class="btn btn-primary">Add subscription type</button>
        </form>
        @foreach($rows as $row)
            <form method="POST" action="{{ route('admin.journal.subscriptions.update', $row->id) }}" style="border:1px solid #e7eaec;padding:12px;margin-bottom:12px;">
                @csrf @method('PUT')
                <div class="row">
                    <div class="col-md-3 form-group"><label>Name</label><input name="name" class="form-control" value="{{ $row->name }}" required></div>
                    <div class="col-md-2 form-group"><label>Price</label><input name="price" class="form-control" value="{{ $row->price }}"></div>
                    <div class="col-md-1 form-group"><label>Currency</label><input name="currency" class="form-control" value="{{ $row->currency }}"></div>
                    <div class="col-md-2 form-group"><label>Days</label><input name="duration_days" class="form-control" value="{{ $row->duration_days }}"></div>
                    <div class="col-md-1 form-group"><label>Order</label><input name="sort_order" class="form-control" value="{{ $row->sort_order }}"></div>
                    <div class="col-md-3 form-group"><label>&nbsp;</label><div><label><input type="checkbox" name="is_active" value="1" {{ $row->is_active ? 'checked' : '' }}> Active</label></div></div>
                </div>
                <div class="form-group">
                    <label>Features</label>
                    <textarea name="features" class="form-control text-editor" rows="4">{!! $row->features !!}</textarea>
                </div>
                <button class="btn btn-primary btn-xs">Save</button>
            </form>
            <form method="POST" action="{{ route('admin.journal.subscriptions.destroy', $row->id) }}" style="margin:-8px 0 16px;" onsubmit="return confirm('Remove subscription type?');">
                @csrf @method('DELETE')
                <button class="btn btn-danger btn-xs">Delete</button>
            </form>
        @endforeach
    </div></div>

    <div class="ibox"><div class="ibox-title"><h5>Member requests</h5></div><div class="ibox-content table-responsive">
        <table class="table table-bordered">
            <thead><tr><th>Member</th><th>Type</th><th>Status</th><th>Ends</th><th></th></tr></thead>
            <tbody>
            @forelse($requests as $requestRow)
                <tr>
                    <td>{{ optional($requestRow->user)->name ?: $requestRow->user_id }}</td>
                    <td>{{ optional($requestRow->type)->name ?: '—' }}</td>
                    <td>{{ $requestRow->status }}</td>
                    <td>{{ optional($requestRow->ends_at)->format('Y-m-d') ?: '—' }}</td>
                    <td>
                        @if($requestRow->status !== 'active')
                            <form method="POST" action="{{ route('admin.journal.subscriptions.activate', $requestRow->id) }}">
                                @csrf
                                <button class="btn btn-xs btn-primary">Activate</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-muted">No subscription requests yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div></div>
</div>
@endsection
