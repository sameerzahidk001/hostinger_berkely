@extends('admin.layout.app')
@section('title', 'Event reviews')
@section('content')
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-8">
        <h2>Event review comments</h2>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.events.hub') }}">Events Hub</a></li>
            <li class="active"><strong>Reviews</strong></li>
        </ol>
    </div>
</div>
<div class="wrapper wrapper-content">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    <div class="ibox">
        <div class="ibox-content">
            <form method="GET" class="form-inline" style="margin-bottom:12px;">
                <select name="published" class="form-control js-type-find">
                    <option value="">All</option>
                    <option value="0" @selected((string) $published === '0')>Pending</option>
                    <option value="1" @selected((string) $published === '1')>Approved</option>
                </select>
                <button class="btn btn-primary btn-sm" style="margin-left:8px;">Filter</button>
            </form>
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead>
                    <tr><th>ID</th><th>Date &amp; time</th><th>Event</th><th>User</th><th>Stars</th><th>Comment</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                    @forelse($rows as $row)
                        @php
                            $awaiting = $row->isAwaitingApproval();
                            $listStars = $awaiting ? $row->submittedStars() : $row->stars;
                            $listComment = $awaiting ? $row->submittedComment() : $row->comment;
                        @endphp
                        <tr>
                            <td>{{ $row->id }}</td>
                            <td>{{ optional($row->updated_at ?: $row->created_at)->format('d M Y, H:i') ?: '—' }}</td>
                            <td>{{ optional($row->event)->title }}</td>
                            <td>{{ optional($row->user)->name }}<br><small>{{ optional($row->user)->email }}</small></td>
                            <td>{{ $listStars }}/5</td>
                            <td style="max-width:360px;white-space:pre-line;">{{ $listComment }}</td>
                            <td>{{ $awaiting ? 'Pending' : 'Approved' }}</td>
                            <td>
                                <form method="POST" action="{{ route('admin.events.reviews.update', $row->id) }}" style="display:inline;">
                                    @csrf @method('PUT')
                                    <input type="hidden" name="is_published" value="{{ $awaiting ? 1 : 0 }}">
                                    <button class="btn btn-xs btn-primary">{{ $awaiting ? 'Approve' : 'Hide from public' }}</button>
                                </form>
                                <form method="POST" action="{{ route('admin.events.reviews.testimonial', $row->id) }}" style="display:inline;">
                                    @csrf
                                    <button class="btn btn-xs btn-white">Push to Testimonial</button>
                                </form>
                                <form method="POST" action="{{ route('admin.events.reviews.destroy', $row->id) }}" style="display:inline;" onsubmit="return confirm('Delete review?');">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-xs btn-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted">No reviews.</td></tr>
                    @endforelse
                    </tbody>
                </table>
                {{ $rows->links() }}
            </div>
        </div>
    </div>
</div>
@include('admin.partials.type-find-selects')
@endsection
