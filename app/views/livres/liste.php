<?php
$tri = $filtres['tri'];
$sens = strtoupper($filtres['sens']) === 'DESC' ? 'DESC' : 'ASC';
$urlTri = function ($colonne) use ($filtres, $tri, $sens) {
    $query = $filtres;
    $query['tri'] = $colonne;
    $query['sens'] = $tri === $colonne && $sens === 'ASC' ? 'DESC' : 'ASC';
    return '/livres?' . http_build_query($query);
};
$urlPage = '/livres?' . http_build_query(array_merge($filtres, ['page' => '__PAGE__']));
$roleCode = Auth::utilisateur()['role_code'] ?? '';
$gestionnaire = in_array($roleCode, ['gestionnaire', 'admin'], true);
$administrateur = $roleCode === 'admin';

// Fusion : filtre auteur (HEAD) + état corbeille (corbeille_bouton)
$filtresActifs = $filtres['q'] !== '' || (int) $filtres['categorie'] > 0 || (int) $filtres['auteur'] > 0 || $filtres['statut'] !== '' || $filtres['etat'] !== 'actifs';
$etatCorbeille = $filtres['etat'] === 'supprimes';
$urlCorbeille = '/livres?' . http_build_query(array_merge($filtres, ['etat' => $etatCorbeille ? 'actifs' : 'supprimes', 'page' => 1]));

$statutLivre = function ($statut) {
    return match ($statut) {
        'disponible' => ['badge--success', 'Disponible'],
        'en_retard' => ['badge--danger', 'En retard'],
        default => ['badge--warning', 'Emprunté'],
    };
};
?>

<header class="page-header">
    <div class="page-header__main">
        <p class="page-eyebrow">Catalogue</p>
        <h1 class="page-title">Livres</h1>
        <p class="page-subtitle">Recherchez, filtrez et consultez l’ensemble du fonds documentaire.</p>
    </div>
    <?php if ($gestionnaire): ?>
        <div class="page-actions">
            <a class="btn btn--secondary" href="<?= htmlspecialchars($urlCorbeille, ENT_QUOTES, 'UTF-8') ?>">
                <span class="material-symbols-outlined" aria-hidden="true"><?= $etatCorbeille ? 'arrow_back' : 'delete_outline' ?></span>
                <?= $etatCorbeille ? 'Retour aux éléments actifs' : 'Corbeille' ?>
            </a>
            <a class="btn btn--primary" href="/livres/nouveau">
                <span class="material-symbols-outlined" aria-hidden="true">add</span>
                Ajouter un livre
            </a>
        </div>
    <?php endif; ?>
</header>

<section class="card filter-card" aria-label="Filtres du catalogue">
    <form method="get" action="/livres" class="filter-form">
        <div class="field field--search">
            <label class="field-label" for="q">Recherche</label>
            <div class="search-wrap">
                <span class="material-symbols-outlined input-icon" aria-hidden="true">search</span>
                <input class="input" id="q" name="q" data-debounce-search="400" value="<?= htmlspecialchars($filtres['q'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Titre ou auteur">
            </div>
        </div>
        <div class="field field--compact">
            <label class="field-label" for="categorie">Catégorie</label>
            <select class="select" id="categorie" name="categorie">
                <option value="">Toutes les catégories</option>
                <?php foreach ($categories as $categorie): ?>
                    <option value="<?= (int) $categorie['id'] ?>" <?= (int) $filtres['categorie'] === (int) $categorie['id'] ? 'selected' : '' ?>><?= htmlspecialchars($categorie['libelle'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field field--compact">
            <label class="field-label" for="auteur">Auteur</label>
            <select class="select" id="auteur" name="auteur">
                <option value="">Tous les auteurs</option>
                <?php foreach ($auteurs as $auteur): ?>
                    <option value="<?= (int) $auteur['id'] ?>" <?= (int) $filtres['auteur'] === (int) $auteur['id'] ? 'selected' : '' ?>><?= htmlspecialchars($auteur['nom'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field field--compact">
            <label class="field-label" for="statut">Disponibilité</label>
            <select class="select" id="statut" name="statut">
                <option value="">Tous les statuts</option>
                <?php foreach (['disponible' => 'Disponible', 'emprunte' => 'Emprunté', 'en_retard' => 'En retard'] as $code => $libelle): ?>
                    <option value="<?= htmlspecialchars($code, ENT_QUOTES, 'UTF-8') ?>" <?= $filtres['statut'] === $code ? 'selected' : '' ?>><?= htmlspecialchars($libelle, ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <input type="hidden" name="etat" value="<?= htmlspecialchars($filtres['etat'], ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="tri" value="<?= htmlspecialchars($tri, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="sens" value="<?= htmlspecialchars($sens, ENT_QUOTES, 'UTF-8') ?>">
        <div class="filter-actions">
            <button class="btn btn--primary" type="submit">
                <span class="material-symbols-outlined" aria-hidden="true">search</span>
                Rechercher
            </button>
            <?php if ($filtresActifs): ?>
                <a class="filter-reset" href="/livres">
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
    <span><strong><?= number_format((int) $total, 0, ',', ' ') ?></strong> livre<?= $total > 1 ? 's' : '' ?> dans le catalogue</span>
</p>

<?php if (!$livres): ?>
    <div class="card">
        <?php Flight::render('partials/liste_vide', [
            'icone' => 'menu_book',
            'titre' => 'Aucun livre trouvé',
            'message' => $filtresActifs
                ? 'Aucun ouvrage ne correspond à votre recherche. Essayez d’autres filtres.'
                : 'Le catalogue est vide pour le moment. Ajoutez un premier livre.',
            'actionUrl' => $gestionnaire ? '/livres/nouveau' : null,
            'actionLabel' => $gestionnaire ? 'Ajouter un livre' : null,
        ]); ?>
    </div>
<?php else: ?>
    <div class="table-card">
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col"><a class="sort-link" href="<?= htmlspecialchars($urlTri('titre'), ENT_QUOTES, 'UTF-8') ?>">Titre<?php if ($tri === 'titre'): ?> <span class="material-symbols-outlined" aria-hidden="true"><?= $sens === 'ASC' ? 'arrow_upward' : 'arrow_downward' ?></span><?php endif; ?></a></th>
                        <th scope="col"><a class="sort-link" href="<?= htmlspecialchars($urlTri('auteur'), ENT_QUOTES, 'UTF-8') ?>">Auteur<?php if ($tri === 'auteur'): ?> <span class="material-symbols-outlined" aria-hidden="true"><?= $sens === 'ASC' ? 'arrow_upward' : 'arrow_downward' ?></span><?php endif; ?></a></th>
                        <th scope="col"><a class="sort-link" href="<?= htmlspecialchars($urlTri('categorie'), ENT_QUOTES, 'UTF-8') ?>">Catégorie<?php if ($tri === 'categorie'): ?> <span class="material-symbols-outlined" aria-hidden="true"><?= $sens === 'ASC' ? 'arrow_upward' : 'arrow_downward' ?></span><?php endif; ?></a></th>
                        <th scope="col">Statut</th>
                        <th scope="col"><a class="sort-link" href="<?= htmlspecialchars($urlTri('echeance'), ENT_QUOTES, 'UTF-8') ?>">Échéance<?php if ($tri === 'echeance'): ?> <span class="material-symbols-outlined" aria-hidden="true"><?= $sens === 'ASC' ? 'arrow_upward' : 'arrow_downward' ?></span><?php endif; ?></a></th>
                        <th scope="col" class="cell-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($livres as $livre): ?>
                        <?php [$classeStatut, $libelleStatut] = $statutLivre($livre['statut']); ?>
                        <tr>
                            <td>
                                <div class="book-cell">
                                    <span class="book-spine" aria-hidden="true"><span class="material-symbols-outlined">menu_book</span></span>
                                    <span>
                                        <?php if ($livre['supprime_le'] === null): ?>
                                            <a class="cell-title" href="/livres/<?= (int) $livre['id'] ?>"><?= htmlspecialchars($livre['titre'], ENT_QUOTES, 'UTF-8') ?></a>
                                        <?php else: ?>
                                            <span class="cell-title"><?= htmlspecialchars($livre['titre'], ENT_QUOTES, 'UTF-8') ?> <span class="badge badge--neutral">Supprimé</span></span>
                                        <?php endif; ?>
                                        <?php if ($livre['isbn']): ?>
                                            <span class="cell-sub isbn">ISBN <?= htmlspecialchars($livre['isbn'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php endif; ?>
                                    </span>
                                </div>
                            </td>
                            <td><?= htmlspecialchars($livre['auteur'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <?php if ($livre['categorie']): ?>
                                    <span class="badge badge--neutral badge--plain"><?= htmlspecialchars($livre['categorie'], ENT_QUOTES, 'UTF-8') ?></span>
                                <?php else: ?>
                                    <span class="muted">Non classé</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge <?= $classeStatut ?>"><?= $libelleStatut ?></span></td>
                            <td class="cell-nowrap"><?= $livre['echeance'] ? htmlspecialchars(date('d/m/Y', strtotime($livre['echeance'])), ENT_QUOTES, 'UTF-8') : '<span class="muted">—</span>' ?></td>
                            <td class="cell-actions">
                                <div class="row-actions">
                                    <?php if ($livre['supprime_le'] !== null): ?>
                                        <?php if ($gestionnaire): ?>
                                            <form method="post" action="/livres/<?= (int) $livre['id'] ?>/restaurer">
                                                <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton(), ENT_QUOTES, 'UTF-8') ?>">
                                                <button class="icon-btn" type="submit" aria-label="Restaurer <?= htmlspecialchars($livre['titre'], ENT_QUOTES, 'UTF-8') ?>" title="Restaurer">
                                                    <span class="material-symbols-outlined" aria-hidden="true">undo</span>
                                                </button>
                                            </form>
                                            <?php if ($administrateur): ?>
                                            <form method="post" action="/livres/<?= (int) $livre['id'] ?>/supprimer-definitivement"
                                                  data-confirm
                                                  data-confirm-title="Supprimer définitivement ce livre"
                                                  data-confirm-message="Cette action est irréversible. Le livre sera conservé si un emprunt le référence."
                                                  data-confirm-button="Supprimer définitivement">
                                                <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton(), ENT_QUOTES, 'UTF-8') ?>">
                                                <button class="icon-btn icon-btn--danger" type="submit" aria-label="Supprimer définitivement <?= htmlspecialchars($livre['titre'], ENT_QUOTES, 'UTF-8') ?>" title="Supprimer définitivement">
                                                    <span class="material-symbols-outlined" aria-hidden="true">delete_forever</span>
                                                </button>
                                            </form>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    <?php else: ?>
                                    <a class="icon-btn" href="/livres/<?= (int) $livre['id'] ?>" aria-label="Voir la fiche de <?= htmlspecialchars($livre['titre'], ENT_QUOTES, 'UTF-8') ?>" title="Voir la fiche">
                                        <span class="material-symbols-outlined" aria-hidden="true">visibility</span>
                                    </a>
                                    <?php if ($gestionnaire): ?>
                                        <a class="icon-btn" href="/livres/<?= (int) $livre['id'] ?>/modifier" aria-label="Modifier <?= htmlspecialchars($livre['titre'], ENT_QUOTES, 'UTF-8') ?>" title="Modifier">
                                            <span class="material-symbols-outlined" aria-hidden="true">edit</span>
                                        </a>
                                        <?php if (!$livre['est_emprunte']): ?>
                                            <form method="post" action="/livres/<?= (int) $livre['id'] ?>/supprimer"
                                                  data-confirm
                                                  data-confirm-title="Supprimer ce livre"
                                                  data-confirm-message="« <?= htmlspecialchars($livre['titre'], ENT_QUOTES, 'UTF-8') ?> » sera retiré du catalogue."
                                                  data-confirm-button="Supprimer">
                                                <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton(), ENT_QUOTES, 'UTF-8') ?>">
                                                <button class="icon-btn icon-btn--danger" type="submit" aria-label="Supprimer <?= htmlspecialchars($livre['titre'], ENT_QUOTES, 'UTF-8') ?>" title="Supprimer">
                                                    <span class="material-symbols-outlined" aria-hidden="true">delete</span>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    <?php endif; ?>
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
            'urlBase' => $urlPage,
            'total' => $total,
            'parPage' => 20,
            'libelle' => 'livre',
        ]); ?>
    </div>
<?php endif; ?>
</div>
