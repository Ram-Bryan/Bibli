<header class="auth-card-header">
    <h2>Mot de passe oublié ?</h2>
    <p>Indiquez l’adresse e-mail associée à votre compte.</p>
</header>

<form method="post" action="/mot-de-passe-oublie" class="auth-form" data-submit-label="Envoi en cours…">
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton(), ENT_QUOTES, 'UTF-8') ?>">
    <label class="field" for="email">
        <span class="field-label">Adresse e-mail</span>
        <?php $id = 'email'; $name = 'email'; $type = 'email'; $autocomplete = 'email'; $icon = 'email'; $value = ''; $toggle = false; $minlength = null; include __DIR__ . '/../partials/auth_input.php'; ?>
    </label>
    <button class="auth-submit" type="submit">Envoyer le lien de réinitialisation</button>
</form>

<footer class="auth-card-footer">
    <p><a href="/connexion">Retour à la connexion</a></p>
</footer>
