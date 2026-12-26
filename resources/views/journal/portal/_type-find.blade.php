@once
@push('style')
<style>
    .js-type-find-wrap { position: relative; width: 100%; }
    .js-type-find-search {
        width: 100%;
        box-sizing: border-box;
        border: 1px solid #d1d5db;
        border-radius: 10px;
        padding: 8px 10px;
        margin: 0 0 6px;
        font-size: 14px;
    }
</style>
@endpush
@push('script')
<script>
(function () {
    function enhance(select) {
        if (!select || select.dataset.typeFindReady === '1' || select.multiple) return;
        select.dataset.typeFindReady = '1';
        var wrap = document.createElement('div');
        wrap.className = 'js-type-find-wrap';
        select.parentNode.insertBefore(wrap, select);
        var search = document.createElement('input');
        search.type = 'search';
        search.className = 'js-type-find-search';
        search.placeholder = select.getAttribute('data-placeholder') || 'Type to find';
        search.setAttribute('autocomplete', 'off');
        wrap.appendChild(search);
        wrap.appendChild(select);
        var options = Array.prototype.slice.call(select.options);
        search.addEventListener('input', function () {
            var needle = (search.value || '').toLowerCase();
            options.forEach(function (opt) {
                if (!opt.value) {
                    opt.hidden = false;
                    return;
                }
                var hay = ((opt.text || '') + ' ' + (opt.value || '')).toLowerCase();
                opt.hidden = needle !== '' && hay.indexOf(needle) === -1;
            });
        });
        search.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                var first = options.find(function (opt) { return opt.value && !opt.hidden; });
                if (first) {
                    select.value = first.value;
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                }
            }
        });
    }
    function init(root) {
        (root || document).querySelectorAll('select.js-type-find').forEach(enhance);
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { init(document); });
    } else {
        init(document);
    }
})();
</script>
@endpush
@endonce
