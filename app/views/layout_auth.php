<?php
$titreAuth = $titre ?? 'Connexion';
$sousTitres = array(
    'Inscription' => 'Créez votre compte pour accéder à l’espace de gestion.',
    'Connexion' => 'Connectez-vous pour retrouver votre espace de gestion.',
    'Mot de passe oublié' => 'Demandez un lien pour réinitialiser votre mot de passe.',
    'Réinitialisation' => 'Choisissez un nouveau mot de passe pour votre compte.',
);
$sousTitre = $sousTitres[$titreAuth] ?? 'Accédez à votre espace de gestion.';
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#600125">
    <meta name="description" content="Bibliothèque — connectez-vous ou créez un compte pour accéder à l’espace de gestion.">
    <title><?= htmlspecialchars($titreAuth, ENT_QUOTES, 'UTF-8') ?> · Bibliothèque</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="/css/app.css">
</head>
<body class="auth-page">
<div class="connection-status alert alert--warning" data-connection-status role="status" aria-live="polite" hidden>
    <span class="material-symbols-outlined alert-icon" data-connection-icon aria-hidden="true">wifi_off</span>
    <span class="alert-message" data-connection-message></span>
</div>
<main class="auth-main">
    <header class="auth-brand">
        <span class="auth-brand-icon" aria-hidden="true">
            <span class="material-symbols-outlined">local_library</span>
        </span>
        <h1>Bibliothèque</h1>
        <p><?= htmlspecialchars($sousTitre, ENT_QUOTES, 'UTF-8') ?></p>
    </header>

    <article class="auth-card">
        <?php Flight::render('partials/messages'); ?>
        <?= $contenu ?>
    </article>

    <footer class="auth-security-note">
        <strong>Bibliothèque · Espace de gestion</strong>
        <span>Vos données restent protégées et accessibles uniquement au personnel autorisé.</span>
    </footer>
</main>
<script src="/js/auth-forms.js" defer></script>
<script src="/js/connection-status.js" defer></script>
</body>
</html>
