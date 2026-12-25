<style>
    .journal-char-count {
        margin: 4px 0 0;
        color: #6b7280;
        font-size: 12px;
        text-align: right;
    }
    .journal-char-count.is-full { color: #b45309; }
    .journal-char-warning {
        display: none;
        margin: 4px 0 0;
        color: #b91c1c;
        font-size: 12px;
    }
    .journal-char-warning.is-visible { display: block; }
</style>
<script>
(function () {
    function plainLen(html) {
        var tmp = document.createElement('div');
        tmp.innerHTML = html || '';
        return (tmp.textContent || tmp.innerText || '').replace(/\u00a0/g, ' ').length;
    }

    function maxOf(field) {
        return parseInt(field.getAttribute('data-maxlength') || field.getAttribute('maxlength') || '0', 10) || 0;
    }

    function metaHost(field) {
        var tags = field.closest ? field.closest('.tagsinput') : null;
        if (tags && tags.parentNode) {
            return tags.parentNode;
        }
        return field.parentNode;
    }

    function metaFor(field) {
        var wrap = metaHost(field);
        var key = field.id || field.name || '';
        var count = wrap.querySelector(':scope > .journal-char-count[data-for="' + key + '"]');
        var warning = wrap.querySelector(':scope > .journal-char-warning[data-for="' + key + '"]');
        var anchor = field.closest ? (field.closest('.tagsinput') || field.closest('.ck-editor') || field) : field;
        if (!count) {
            count = document.createElement('div');
            count.className = 'journal-char-count';
            count.setAttribute('data-for', key);
            if (anchor.nextSibling) {
                wrap.insertBefore(count, anchor.nextSibling);
            } else {
                wrap.appendChild(count);
            }
        }
        if (!warning) {
            warning = document.createElement('div');
            warning.className = 'journal-char-warning';
            warning.setAttribute('data-for', key);
            if (count.nextSibling) {
                wrap.insertBefore(warning, count.nextSibling);
            } else {
                wrap.appendChild(warning);
            }
        }
        return { count: count, warning: warning };
    }

    function setMeta(field, length, max, blocked) {
        var meta = metaFor(field);
        meta.count.textContent = length + ' / ' + max + ' characters';
        meta.count.classList.toggle('is-full', length >= max);
        meta.warning.textContent = 'Maximum ' + max + ' characters. You cannot add more.';
        meta.warning.classList.toggle('is-visible', !!blocked || length > max);
    }

    function attachField(field) {
        var max = maxOf(field);
        if (!max || field._journalCharBound) return;
        if (field.type === 'file' || field.type === 'hidden' || field.type === 'checkbox' || field.type === 'radio' || field.tagName === 'SELECT') return;
        if (field.classList.contains('text-editor')) return;
        if (field.closest && field.closest('.tagsinput')) return;
        field._journalCharBound = true;
        field.setAttribute('maxlength', String(max));
        var previous = field.value || '';
        var update = function (blocked) {
            setMeta(field, (field.value || '').length, max, blocked);
        };
        field.addEventListener('beforeinput', function (event) {
            if (!event.inputType || event.inputType.indexOf('delete') === 0 || event.inputType === 'historyUndo' || event.inputType === 'historyRedo') {
                return;
            }
            var current = field.value || '';
            var start = field.selectionStart == null ? current.length : field.selectionStart;
            var end = field.selectionEnd == null ? current.length : field.selectionEnd;
            var insert = event.data == null ? '' : String(event.data);
            if (event.inputType === 'insertFromPaste' || event.inputType === 'insertFromDrop') {
                return;
            }
            var nextLen = current.length - (end - start) + insert.length;
            if (nextLen > max && nextLen > current.length) {
                event.preventDefault();
                update(true);
            }
        });
        field.addEventListener('input', function () {
            var value = field.value || '';
            if (value.length > max && value.length > previous.length) {
                field.value = previous.length > max ? previous : value.slice(0, max);
                update(true);
            } else {
                previous = field.value || '';
                update(false);
            }
            previous = field.value || '';
        });
        update(false);
    }

    window.journalAttachCharLimits = function (root) {
        (root || document).querySelectorAll('input[data-maxlength], textarea[data-maxlength]').forEach(attachField);
    };

    window.journalBindEditorCharLimit = function (editor, field) {
        var max = maxOf(field);
        if (!editor || !field || !max) return;
        var lastGood = editor.getData() || '';
        var update = function (blocked) {
            setMeta(field, plainLen(editor.getData()), max, blocked);
        };
        editor.model.document.on('change:data', function () {
            var data = editor.getData() || '';
            var len = plainLen(data);
            var prevLen = plainLen(lastGood);
            if (len > max && len > prevLen) {
                editor.setData(lastGood);
                update(true);
                return;
            }
            lastGood = data;
            update(false);
        });
        update(false);
    };

    document.addEventListener('DOMContentLoaded', function () {
        window.journalAttachCharLimits(document);
    });
})();
</script>
