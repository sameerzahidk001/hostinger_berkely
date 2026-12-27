<div class="ibox" id="applications">
    <div class="ibox-title">
        <h5>Registrations</h5>
        <span class="pull-right text-muted">
            @if(method_exists($event, 'registrationsEnabled') && ! $event->registrationsEnabled())
                Off
            @else
                Enabled:
                {{ collect($event->enabledApplyOptions())->keys()->map(fn ($k) => \App\Models\EventApplication::typeLabel($k))->implode(', ') ?: 'none' }}
            @endif
        </span>
    </div>
    <div class="ibox-content">
        @php $apps = $event->applications ?? collect(); @endphp
        @forelse($apps as $app)
            <div style="border:1px solid #e7eaec;padding:12px;margin-bottom:12px;">
                <div class="row">
                    <div class="col-md-6">
                        <strong>{{ optional($app->user)->name ?: 'User #'.$app->user_id }}</strong>
                        <div class="text-muted">{{ optional($app->user)->email }}</div>
                        <div style="margin-top:6px;">
                            <span class="label label-primary">{{ \App\Models\EventApplication::typeLabel($app->apply_as) }}</span>
                            <span class="label label-{{ $app->status === 'approved' ? 'primary' : ($app->status === 'pending' ? 'warning' : 'default') }}">{{ ucfirst($app->status) }}</span>
                            <span class="label label-info">{{ $app->feeLabel() }}</span>
                            <span class="label label-default">{{ ucfirst($app->payment_status ?: 'pending') }}</span>
                        </div>
                        @if(optional($app->package)->name)
                            <div class="text-muted" style="margin-top:4px;">Package: {{ $app->package->name }}</div>
                        @endif
                        @if($app->job_title || $app->organisation)
                            <div class="text-muted" style="margin-top:4px;">{{ collect([$app->job_title, $app->organisation])->filter()->implode(' · ') }}</div>
                        @endif
                        @if($app->message)
                            <p style="margin:8px 0 0;">{{ $app->message }}</p>
                        @endif
                    </div>
                    <div class="col-md-6">
                        <form method="POST" action="{{ route('admin.events.applications.update', [$event->id, $app->id]) }}">
                            @csrf @method('PUT')
                            <div class="form-group">
                                <label>Status</label>
                                <select name="status" class="form-control js-type-find">
                                    @foreach(\App\Models\EventApplication::STATUSES as $st)
                                        <option value="{{ $st }}" @selected($app->status === $st)>{{ ucfirst($st) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Payment</label>
                                <select name="payment_status" class="form-control js-type-find">
                                    @foreach(\App\Models\EventApplication::PAYMENT_STATUSES as $st)
                                        <option value="{{ $st }}" @selected(($app->payment_status ?: 'pending') === $st)>{{ ucfirst($st) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Manager note</label>
                                <textarea name="admin_note" class="form-control" rows="2">{{ $app->admin_note }}</textarea>
                            </div>
                            <button class="btn btn-primary btn-sm">Update application</button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <p class="text-muted mb-0">No registrations yet. Public register buttons appear only for options enabled above.</p>
        @endforelse
    </div>
</div>
