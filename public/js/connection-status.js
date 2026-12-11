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
});