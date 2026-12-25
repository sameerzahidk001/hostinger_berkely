@extends('admin.layout.app')
@section('title', 'Research Methodologies')
@section('content')
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-12"><h2>Research methodologies</h2></div>
</div>
<div class="wrapper wrapper-content">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    <div class="ibox"><div class="ibox-content">
        <p class="text-muted">Leave manuscript types empty to show a methodology for every manuscript type.</p>
        <form method="POST" action="{{ route('admin.journal.methodologies.store') }}" style="margin-bottom:16px;">
            @csrf
            <div class="form-inline" style="margin-bottom:8px;">
                <input name="name" class="form-control" placeholder="Research methodology" required>
                <input name="sort_order" class="form-control" placeholder="Order" style="width:80px;">
                <label style="margin:0 8px;"><input type="checkbox" name="is_active" value="1" checked> Active</label>
                <button class="btn btn-primary">Add</button>
            </div>
            <div>
                @foreach($types as $type)
                    <label style="margin-right:12px;font-weight:normal;"><input type="checkbox" name="manuscript_type_ids[]" value="{{ $type->id }}"> {{ $type->name }}</label>
                @endforeach
            </div>
        </form>
        <table class="table table-bordered">
            <thead><tr><th>Name</th><th>Manuscript types</th><th>Order</th><th>Active</th><th style="width:160px;"></th></tr></thead>
            <tbody>
            @forelse($rows as $row)
                <tr>
                    <td>
                        <form id="method-{{ $row->id }}" method="POST" action="{{ route('admin.journal.methodologies.update', $row->id) }}">
                            @csrf @method('PUT')
                            <input name="name" class="form-control" value="{{ $row->name }}" required>
                        </form>
                    </td>
                    <td>
                        @foreach($types as $type)
                            <label style="display:block;font-weight:normal;margin:0;">
                                <input form="method-{{ $row->id }}" type="checkbox" name="manuscript_type_ids[]" value="{{ $type->id }}" {{ in_array((int) $type->id, array_map('intval', (array) ($row->manuscript_type_ids ?? [])), true) ? 'checked' : '' }}>
                                {{ $type->name }}
                            </label>
                        @endforeach
                    </td>
                    <td><input form="method-{{ $row->id }}" name="sort_order" class="form-control" value="{{ $row->sort_order }}"></td>
                    <td><label><input form="method-{{ $row->id }}" type="checkbox" name="is_active" value="1" {{ $row->is_active ? 'checked' : '' }}> Active</label></td>
                    <td>
                        <button form="method-{{ $row->id }}" class="btn btn-xs btn-primary">Save</button>
                        <form method="POST" action="{{ route('admin.journal.methodologies.destroy', $row->id) }}" style="display:inline;" onsubmit="return confirm('Delete methodology?');">
                            @csrf @method('DELETE')
                            <button class="btn btn-xs btn-danger">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted">No methodologies yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div></div>
</div>
@endsection
