<style>
    .event-directory-find { position: relative; }
    .event-directory-find-list {
        position: absolute;
        left: 0;
        right: 0;
        top: calc(100% + 4px);
        max-height: 280px;
        overflow: auto;
        background: #fff;
        border: 1px solid #d1d5db;
        border-radius: 8px;
        z-index: 20;
        box-shadow: 0 10px 24px rgba(0, 4, 53, 0.12);
    }
    .event-directory-find-list button {
        display: block;
        width: 100%;
        border: 0;
        background: #fff;
        color: #000435;
        text-align: left;
        padding: 8px 10px;
        cursor: pointer;
    }
    .event-directory-find-list button:hover,
    .event-directory-find-list button.is-active { background: #1d4ed8; color: #fff; }
    .event-directory-pager {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        align-items: center;
        margin-top: 18px;
    }
    .event-directory-pager button {
        border: 1px solid #d1d5db;
        background: #fff;
        color: #000435;
        border-radius: 8px;
        padding: 6px 10px;
        cursor: pointer;
    }
    .event-directory-pager button[disabled] { opacity: .45; cursor: default; }
</style>
<script>
(function () {
    if (window.eventDirectoryFilterBound) {
        return;
    }
    window.eventDirectoryFilterBound = true;

    function eventFind(shell) {
        return shell.querySelector('[data-event-find]');
    }

    function closeFind(shell) {
        var list = shell.querySelector('[data-event-find-list]');
        if (list) list.hidden = true;
    }

    function filterFind(shell) {
        var box = eventFind(shell);
        if (!box) return;
        var input = box.querySelector('[data-event-find-input]');
        var query = ((input && input.value) || '').trim().toLowerCase();
        var selected = ((box.querySelector('[data-filter-event]') || {}).value || '');
        box.querySelectorAll('[data-event-find-list] button').forEach(function (button) {
            var title = (button.getAttribute('data-event-title') || '').toLowerCase();
            var id = button.getAttribute('data-event-id') || '';
            var show = query === '' || title.indexOf(query) !== -1 || (id === '' && 'all events'.indexOf(query) !== -1);
            button.hidden = !show;
            button.classList.toggle('is-active', id === selected);
        });
    }

    function apply(shell) {
        var name = ((shell.querySelector('[data-filter-name]') || {}).value || '').trim().toLowerCase();
        var country = ((shell.querySelector('[data-filter-country]') || {}).value || '').trim().toLowerCase();
        var eventId = ((shell.querySelector('[data-filter-event]') || {}).value || '').trim();
        var pageSize = parseInt(shell.getAttribute('data-directory-page-size') || '0', 10) || 0;
        var page = parseInt(shell.getAttribute('data-directory-page') || '1', 10) || 1;
        var matched = [];
        shell.querySelectorAll('[data-directory-card]').forEach(function (card) {
            var cardName = card.getAttribute('data-name') || '';
            var countries = (card.getAttribute('data-countries') || '').split('|');
            var events = (card.getAttribute('data-events') || '').split(',');
            var ok = true;
            if (name && cardName.indexOf(name) === -1) ok = false;
            if (country && countries.indexOf(country) === -1) ok = false;
            if (eventId && events.indexOf(eventId) === -1) ok = false;
            card.style.display = 'none';
            if (ok) matched.push(card);
        });
        var pages = pageSize > 0 ? Math.max(1, Math.ceil(matched.length / pageSize)) : 1;
        if (page > pages) page = pages;
        if (page < 1) page = 1;
        shell.setAttribute('data-directory-page', String(page));
        matched.forEach(function (card, index) {
            var onPage = pageSize <= 0 || (index >= (page - 1) * pageSize && index < page * pageSize);
            card.style.display = onPage ? '' : 'none';
        });
        var empty = shell.querySelector('[data-directory-empty]');
        if (empty) empty.hidden = matched.length !== 0 || shell.querySelectorAll('[data-directory-card]').length === 0;
        renderPager(shell, matched.length, page, pages, pageSize);
    }

    function renderPager(shell, total, page, pages, pageSize) {
        var pager = shell.querySelector('[data-directory-pager]');
        if (!pager) return;
        if (pageSize <= 0 || total <= pageSize) {
            pager.hidden = true;
            pager.innerHTML = '';
            return;
        }
        pager.hidden = false;
        pager.innerHTML = '';
        var prev = document.createElement('button');
        prev.type = 'button';
        prev.textContent = 'Previous';
        prev.disabled = page <= 1;
        prev.setAttribute('data-directory-page-to', String(page - 1));
        pager.appendChild(prev);
        var label = document.createElement('span');
        label.textContent = 'Page ' + page + ' of ' + pages;
        pager.appendChild(label);
        var next = document.createElement('button');
        next.type = 'button';
        next.textContent = 'Next';
        next.disabled = page >= pages;
        next.setAttribute('data-directory-page-to', String(page + 1));
        pager.appendChild(next);
    }

    document.addEventListener('input', function (event) {
        var shell = event.target.closest('[data-event-directory]');
        if (!shell) return;
        if (event.target.matches('[data-event-find-input]')) {
            var hidden = shell.querySelector('[data-filter-event]');
            if (hidden) hidden.value = '';
            filterFind(shell);
            var list = shell.querySelector('[data-event-find-list]');
            if (list) list.hidden = false;
            shell.setAttribute('data-directory-page', '1');
            apply(shell);
            return;
        }
        shell.setAttribute('data-directory-page', '1');
        apply(shell);
    });
    document.addEventListener('change', function (event) {
        var shell = event.target.closest('[data-event-directory]');
        if (shell) {
            shell.setAttribute('data-directory-page', '1');
            apply(shell);
        }
    });
    document.addEventListener('focusin', function (event) {
        var shell = event.target.closest('[data-event-directory]');
        if (!shell || !event.target.matches('[data-event-find-input]')) return;
        filterFind(shell);
        var list = shell.querySelector('[data-event-find-list]');
        if (list) list.hidden = false;
    });
    document.addEventListener('click', function (event) {
        var pageButton = event.target.closest('[data-directory-page-to]');
        if (pageButton) {
            var pageShell = pageButton.closest('[data-event-directory]');
            if (pageShell) {
                pageShell.setAttribute('data-directory-page', pageButton.getAttribute('data-directory-page-to') || '1');
                apply(pageShell);
                pageShell.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
            return;
        }
        var choice = event.target.closest('[data-event-find-list] button');
        if (choice) {
            var choiceShell = choice.closest('[data-event-directory]');
            if (!choiceShell) return;
            var hidden = choiceShell.querySelector('[data-filter-event]');
            var input = choiceShell.querySelector('[data-event-find-input]');
            if (hidden) hidden.value = choice.getAttribute('data-event-id') || '';
            if (input) input.value = (choice.getAttribute('data-event-id') || '') === '' ? '' : (choice.getAttribute('data-event-title') || '');
            closeFind(choiceShell);
            choiceShell.setAttribute('data-directory-page', '1');
            apply(choiceShell);
            return;
        }
        document.querySelectorAll('[data-event-directory]').forEach(function (shell) {
            if (!shell.contains(event.target)) closeFind(shell);
        });
        var button = event.target.closest('[data-filter-clear]');
        if (!button) return;
        var shell = button.closest('[data-event-directory]');
        if (!shell) return;
        var name = shell.querySelector('[data-filter-name]');
        var country = shell.querySelector('[data-filter-country]');
        var eventSelect = shell.querySelector('[data-filter-event]');
        var eventInput = shell.querySelector('[data-event-find-input]');
        if (name) name.value = '';
        if (country) country.value = '';
        if (eventSelect) eventSelect.value = '';
        if (eventInput) eventInput.value = '';
        closeFind(shell);
        shell.setAttribute('data-directory-page', '1');
        apply(shell);
    });
    document.querySelectorAll('[data-event-directory][data-directory-page-size]').forEach(apply);
})();
</script>
