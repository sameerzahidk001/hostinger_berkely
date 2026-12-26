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
    <style>
        .jp-pkg-grid {
            display:flex;
            flex-wrap:wrap;
            justify-content:center;
            gap:22px;
            padding:8px 0 12px;
        }
        .jp-pkg-card {
            width:100%;
            max-width:320px;
            background:#fff;
            border:1px solid #e5e7eb;
            border-radius:22px;
            box-shadow:0 14px 32px rgba(0,4,53,0.14);
            padding:24px 20px 18px;
            text-align:center;
            box-sizing:border-box;
        }
        .jp-pkg-card h3 { margin:0 0 8px; color:#000435; font-size:20px; }
        .jp-pkg-meta { margin:0 0 6px; color:#4b5563; font-size:13px; }
        .jp-pkg-total { margin:12px 0 14px; color:#000435; font-size:20px; font-weight:700; }
        .jp-pkg-actions { display:flex; justify-content:center; gap:8px; }
    </style>
    <div class="ibox">
        <div class="ibox-title"><h5>Publishing packages</h5></div>
        <div class="ibox-content">
            <div class="jp-pkg-grid">
                @forelse($rows as $row)
                    <article class="jp-pkg-card">
                        <h3>{{ $row->name }}</h3>
                        <p class="jp-pkg-meta">ID {{ $row->id }} · {{ $row->paceLabel() }}</p>
                        <p class="jp-pkg-meta">Target Review {{ $row->targetReviewLabel() }}</p>
                        <p class="jp-pkg-meta">Submission fee: {{ number_format((float) $row->processing_fee, 2) }} {{ $row->currencyCode() }}</p>
                        <p class="jp-pkg-meta">Processing fee: {{ number_format((float) $row->publishing_fee, 2) }} {{ $row->currencyCode() }}</p>
                        <p class="jp-pkg-total">{{ number_format($row->totalAmount(), 2) }} {{ $row->currencyCode() }}</p>
                        <p class="jp-pkg-meta">Order {{ $row->sort_order }} · {{ $row->is_active ? 'Active' : 'Hidden' }}</p>
                        <div class="jp-pkg-actions">
                            <a href="{{ route('admin.journal.publishing-packages.edit', $row->id) }}" class="btn btn-primary btn-xs">Edit</a>
                            <form method="POST" action="{{ route('admin.journal.publishing-packages.destroy', $row->id) }}" onsubmit="return confirm('Remove publishing package?');" style="display:inline;">
                                @csrf @method('DELETE')
                                <button class="btn btn-danger btn-xs">Delete</button>
                            </form>
                        </div>
                    </article>
                @empty
                    <p class="text-center text-muted">No publishing packages yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
