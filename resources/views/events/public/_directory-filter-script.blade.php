<script>
(function () {
    if (window.eventDirectoryFilterBound) {
        return;
    }
    window.eventDirectoryFilterBound = true;
    function apply(shell) {
        var name = ((shell.querySelector('[data-filter-name]') || {}).value || '').trim().toLowerCase();
        var country = ((shell.querySelector('[data-filter-country]') || {}).value || '').trim().toLowerCase();
        var eventId = ((shell.querySelector('[data-filter-event]') || {}).value || '').trim();
        var shown = 0;
        shell.querySelectorAll('[data-directory-card]').forEach(function (card) {
            var cardName = card.getAttribute('data-name') || '';
            var countries = (card.getAttribute('data-countries') || '').split('|');
            var events = (card.getAttribute('data-events') || '').split(',');
            var ok = true;
            if (name && cardName.indexOf(name) === -1) ok = false;
            if (country && countries.indexOf(country) === -1) ok = false;
            if (eventId && events.indexOf(eventId) === -1) ok = false;
            card.style.display = ok ? '' : 'none';
            if (ok) shown++;
        });
        var empty = shell.querySelector('[data-directory-empty]');
        if (empty) empty.hidden = shown !== 0 || shell.querySelectorAll('[data-directory-card]').length === 0;
    }
    document.addEventListener('input', function (event) {
        var shell = event.target.closest('[data-event-directory]');
        if (shell) apply(shell);
    });
    document.addEventListener('change', function (event) {
        var shell = event.target.closest('[data-event-directory]');
        if (shell) apply(shell);
    });
    document.addEventListener('click', function (event) {
        var button = event.target.closest('[data-filter-clear]');
        if (!button) return;
        var shell = button.closest('[data-event-directory]');
        if (!shell) return;
        var name = shell.querySelector('[data-filter-name]');
        var country = shell.querySelector('[data-filter-country]');
        var eventSelect = shell.querySelector('[data-filter-event]');
        if (name) name.value = '';
        if (country) country.value = '';
        if (eventSelect) eventSelect.value = '';
        apply(shell);
    });
})();
</script>
