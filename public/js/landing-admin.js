(function() {
    'use strict';

    var sequence = Date.now();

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
        if (add) {
            add.addEventListener('click', function() { appendRow().querySelector('input[type=url]').focus(); });
        }
        picker.addEventListener('change', function() {
            Array.from(picker.files).forEach(appendRow);
            picker.value = '';
        });
        rows.addEventListener('click', function(event) {
            var remove = event.target.closest('[data-gallery-remove]');
            if (!remove) return;
            remove.closest('[data-gallery-row]').remove();
            save.disabled = !rows.children.length;
            (add || picker).focus();
        });
    });

    document.querySelectorAll('[data-gallery-delete]').forEach(function(form) {
        form.addEventListener('submit', function(event) {
            if (!window.confirm('این رسانه از گالری حذف شود؟ فایل بارگذاری‌شده روی سرور نیز پاک خواهد شد.')) {
                event.preventDefault();
            }
        });
    });
})();
