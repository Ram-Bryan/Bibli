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
        <p><?= ($titre ?? '') === 'Inscription' ? 'Créez votre compte pour accéder à l’espace de gestion.' : 'Connectez-vous pour accéder à l’espace de gestion.' ?></p>
    </header>

    <article class="auth-card">
        <?php Flight::render('partials/messages'); ?>
        <?= $contenu ?>
    </article>
</main>
<script src="/js/auth-forms.js" defer></script>
</body>
</html>
