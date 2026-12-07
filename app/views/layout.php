<?php
$chemin = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$utilisateur = Auth::utilisateur();
$nomUtilisateur = $utilisateur ? trim($utilisateur['prenom'] . ' ' . $utilisateur['nom']) : '';
$initiales = $utilisateur ? strtoupper(substr($utilisateur['prenom'], 0, 1) . substr($utilisateur['nom'], 0, 1)) : '';
$urlAccueil = $utilisateur ? '/' : '/livres';
$libelleAccueil = $utilisateur ? 'Accueil' : 'Catalogue';
$navigation = $utilisateur
    ? array(
        array('url' => '/', 'libelle' => 'Tableau de bord'),
        array('url' => '/clients', 'libelle' => 'Clients'),
        array('url' => '/livres', 'libelle' => 'Livres'),
        array('url' => '/emprunts', 'libelle' => 'Emprunts'),
    )
    : array(array('url' => '/livres', 'libelle' => 'Catalogue'));
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($titre ?? 'Bibliothèque', ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="/css/bootstrap.min.css">
    <link rel="stylesheet" href="/css/app.css">
</head>
<body class="app-page">
<div class="app-shell">
    <aside class="app-sidebar">
        <a class="app-brand" href="<?= htmlspecialchars($urlAccueil, ENT_QUOTES, 'UTF-8') ?>">
            <span class="app-brand-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" focusable="false"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21.5v-16ZM4 5.5v16M8 7h8M8 10h8M8 13h6"/></svg>
            </span>
            <span>Bibliothèque</span>
        </a>

        <nav class="app-nav" aria-label="Navigation principale">
            <?php foreach ($navigation as $item): ?>
                <?php $actif = $item['url'] === '/' ? $chemin === '/' : strpos($chemin, $item['url']) === 0; ?>
                <a class="app-nav-link<?= $actif ? ' active' : '' ?>" href="<?= htmlspecialchars($item['url'], ENT_QUOTES, 'UTF-8') ?>"<?= $actif ? ' aria-current="page"' : '' ?>>
                    <?= htmlspecialchars($item['libelle'], ENT_QUOTES, 'UTF-8') ?>
                </a>
            <?php endforeach; ?>

            <?php if (($utilisateur['role_code'] ?? '') === 'admin'): ?>
                <span class="app-nav-heading">Administration</span>
                <a class="app-nav-link<?= strpos($chemin, '/comptes') === 0 ? ' active' : '' ?>" href="/comptes">Comptes</a>
            <?php endif; ?>
        </nav>

        <div class="app-sidebar-footer"><?= $utilisateur ? 'Espace de gestion' : 'Consultation seule' ?></div>
    </aside>

    <div class="app-main-shell">
        <header class="app-topbar">
            <nav class="app-breadcrumb" aria-label="Fil d’Ariane">
                <a href="<?= htmlspecialchars($urlAccueil, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($libelleAccueil, ENT_QUOTES, 'UTF-8') ?></a>
                <?php if ($chemin !== '/'): ?>
                    <span aria-hidden="true">/</span>
                    <span><?= htmlspecialchars($titre ?? 'Gestion', ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
            </nav>
            <?php if ($utilisateur): ?>
                <div class="app-user">
                    <span class="app-avatar" aria-hidden="true"><?= htmlspecialchars($initiales, ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="app-user-name"><?= htmlspecialchars($nomUtilisateur, ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="app-role"><?= htmlspecialchars($utilisateur['role_libelle'], ENT_QUOTES, 'UTF-8') ?></span>
                    <a class="app-profile-link" href="/profil">Mon profil</a>
                    <form method="post" action="/deconnexion">
                        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton(), ENT_QUOTES, 'UTF-8') ?>">
                        <button class="btn btn-outline-secondary btn-sm" type="submit">Déconnexion</button>
                    </form>
                </div>
            <?php else: ?>
                <div class="app-user">
                    <a class="app-profile-link" href="/connexion">Se connecter</a>
                </div>
            <?php endif; ?>
        </header>

        <main class="app-content">
            <?php Flight::render('partials/messages'); ?>
            <?= $contenu ?>
        </main>
    </div>
</div>
<script src="/js/backoffice.js" defer></script>
</body>
</html>
