@extends('admin.layout.app')
@section('title', 'Journal Subscriptions')
@section('content')
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-8">
        <h2>Annual journal subscriptions</h2>
    </div>
    <div class="col-lg-4" style="text-align:right;padding-top:18px;">
        <a href="{{ route('admin.journal.subscriptions.create') }}" class="btn btn-primary btn-sm">+ Add</a>
    </div>
</div>
<div class="wrapper wrapper-content">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    <div class="ibox">
        <div class="ibox-title"><h5>Subscription types</h5></div>
        <div class="ibox-content">
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Price</th>
                        <th>Currency</th>
                        <th>Days</th>
                        <th>Features</th>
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
                            <td>{{ number_format((float) $row->price, 2) }}</td>
                            <td>{{ strtoupper((string) ($row->currency ?: 'GBP')) }}</td>
                            <td>{{ (int) ($row->duration_days ?: 365) }}</td>
                            <td>{{ $row->features ? \Illuminate\Support\Str::limit(trim(strip_tags($row->features)), 120) : '—' }}</td>
                            <td>{{ $row->sort_order }}</td>
                            <td>{{ $row->is_active ? 'Active' : 'Hidden' }}</td>
                            <td>
                                <a href="{{ route('admin.journal.subscriptions.edit', $row->id) }}" class="btn btn-primary btn-xs">Edit</a>
                                <form method="POST" action="{{ route('admin.journal.subscriptions.destroy', $row->id) }}" onsubmit="return confirm('Remove subscription type?');" style="display:inline;">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-danger btn-xs">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-muted">No subscription types yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="ibox">
        <div class="ibox-title"><h5>Member subscriptions</h5></div>
        <div class="ibox-content table-responsive">
            <table class="table table-bordered">
                <thead><tr><th>Member</th><th>Type</th><th>Status</th><th>Paid</th><th>Ends</th></tr></thead>
                <tbody>
                @forelse($subscriptions as $subscriptionRow)
                    <tr>
                        <td>{{ optional($subscriptionRow->user)->name ?: $subscriptionRow->user_id }}</td>
                        <td>{{ optional($subscriptionRow->type)->name ?: '—' }}</td>
                        <td>{{ $subscriptionRow->isActive() ? 'Active' : ucfirst((string) $subscriptionRow->status) }}</td>
                        <td>
                            @if(\Illuminate\Support\Facades\Schema::hasColumn('journal_user_subscriptions', 'amount') && $subscriptionRow->amount !== null)
                                {{ strtoupper((string) ($subscriptionRow->currency ?: '')) }} {{ number_format((float) $subscriptionRow->amount, 2) }}
                            @else
                                —
                            @endif
                        </td>
                        <td>{{ optional($subscriptionRow->ends_at)->format('Y-m-d') ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-muted">No member subscriptions yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
