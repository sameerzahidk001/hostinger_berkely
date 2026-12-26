@extends('admin.layout.app')

@section('title', $row->exists ? 'Edit Path Branding' : 'Add Path Branding')

@section('content')
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-10">
        <h2>{{ $row->exists ? 'Edit Path Branding' : 'Add Path Branding' }}</h2>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.home') }}">Home</a></li>
            <li><a href="{{ route('admin.path-branding.index') }}">Path Branding</a></li>
            <li class="active"><strong>{{ $row->exists ? 'Edit' : 'Add' }}</strong></li>
        </ol>
    </div>
</div>

<div class="wrapper wrapper-content">
    @if($errors->any())
        <div class="alert alert-danger">
            <ul style="margin:0;padding-left:18px;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    @if(session('fail'))
        <div class="alert alert-danger">{{ session('fail') }}</div>
    @endif
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="ibox">
        <div class="ibox-content">
            <form method="POST"
                  action="{{ $row->exists ? route('admin.path-branding.update', $row->id) : route('admin.path-branding.store') }}"
                  enctype="multipart/form-data">
                @csrf
                @if($row->exists)
                    @method('PUT')
                @endif

                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Name</label>
                        <input type="text" name="name" class="form-control"
                               value="{{ old('name', $row->name) }}"
                               placeholder="Academic Journal" required>
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Path prefix</label>
                        <input type="text" name="path_prefix" class="form-control"
                               value="{{ old('path_prefix', $row->path_prefix) }}"
                               placeholder="journal" required>
                        <span class="help-block">
                            Applies to <code>/journal</code> and every page under
                            <code>/journal/...</code>
                        </span>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Menu group</label>
                        <select name="menu_group" class="form-control">
                            <option value="">— Use main site menu —</option>
                            @foreach($menuGroups as $group)
                                <option value="{{ $group }}" {{ old('menu_group', $row->menu_group) === $group ? 'selected' : '' }}>
                                    {{ $group }}
                                </option>
                            @endforeach
                        </select>
                        <span class="help-block">Create the journal menu under Settings → Menu, then select it here.</span>
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Home URL for logo click</label>
                        <input type="text" name="home_url" class="form-control"
                               value="{{ old('home_url', $row->home_url) }}"
                               placeholder="/journal">
                    </div>
                </div>

                <hr>
                <h3 style="margin-top:8px;">Invoice company details</h3>
                <p class="text-muted">Used on invoices and receipts for this path. Consulting page-fee invoices use the Consulting logo, these details, and Consulting T&amp;C.</p>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Invoice company name</label>
                        <input type="text" name="invoice_company_name" class="form-control"
                               value="{{ old('invoice_company_name', $row->invoice_company_name) }}"
                               placeholder="Berkeley Consulting">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Invoice address</label>
                        <input type="text" name="invoice_address" class="form-control"
                               value="{{ old('invoice_address', $row->invoice_address) }}"
                               placeholder="Company address">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label>Invoice phone</label>
                        <input type="text" name="invoice_phone" class="form-control"
                               value="{{ old('invoice_phone', $row->invoice_phone) }}"
                               placeholder="+971 ...">
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Invoice email</label>
                        <input type="email" name="invoice_email" class="form-control"
                               value="{{ old('invoice_email', $row->invoice_email) }}"
                               placeholder="consulting@eduberkeley.com">
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Invoice website</label>
                        <input type="text" name="invoice_website" class="form-control"
                               value="{{ old('invoice_website', $row->invoice_website) }}"
                               placeholder="www.eduberkeley.com/consulting">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-12 form-group">
                        <label>Invoice footer line</label>
                        <input type="text" name="invoice_footer" class="form-control"
                               value="{{ old('invoice_footer', $row->invoice_footer) }}"
                               placeholder="Optional footer address or contact line">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Sending email address</label>
                        <input type="email" name="mail_from_address" class="form-control"
                               value="{{ old('mail_from_address', $row->mail_from_address) }}"
                               placeholder="journals@eduberkeley.com">
                        <span class="help-block">Emails for this path are sent from this address. Leave empty to use Email SMTP Setting. Set this brand’s SMTP username and password in Email SMTP Setting.</span>
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Sending email name</label>
                        <input type="text" name="mail_from_name" class="form-control"
                               value="{{ old('mail_from_name', $row->mail_from_name) }}"
                               placeholder="Berkeley Journal">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Logo image</label>
                        <input type="file" name="logo_file" class="form-control" accept="image/png,image/jpeg,image/webp,image/svg+xml,.png,.jpg,.jpeg,.webp,.svg">
                        <p class="help-block">
                            Prefer a clean PNG with transparent background (max 300KB).
                            Logos are stored as-is (no GD recompress). If the live header still looks jagged or black-backed, re-upload a fresh file here — the old corrupted file stays until replaced.
                        </p>
                        @if($row->logoUrl())
                            <div style="margin-top:10px;">
                                <img src="{{ $row->logoUrl() }}" alt="Current logo" style="max-height:60px;max-width:220px;object-fit:contain;background:#f5f5f5;padding:6px;">
                                <div><a href="{{ $row->logoUrl() }}" target="_blank" rel="noopener">View current logo</a></div>
                            </div>
                        @endif
                    </div>
                    <div class="col-md-6 form-group">
                        <label style="display:block;">Status</label>
                        <label class="checkbox-inline" style="padding-left:0;">
                            <input type="checkbox" name="is_active" value="1" {{ old('is_active', $row->is_active ? 1 : 0) ? 'checked' : '' }}>
                            Active
                        </label>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Login / Register hero image</label>
                        <input type="file" name="login_hero_file" class="form-control" accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp">
                        <p class="help-block">
                            Side banner on Sign in and Register for this path (e.g. <code>/events/login</code>). JPG/PNG/WebP up to 4MB.
                        </p>
                        @if($row->loginHeroUrl())
                            <div style="margin-top:10px;">
                                <img src="{{ $row->loginHeroUrl() }}" alt="Current login hero" style="max-height:120px;max-width:100%;object-fit:cover;background:#f5f5f5;">
                                <div><a href="{{ $row->loginHeroUrl() }}" target="_blank" rel="noopener">View current hero</a></div>
                                <label class="checkbox-inline" style="display:block;margin-top:8px;padding-left:0;">
                                    <input type="checkbox" name="remove_login_hero" value="1"> Remove custom hero (use default)
                                </label>
                            </div>
                        @endif
                    </div>
                </div>

                <hr>
                <h3 style="margin-top:8px;">Path footer (optional)</h3>
                <p class="text-muted">Enable a custom footer for this path (e.g. <code>/journal</code>) including social links and WhatsApp. Other paths like <code>/events</code> can use the same setup later.</p>

                <div class="row">
                    <div class="col-md-6 form-group">
                        <label class="checkbox-inline" style="padding-left:0;">
                            <input type="checkbox" name="custom_footer" value="1" {{ old('custom_footer', $row->custom_footer ? 1 : 0) ? 'checked' : '' }}>
                            Use custom footer for this path
                        </label>
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Footer menu group</label>
                        <select name="footer_menu_group" class="form-control">
                            <option value="">— Same as header menu group —</option>
                            @foreach($menuGroups as $group)
                                <option value="{{ $group }}" {{ old('footer_menu_group', $row->footer_menu_group) === $group ? 'selected' : '' }}>
                                    {{ $group }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Footer logo</label>
                        <input type="file" name="footer_logo_file" class="form-control" accept="image/png,image/jpeg,image/webp,image/svg+xml,.png,.jpg,.jpeg,.webp,.svg">
                        <p class="help-block">Used only in this path’s footer. Leave empty to keep the current footer logo. After Save, the file box returns to “No file chosen”; the saved logo appears below. PNG, JPG, WebP or SVG, max 300KB.</p>
                        @if(trim((string) ($row->footer_logo ?? '')) !== '')
                            <div style="margin-top:10px;">
                                @if($row->customFooterLogoUrl())
                                    <img src="{{ $row->customFooterLogoUrl() }}" alt="Current footer logo" style="max-height:60px;max-width:220px;object-fit:contain;background:#111;padding:6px;">
                                    <div><a href="{{ $row->customFooterLogoUrl() }}" target="_blank" rel="noopener">View current footer logo</a></div>
                                @else
                                    <p class="help-block" style="margin-bottom:6px;">Saved footer logo: {{ $row->footer_logo }}</p>
                                @endif
                                <label class="checkbox-inline" style="display:block;margin-top:8px;padding-left:0;">
                                    <input type="checkbox" name="remove_footer_logo" value="1"> Remove footer logo
                                </label>
                            </div>
                        @else
                            <p class="help-block" style="margin-top:8px;">No footer logo saved yet. The footer is using the header logo.</p>
                        @endif
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-12 form-group">
                        <label>Footer copyright</label>
                        <input type="text" name="footer_copyright" class="form-control"
                               value="{{ old('footer_copyright', $row->footer_copyright) }}"
                               placeholder="Copyright © {{ date('Y') }} Berkeley Press | Journal">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 form-group">
                        <label>Footer background</label>
                        <input type="text" name="footer_bg" class="form-control" value="{{ old('footer_bg', $row->footer_bg) }}" placeholder="#0e0e0e">
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Footer text colour</label>
                        <input type="text" name="footer_text_color" class="form-control" value="{{ old('footer_text_color', $row->footer_text_color) }}" placeholder="#8996a0">
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Footer title colour</label>
                        <input type="text" name="footer_title_color" class="form-control" value="{{ old('footer_title_color', $row->footer_title_color) }}" placeholder="#ffffff">
                    </div>
                </div>

                @php
                    $social = old('footer_social', is_array($row->footer_social) ? $row->footer_social : []);
                    $waRows = old('wa_url') !== null
                        ? collect(old('wa_label', []))->map(fn ($label, $i) => ['label' => $label, 'url' => old('wa_url.' . $i)])
                        : collect(is_array($row->footer_whatsapp) ? $row->footer_whatsapp : []);
                    while ($waRows->count() < 3) {
                        $waRows->push(['label' => '', 'url' => '']);
                    }
                @endphp

                <h4>Footer widgets</h4>
                <p class="text-muted">These widgets belong to this path only. The main eduberkeley.com widgets stay under Settings → Widgets.</p>
                @php
                    $pathWidgets = old('widget_title') !== null
                        ? collect(old('widget_title', []))->map(fn ($title, $i) => [
                            'title' => $title,
                            'description' => old('widget_description.' . $i),
                            'menu' => old('widget_menu.' . $i),
                        ])
                        : collect(method_exists($row, 'footerWidgets') ? $row->footerWidgets() : []);
                    while ($pathWidgets->count() < 4) {
                        $pathWidgets->push(['title' => '', 'description' => '', 'menu' => '']);
                    }
                @endphp
                @foreach($pathWidgets->take(4) as $i => $widget)
                    <div class="ibox" style="margin-bottom:12px;">
                        <div class="ibox-title"><h5>Widget {{ $i + 1 }}</h5></div>
                        <div class="ibox-content">
                            <div class="row">
                                <div class="col-md-6 form-group">
                                    <label>Title</label>
                                    <input type="text" name="widget_title[]" class="form-control" value="{{ $widget['title'] ?? '' }}">
                                </div>
                                <div class="col-md-6 form-group">
                                    <label>Menu group</label>
                                    <select name="widget_menu[]" class="form-control">
                                        <option value="">— No menu —</option>
                                        @foreach($menuGroups as $group)
                                            <option value="{{ $group }}" {{ ($widget['menu'] ?? '') === $group ? 'selected' : '' }}>{{ $group }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-12 form-group">
                                    <label>Description</label>
                                    <textarea name="widget_description[]" class="form-control" rows="3">{{ $widget['description'] ?? '' }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach

                <h4>Social media URLs</h4>
                <div class="row">
                    @foreach(['facebook','twitter','instagram','linkedin','youtube','tiktok'] as $platform)
                        <div class="col-md-4 form-group">
                            <label>{{ ucfirst($platform) }}</label>
                            <input type="text" name="footer_social[{{ $platform }}_url]" class="form-control"
                                   value="{{ $social[$platform . '_url'] ?? '' }}"
                                   placeholder="https://">
                        </div>
                    @endforeach
                </div>

                <h4>WhatsApp buttons</h4>
                @foreach($waRows->take(3) as $i => $wa)
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label>Label {{ $i + 1 }}</label>
                            <input type="text" name="wa_label[]" class="form-control" value="{{ $wa['label'] ?? '' }}"
                                   placeholder="{{ $i === 0 ? 'USA & CANADA' : ($i === 1 ? 'UK & EUROPE' : 'MIDDLE EAST & AFRICA') }}">
                        </div>
                        <div class="col-md-8 form-group">
                            <label>WhatsApp URL {{ $i + 1 }}</label>
                            <input type="text" name="wa_url[]" class="form-control" value="{{ $wa['url'] ?? '' }}" placeholder="https://wa.me/...">
                        </div>
                    </div>
                @endforeach

                <div class="form-group" style="margin-top:12px;">
                    <button type="submit" class="btn btn-primary">Save</button>
                    <a href="{{ route('admin.path-branding.index') }}" class="btn btn-white">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
