<header class="auth-card-header">
    <h2>Réinitialiser le mot de passe</h2>
</header>
<?php if (!$valide): ?>
    <div class="alert alert-danger" role="alert">Ce lien de réinitialisation est invalide ou a expiré.</div>
    <footer class="auth-card-footer"><p><a href="/mot-de-passe-oublie">Demander un nouveau lien</a></p></footer>
<?php else: ?>
    <form method="post" action="/reinitialisation/<?= rawurlencode($jeton) ?>" class="auth-form" data-submit-label="Enregistrement…">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton(), ENT_QUOTES, 'UTF-8') ?>">
        <label class="auth-field" for="password">
            <span>Nouveau mot de passe <small>(6 caractères minimum, majuscule, minuscule, chiffre et caractère spécial)</small></span>
            <input class="form-control" id="password" name="password" type="password" autocomplete="new-password" minlength="6" required>
        </label>
        <label class="auth-field" for="confirmation">
            <span>Confirmer le mot de passe</span>
            <input class="form-control" id="confirmation" name="confirmation" type="password" autocomplete="new-password" minlength="6" required>
        </label>
        <button class="btn btn-primary auth-submit" type="submit">Enregistrer le nouveau mot de passe</button>
    </form>
<?php endif; ?>
