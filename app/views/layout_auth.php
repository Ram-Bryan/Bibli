<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($titre ?? 'Bibliothèque', ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="/css/bootstrap.min.css">
    <link rel="stylesheet" href="/css/app.css">
</head>
<body class="auth-page">
<main class="auth-main">
    <header class="auth-brand">
        <span class="auth-brand-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" focusable="false"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21.5v-16ZM4 5.5v16M8 7h8M8 10h8M8 13h6"/></svg>
        </span>
        <h1>Bibliothèque</h1>
        <?php
        $descriptions = array(
            'Inscription' => 'Créez votre compte pour accéder à l’espace de gestion.',
            'Mot de passe oublié' => 'Demandez un lien pour réinitialiser votre mot de passe.',
            'Réinitialisation' => 'Choisissez un nouveau mot de passe pour votre compte.',
        );
        ?>
        <p><?= htmlspecialchars($descriptions[$titre ?? ''] ?? 'Connectez-vous pour accéder à l’espace de gestion.', ENT_QUOTES, 'UTF-8') ?></p>
    </header>

    <article class="auth-card">
        <?php Flight::render('partials/messages'); ?>
        <?= $contenu ?>
    </article>
</main>
<script src="/js/auth-forms.js" defer></script>
</body>
</html>
