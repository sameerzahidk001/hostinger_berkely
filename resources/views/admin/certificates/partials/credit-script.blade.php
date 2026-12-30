<script>
(function () {
    function parseDurationMinutes(value) {
        var raw = String(value || '').trim();
        if (!raw) return null;
        var clock = raw.match(/(\d+)\s*:\s*(\d{1,2})/);
        if (clock) return (parseInt(clock[1], 10) * 60) + Math.min(59, parseInt(clock[2], 10));
        var hours = 0;
        var minutes = 0;
        var found = false;
        var hourMatch = raw.match(/(\d+(?:\.\d+)?)\s*(?:hours?|hrs?|h)\b/i);
        var minuteMatch = raw.match(/(\d+)\s*(?:minutes?|mins?|m)\b/i);
        if (hourMatch) {
            hours = parseFloat(hourMatch[1]);
            found = true;
        }
        if (minuteMatch) {
            minutes = parseInt(minuteMatch[1], 10);
            found = true;
        }
        if (found) return Math.round((hours * 60) + minutes);
        if (/^\d+(?:\.\d+)?$/.test(raw)) return Math.round(parseFloat(raw) * 60);
        return null;
    }

    function formatDuration(totalMinutes) {
        var hours = Math.floor(totalMinutes / 60);
        var minutes = totalMinutes % 60;
        var text = hours + (hours === 1 ? ' Hour' : ' Hours');
        if (minutes > 0) {
            text += ' ' + minutes + (minutes === 1 ? ' Minute' : ' Minutes');
        }
        return text;
    }

    function formatCredit(value) {
        var rounded = Math.round(value * 100) / 100;
        if (Math.abs(rounded - Math.round(rounded)) < 0.001) {
            return String(Math.round(rounded));
        }
        return String(rounded);
    }

    function bindCreditFields(root) {
        var scope = root || document;
        var hoursInput = scope.querySelector('.js-cert-total-hours');
        var hourPart = scope.querySelector('.js-cert-hour-part');
        var minutePart = scope.querySelector('.js-cert-minute-part');
        var cpdInput = scope.querySelector('.js-cert-cpd-credits');
        var cpeInput = scope.querySelector('.js-cert-cpe-credits');
        if (!hoursInput || !cpdInput || !cpeInput || hoursInput.dataset.creditBound === '1') {
            return;
        }
        hoursInput.dataset.creditBound = '1';
        var cpdEdited = cpdInput.value.trim() !== '';
        var cpeEdited = cpeInput.value.trim() !== '';

        function syncPartsFromHidden() {
            if (!hourPart || !minutePart) return;
            var total = parseDurationMinutes(hoursInput.value);
            if (total === null) return;
            if (hourPart.value.trim() === '') hourPart.value = String(Math.floor(total / 60));
            if (minutePart.value.trim() === '') minutePart.value = String(total % 60);
        }

        function currentMinutes() {
            if (hourPart && minutePart) {
                var hours = parseInt(hourPart.value || '0', 10);
                var minutes = parseInt(minutePart.value || '0', 10);
                if (!isFinite(hours) || hours < 0) hours = 0;
                if (!isFinite(minutes) || minutes < 0) minutes = 0;
                if (minutes > 59) minutes = 59;
                var hourRaw = String(hourPart.value || '').trim();
                var minuteRaw = String(minutePart.value || '').trim();
                if (hourRaw === '' && (minuteRaw === '' || minuteRaw === '0')) return null;
                return (hours * 60) + minutes;
            }
            return parseDurationMinutes(hoursInput.value);
        }

        function recalc(force) {
            var total = currentMinutes();
            if (total === null) return;
            hoursInput.value = formatDuration(total);
            var cpd = formatCredit(total / 60);
            var cpe = formatCredit(total / 50);
            if (force || !cpdEdited || cpdInput.value.trim() === '') {
                cpdInput.value = cpd;
                cpdEdited = false;
            }
            if (force || !cpeEdited || cpeInput.value.trim() === '') {
                cpeInput.value = cpe;
                cpeEdited = false;
            }
        }

        syncPartsFromHidden();
        if (hourPart) {
            hourPart.addEventListener('input', function () { recalc(true); });
            hourPart.addEventListener('change', function () { recalc(true); });
        }
        if (minutePart) {
            minutePart.addEventListener('input', function () { recalc(true); });
            minutePart.addEventListener('change', function () { recalc(true); });
        }
        hoursInput.addEventListener('input', function () {
            syncPartsFromHidden();
            recalc(true);
        });
        cpdInput.addEventListener('input', function () { cpdEdited = true; });
        cpeInput.addEventListener('input', function () { cpeEdited = true; });

        if (currentMinutes() !== null && (cpdInput.value.trim() === '' || cpeInput.value.trim() === '')) {
            recalc(false);
        } else if (currentMinutes() !== null) {
            hoursInput.value = formatDuration(currentMinutes());
        }

        var form = hoursInput.form;
        if (form) {
            form.addEventListener('submit', function () { recalc(false); });
        }
    }

    window.berkeleyBindCertificateCredits = bindCreditFields;
    window.berkeleySetCertificateDuration = function (value) {
        var hidden = document.querySelector('.js-cert-total-hours');
        if (!hidden) return;
        hidden.value = value || '';
        hidden.dispatchEvent(new Event('input'));
    };
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { bindCreditFields(document); });
    } else {
        bindCreditFields(document);
    }
})();
</script>
