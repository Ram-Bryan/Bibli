<header class="auth-card-header">
    <h2>Réinitialiser le mot de passe</h2>
    <p>Choisissez un mot de passe solide pour votre compte.</p>
</header>

<?php if (!$valide): ?>
    <div class="alert alert--error" role="alert">Ce lien de réinitialisation est invalide ou a expiré.</div>
    <footer class="auth-card-footer">
        <p><a href="/mot-de-passe-oublie">Demander un nouveau lien</a></p>
    </footer>
<?php else: ?>
    <form method="post" action="/reinitialisation/<?= rawurlencode($jeton) ?>" class="auth-form" data-submit-label="Enregistrement…">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton(), ENT_QUOTES, 'UTF-8') ?>">
        <label class="field" for="password">
            <span class="field-label">Nouveau mot de passe</span>
            <?php $id = 'password'; $name = 'password'; $type = 'password'; $autocomplete = 'new-password'; $icon = 'lock'; $value = ''; $toggle = true; $minlength = 6; include __DIR__ . '/../partials/auth_input.php'; ?>
            <small class="field-hint">6 caractères minimum, avec majuscule, minuscule, chiffre et caractère spécial.</small>
        </label>
        <label class="field" for="confirmation">
            <span class="field-label">Confirmer le mot de passe</span>
            <?php $id = 'confirmation'; $name = 'confirmation'; $type = 'password'; $autocomplete = 'new-password'; $icon = 'lock'; $value = ''; $toggle = true; $minlength = 6; include __DIR__ . '/../partials/auth_input.php'; ?>
        </label>
        <button class="auth-submit" type="submit">Enregistrer le nouveau mot de passe</button>
    </form>
<?php endif; ?>
