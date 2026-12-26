@extends('admin.layout.app')
@section('title', 'Event companies')
@section('content')
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-8">
        <h2>Companies</h2>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.home') }}">Home</a></li>
            <li><a href="{{ route('admin.events.hub') }}">Events Hub</a></li>
            <li class="active"><strong>Companies</strong></li>
        </ol>
    </div>
    <div class="col-lg-4" style="text-align:right;padding-top:18px;">
        <a href="{{ route('admin.events.companies.create') }}" class="btn btn-primary btn-sm">+ Add company</a>
    </div>
</div>
<div class="wrapper wrapper-content">
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">
            <ul style="margin:0;padding-left:18px;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="ibox">
        <div class="ibox-title"><h5>Company list</h5></div>
        <div class="ibox-content">
            <p class="text-muted">Add each company once, with its logo, name, link, and short bio. On an event, choose the company and where it appears.</p>
            <form method="GET" action="{{ route('admin.events.companies.index') }}" class="form-inline" style="margin-bottom:12px;">
                <input type="text" name="q" value="{{ $search }}" class="form-control" placeholder="Search company name or website" style="min-width:280px;">
                <button class="btn btn-white btn-sm">Search</button>
                @if($search !== '')
                    <a href="{{ route('admin.events.companies.index') }}" class="btn btn-link btn-sm">Clear</a>
                @endif
            </form>
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th style="width:90px;">Logo</th>
                            <th>Company name</th>
                            <th>Website</th>
                            <th>Short bio</th>
                            <th style="width:140px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($companies as $company)
                            <tr>
                                <td>{{ $company->id }}</td>
                                <td>
                                    @if($company->logoUrl())
                                        <img src="{{ $company->logoUrl() }}" alt="" style="max-height:40px;max-width:80px;object-fit:contain;">
                                    @endif
                                </td>
                                <td>
                                    <a href="{{ route('admin.events.companies.edit', $company->id) }}">{{ $company->company_name }}</a>
                                </td>
                                <td>
                                    @if($company->websiteHref())
                                        <a href="{{ $company->websiteHref() }}" target="_blank" rel="noopener">{{ $company->website_url }}</a>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td>{{ \Illuminate\Support\Str::limit($company->bioText(), 80) ?: '—' }}</td>
                                <td>
                                    <a href="{{ route('admin.events.companies.edit', $company->id) }}" class="btn btn-primary btn-xs">Edit</a>
                                    <form method="POST" action="{{ route('admin.events.companies.destroy', $company->id) }}" style="display:inline;" onsubmit="return confirm('Remove this company from the list?');">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-danger btn-xs">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-muted">No companies yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $companies->links() }}
        </div>
    </div>
</div>
@endsection
