document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
        button.addEventListener('click', function () {
            var input = document.getElementById(button.dataset.togglePassword);
            if (!input) return;

            var visible = input.type === 'password';
            input.type = visible ? 'text' : 'password';
            button.textContent = visible ? 'Masquer' : 'Afficher';
            button.setAttribute('aria-pressed', visible ? 'true' : 'false');
            button.setAttribute('aria-label', (visible ? 'Masquer' : 'Afficher') + ' le mot de passe');
        });
    });

    document.querySelectorAll('form[data-submit-label]').forEach(function (form) {
        form.addEventListener('submit', function () {
            var submit = form.querySelector('button[type="submit"]');
            if (!submit) return;
            submit.disabled = true;
            submit.textContent = form.dataset.submitLabel;
        });
    });

    var password = document.getElementById('password');
    var email = document.getElementById('email');
    var error = document.querySelector('.alert-danger');
    var blocked = document.querySelector('[data-seconds-left]');
    if (error && password && !blocked) password.focus();

    if (blocked) {
        var seconds = Number(blocked.dataset.secondsLeft) || 0;
        var deadline = Date.now() + seconds * 1000;
        var countdown = document.getElementById('countdown');
        var announcement = blocked.querySelector('[data-countdown-announcement]');
        var submit = document.querySelector('.auth-submit');
        var timer = window.setInterval(function () {
            var left = Math.max(0, Math.ceil((deadline - Date.now()) / 1000));
            var minutes = Math.floor(left / 60);
            var remainder = left % 60;
            var formatted = String(minutes).padStart(2, '0') + ':' + String(remainder).padStart(2, '0');
            if (countdown) countdown.textContent = formatted;
            if (submit && left > 0) submit.textContent = 'Réessayer dans ' + formatted;
            if (left % 60 === 0 && announcement) announcement.textContent = 'Temps restant : ' + formatted;
            if (left === 0) {
                window.clearInterval(timer);
                blocked.remove();
                document.querySelectorAll('.auth-control, .toggle').forEach(function (field) { field.disabled = false; });
                if (submit) {
                    submit.disabled = false;
                    submit.textContent = 'Se connecter';
                }
                if (email) email.focus();
            }
        }, 1000);
    }
});
