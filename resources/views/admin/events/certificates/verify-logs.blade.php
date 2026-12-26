@extends('admin.layout.app')
@section('title', 'Event certificate verify log')
@section('content')
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-8">
        <h2>Event certificate verify log</h2>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.events.hub') }}">Events Hub</a></li>
            <li><a href="{{ route('admin.events.certificates.index') }}">Certificates</a></li>
            <li class="active"><strong>Verify log</strong></li>
        </ol>
    </div>
    <div class="col-lg-4 text-right" style="padding-top:20px;">
        <a href="{{ route('admin.events.certificates.index') }}" class="btn btn-white">Certificates</a>
    </div>
</div>
<div class="wrapper wrapper-content">
    <div class="ibox">
        <div class="ibox-title"><h5>Public verification attempts</h5></div>
        <div class="ibox-content">
            <form method="GET" class="form-group">
                <div class="row">
                    <div class="col-sm-5">
                        <input type="search" name="search" class="form-control" value="{{ $filters['search'] }}" placeholder="Certification ID">
                    </div>
                    <div class="col-sm-3">
                        <select name="result" class="form-control js-type-find">
                            <option value="">All results</option>
                            <option value="valid" @selected($filters['result'] === 'valid')>Valid</option>
                            <option value="revoked" @selected($filters['result'] === 'revoked')>Revoked</option>
                            <option value="not_found" @selected($filters['result'] === 'not_found')>Not found</option>
                        </select>
                    </div>
                    <div class="col-sm-2">
                        <button class="btn btn-primary btn-block" type="submit">Filter</button>
                    </div>
                </div>
            </form>
            <div class="table-responsive">
                <table class="table table-striped table-bordered">
                    <thead>
                        <tr>
                            <th>When</th>
                            <th>Code</th>
                            <th>Result</th>
                            <th>Verifier</th>
                            <th>Organisation</th>
                            <th>Reason</th>
                            <th>IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rows as $row)
                            <tr>
                                <td>{{ optional($row->created_at)->format('d M Y H:i') ?: '—' }}</td>
                                <td><code>{{ $row->certificate_code ?: '—' }}</code></td>
                                <td>{{ $row->result ?: '—' }}</td>
                                <td>
                                    {{ $row->verifier_name ?: '—' }}
                                    <div class="text-muted small">{{ $row->verifier_email ?: '' }}</div>
                                </td>
                                <td>{{ $row->verifier_organization ?: '—' }}</td>
                                <td class="small">{{ $row->verifier_reason ?: '—' }}</td>
                                <td>{{ $row->ip ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7">No event certificate verification attempts logged yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $rows->links() }}
        </div>
    </div>
</div>
@include('admin.partials.type-find-selects')
@endsection
