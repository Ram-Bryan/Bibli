<?php
$filtres = $filtres ?? array();
$elements = $elements ?? array();
$actions = $actions ?? array();
$entites = $entites ?? array();
$page = (int) ($page ?? 1);
$totalPages = (int) ($totalPages ?? 1);
$total = (int) ($total ?? 0);
$parPage = (int) ($parPage ?? 20);

$filtresActifs = $filtres['q'] !== ''
    || $filtres['action'] !== ''
    || $filtres['entite'] !== ''
    || $filtres['date_debut'] !== ''
    || $filtres['date_fin'] !== '';

$libellesActions = array(
    'connexion' => 'Connexion',
    'deconnexion' => 'Déconnexion',
    'echec_connexion' => 'Échec de connexion',
    'creation' => 'Création',
    'modification' => 'Modification',
    'suppression' => 'Suppression',
    'suppression_definitive' => 'Suppression définitive',
    'restauration' => 'Restauration',
    'changement_role' => 'Changement de rôle',
    'emprunt' => 'Emprunt',
    'annulation_emprunt' => 'Annulation d’emprunt',
    'retour' => 'Retour',
);
$libellesEntites = array(
    'utilisateur' => 'Compte',
    'client' => 'Client',
    'livre' => 'Livre',
    'emprunt' => 'Emprunt',
    'connexion' => 'Authentification',
);
$urlPagination = '/admin/journal?' . http_build_query(array_merge($filtres, array('page' => '__PAGE__')));
?>

<header class="page-header">
    <div class="page-header__main">
        <p class="page-eyebrow">Administration</p>
        <h1 class="page-title">Journal d’audit</h1>
        <p class="page-subtitle">Consultez les actions sensibles effectuées dans l’application.</p>
    </div>
</header>

<section class="card filter-card" aria-label="Filtres du journal">
    <form method="get" action="/admin/journal" class="filter-form">
        <div class="field field--search">
            <label class="field-label" for="journal-q">Recherche</label>
            <div class="search-wrap">
                <span class="material-symbols-outlined input-icon" aria-hidden="true">search</span>
                <input class="input" id="journal-q" name="q" data-debounce-search="400" value="<?= htmlspecialchars($filtres['q'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Utilisateur, action ou entité">
            </div>
        </div>
        <div class="field field--compact">
            <label class="field-label" for="journal-action">Action</label>
            <select class="select" id="journal-action" name="action">
                <option value="">Toutes les actions</option>
                <?php foreach ($actions as $action): ?>
                    <option value="<?= htmlspecialchars($action, ENT_QUOTES, 'UTF-8') ?>" <?= $filtres['action'] === $action ? 'selected' : '' ?>><?= htmlspecialchars($libellesActions[$action] ?? ucfirst(str_replace('_', ' ', $action)), ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field field--compact">
            <label class="field-label" for="journal-entite">Entité</label>
            <select class="select" id="journal-entite" name="entite">
                <option value="">Toutes les entités</option>
                <?php foreach ($entites as $entite): ?>
                    <option value="<?= htmlspecialchars($entite, ENT_QUOTES, 'UTF-8') ?>" <?= $filtres['entite'] === $entite ? 'selected' : '' ?>><?= htmlspecialchars($libellesEntites[$entite] ?? ucfirst($entite), ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field field--compact">
            <label class="field-label" for="journal-date-debut">Du</label>
            <input class="input" type="date" id="journal-date-debut" name="date_debut" value="<?= htmlspecialchars($filtres['date_debut'], ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <div class="field field--compact">
            <label class="field-label" for="journal-date-fin">Au</label>
            <input class="input" type="date" id="journal-date-fin" name="date_fin" value="<?= htmlspecialchars($filtres['date_fin'], ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <div class="filter-actions">
            <button class="btn btn--primary" type="submit">
                <span class="material-symbols-outlined" aria-hidden="true">filter_alt</span>
                Filtrer
            </button>
            <?php if ($filtresActifs): ?>
                <a class="filter-reset" href="/admin/journal">
                    <span class="material-symbols-outlined" aria-hidden="true">restart_alt</span>
                    Réinitialiser
                </a>
            <?php endif; ?>
        </div>
    </form>
</section>

<p class="sr-only" data-search-status role="status" aria-live="polite"></p>
<div data-search-results aria-busy="false">
<p class="filter-summary">
    <span><strong><?= number_format($total, 0, ',', ' ') ?></strong> événement<?= $total > 1 ? 's' : '' ?> enregistré<?= $total > 1 ? 's' : '' ?></span>
</p>

<?php if (!$elements): ?>
    <div class="card">
        <?php Flight::render('partials/liste_vide', array(
            'icone' => 'history',
            'titre' => 'Aucun événement trouvé',
            'message' => $filtresActifs
                ? 'Aucun événement ne correspond aux filtres sélectionnés.'
                : 'Le journal d’audit est encore vide.',
        )); ?>
    </div>
<?php else: ?>
    <div class="table-card">
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Date</th>
                        <th scope="col">Utilisateur</th>
                        <th scope="col">Action</th>
                        <th scope="col">Entité</th>
                        <th scope="col">Identifiant</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($elements as $ligne): ?>
                        <?php
                        $nomUtilisateur = trim(($ligne['utilisateur_prenom'] ?? '') . ' ' . ($ligne['utilisateur_nom'] ?? ''));
                        if ($nomUtilisateur === '') $nomUtilisateur = 'Système / compte supprimé';
                        $date = !empty($ligne['cree_le']) ? date_create($ligne['cree_le']) : false;
                        $action = (string) $ligne['action'];
                        $entite = (string) $ligne['entite'];
                        ?>
                        <tr>
                            <td>
                                <span class="cell-title"><?= $date ? htmlspecialchars($date->format('d/m/Y'), ENT_QUOTES, 'UTF-8') : '—' ?></span>
                                <span class="cell-sub"><?= $date ? htmlspecialchars($date->format('H:i:s'), ENT_QUOTES, 'UTF-8') : '' ?></span>
                            </td>
                            <td>
                                <span class="cell-title"><?= htmlspecialchars($nomUtilisateur, ENT_QUOTES, 'UTF-8') ?></span>
                                <?php if (!empty($ligne['utilisateur_email'])): ?>
                                    <span class="cell-sub"><?= htmlspecialchars($ligne['utilisateur_email'], ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge badge--role"><?= htmlspecialchars($libellesActions[$action] ?? ucfirst(str_replace('_', ' ', $action)), ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td><?= htmlspecialchars($libellesEntites[$entite] ?? ucfirst($entite), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= $ligne['id_entite'] !== null ? '#' . (int) $ligne['id_entite'] : '—' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php Flight::render('partials/pagination', array(
            'page' => $page,
            'totalPages' => $totalPages,
            'urlBase' => $urlPagination,
            'total' => $total,
            'parPage' => $parPage,
            'libelle' => 'événement',
        )); ?>
    </div>
<?php endif; ?>
</div>
