<header class="auth-card-header">
    <span class="auth-status-icon auth-status-icon--success" aria-hidden="true"><span class="material-symbols-outlined">verified</span></span>
    <h2>Votre adresse est vérifiée</h2>
    <p><strong><?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?></strong> est confirmée.</p>
</header>

<form method="post" action="/verification-confirmer" class="auth-form">
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton(), ENT_QUOTES, 'UTF-8') ?>">
    <button class="auth-submit" type="submit">
        <span class="material-symbols-outlined" aria-hidden="true">login</span>
        Se connecter
    </button>
</form>
