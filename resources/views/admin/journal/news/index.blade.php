@extends('admin.layout.app')
@section('title', 'Journal News & Events')
@section('content')
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-10"><h2>News &amp; events</h2></div>
    <div class="col-lg-2" style="text-align:right;padding-top:18px;">
        <a href="{{ route('admin.journal.news.create') }}" class="btn btn-primary btn-sm">+ Add</a>
    </div>
</div>
<div class="wrapper wrapper-content">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    <div class="ibox">
        <div class="ibox-title"><h5>News and events list</h5></div>
        <div class="ibox-content">
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th>Published Date</th>
                            <th style="width:150px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($rows as $row)
                        <tr>
                            <td><a href="{{ route('admin.journal.news.edit', $row->id) }}">{{ $row->title }}</a></td>
                            <td>{{ $row->type === 'event' ? 'Event' : 'News' }}</td>
                            <td>
                                @if($row->is_published)
                                    <span class="label label-primary">Published</span>
                                @else
                                    <span class="label label-default">Draft</span>
                                @endif
                            </td>
                            <td>{{ method_exists($row, 'publishedAtLabel') ? $row->publishedAtLabel() : (optional($row->published_at)->format('Y-m-d H:i') ?: '—') }}</td>
                            <td>
                                <a href="{{ route('admin.journal.news.edit', $row->id) }}" class="btn btn-primary btn-xs">Edit</a>
                                <form method="POST" action="{{ route('admin.journal.news.destroy', $row->id) }}" style="display:inline;" onsubmit="return confirm('Delete this item?');">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-danger btn-xs">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-muted">No news or events yet. Use + Add.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $rows->links() }}
        </div>
    </div>
</div>
@endsection
