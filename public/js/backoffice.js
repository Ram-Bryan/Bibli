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

    document.querySelectorAll('[data-confirm-book-delete]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            var title = form.dataset.confirmBookDelete;
            if (!window.confirm('Supprimer « ' + title + ' » ? Cette action est irréversible.')) {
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

    document.querySelectorAll('[data-category-select]').forEach(function (select) {
        var grid = select.closest('.book-fields-grid');
        var wrapper = grid ? grid.querySelector('[data-custom-category]') : null;
        if (!wrapper) return;
        var input = wrapper.querySelector('input');
        var update = function () {
            var visible = select.value === '__nouvelle__';
            wrapper.hidden = !visible;
            if (input) {
                input.disabled = !visible;
                input.required = visible;
                input.placeholder = visible
                    ? 'Saisir une nouvelle catégorie'
                    : 'Choisissez « Nouvelle catégorie… » pour en créer une';
            }
            if (visible && document.activeElement === select) input.focus();
            if (!visible && input) input.value = '';
        };
        select.addEventListener('change', update);
        update();
    });
});
