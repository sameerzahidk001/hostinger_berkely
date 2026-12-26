@php
    $cardConfig = is_array($cardConfig ?? null) ? $cardConfig : [];
    $heading = trim((string) ($cardConfig['title'] ?? 'Journal register'));
    $cardIntro = trim((string) ($cardConfig['description'] ?? ''));
    $registerAction = function_exists('path_register_url') ? path_register_url('journal') : url('/journal/register');
    $loginUrl = function_exists('path_login_url') ? path_login_url('journal') : url('/journal/login');
    $countries = collect();
    $roleId = null;
    try {
        if (class_exists(\App\Models\Country::class)) {
            $countries = \App\Models\Country::query()->orderBy('name')->get(['iso_code', 'name']);
        }
        if (class_exists(\App\Services\JournalRoleService::class)) {
            \App\Services\JournalRoleService::ensureRoles();
        }
        $roleId = optional(\App\Models\Role::where('name', 'journal_author')->first())->id;
    } catch (\Throwable $e) {
        $countries = collect();
    }
    $professions = class_exists(\App\Support\JournalRegistrationOptions::class) ? \App\Support\JournalRegistrationOptions::professions() : [];
    $specializations = class_exists(\App\Support\JournalRegistrationOptions::class) ? \App\Support\JournalRegistrationOptions::specializations() : [];
    $workSettings = class_exists(\App\Support\JournalRegistrationOptions::class) ? \App\Support\JournalRegistrationOptions::workSettings() : [];
    $alertOptions = class_exists(\App\Support\JournalRegistrationOptions::class) ? \App\Support\JournalRegistrationOptions::alertOptions() : [];
    $marketingOptions = class_exists(\App\Support\JournalRegistrationOptions::class) ? \App\Support\JournalRegistrationOptions::marketingOptions() : [];
@endphp
@include('journal.public._form-card-styles')
<div class="journal-form-shell">
    <div class="journal-form-card">
        <div class="journal-form-note" style="margin-bottom:14px;">
            <p style="margin:0 0 8px;font-weight:700;">Already registered with <a href="{{ url('/') }}" target="_blank" rel="noopener">Berkeley School of Business</a> or <a href="{{ url('/events') }}" target="_blank" rel="noopener">Berkeley Events</a>?</p>
            <p style="margin:0;">You can <a href="{{ $loginUrl }}">Sign In</a> to Berkeley Journal using your existing login credentials. Otherwise, please sign up below to create a new account.</p>
        </div>
        @if($heading !== '')
            <h2>{{ $heading }}</h2>
        @endif
        @if($cardIntro !== '')
            <div class="journal-form-note">{!! function_exists('render_cms_html') ? render_cms_html($cardIntro) : e($cardIntro) !!}</div>
        @endif
        @if(auth()->check())
            <p class="journal-form-note">You are signed in.</p>
            <a class="journal-form-btn" href="{{ route('journal.dashboard') }}">Journal Dashboard</a>
        @else
            <form method="POST" action="{{ $registerAction }}">
                @csrf
                <input type="hidden" name="path_prefix" value="journal">
                @if($roleId)
                    <input type="hidden" name="role" value="{{ $roleId }}">
                @endif
                <div class="journal-form-grid">
                    <div>
                        <label for="journal-reg-name">Your Fullname *</label>
                        <input id="journal-reg-name" type="text" name="name" value="{{ old('name') }}" required>
                        @error('name')<p class="journal-form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="journal-reg-email">Email Address *</label>
                        <input id="journal-reg-email" type="email" name="email" value="{{ old('email') }}" required>
                        @error('email')<p class="journal-form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="journal-reg-mobile">Mobile Number *</label>
                        <input id="journal-reg-mobile" type="tel" name="mobile_number" value="{{ old('mobile_number') }}" required>
                        @error('mobile_number')<p class="journal-form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="journal-reg-country">Country/region *</label>
                        <select id="journal-reg-country" name="country" required>
                            <option value="">Please select a country/region.</option>
                            @foreach($countries as $country)
                                <option value="{{ $country->iso_code }}" @selected(old('country') === $country->iso_code)>{{ $country->name }}</option>
                            @endforeach
                        </select>
                        @error('country')<p class="journal-form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="journal-reg-profession">Profession *</label>
                        <select id="journal-reg-profession" name="profession" required>
                            <option value="">Please select a profession.</option>
                            @foreach($professions as $profession)
                                <option value="{{ $profession }}" @selected(old('profession') === $profession)>{{ $profession }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="journal-reg-specialization">Specialization *</label>
                        <select id="journal-reg-specialization" name="specialization" required>
                            <option value="">Please select a specialization.</option>
                            @foreach($specializations as $specialization)
                                <option value="{{ $specialization }}" @selected(old('specialization') === $specialization)>{{ $specialization }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="journal-reg-work">Work setting *</label>
                        <select id="journal-reg-work" name="work_setting" required>
                            <option value="">Please select a work setting.</option>
                            @foreach($workSettings as $workSetting)
                                <option value="{{ $workSetting }}" @selected(old('work_setting') === $workSetting)>{{ $workSetting }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="journal-reg-password">Password *</label>
                        <input id="journal-reg-password" type="password" name="password" required>
                        @error('password')<p class="journal-form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="journal-reg-password2">Confirm Password *</label>
                        <input id="journal-reg-password2" type="password" name="password_confirmation" required>
                    </div>
                </div>
                <p class="journal-form-note">Receive Berkeley Press journal email alerts</p>
                @foreach($alertOptions as $alertKey => $alertLabel)
                    <label style="display:flex;align-items:center;gap:8px;font-weight:500;">
                        <input type="checkbox" name="alert_prefs[]" value="{{ $alertKey }}" @checked(in_array($alertKey, (array) old('alert_prefs', []), true))>
                        {{ $alertLabel }}
                    </label>
                @endforeach
                <p class="journal-form-note" style="margin-top:12px;">I wish to receive special offers and promotions from:</p>
                @foreach($marketingOptions as $mKey => $mLabel)
                    <label style="display:flex;align-items:flex-start;gap:8px;font-weight:500;">
                        <input type="checkbox" name="marketing_prefs[]" value="{{ $mKey }}" @checked(in_array($mKey, (array) old('marketing_prefs', []), true))>
                        {{ $mLabel }}
                    </label>
                @endforeach
                <label style="display:flex;align-items:flex-start;gap:8px;font-weight:500;margin:12px 0;">
                    <input type="checkbox" name="terms" value="1" required @checked(old('terms'))>
                    I agree to the <a href="{{ url('/journal/terms-of-use') }}" target="_blank" rel="noopener">Terms of Use</a> and <a href="{{ url('/journal/privacy-policy') }}" target="_blank" rel="noopener">Privacy policy</a>.
                </label>
                @error('terms')<p class="journal-form-error">{{ $message }}</p>@enderror
                @error('role')<p class="journal-form-error">{{ $message }}</p>@enderror
                <button type="submit">Complete Registration</button>
            </form>
        @endif
    </div>
</div>
