<script>
(function () {
    function parseHours(value) {
        var match = String(value || '').match(/-?\d+(?:\.\d+)?/);
        if (!match) return null;
        var hours = parseFloat(match[0]);
        return isFinite(hours) && hours >= 0 ? hours : null;
    }

    function formatCredit(value) {
        var rounded = Math.round(value * 100) / 100;
        if (Math.abs(rounded - Math.round(rounded)) < 0.001) {
            return String(Math.round(rounded));
        }
        return String(rounded);
    }

    function creditsFromHours(hours) {
        var minutes = hours * 60;
        return {
            cpd: formatCredit(minutes / 60),
            cpe: formatCredit(minutes / 50)
        };
    }

    function bindCreditFields(root) {
        var scope = root || document;
        var hoursInput = scope.querySelector('.js-cert-total-hours');
        var cpdInput = scope.querySelector('.js-cert-cpd-credits');
        var cpeInput = scope.querySelector('.js-cert-cpe-credits');
        if (!hoursInput || !cpdInput || !cpeInput || hoursInput.dataset.creditBound === '1') {
            return;
        }
        hoursInput.dataset.creditBound = '1';
        var cpdEdited = cpdInput.value.trim() !== '';
        var cpeEdited = cpeInput.value.trim() !== '';

        function recalc(force) {
            var hours = parseHours(hoursInput.value);
            if (hours === null) return;
            var calc = creditsFromHours(hours);
            if (force || !cpdEdited || cpdInput.value.trim() === '') {
                cpdInput.value = calc.cpd;
                cpdEdited = false;
            }
            if (force || !cpeEdited || cpeInput.value.trim() === '') {
                cpeInput.value = calc.cpe;
                cpeEdited = false;
            }
        }

        hoursInput.addEventListener('input', function () { recalc(true); });
        hoursInput.addEventListener('change', function () { recalc(true); });
        cpdInput.addEventListener('input', function () { cpdEdited = true; });
        cpeInput.addEventListener('input', function () { cpeEdited = true; });

        if (hoursInput.value.trim() !== '' && (cpdInput.value.trim() === '' || cpeInput.value.trim() === '')) {
            recalc(false);
        }
    }

    window.berkeleyBindCertificateCredits = bindCreditFields;
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { bindCreditFields(document); });
    } else {
        bindCreditFields(document);
    }
})();
</script>
