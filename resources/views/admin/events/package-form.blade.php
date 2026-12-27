@extends('admin.layout.app')
@section('title', 'Edit package')
@section('content')
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-10">
        <h2>Edit package</h2>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.events.index') }}">Events</a></li>
            <li><a href="{{ route('admin.events.packages.index') }}">Package library</a></li>
            <li class="active"><strong>{{ $template->name }}</strong></li>
        </ol>
    </div>
</div>
<div class="wrapper wrapper-content">
    @if($errors->any())
        <div class="alert alert-danger"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif
    <div class="ibox">
        <div class="ibox-content">
            <form method="POST" action="{{ route('admin.events.packages.templates.update', $template->id) }}">
                @csrf
                @method('PUT')
                <div class="row">
                    <div class="col-md-2 form-group">
                        <label>Kind</label>
                        <select name="kind" class="form-control js-type-find">
                            <option value="sponsor" @selected(old('kind', $template->kind) === 'sponsor')>Sponsorship</option>
                            <option value="exhibitor" @selected(old('kind', $template->kind) === 'exhibitor')>Exhibitor</option>
                        </select>
                    </div>
                    <div class="col-md-4 form-group"><label>Name</label><input name="name" class="form-control" required value="{{ old('name', $template->name) }}"></div>
                    <div class="col-md-2 form-group">
                        <label>Currency</label>
                        <select name="currency" class="form-control js-type-find">
                            @foreach(\App\Models\Event::CURRENCIES as $c)
                                <option @selected(old('currency', $template->currency) === $c)>{{ $c }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 form-group"><label>Amount</label><input type="number" step="0.01" min="0" name="amount" class="form-control" value="{{ old('amount', $template->amount) }}"></div>
                    <div class="col-md-2 form-group"><label>Sequence</label><input type="number" min="0" name="sort_order" class="form-control" value="{{ old('sort_order', $template->sort_order) }}"></div>
                </div>
                <div class="form-group"><label>Features</label><textarea name="features" class="form-control text-editor" rows="8">{{ old('features', $template->features) }}</textarea></div>
                <label><input type="checkbox" name="is_active" value="1" {{ old('is_active', $template->is_active) ? 'checked' : '' }}> Active</label>
                <div style="margin-top:12px;">
                    <button class="btn btn-primary btn-sm">Save package</button>
                    <a href="{{ route('admin.events.packages.index') }}" class="btn btn-white btn-sm">Back</a>
                </div>
            </form>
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
