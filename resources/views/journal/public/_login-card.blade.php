@php
    $cardConfig = is_array($cardConfig ?? null) ? $cardConfig : [];
    $heading = trim((string) ($cardConfig['title'] ?? 'Journal sign in'));
    $cardIntro = trim((string) ($cardConfig['description'] ?? ''));
    $loginAction = function_exists('path_login_url') ? path_login_url('journal') : url('/journal/login');
    $registerUrl = function_exists('path_register_url') ? path_register_url('journal') : url('/journal/register');
    if (! session()->has('login_captcha_answer')) {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $code = '';
        for ($i = 0; $i < 5; $i++) {
            $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        session(['login_captcha_answer' => $code]);
        session()->forget(['login_captcha_a', 'login_captcha_b']);
    }
@endphp
@include('journal.public._form-card-styles')
<div class="journal-form-shell">
    <div class="journal-form-card">
        @if($heading !== '')
            <h2>{{ $heading }}</h2>
        @endif
        @if($cardIntro !== '')
            <div class="journal-form-note">{!! function_exists('render_cms_html') ? render_cms_html($cardIntro) : e($cardIntro) !!}</div>
        @endif
        @if(auth()->check())
            <p class="journal-form-note">You are signed in.</p>
            <a class="journal-form-btn" href="{{ route('journal.dashboard') }}">Journal Dashboard</a>
            <div style="margin-top:16px;">
                @include('auth._cross-path-note', ['crossPath' => 'journal'])
            </div>
        @else
            <form method="POST" action="{{ $loginAction }}">
                @csrf
                <input type="hidden" name="path_prefix" value="journal">
                <label for="journal-login-email">Email Address</label>
                <input id="journal-login-email" type="email" name="email" value="{{ old('email') }}" placeholder="Enter a valid email address" required autocomplete="email">
                @error('email')<p class="journal-form-error">{{ $message }}</p>@enderror
                <label for="journal-login-password">Password</label>
                <input id="journal-login-password" type="password" name="password" placeholder="Enter password" required autocomplete="current-password">
                @error('password')<p class="journal-form-error">{{ $message }}</p>@enderror
                <label for="journal-login-captcha">Captcha</label>
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:12px;">
                    <img id="journal-login-captcha-img" src="{{ route('login.captcha') }}?t={{ time() }}" alt="Captcha" width="140" height="40" style="border:1px solid #d1d5db;background:#f5f7fa;">
                    <button type="button" id="journal-login-captcha-refresh" style="background:#fff;color:#000435;border:1px solid #d1d5db;padding:8px 10px;">↻</button>
                    <input id="journal-login-captcha" type="text" name="captcha" maxlength="8" placeholder="Enter code" required autocomplete="off" style="max-width:140px;margin:0;">
                </div>
                @error('captcha')<p class="journal-form-error">{{ $message }}</p>@enderror
                <label style="display:flex;align-items:center;gap:8px;font-weight:500;margin-bottom:12px;">
                    <input type="checkbox" name="chk" value="1"> Remember me
                </label>
                <button type="submit">Sign in</button>
                <p class="journal-form-note" style="margin-top:12px;">
                    <a href="{{ route('password.request') }}">Forgot Password?</a>
                    · Don't have an account? <a href="{{ $registerUrl }}">Register</a>
                </p>
            </form>
            <div style="margin-top:16px;">
                @include('auth._cross-path-note', ['crossPath' => 'journal'])
            </div>
            <script>
                (function () {
                    var img = document.getElementById('journal-login-captcha-img');
                    var btn = document.getElementById('journal-login-captcha-refresh');
                    if (!img || !btn) return;
                    btn.addEventListener('click', function () {
                        img.src = @json(route('login.captcha')) + '?refresh=1&t=' + Date.now();
                    });
                })();
            </script>
        @endif
    </div>
</div>
