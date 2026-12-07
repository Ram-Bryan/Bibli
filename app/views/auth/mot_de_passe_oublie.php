<header class="auth-card-header">
    <h2>Mot de passe oublié ?</h2>
    <p>Indiquez l’adresse e-mail associée à votre compte.</p>
</header>
<form method="post" action="/mot-de-passe-oublie" class="auth-form" data-submit-label="Envoi en cours…">
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton(), ENT_QUOTES, 'UTF-8') ?>">
    <label class="auth-field" for="email">
        <span>Adresse e-mail</span>
        <input class="form-control" id="email" name="email" type="email" autocomplete="email" required value="<?= htmlspecialchars((string) Flash::saisie('email'), ENT_QUOTES, 'UTF-8') ?>">
    </label>
    <button class="btn btn-primary auth-submit" type="submit">Envoyer le lien</button>
</form>
<footer class="auth-card-footer"><p><a href="/connexion">Retour à la connexion</a></p></footer>
