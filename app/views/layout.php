<?php
$chemin = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$utilisateur = Auth::utilisateur();
$nomUtilisateur = $utilisateur ? trim($utilisateur['prenom'] . ' ' . $utilisateur['nom']) : '';
$initiales = $utilisateur ? strtoupper(substr($utilisateur['prenom'], 0, 1) . substr($utilisateur['nom'], 0, 1)) : '';
$urlAccueil = $utilisateur ? '/' : '/livres';
$langue = $utilisateur && in_array($utilisateur['langue'], array('fr', 'en'), true) ? $utilisateur['langue'] : 'fr';
$libelleAccueil = Traduction::texte($utilisateur ? 'home' : 'catalog');
$navigation = $utilisateur
    ? array(
        array('url' => '/', 'libelle' => Traduction::texte('dashboard'), 'icone' => 'dashboard'),
        array('url' => '/clients', 'libelle' => Traduction::texte('clients'), 'icone' => 'group'),
        array('url' => '/livres', 'libelle' => Traduction::texte('books'), 'icone' => 'menu_book'),
        array('url' => '/emprunts', 'libelle' => Traduction::texte('loans'), 'icone' => 'swap_horiz'),
    )
    : array(array('url' => '/livres', 'libelle' => Traduction::texte('catalog'), 'icone' => 'menu_book'));
$dureePret = (int) Parametre::get('duree_pret_jours', 14);
$titreCourant = $titre ?? 'Bibliothèque';
if ($langue === 'en') {
    $titresTraduits = array(
        'Bibliothèque' => 'Library', 'Tableau de bord' => 'Dashboard', 'Mon profil' => 'My profile',
        'Livres' => 'Books', 'Clients' => 'Customers', 'Emprunts' => 'Loans', 'Paramètres' => 'Settings',
    );
    $titreCourant = $titresTraduits[$titreCourant] ?? $titreCourant;
}
?>
<!doctype html>
<html lang="<?= htmlspecialchars($langue, ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#600125">
    <meta name="description" content="Bibliothèque — espace de gestion des livres, des lecteurs et des emprunts.">
    <title><?= htmlspecialchars($titreCourant, ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars(Traduction::texte('library'), ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="/css/app.css">
</head>
<body class="app-page">
<a class="skip-link" href="#contenu"><?= htmlspecialchars(Traduction::texte('skip'), ENT_QUOTES, 'UTF-8') ?></a>

<div class="app-shell">
    <aside class="app-sidebar" id="app-sidebar" aria-label="Barre latérale">
        <a class="sidebar-brand" href="<?= htmlspecialchars($urlAccueil, ENT_QUOTES, 'UTF-8') ?>">
            <span class="brand-mark" aria-hidden="true">
                <span class="material-symbols-outlined">local_library</span>
            </span>
            <span class="brand-text">
                <span class="brand-name"><?= htmlspecialchars(Traduction::texte('library'), ENT_QUOTES, 'UTF-8') ?></span>
                <span class="brand-tag"><?= htmlspecialchars(Traduction::texte($utilisateur ? 'management_space' : 'public_catalog'), ENT_QUOTES, 'UTF-8') ?></span>
            </span>
        </a>

        <nav class="sidebar-nav" aria-label="Navigation principale">
            <span class="nav-section"><?= htmlspecialchars(Traduction::texte($utilisateur ? 'control' : 'discover'), ENT_QUOTES, 'UTF-8') ?></span>
            <?php foreach ($navigation as $item): ?>
                <?php $actif = $item['url'] === '/' ? $chemin === '/' : strpos($chemin, $item['url']) === 0; ?>
                <a class="nav-link<?= $actif ? ' active' : '' ?>" href="<?= htmlspecialchars($item['url'], ENT_QUOTES, 'UTF-8') ?>"<?= $actif ? ' aria-current="page"' : '' ?>>
                    <span class="material-symbols-outlined" aria-hidden="true"><?= htmlspecialchars($item['icone'], ENT_QUOTES, 'UTF-8') ?></span>
                    <span><?= htmlspecialchars($item['libelle'], ENT_QUOTES, 'UTF-8') ?></span>
                </a>
            <?php endforeach; ?>

            <?php if (($utilisateur['role_code'] ?? '') === 'admin'): ?>
                <span class="nav-section"><?= htmlspecialchars(Traduction::texte('administration'), ENT_QUOTES, 'UTF-8') ?></span>
                <a class="nav-link<?= strpos($chemin, '/comptes') === 0 ? ' active' : '' ?>" href="/comptes"<?= strpos($chemin, '/comptes') === 0 ? ' aria-current="page"' : '' ?>>
                    <span class="material-symbols-outlined" aria-hidden="true">manage_accounts</span>
                    <span><?= htmlspecialchars(Traduction::texte('accounts'), ENT_QUOTES, 'UTF-8') ?></span>
                </a>
                <a class="nav-link<?= strpos($chemin, '/admin/journal') === 0 ? ' active' : '' ?>" href="/admin/journal"<?= strpos($chemin, '/admin/journal') === 0 ? ' aria-current="page"' : '' ?>>
                    <span class="material-symbols-outlined" aria-hidden="true">history</span>
                    <span><?= htmlspecialchars(Traduction::texte('journal'), ENT_QUOTES, 'UTF-8') ?></span>
                </a>
                <a class="nav-link<?= strpos($chemin, '/parametres') === 0 ? ' active' : '' ?>" href="/parametres"<?= strpos($chemin, '/parametres') === 0 ? ' aria-current="page"' : '' ?>>
                    <span class="material-symbols-outlined" aria-hidden="true">settings</span>
                    <span><?= htmlspecialchars(Traduction::texte('settings'), ENT_QUOTES, 'UTF-8') ?></span>
                </a>
            <?php endif; ?>
        </nav>

        <div class="sidebar-footer">
            <?php if ($utilisateur): ?>
                <div class="sidebar-note">
                    <span class="sidebar-note-label"><?= htmlspecialchars(Traduction::texte('loan_duration'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="sidebar-note-value"><?= $dureePret ?> j</span>
                </div>
                <div class="sidebar-note">
                    <span class="sidebar-note-label"><?= htmlspecialchars(Traduction::texte('active_role'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="sidebar-note-value"><?= htmlspecialchars($utilisateur['role_libelle'], ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <p class="sidebar-hint">
                    <span class="material-symbols-outlined" aria-hidden="true">auto_stories</span>
                    <span>Chaque geste compte pour vos lecteurs.</span>
                </p>
            <?php else: ?>
                <div class="sidebar-note">
                    <span class="sidebar-note-label"><?= htmlspecialchars(Traduction::texte('consultation'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="sidebar-note-value"><?= htmlspecialchars(Traduction::texte('reader'), ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <p class="sidebar-hint">
                    <span class="material-symbols-outlined" aria-hidden="true">info</span>
                    <span><?= htmlspecialchars(Traduction::texte('connect_to_manage'), ENT_QUOTES, 'UTF-8') ?></span>
                </p>
            <?php endif; ?>
        </div>
    </aside>

    <div class="sidebar-overlay" data-sidebar-close hidden></div>

    <div class="app-main">
        <header class="app-topbar">
            <div class="topbar-left">
                <button class="mobile-menu" type="button" data-sidebar-toggle aria-label="<?= htmlspecialchars(Traduction::texte('open_menu'), ENT_QUOTES, 'UTF-8') ?>" aria-controls="app-sidebar" aria-expanded="false">
                    <span class="material-symbols-outlined" aria-hidden="true">menu</span>
                </button>
                <nav class="breadcrumb" aria-label="Fil d’Ariane">
                    <a href="<?= htmlspecialchars($urlAccueil, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($libelleAccueil, ENT_QUOTES, 'UTF-8') ?></a>
                    <?php if ($chemin !== '/'): ?>
                        <span class="separator" aria-hidden="true">/</span>
                        <span class="current"><?= htmlspecialchars($titreCourant, ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </nav>
            </div>

            <div class="topbar-right">
                <?php if ($utilisateur): ?>
                    <div class="user-menu" data-user-menu>
                        <button class="user-trigger" type="button" data-user-toggle aria-haspopup="true" aria-expanded="false" aria-controls="user-dropdown">
                            <span class="avatar" aria-hidden="true"><?= htmlspecialchars($initiales, ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="user-meta">
                                <span class="user-name"><?= htmlspecialchars($nomUtilisateur, ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="user-role"><?= htmlspecialchars($utilisateur['role_libelle'], ENT_QUOTES, 'UTF-8') ?></span>
                            </span>
                            <span class="material-symbols-outlined chevron" aria-hidden="true">expand_more</span>
                        </button>
                        <div class="user-dropdown" id="user-dropdown" role="menu">
                            <div class="dropdown-head">
                                <strong><?= htmlspecialchars($nomUtilisateur, ENT_QUOTES, 'UTF-8') ?></strong>
                                <span><?= htmlspecialchars($utilisateur['email'], ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <a class="dropdown-item" href="/profil" role="menuitem">
                                <span class="material-symbols-outlined" aria-hidden="true">person</span>
                                <span><?= htmlspecialchars(Traduction::texte('my_profile'), ENT_QUOTES, 'UTF-8') ?></span>
                            </a>
                            <?php if (($utilisateur['role_code'] ?? '') === 'admin'): ?>
                                <a class="dropdown-item" href="/comptes" role="menuitem">
                                    <span class="material-symbols-outlined" aria-hidden="true">manage_accounts</span>
                                    <span><?= htmlspecialchars(Traduction::texte('staff_accounts'), ENT_QUOTES, 'UTF-8') ?></span>
                                </a>
                            <?php endif; ?>
                            <div class="dropdown-sep" role="separator"></div>
                            <form method="post" action="/deconnexion">
                                <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton(), ENT_QUOTES, 'UTF-8') ?>">
                                <button class="dropdown-item dropdown-item--danger" type="submit" role="menuitem">
                                    <span class="material-symbols-outlined" aria-hidden="true">logout</span>
                                    <span><?= htmlspecialchars(Traduction::texte('logout'), ENT_QUOTES, 'UTF-8') ?></span>
                                </button>
                            </form>
                        </div>
                    </div>
                <?php else: ?>
                    <a class="topbar-link" href="/connexion">
                        <span class="material-symbols-outlined" aria-hidden="true">login</span>
                        <span><?= htmlspecialchars(Traduction::texte('login'), ENT_QUOTES, 'UTF-8') ?></span>
                    </a>
                <?php endif; ?>
            </div>
        </header>

        <main class="app-content" id="contenu">
            <div class="connection-status alert alert--warning" data-connection-status role="status" aria-live="polite" hidden>
                <span class="material-symbols-outlined alert-icon" data-connection-icon aria-hidden="true">wifi_off</span>
                <span class="alert-message" data-connection-message></span>
            </div>
            <?php Flight::render('partials/messages'); ?>
            <?= $contenu ?>
        </main>
    </div>
</div>

<dialog class="modal" id="confirm-dialog" aria-labelledby="confirm-dialog-title" aria-describedby="confirm-dialog-body">
    <div class="modal-header">
        <span class="modal-icon" aria-hidden="true">
            <span class="material-symbols-outlined">warning</span>
        </span>
        <h2 class="modal-title" id="confirm-dialog-title"><?= htmlspecialchars(Traduction::texte('confirm_action'), ENT_QUOTES, 'UTF-8') ?></h2>
    </div>
    <p class="modal-body" id="confirm-dialog-body"><?= htmlspecialchars(Traduction::texte('irreversible'), ENT_QUOTES, 'UTF-8') ?></p>
    <div class="modal-footer">
        <button class="btn btn--secondary" type="button" data-confirm-cancel><?= htmlspecialchars(Traduction::texte('cancel'), ENT_QUOTES, 'UTF-8') ?></button>
        <button class="btn btn--danger-solid" type="button" data-confirm-accept><?= htmlspecialchars(Traduction::texte('confirm'), ENT_QUOTES, 'UTF-8') ?></button>
    </div>
</dialog>

<script src="/js/backoffice.js" defer></script>
<script src="/js/connection-status.js" defer></script>
</body>
</html>
