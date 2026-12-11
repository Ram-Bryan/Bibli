<header class="auth-card-header">
    <h2>Connexion</h2>
    <p>Saisissez vos identifiants professionnels pour accéder au back-office.</p>
</header>

<form method="post" action="/connexion" class="auth-form" data-submit-label="Connexion en cours…">
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton(), ENT_QUOTES, 'UTF-8') ?>">

    <?php if ($etatConnexion === 'bloque'): ?>
        <div class="auth-blocked" role="alert" data-seconds-left="<?= (int) $secondesRestantes ?>">
            <svg class="blocked-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
            <strong>Connexion temporairement bloquée</strong>
            <span>Trop de tentatives échouées. Réessayez dans <span id="countdown"><?= sprintf('%02d:%02d', (int) floor($secondesRestantes / 60), $secondesRestantes % 60) ?></span>.</span>
            <span class="sr-only" aria-live="polite" data-countdown-announcement></span>
        </div>
    <?php elseif ($etatConnexion === 'erreur' && $tentativesRestantes > 0 && $tentativesRestantes <= 2): ?>
        <p class="attempt-warning">Il vous reste <?= (int) $tentativesRestantes ?> tentative<?= $tentativesRestantes > 1 ? 's' : '' ?> avant blocage temporaire.</p>
    <?php endif; ?>

    <?php $desactive = $etatConnexion === 'bloque'; ?>

    <label class="field" for="email">
        <span class="field-label">Adresse e-mail</span>
        <?php $id = 'email'; $name = 'email'; $type = 'email'; $autocomplete = 'username'; $icon = 'email'; $value = (string) $emailSaisi; $toggle = false; $minlength = null; include __DIR__ . '/../partials/auth_input.php'; ?>
    </label>

    <label class="field" for="password">
        <span class="label-row">
            <span class="field-label">Mot de passe</span>
            <a href="/mot-de-passe-oublie">Mot de passe oublié ?</a>
        </span>
        <?php $id = 'password'; $name = 'password'; $type = 'password'; $autocomplete = 'current-password'; $icon = 'lock'; $value = ''; $toggle = true; $minlength = null; include __DIR__ . '/../partials/auth_input.php'; ?>
    </label>

    <button class="auth-submit" type="submit"<?= $desactive ? ' disabled' : '' ?>>
        <span class="material-symbols-outlined" aria-hidden="true">login</span>
        <?= $desactive ? 'Réessayer dans ' . sprintf('%02d:%02d', (int) floor($secondesRestantes / 60), $secondesRestantes % 60) : 'Se connecter' ?>
    </button>
</form>

<footer class="auth-card-footer">
    <p>Adresse e-mail non vérifiée ? <a href="/verification-demander">Vérifier mon adresse e-mail</a></p>
    <p>Pas encore de compte personnel ? <a href="/inscription">Créer un compte</a></p>
    <p>Vous souhaitez seulement consulter le catalogue ? <a href="/livres">Continuer en tant que visiteur</a></p>
</footer>

<aside class="auth-security-note" aria-label="Protection du compte">
    <strong>Protection du compte</strong>
    <span>Après <?= (int) $maximumEchecs ?> échecs, la connexion est bloquée pendant <?= (int) $blocageMinutes ?> minutes.</span>
</aside>
