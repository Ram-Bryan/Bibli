document.addEventListener('DOMContentLoaded', function () {
    var status = document.querySelector('[data-connection-status]');
    var message = document.querySelector('[data-connection-message]');
    var icon = document.querySelector('[data-connection-icon]');
    var hideTimer = null;

    if (!status || !message || !icon) return;

    var updateStatus = function (online, announceRecovery) {
        window.clearTimeout(hideTimer);

        if (online && !announceRecovery) {
            status.hidden = true;
            return;
        }

        status.hidden = false;
        status.classList.toggle('alert--warning', !online);
        status.classList.toggle('alert--success', online);
        icon.textContent = online ? 'wifi' : 'wifi_off';
        message.textContent = online
            ? 'Connexion rétablie.'
            : 'Connexion Internet indisponible. Vérifiez votre réseau.';

        if (online) {
            hideTimer = window.setTimeout(function () {
                status.hidden = true;
            }, 5000);
        }
    };

    updateStatus(navigator.onLine, false);
    window.addEventListener('offline', function () { updateStatus(false, false); });
    window.addEventListener('online', function () { updateStatus(true, true); });

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (event.defaultPrevented || !form.matches('form[method="post"][data-submit-label]')) return;
        if (form.dataset.networkSubmitting) {
            event.preventDefault();
            return;
        }

        event.preventDefault();
        form.dataset.networkSubmitting = '1';

        fetch(form.action, {
            method: 'POST',
            body: new FormData(form)
        }).then(function (response) {
            window.location.assign(response.url);
        }).catch(function () {
            form.dataset.networkSubmitting = 'failed';
            var feedback = form.querySelector('[data-network-error]');
            if (!feedback) {
                feedback = document.createElement('div');
                feedback.className = 'network-form-error alert alert--error';
                feedback.setAttribute('data-network-error', '');
                feedback.setAttribute('role', 'alert');
                form.prepend(feedback);
            }
            feedback.textContent = 'L’envoi n’a pas pu être confirmé. Vos informations restent affichées. Ne renvoyez pas le formulaire pour le moment.';

            var submit = form.querySelector('button[type="submit"]');
            if (submit) {
                submit.disabled = true;
                var icon = submit.querySelector('.material-symbols-outlined');
                if (icon) icon.textContent = 'error';
                var label = submit.querySelector('[data-submit-text]');
                if (label) {
                    label.textContent = 'Envoi non confirmé';
                } else if (!icon) {
                    submit.textContent = 'Envoi non confirmé';
                }
            }
        });
    });
});