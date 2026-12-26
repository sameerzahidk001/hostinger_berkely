@once
@push('style')
<style>
    .js-type-find-wrap { position: relative; width: 100%; }
    .js-type-find-wrap select.js-type-find {
        position: absolute;
        left: 0;
        top: 0;
        width: 1px;
        height: 1px;
        opacity: 0;
        pointer-events: none;
    }
    .js-type-find-search {
        width: 100%;
        box-sizing: border-box;
        border: 1px solid #d1d5db;
        border-radius: 10px;
        padding: 8px 28px 8px 10px;
        margin: 0;
        font-size: 14px;
        background: #fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath fill='%236b7280' d='M1 1l5 5 5-5'/%3E%3C/svg%3E") no-repeat right 10px center;
    }
    .js-type-find-list {
        display: none;
        position: absolute;
        left: 0;
        right: 0;
        top: calc(100% + 4px);
        z-index: 40;
        max-height: 220px;
        overflow: auto;
        margin: 0;
        padding: 4px 0;
        list-style: none;
        background: #fff;
        border: 1px solid #d1d5db;
        border-radius: 10px;
        box-shadow: 0 10px 24px rgba(0,4,53,0.12);
    }
    .js-type-find-wrap.is-open .js-type-find-list { display: block; }
    .js-type-find-list li {
        padding: 8px 10px;
        cursor: pointer;
        font-size: 14px;
        color: #111827;
    }
    .js-type-find-list li:hover,
    .js-type-find-list li.is-active { background: #eef2ff; }
    .js-type-find-list li.is-empty { color: #6b7280; cursor: default; }
</style>
@endpush
@push('script')
<script>
(function () {
    function selectedLabel(select) {
        var opt = select.options[select.selectedIndex];
        return opt ? (opt.text || '') : '';
    }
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
        search.value = selectedLabel(select);
        var list = document.createElement('ul');
        list.className = 'js-type-find-list';
        wrap.appendChild(search);
        wrap.appendChild(list);
        wrap.appendChild(select);

        function optionRows() {
            return Array.prototype.slice.call(select.options);
        }
        function render(needle) {
            var query = (needle || '').toLowerCase();
            list.innerHTML = '';
            var shown = 0;
            optionRows().forEach(function (opt) {
                var hay = ((opt.text || '') + ' ' + (opt.value || '')).toLowerCase();
                if (query !== '' && hay.indexOf(query) === -1) return;
                var item = document.createElement('li');
                item.textContent = opt.text || '';
                item.dataset.value = opt.value;
                if (opt.value === select.value) item.className = 'is-active';
                item.addEventListener('mousedown', function (event) {
                    event.preventDefault();
                    select.value = opt.value;
                    search.value = opt.text || '';
                    wrap.classList.remove('is-open');
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                });
                list.appendChild(item);
                shown++;
            });
            if (!shown) {
                var empty = document.createElement('li');
                empty.className = 'is-empty';
                empty.textContent = 'No match';
                list.appendChild(empty);
            }
        }
        function openList() {
            wrap.classList.add('is-open');
            render(search.value === selectedLabel(select) ? '' : search.value);
        }
        search.addEventListener('focus', openList);
        search.addEventListener('click', openList);
        search.addEventListener('input', function () {
            wrap.classList.add('is-open');
            render(search.value);
        });
        search.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                var first = list.querySelector('li[data-value]');
                if (first) first.dispatchEvent(new Event('mousedown'));
            }
            if (event.key === 'Escape') {
                wrap.classList.remove('is-open');
                search.value = selectedLabel(select);
            }
        });
        search.addEventListener('blur', function () {
            setTimeout(function () {
                wrap.classList.remove('is-open');
                search.value = selectedLabel(select);
            }, 120);
        });
        select.addEventListener('change', function () {
            search.value = selectedLabel(select);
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
