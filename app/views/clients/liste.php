<?php
$filtres = $filtres ?? [];
$q = (string) ($filtres['q'] ?? '');
$etat = (string) ($filtres['etat'] ?? 'actifs');
$tri = (string) ($filtres['tri'] ?? 'nom');
$sens = strtoupper((string) ($filtres['sens'] ?? 'ASC')) === 'DESC' ? 'DESC' : 'ASC';
$sensInverse = $sens === 'ASC' ? 'DESC' : 'ASC';
$utilisateur = Auth::utilisateur();
$estGestionnaire = in_array($utilisateur['role_code'] ?? '', ['gestionnaire', 'admin'], true);

$urlTri = function ($champ) use ($q, $etat, $tri, $sens, $sensInverse) {
    return '/clients?' . http_build_query([
        'q' => $q,
        'etat' => $etat,
        'tri' => $champ,
        'sens' => $tri === $champ ? $sensInverse : 'ASC',
    ]);
};
$urlBase = '/clients?' . http_build_query(['q' => $q, 'etat' => $etat, 'tri' => $tri, 'sens' => $sens]) . '&page=__PAGE__';
$filtresActifs = $q !== '' || $etat !== 'actifs';
$etatCorbeille = $etat === 'supprimes';
$urlCorbeille = '/clients?' . http_build_query(['q' => $q, 'etat' => $etatCorbeille ? 'actifs' : 'supprimes', 'tri' => $tri, 'sens' => $sens, 'page' => 1]);
?>

<header class="page-header">
    <div class="page-header__main">
        <p class="page-eyebrow">Gestion des lecteurs</p>
        <h1 class="page-title">Clients</h1>
        <p class="page-subtitle">Retrouvez les lecteurs inscrits, leur contact et leur activité de prêt.</p>
    </div>
    <div class="page-actions">
        <?php if ($estGestionnaire): ?>
            <a class="icon-btn" href="<?= htmlspecialchars($urlCorbeille, ENT_QUOTES, 'UTF-8') ?>" aria-label="<?= $etatCorbeille ? 'Retour aux clients actifs' : 'Ouvrir la corbeille des clients' ?>" title="<?= $etatCorbeille ? 'Clients actifs' : 'Corbeille' ?>">
                <span class="material-symbols-outlined" aria-hidden="true"><?= $etatCorbeille ? 'arrow_back' : 'delete_outline' ?></span>
            </a>
        <?php endif; ?>
        <a class="btn btn--primary" href="/clients/nouveau">
            <span class="material-symbols-outlined" aria-hidden="true">person_add</span>
            Nouveau client
        </a>
    </div>
</header>

<section class="card filter-card" aria-label="Filtres de recherche">
    <form method="get" action="/clients" class="filter-form">
        <div class="field field--search">
            <label class="field-label" for="recherche-clients">Rechercher</label>
            <div class="search-wrap">
                <span class="material-symbols-outlined input-icon" aria-hidden="true">search</span>
                <input
                    id="recherche-clients"
                    class="input"
                    type="search"
                    name="q"
                    value="<?= htmlspecialchars($q, ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Nom, prénom, téléphone ou e-mail"
                >
            </div>
        </div>
        <div class="field field--compact">
            <label class="field-label" for="etat-clients">État</label>
            <select id="etat-clients" class="select" name="etat">
                <option value="actifs" <?= $etat === 'actifs' ? 'selected' : '' ?>>Actifs</option>
                <?php if ($estGestionnaire): ?>
                    <option value="supprimes" <?= $etat === 'supprimes' ? 'selected' : '' ?>>Supprimés</option>
                    <option value="tous" <?= $etat === 'tous' ? 'selected' : '' ?>>Tous les clients</option>
                <?php endif; ?>
            </select>
        </div>
        <div class="field field--compact">
            <label class="field-label" for="tri-clients">Trier par</label>
            <select id="tri-clients" class="select" name="tri">
                <option value="nom" <?= $tri === 'nom' ? 'selected' : '' ?>>Nom</option>
                <option value="prenom" <?= $tri === 'prenom' ? 'selected' : '' ?>>Prénom</option>
                <option value="telephone" <?= $tri === 'telephone' ? 'selected' : '' ?>>Téléphone</option>
                <option value="email" <?= $tri === 'email' ? 'selected' : '' ?>>E-mail</option>
                <option value="cree_le" <?= $tri === 'cree_le' ? 'selected' : '' ?>>Date de création</option>
            </select>
        </div>
        <input type="hidden" name="sens" value="<?= htmlspecialchars($sens, ENT_QUOTES, 'UTF-8') ?>">
        <div class="filter-actions">
            <button class="btn btn--primary" type="submit">
                <span class="material-symbols-outlined" aria-hidden="true">filter_alt</span>
                Filtrer
            </button>
            <?php if ($filtresActifs): ?>
                <a class="filter-reset" href="/clients">
                    <span class="material-symbols-outlined" aria-hidden="true">restart_alt</span>
                    Réinitialiser
                </a>
            <?php endif; ?>
        </div>
    </form>
</section>

<p class="filter-summary">
    <span><strong><?= number_format((int) $total, 0, ',', ' ') ?></strong> client<?= $total > 1 ? 's' : '' ?> affiché<?= $total > 1 ? 's' : '' ?></span>
</p>

<?php if (!$clients): ?>
    <div class="card">
        <?php Flight::render('partials/liste_vide', [
            'icone' => 'person_search',
            'titre' => 'Aucun client trouvé',
            'message' => $filtresActifs
                ? 'Aucun lecteur ne correspond à vos filtres. Essayez une autre recherche.'
                : 'Aucun lecteur inscrit pour le moment. Commencez par créer un client.',
            'actionUrl' => '/clients/nouveau',
            'actionLabel' => 'Créer un client',
        ]); ?>
    </div>
<?php else: ?>
    <div class="table-card">
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <?php
                        $colonnes = [
                            'nom' => 'Nom',
                            'prenom' => 'Prénom',
                            'telephone' => 'Téléphone',
                            'email' => 'E-mail',
                        ];
                        foreach ($colonnes as $champ => $libelle):
                        ?>
                            <th scope="col">
                                <a class="sort-link" href="<?= htmlspecialchars($urlTri($champ), ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars($libelle, ENT_QUOTES, 'UTF-8') ?>
                                    <?php if ($tri === $champ): ?>
                                        <span class="material-symbols-outlined" aria-hidden="true"><?= $sens === 'ASC' ? 'arrow_upward' : 'arrow_downward' ?></span>
                                    <?php endif; ?>
                                </a>
                            </th>
                        <?php endforeach; ?>
                        <th scope="col">État</th>
                        <th scope="col" class="cell-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($clients as $client): ?>
                        <?php
                        $initiales = strtoupper(substr((string) $client['prenom'], 0, 1) . substr((string) $client['nom'], 0, 1));
                        $supprime = $client['supprime_le'] !== null;
                        $nomComplet = trim($client['prenom'] . ' ' . $client['nom']);
                        ?>
                        <tr>
                            <td>
                                <div class="person-cell">
                                    <span class="avatar" aria-hidden="true"><?= htmlspecialchars($initiales, ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php if ($supprime): ?>
                                        <span class="cell-title muted"><?= htmlspecialchars($client['nom'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php else: ?>
                                        <a class="cell-title" href="/clients/<?= (int) $client['id'] ?>"><?= htmlspecialchars($client['nom'], ENT_QUOTES, 'UTF-8') ?></a>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td><?= htmlspecialchars($client['prenom'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="cell-nowrap">
                                <?php if ($client['telephone']): ?>
                                    <a class="muted" href="tel:<?= htmlspecialchars($client['telephone'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($client['telephone'], ENT_QUOTES, 'UTF-8') ?></a>
                                <?php else: ?>
                                    <span class="muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($client['email']): ?>
                                    <a class="muted" href="mailto:<?= htmlspecialchars($client['email'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($client['email'], ENT_QUOTES, 'UTF-8') ?></a>
                                <?php else: ?>
                                    <span class="muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($supprime): ?>
                                    <span class="badge badge--neutral">Supprimé</span>
                                <?php else: ?>
                                    <span class="badge badge--success">Actif</span>
                                <?php endif; ?>
                            </td>
                            <td class="cell-actions">
                                <div class="row-actions">
                                    <?php if ($supprime): ?>
                                        <?php if ($estGestionnaire): ?>
                                            <form method="post" action="/clients/<?= (int) $client['id'] ?>/restaurer"
                                                  data-confirm
                                                  data-confirm-title="Restaurer ce client"
                                                  data-confirm-message="Le compte de <?= htmlspecialchars($nomComplet, ENT_QUOTES, 'UTF-8') ?> sera de nouveau actif."
                                                  data-confirm-button="Restaurer">
                                                <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton(), ENT_QUOTES, 'UTF-8') ?>">
                                                <button class="icon-btn" type="submit" aria-label="Restaurer le client <?= htmlspecialchars($nomComplet, ENT_QUOTES, 'UTF-8') ?>" title="Restaurer">
                                                    <span class="material-symbols-outlined" aria-hidden="true">undo</span>
                                                </button>
                                            </form>
                                            <form method="post" action="/clients/<?= (int) $client['id'] ?>/supprimer-definitivement"
                                                  data-confirm
                                                  data-confirm-title="Supprimer définitivement ce client"
                                                  data-confirm-message="Cette action est irréversible. Le client sera conservé si un emprunt le référence."
                                                  data-confirm-button="Supprimer définitivement">
                                                <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton(), ENT_QUOTES, 'UTF-8') ?>">
                                                <button class="icon-btn icon-btn--danger" type="submit" aria-label="Supprimer définitivement le client <?= htmlspecialchars($nomComplet, ENT_QUOTES, 'UTF-8') ?>" title="Supprimer définitivement">
                                                    <span class="material-symbols-outlined" aria-hidden="true">delete_forever</span>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <a class="icon-btn" href="/clients/<?= (int) $client['id'] ?>" aria-label="Voir la fiche de <?= htmlspecialchars($nomComplet, ENT_QUOTES, 'UTF-8') ?>" title="Voir la fiche">
                                            <span class="material-symbols-outlined" aria-hidden="true">visibility</span>
                                        </a>
                                        <a class="icon-btn" href="/clients/<?= (int) $client['id'] ?>/modifier" aria-label="Modifier <?= htmlspecialchars($nomComplet, ENT_QUOTES, 'UTF-8') ?>" title="Modifier">
                                            <span class="material-symbols-outlined" aria-hidden="true">edit</span>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php Flight::render('partials/pagination', [
            'page' => $page,
            'totalPages' => $totalPages,
            'urlBase' => $urlBase,
            'total' => $total,
            'parPage' => 20,
            'libelle' => 'client',
        ]); ?>
    </div>
<?php endif; ?>
