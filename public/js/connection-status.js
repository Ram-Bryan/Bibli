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

    var pendingFormData = new WeakMap();
    var envoyerFormulaire = function (form, entrees) {
        form.dataset.networkSubmitting = '1';
        form.setAttribute('aria-busy', 'true');

        var donnees = new FormData();
        entrees.forEach(function (entree) { donnees.append(entree[0], entree[1]); });

        fetch(form.action, {
            method: 'POST',
            body: donnees
        }).then(function (response) {
            if (!response.redirected || new URL(response.url).origin !== window.location.origin) {
                throw new Error('La réponse du serveur n’a pas confirmé le formulaire.');
            }
            return response.text().then(function (html) {
                window.history.pushState(null, '', response.url);
                document.open();
                document.write(html);
                document.close();
            });
        }).catch(function () {
            form.dataset.networkSubmitting = 'failed';
            form.setAttribute('aria-busy', 'false');

            var feedback = form.querySelector('[data-network-error]');
            if (!feedback) {
                feedback = document.createElement('div');
                feedback.className = 'network-form-error alert alert--error';
                feedback.setAttribute('data-network-error', '');
                feedback.setAttribute('role', 'alert');
                form.prepend(feedback);
            }

            var retryAllowed = !!form.querySelector('input[name="_idempotence"]');
            feedback.textContent = retryAllowed
                ? 'L’envoi n’a pas pu être confirmé. Vos informations sont conservées. Vous pouvez réessayer sans créer de doublon.'
                : 'L’envoi n’a pas pu être confirmé. Vos informations sont conservées; vérifiez le résultat avant tout nouvel envoi.';

            var button = form.querySelector('button[type="submit"], button[data-network-retry]');
            if (!button) return;

            if (retryAllowed) {
                Array.prototype.forEach.call(form.elements, function (control) {
                    if (control !== button) control.disabled = true;
                });
                button.type = 'button';
                button.dataset.networkRetry = '';
                button.disabled = false;
                button.innerHTML = '<span class="material-symbols-outlined" aria-hidden="true">refresh</span><span>Réessayer</span>';
                button.focus();
            } else {
                button.disabled = true;
                var icon = button.querySelector('.material-symbols-outlined');
                if (icon) icon.textContent = 'error';
                var label = button.querySelector('[data-submit-text]');
                if (label) {
                    label.textContent = 'Envoi non confirmé';
                } else if (!icon) {
                    button.textContent = 'Envoi non confirmé';
                }
            }
        });
    };

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (event.defaultPrevented || !form.matches('form[method="post"][data-submit-label]')) return;
        if (form.dataset.networkSubmitting) {
            event.preventDefault();
            return;
        }

        event.preventDefault();
        var entrees = Array.from(new FormData(form).entries());
        pendingFormData.set(form, entrees);
        envoyerFormulaire(form, entrees);
    });

    document.addEventListener('click', function (event) {
        var button = event.target.closest ? event.target.closest('button[data-network-retry]') : null;
        if (!button || button.disabled) return;

        var form = button.form;
        var entrees = form ? pendingFormData.get(form) : null;
        if (!form || !entrees || form.dataset.networkSubmitting !== 'failed') return;

        event.preventDefault();
        button.disabled = true;
        button.innerHTML = '<span class="material-symbols-outlined" aria-hidden="true">progress_activity</span><span>Nouvel essai…</span>';
        envoyerFormulaire(form, entrees);
    });
});