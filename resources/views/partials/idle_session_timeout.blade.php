{{-- Auto-logout after 15 minutes idle. Warn 2 minutes before so the user can resume or leave. --}}
@php
    $idleMinutes = 15;
    $warnSeconds = 120;
    $idleMs = $idleMinutes * 60 * 1000;
    $warnMs = $warnSeconds * 1000;
    $isAdminIdle = Auth::guard('admin')->check();
    $pingUrl = $pingUrl ?? ($isAdminIdle
        ? route('admin.session.ping')
        : route('session.ping'));
    $loginUrl = $loginUrl ?? ($isAdminIdle
        ? route('admin.login', ['session_expired' => 1])
        : (function_exists('path_login_url')
            ? path_login_url() . (str_contains(path_login_url(), '?') ? '&' : '?') . 'session_expired=1'
            : route('login', ['session_expired' => 1])));
@endphp
<style>
    #lms-idle-overlay {
        display: none;
        position: fixed;
        inset: 0;
        z-index: 200000;
        background: rgba(20, 28, 40, .55);
        align-items: center;
        justify-content: center;
        padding: 16px;
    }
    #lms-idle-overlay.is-open {
        display: flex !important;
    }
    #lms-idle-dialog {
        width: 100%;
        max-width: 420px;
        background: #fff;
        border-radius: 8px;
        box-shadow: 0 12px 40px rgba(0,0,0,.28);
        padding: 22px 22px 18px;
        font-family: inherit;
        color: #1f2d3d;
    }
    #lms-idle-dialog h3 {
        margin: 0 0 8px;
        font-size: 18px;
        font-weight: 700;
    }
    #lms-idle-dialog p {
        margin: 0 0 8px;
        font-size: 14px;
        line-height: 1.45;
        color: #4a5568;
    }
    #lms-idle-count {
        font-weight: 700;
        color: #c0392b;
        font-variant-numeric: tabular-nums;
    }
    #lms-idle-actions {
        display: flex;
        gap: 10px;
        justify-content: flex-end;
        margin-top: 16px;
    }
    #lms-idle-actions button {
        border: 0;
        border-radius: 4px;
        padding: 8px 14px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
    }
    #lms-idle-leave { background: #eef1f4; color: #334155; }
    #lms-idle-resume { background: #1ab394; color: #fff; }
    #lms-idle-signin { background: #e6a60b; color: #000435; display: none; }
    #lms-idle-overlay.is-ended #lms-idle-leave,
    #lms-idle-overlay.is-ended #lms-idle-resume { display: none; }
    #lms-idle-overlay.is-ended #lms-idle-signin { display: inline-block; }
    #lms-idle-overlay.is-ended #lms-idle-countdown-line { display: none; }
</style>
<div id="lms-idle-overlay" role="dialog" aria-modal="true" aria-labelledby="lms-idle-title" aria-hidden="true">
    <div id="lms-idle-dialog">
        <h3 id="lms-idle-title">Session about to end</h3>
        <p id="lms-idle-body">You have been idle. Unsaved page edits will be lost if this session ends.</p>
        <p id="lms-idle-countdown-line">Ends in <span id="lms-idle-count">2:00</span>.</p>
        <div id="lms-idle-actions">
            <button type="button" id="lms-idle-leave">Leave session</button>
            <button type="button" id="lms-idle-resume">Resume session</button>
            <button type="button" id="lms-idle-signin">Sign in again</button>
        </div>
    </div>
</div>
<script>
(function () {
    var idleLimitMs = {{ $idleMs }};
    var warnMs = {{ $warnMs }};
    var logoutUrl = @json($logoutUrl ?? url('/login'));
    var loginUrl = @json($loginUrl);
    var pingUrl = @json($pingUrl);
    var lastActivity = Date.now();
    var timer = null;
    var ignoreActivity = false;
    var warningOpen = false;
    var sessionEnded = false;
    var countdownTimer = null;
    var redirectTimer = null;
    var ckBound = {};

    var overlay = document.getElementById('lms-idle-overlay');
    var titleEl = document.getElementById('lms-idle-title');
    var bodyEl = document.getElementById('lms-idle-body');
    var countEl = document.getElementById('lms-idle-count');
    var resumeBtn = document.getElementById('lms-idle-resume');
    var leaveBtn = document.getElementById('lms-idle-leave');
    var signinBtn = document.getElementById('lms-idle-signin');

    function goToLogin() {
        window.location.href = loginUrl;
    }

    function endSessionQuietly() {
        // Best-effort server logout (may 401 if already expired — still show popup + login).
        try {
            if (logoutUrl && navigator.sendBeacon) {
                navigator.sendBeacon(logoutUrl);
            } else if (logoutUrl && window.fetch) {
                fetch(logoutUrl, {
                    method: 'GET',
                    credentials: 'same-origin',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    keepalive: true
                }).catch(function () {});
            }
        } catch (e) {}
    }

    function showSessionEnded() {
        if (sessionEnded) return;
        sessionEnded = true;
        warningOpen = true;
        hideCountdownOnly();
        if (overlay) {
            overlay.classList.add('is-open', 'is-ended');
            overlay.setAttribute('aria-hidden', 'false');
        }
        if (titleEl) titleEl.textContent = 'Session expired';
        if (bodyEl) {
            bodyEl.textContent = 'Your session timed out due to inactivity. Please sign in again to continue.';
        }
        endSessionQuietly();
        if (signinBtn) {
            try { signinBtn.focus(); } catch (e) {}
        }
        if (redirectTimer) clearTimeout(redirectTimer);
        // Keep the popup visible, then land on login with the same message.
        redirectTimer = setTimeout(goToLogin, 4000);
    }

    function isViewingMaterial() {
        var viewer = document.getElementById('smViewerBackdrop');
        if (viewer && viewer.classList.contains('open')) {
            return true;
        }
        var media = document.querySelectorAll('video, audio');
        for (var i = 0; i < media.length; i++) {
            if (!media[i].paused && !media[i].ended) {
                return true;
            }
        }
        return false;
    }

    function remainingMs() {
        return idleLimitMs - (Date.now() - lastActivity);
    }

    function formatRemain(ms) {
        var s = Math.max(0, Math.ceil(ms / 1000));
        var m = Math.floor(s / 60);
        var r = s % 60;
        return m + ':' + (r < 10 ? '0' : '') + r;
    }

    function hideCountdownOnly() {
        if (countdownTimer) {
            clearInterval(countdownTimer);
            countdownTimer = null;
        }
    }

    function hideWarning() {
        warningOpen = false;
        if (overlay) {
            overlay.classList.remove('is-open', 'is-ended');
            overlay.setAttribute('aria-hidden', 'true');
        }
        hideCountdownOnly();
        if (titleEl) titleEl.textContent = 'Session about to end';
        if (bodyEl) {
            bodyEl.textContent = 'You have been idle. Unsaved page edits will be lost if this session ends.';
        }
    }

    function showWarning() {
        if (sessionEnded || warningOpen || !overlay) return;
        warningOpen = true;
        overlay.classList.add('is-open');
        overlay.classList.remove('is-ended');
        overlay.setAttribute('aria-hidden', 'false');
        pingSession();
        if (countEl) countEl.textContent = formatRemain(remainingMs());
        if (countdownTimer) clearInterval(countdownTimer);
        countdownTimer = setInterval(function () {
            var left = remainingMs();
            if (countEl) countEl.textContent = formatRemain(left);
            if (left <= 0) {
                showSessionEnded();
            }
        }, 250);
        if (resumeBtn) {
            try { resumeBtn.focus(); } catch (e) {}
        }
    }

    function resumeSession() {
        if (sessionEnded) return;
        hideWarning();
        lastActivity = Date.now();
        pingSession();
        scheduleCheck();
    }

    function markActivity() {
        if (ignoreActivity || warningOpen || sessionEnded) return;
        lastActivity = Date.now();
        scheduleCheck();
    }

    function scheduleCheck() {
        if (sessionEnded) return;
        if (timer) clearTimeout(timer);
        var left = remainingMs();
        if (left <= 0) {
            timer = setTimeout(checkIdle, 250);
            return;
        }
        var untilWarn = left - warnMs;
        timer = setTimeout(checkIdle, Math.max(250, untilWarn > 0 ? untilWarn : left));
    }

    function checkIdle() {
        if (sessionEnded) return;
        if (isViewingMaterial()) {
            lastActivity = Date.now();
            hideWarning();
            pingSession();
            scheduleCheck();
            return;
        }
        var left = remainingMs();
        if (left <= 0) {
            showSessionEnded();
            return;
        }
        if (left <= warnMs) {
            showWarning();
        }
        scheduleCheck();
    }

    function pingSession() {
        if (!pingUrl || sessionEnded) return;
        fetch(pingUrl, {
            method: 'GET',
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        }).then(function (res) {
            if (res && (res.status === 401 || res.status === 419)) {
                showSessionEnded();
            }
        }).catch(function () {});
    }

    function onUserReturn() {
        if (sessionEnded) return;
        ignoreActivity = true;
        checkIdle();
        ignoreActivity = false;
        if (!sessionEnded && isViewingMaterial()) {
            markActivity();
        }
    }

    function bindCkeditor() {
        if (!window.CKEDITOR || !CKEDITOR.instances) return;
        Object.keys(CKEDITOR.instances).forEach(function (name) {
            if (ckBound[name]) return;
            var inst = CKEDITOR.instances[name];
            if (!inst) return;
            ckBound[name] = true;
            inst.on('key', markActivity);
            inst.on('change', markActivity);
            inst.on('focus', markActivity);
        });
    }

    ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart', 'click', 'input'].forEach(function (evt) {
        document.addEventListener(evt, markActivity, { passive: true, capture: true });
    });

    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) {
            onUserReturn();
        }
    });
    window.addEventListener('focus', onUserReturn);

    if (resumeBtn) resumeBtn.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        resumeSession();
    });
    if (leaveBtn) leaveBtn.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        showSessionEnded();
    });
    if (signinBtn) signinBtn.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        if (redirectTimer) clearTimeout(redirectTimer);
        goToLogin();
    });

    // Intercept in-app clicks after the session already ended so we show the popup
    // instead of a silent jump to the login page.
    document.addEventListener('click', function (e) {
        if (!sessionEnded) return;
        var a = e.target && e.target.closest ? e.target.closest('a, button, [type="submit"]') : null;
        if (!a) return;
        if (a.id === 'lms-idle-signin') return;
        e.preventDefault();
        e.stopPropagation();
        if (redirectTimer) clearTimeout(redirectTimer);
        goToLogin();
    }, true);

    // After long idle (near/past warn window), verify session before navigating.
    // Prevents a silent redirect to login when the server session already died.
    document.addEventListener('click', function (e) {
        if (sessionEnded || warningOpen) return;
        if ((Date.now() - lastActivity) < (warnMs * 0.5)) return;
        var a = e.target && e.target.closest ? e.target.closest('a[href]') : null;
        if (!a || a.id === 'lms-idle-signin') return;
        var href = a.getAttribute('href') || '';
        if (!href || href.charAt(0) === '#' || href.indexOf('javascript:') === 0) return;
        if (a.target === '_blank' || a.hasAttribute('download')) return;
        if (!pingUrl) return;

        e.preventDefault();
        e.stopPropagation();
        fetch(pingUrl, {
            method: 'GET',
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        }).then(function (res) {
            if (!res || res.status === 401 || res.status === 419) {
                showSessionEnded();
                return;
            }
            window.location.href = a.href;
        }).catch(function () {
            window.location.href = a.href;
        });
    }, true);

    setInterval(function () {
        bindCkeditor();
        if (sessionEnded) return;
        if (isViewingMaterial()) {
            lastActivity = Date.now();
            hideWarning();
            pingSession();
        }
        checkIdle();
    }, 30000);

    bindCkeditor();
    if (window.CKEDITOR) {
        CKEDITOR.on('instanceReady', bindCkeditor);
    }
    markActivity();
})();
</script>
