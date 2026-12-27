@extends('admin.layout.app')
@section('title', 'Package templates')
@section('content')
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-8">
        <h2>Sponsor / exhibitor packages</h2>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.events.index') }}">Events</a></li>
            <li class="active"><strong>Package library</strong></li>
        </ol>
    </div>
</div>
<div class="wrapper wrapper-content">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())
        <div class="alert alert-danger"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <div class="ibox">
        <div class="ibox-title"><h5>+ Add package</h5></div>
        <div class="ibox-content">
            <p class="text-muted">Create each package once here. On an event, choose the packages that apply.</p>
            <form method="POST" action="{{ route('admin.events.packages.templates.store') }}">
                @csrf
                <div class="row">
                    <div class="col-md-2 form-group">
                        <label>Kind</label>
                        <select name="kind" class="form-control js-type-find"><option value="sponsor">Sponsorship</option><option value="exhibitor">Exhibitor</option></select>
                    </div>
                    <div class="col-md-3 form-group"><label>Name</label><input name="name" class="form-control" required></div>
                    <div class="col-md-2 form-group">
                        <label>Currency</label>
                        <select name="currency" class="form-control js-type-find">@foreach(\App\Models\Event::CURRENCIES as $c)<option>{{ $c }}</option>@endforeach</select>
                    </div>
                    <div class="col-md-2 form-group"><label>Amount</label><input type="number" step="0.01" min="0" name="amount" class="form-control" value="0"></div>
                    <div class="col-md-2 form-group"><label>Sequence</label><input type="number" min="0" name="sort_order" class="form-control" value="{{ ((int) $templates->max('sort_order')) + 1 }}"></div>
                </div>
                <div class="form-group"><label>Features</label><textarea name="features" class="form-control text-editor" rows="6"></textarea></div>
                <button class="btn btn-primary btn-sm">Save package</button>
            </form>
        </div>
    </div>

    <div class="ibox">
        <div class="ibox-title"><h5>Package list</h5></div>
        <div class="ibox-content table-responsive">
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>Sequence</th>
                        <th>Kind</th>
                        <th>Name</th>
                        <th>Fee</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($templates as $tpl)
                        <tr>
                            <td>{{ $tpl->sort_order }}</td>
                            <td>{{ ucfirst($tpl->kind) }}</td>
                            <td>{{ $tpl->name }}</td>
                            <td>{{ $tpl->feeLabel() }}</td>
                            <td>{{ $tpl->is_active ? 'Active' : 'Disabled' }}</td>
                            <td>
                                <a href="{{ route('admin.events.packages.templates.edit', $tpl->id) }}" class="btn btn-white btn-xs">Edit</a>
                                <form method="POST" action="{{ route('admin.events.packages.templates.toggle', $tpl->id) }}" style="display:inline;">
                                    @csrf
                                    <button class="btn btn-{{ $tpl->is_active ? 'warning' : 'primary' }} btn-xs">{{ $tpl->is_active ? 'Disable' : 'Enable' }}</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-muted">No packages yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@include('admin.partials.type-find-selects')
@endsection
@push('script')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var textarea = document.querySelector('textarea[name="features"]');
    var form = textarea ? textarea.form : null;
    if (!form) return;
    form.addEventListener('submit', function () {
        var editable = form.querySelector('.ck-editor__editable');
        if (editable) {
            textarea.value = editable.innerHTML;
        }
    });
});
</script>
@endpush
