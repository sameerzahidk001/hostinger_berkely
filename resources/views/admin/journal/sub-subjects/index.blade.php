@extends('admin.layout.app')
@section('title', 'Journal Sub-Subjects')
@section('content')
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-12"><h2>Journal sub-subjects</h2></div>
</div>
<div class="wrapper wrapper-content">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    <div class="ibox"><div class="ibox-content">
        <form method="POST" action="{{ route('admin.journal.sub-subjects.store') }}" class="form-inline" style="margin-bottom:16px;">
            @csrf
            <input name="name" class="form-control" placeholder="Sub-subject name" required>
            <select name="subject_id" class="form-control" required>
                <option value="">Subject</option>
                @foreach($subjects as $subject)
                    <option value="{{ $subject->id }}">{{ $subject->name }}{{ optional($subject->discipline)->name ? ' · ' . $subject->discipline->name : '' }}</option>
                @endforeach
            </select>
            <input name="sort_order" class="form-control" placeholder="Order" style="width:80px;">
            <label style="margin:0 8px;"><input type="checkbox" name="is_active" value="1" checked> Active</label>
            <button class="btn btn-primary">Add</button>
        </form>
        <table class="table table-bordered">
            <thead><tr><th>Name</th><th>Subject</th><th>Order</th><th>Active</th><th style="width:160px;"></th></tr></thead>
            <tbody>
            @forelse($rows as $row)
                <tr>
                    <td>
                        <form id="sub-{{ $row->id }}" method="POST" action="{{ route('admin.journal.sub-subjects.update', $row->id) }}">
                            @csrf @method('PUT')
                            <input name="name" class="form-control" value="{{ $row->name }}" required>
                        </form>
                    </td>
                    <td>
                        <select form="sub-{{ $row->id }}" name="subject_id" class="form-control" required>
                            @foreach($subjects as $subject)
                                <option value="{{ $subject->id }}" {{ (string) $row->subject_id === (string) $subject->id ? 'selected' : '' }}>{{ $subject->name }}</option>
                            @endforeach
                        </select>
                    </td>
                    <td><input form="sub-{{ $row->id }}" name="sort_order" class="form-control" value="{{ $row->sort_order }}"></td>
                    <td><label><input form="sub-{{ $row->id }}" type="checkbox" name="is_active" value="1" {{ $row->is_active ? 'checked' : '' }}> Active</label></td>
                    <td>
                        <button form="sub-{{ $row->id }}" class="btn btn-xs btn-primary">Save</button>
                        <form method="POST" action="{{ route('admin.journal.sub-subjects.destroy', $row->id) }}" style="display:inline;" onsubmit="return confirm('Delete sub-subject?');">
                            @csrf @method('DELETE')
                            <button class="btn btn-xs btn-danger">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted">No sub-subjects yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div></div>
</div>
@endsection
