(function() {
    'use strict';

    var sequence = Date.now();

    document.querySelectorAll('[data-media-order-form]').forEach(function(form) {
        var list = form.querySelector('[data-media-order-list]');
        var status = form.querySelector('[data-media-order-status]');
        if (!list) return;

        function refreshOrder() {
            Array.from(list.children).forEach(function(row, index) {
                row.querySelector('[data-media-order-position]').textContent = index + 1;
                row.querySelector('[data-media-move="first"]').disabled = index === 0;
                row.querySelector('[data-media-move="up"]').disabled = index === 0;
                row.querySelector('[data-media-move="down"]').disabled = index === list.children.length - 1;
                row.querySelector('[data-media-order-controls]').hidden = false;
            });
        }

        list.addEventListener('click', function(event) {
            var button = event.target.closest('[data-media-move]');
            if (!button || button.disabled) return;

            var row = button.closest('[data-media-order-item]');
            var move = button.dataset.mediaMove;
            if (move === 'first') list.prepend(row);
            else if (move === 'up') row.previousElementSibling.before(row);
            else row.nextElementSibling.after(row);

            refreshOrder();
            var focus = button.disabled ? row.querySelector('[data-media-move]:enabled') : button;
            focus?.focus();
            status.textContent = row.querySelector('[data-media-order-label]').textContent + '، جایگاه ' + row.querySelector('[data-media-order-position]').textContent;
        });

        refreshOrder();
    });

    document.querySelectorAll('[data-gallery-editor]').forEach(function(form) {
        var rows = form.querySelector('[data-gallery-rows]');
        var template = form.querySelector('[data-gallery-row-template]');
        var picker = form.querySelector('[data-gallery-pick]');
        var add = form.querySelector('[data-gallery-add]');
        var save = form.querySelector('[data-gallery-save]');

        function appendRow(file) {
            var row = template.content.firstElementChild.cloneNode(true);
            sequence += 1;
            row.querySelectorAll('input').forEach(function(input) {
                input.name = input.name.replace('__row__', 'new-' + sequence);
            });
            if (file) {
                var transfer = new DataTransfer();
                transfer.items.add(file);
                row.querySelector('input[type=file]').files = transfer.files;
            }
            rows.appendChild(row);
            save.disabled = false;

            return row;
        }

        form.querySelector('[data-gallery-controls]').hidden = false;
        save.disabled = !rows.children.length;
        add.addEventListener('click', function() { appendRow().querySelector('[data-gallery-source]').focus(); });
        picker.addEventListener('change', function() {
            Array.from(picker.files).forEach(appendRow);
            picker.value = '';
        });
        rows.addEventListener('click', function(event) {
            var remove = event.target.closest('[data-gallery-remove]');
            if (!remove) return;
            remove.closest('[data-gallery-row]').remove();
            save.disabled = !rows.children.length;
            add.focus();
        });
    });

    document.querySelectorAll('[data-landing-media-delete]').forEach(function(form) {
        form.addEventListener('submit', function(event) {
            if (!window.confirm('این رسانه از صفحهٔ اصلی حذف شود؟ اگر فایل برای صفحهٔ اصلی آپلود شده باشد و اسلاید دیگری از آن استفاده نکند، فایل از سرور هم پاک می‌شود.')) {
                event.preventDefault();
            }
        });
    });
})();
