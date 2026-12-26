@extends('admin.layout.app')
@section('title', 'Publishing Packages')
@section('content')
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-8">
        <h2>Publishing packages</h2>
    </div>
    <div class="col-lg-4" style="text-align:right;padding-top:18px;">
        <a href="{{ route('admin.journal.publishing-packages.create') }}" class="btn btn-primary btn-sm">+ Add</a>
    </div>
</div>
<div class="wrapper wrapper-content">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    <div class="ibox">
        <div class="ibox-title"><h5>Publishing packages</h5></div>
        <div class="ibox-content">
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Pace</th>
                        <th>Target Review</th>
                        <th>Processing fee</th>
                        <th>Publishing fee</th>
                        <th>Total</th>
                        <th>Currency</th>
                        <th>Order</th>
                        <th>Status</th>
                        <th style="width:160px;"></th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($rows as $row)
                        <tr>
                            <td>{{ $row->id }}</td>
                            <td>{{ $row->name }}</td>
                            <td>{{ $row->paceLabel() }}</td>
                            <td>{{ (int) $row->publishing_days }}</td>
                            <td>{{ number_format((float) $row->processing_fee, 2) }}</td>
                            <td>{{ number_format((float) $row->publishing_fee, 2) }}</td>
                            <td>{{ number_format($row->totalAmount(), 2) }}</td>
                            <td>{{ $row->currencyCode() }}</td>
                            <td>{{ $row->sort_order }}</td>
                            <td>{{ $row->is_active ? 'Active' : 'Hidden' }}</td>
                            <td>
                                <a href="{{ route('admin.journal.publishing-packages.edit', $row->id) }}" class="btn btn-primary btn-xs">Edit</a>
                                <form method="POST" action="{{ route('admin.journal.publishing-packages.destroy', $row->id) }}" onsubmit="return confirm('Remove publishing package?');" style="display:inline;">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-danger btn-xs">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="text-center text-muted">No publishing packages yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
