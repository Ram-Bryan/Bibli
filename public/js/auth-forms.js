document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
        button.addEventListener('click', function () {
            var input = document.getElementById(button.dataset.togglePassword);
            if (!input) return;

            var visible = input.type === 'password';
            input.type = visible ? 'text' : 'password';
            button.setAttribute('aria-pressed', visible ? 'true' : 'false');
            button.setAttribute('aria-label', (visible ? 'Masquer' : 'Afficher') + ' le mot de passe');

            var icon = button.querySelector('.material-symbols-outlined');
            if (icon) icon.textContent = visible ? 'visibility_off' : 'visibility';
        });
    });

    document.querySelectorAll('form[data-submit-label]').forEach(function (form) {
        form.addEventListener('submit', function () {
            var submit = form.querySelector('button[type="submit"]');
            if (!submit) return;
            submit.disabled = true;
            var icon = submit.querySelector('.material-symbols-outlined');
            if (icon) icon.textContent = 'progress_activity';
            var label = submit.querySelector('[data-submit-text]');
            if (label) {
                label.textContent = form.dataset.submitLabel;
            } else {
                submit.textContent = form.dataset.submitLabel;
            }
        });
    });

    var password = document.getElementById('password');
    var email = document.getElementById('email');
    var error = document.querySelector('.alert--error');
    var blocked = document.querySelector('[data-seconds-left]');
    if (error && password && !blocked) password.focus();

    // Indicateur de robustesse du mot de passe (inscription)
    var meter = document.querySelector('[data-password-meter]');
    var requirements = document.querySelector('[data-password-requirements]');
    if (password && meter) {
        var bars = meter.querySelectorAll('.password-meter-bars span');
        var label = meter.querySelector('[data-password-label]');
        var regles = {
            length: function (valeur) { return Array.from(valeur).length >= 6; },
            upper: function (valeur) { return /\p{Lu}/u.test(valeur); },
            lower: function (valeur) { return /\p{Ll}/u.test(valeur); },
            digit: function (valeur) { return /\d/.test(valeur); },
            special: function (valeur) { return /[^\p{L}\p{N}\s]/u.test(valeur); }
        };

        var updateStrength = function () {
            var valeur = password.value;
            var score = 0;
            Object.keys(regles).forEach(function (cle) {
                var met = regles[cle](valeur);
                if (met) score++;
                if (requirements) {
                    var item = requirements.querySelector('[data-rule="' + cle + '"]');
                    if (item) item.classList.toggle('met', met);
                }
            });

            var couleurs = ['#e9d5d7', '#ba1a1a', '#92400e', '#1e40af', '#14532d'];
            var libelles = ['Faible', 'Faible', 'Moyen', 'Bon', 'Excellent'];
            bars.forEach(function (bar, index) {
                bar.style.background = index < score ? couleurs[score] : '#f1dee0';
            });
            if (label) {
                label.textContent = valeur === '' ? 'Faible' : libelles[score];
                label.style.color = valeur === '' ? '' : couleurs[score];
            }
        };

        password.addEventListener('input', updateStrength);
        updateStrength();
    }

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
            if (submit && left > 0) {
                var texte = submit.lastChild;
                if (texte && texte.nodeType === Node.TEXT_NODE) {
                    texte.textContent = ' Réessayer dans ' + formatted;
                }
            }
            if (left % 60 === 0 && announcement) announcement.textContent = 'Temps restant : ' + formatted;
            if (left === 0) {
                window.clearInterval(timer);
                blocked.remove();
                document.querySelectorAll('.input, .input-toggle').forEach(function (field) { field.disabled = false; });
                if (submit) {
                    submit.disabled = false;
                    var icon = submit.querySelector('.material-symbols-outlined');
                    if (icon) icon.textContent = 'login';
                    var label = submit.lastChild;
                    if (label && label.nodeType === Node.TEXT_NODE) label.textContent = ' Se connecter';
                }
                if (email) email.focus();
            }
        }, 1000);
    }
});
