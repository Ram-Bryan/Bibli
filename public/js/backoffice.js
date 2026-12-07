document.addEventListener('DOMContentLoaded', function () {
    document.body.classList.add('js-enabled');

    document.querySelectorAll('[data-role-form]').forEach(function (form) {
        var select = form.querySelector('[data-initial-value]');
        var button = form.querySelector('.role-save');
        if (!select || !button) return;

        var update = function () {
            var changed = select.value !== select.dataset.initialValue;
            button.classList.toggle('role-changed', changed);
        };
        select.addEventListener('change', update);
        update();
    });

    document.querySelectorAll('[data-confirm-delete]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            var name = form.dataset.confirmDelete;
            if (!window.confirm('Supprimer le compte de ' + name + ' ? Cette action est irréversible.')) {
                event.preventDefault();
            }
        });
    });

    document.querySelectorAll('form[data-submit-label]').forEach(function (form) {
        form.addEventListener('submit', function () {
            var button = form.querySelector('button[type="submit"]');
            if (!button) return;
            button.disabled = true;
            button.textContent = form.dataset.submitLabel || 'Enregistrement…';
        });
    });
});
