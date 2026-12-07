<?php
$tri = $filtres['tri'];
$sens = strtoupper($filtres['sens']) === 'DESC' ? 'DESC' : 'ASC';
$urlTri = function ($colonne) use ($filtres, $tri, $sens) {
    $query = $filtres;
    $query['tri'] = $colonne;
    $query['sens'] = $tri === $colonne && $sens === 'ASC' ? 'DESC' : 'ASC';
    return '/livres?' . http_build_query($query);
};
$urlPage = '/livres?' . http_build_query(array_merge($filtres, array('page' => '__PAGE__')));
$gestionnaire = in_array(Auth::utilisateur()['role_code'] ?? '', array('gestionnaire', 'admin'), true);
$filtresActifs = $filtres['q'] !== '' || (int) $filtres['categorie'] > 0 || $filtres['statut'] !== '' || $filtres['etat'] !== 'actifs';
?>
<header class="page-heading catalog-heading">
    <div><h1>Livres</h1><p>Recherchez et consultez le catalogue.</p></div>
    <?php if ($gestionnaire): ?><a class="btn btn-primary" href="/livres/nouveau"><svg class="button-plus" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>Ajouter un livre</a><?php endif; ?>
</header>

<form method="get" action="/livres" class="catalog-filter card">
    <div class="catalog-filter-search"><label for="q">Recherche</label><input class="form-control" id="q" name="q" value="<?= htmlspecialchars($filtres['q'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Titre ou auteur"></div>
    <div><label for="categorie">Catégorie</label><select class="form-select" id="categorie" name="categorie"><option value="">Toutes les catégories</option><?php foreach ($categories as $categorie): ?><option value="<?= (int) $categorie['id'] ?>" <?= (int) $filtres['categorie'] === (int) $categorie['id'] ? 'selected' : '' ?>><?= htmlspecialchars($categorie['libelle'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></div>
    <div><label for="statut">Disponibilité</label><select class="form-select" id="statut" name="statut"><option value="">Tous les statuts</option><?php foreach (array('disponible' => 'Disponible', 'emprunte' => 'Emprunté', 'en_retard' => 'En retard') as $code => $libelle): ?><option value="<?= htmlspecialchars($code, ENT_QUOTES, 'UTF-8') ?>" <?= $filtres['statut'] === $code ? 'selected' : '' ?>><?= htmlspecialchars($libelle, ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></div>
    <div><label for="etat">État du livre</label><select class="form-select" id="etat" name="etat"><option value="actifs" <?= $filtres['etat'] === 'actifs' ? 'selected' : '' ?>>Actifs</option><option value="supprimes" <?= $filtres['etat'] === 'supprimes' ? 'selected' : '' ?>>Supprimés</option><option value="tous" <?= $filtres['etat'] === 'tous' ? 'selected' : '' ?>>Tous</option></select></div>
    <input type="hidden" name="tri" value="<?= htmlspecialchars($tri, ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="sens" value="<?= htmlspecialchars($sens, ENT_QUOTES, 'UTF-8') ?>">
    <button class="btn btn-primary" type="submit">Rechercher</button>
    <?php if ($filtresActifs): ?><a class="catalog-reset" href="/livres">Réinitialiser</a><?php endif; ?>
</form>

<div class="card catalog-table-card"><div class="table-responsive catalog-table-scroll"><table class="catalog-table">
        <colgroup><col class="catalog-col-title"><col class="catalog-col-author"><col class="catalog-col-category"><col class="catalog-col-status"><col class="catalog-col-due"><col class="catalog-col-actions"></colgroup>
        <thead><tr>
            <th scope="col"><a href="<?= htmlspecialchars($urlTri('titre'), ENT_QUOTES, 'UTF-8') ?>">Titre</a></th>
            <th scope="col"><a href="<?= htmlspecialchars($urlTri('auteur'), ENT_QUOTES, 'UTF-8') ?>">Auteur</a></th>
            <th scope="col"><a href="<?= htmlspecialchars($urlTri('categorie'), ENT_QUOTES, 'UTF-8') ?>">Catégorie</a></th>
            <th scope="col"><a href="<?= htmlspecialchars($urlTri('statut'), ENT_QUOTES, 'UTF-8') ?>">Statut</a></th>
            <th scope="col"><a href="<?= htmlspecialchars($urlTri('echeance'), ENT_QUOTES, 'UTF-8') ?>">Échéance</a></th>
            <th scope="col">Actions</th>
        </tr></thead>
        <tbody>
        <?php if (!$livres): ?>
            <tr><td class="catalog-empty" colspan="6"><?= $filtresActifs ? 'Aucun livre ne correspond à votre recherche.' : 'Aucun livre trouvé.' ?></td></tr>
        <?php else: foreach ($livres as $livre): ?>
            <tr>
                <td><?php if ($livre['supprime_le'] === null): ?><a class="catalog-title" href="/livres/<?= (int) $livre['id'] ?>"><?= htmlspecialchars($livre['titre'], ENT_QUOTES, 'UTF-8') ?></a><?php else: ?><?= htmlspecialchars($livre['titre'], ENT_QUOTES, 'UTF-8') ?><?php endif; ?></td>
                <td><?= htmlspecialchars($livre['auteur'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($livre['categorie'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                <td><span class="badge <?= $livre['statut'] === 'disponible' ? 'bg-success' : ($livre['statut'] === 'en_retard' ? 'bg-danger' : 'bg-warning') ?>"><?= $livre['statut'] === 'disponible' ? 'Disponible' : ($livre['statut'] === 'en_retard' ? 'En retard' : 'Emprunté') ?></span></td>
                <td><?= $livre['echeance'] ? htmlspecialchars(date('d/m/Y', strtotime($livre['echeance'])), ENT_QUOTES, 'UTF-8') : '—' ?></td>
                <td><div class="catalog-actions">
                    <?php if ($livre['supprime_le'] !== null): ?>
                        <?php if ($gestionnaire): ?><form method="post" action="/livres/<?= (int) $livre['id'] ?>/restaurer"><input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton(), ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-secondary btn-sm" type="submit">Restaurer</button></form><?php endif; ?>
                    <?php else: ?>
                    <a class="btn btn-secondary btn-sm" aria-label="Voir la fiche de <?= htmlspecialchars($livre['titre'], ENT_QUOTES, 'UTF-8') ?>" href="/livres/<?= (int) $livre['id'] ?>">Voir la fiche</a>
                    <?php if ($gestionnaire): ?>
                        <a class="btn btn-secondary btn-sm" aria-label="Modifier <?= htmlspecialchars($livre['titre'], ENT_QUOTES, 'UTF-8') ?>" href="/livres/<?= (int) $livre['id'] ?>/modifier">Modifier</a>
                        <?php if (!$livre['est_emprunte']): ?>
                            <form method="post" action="/livres/<?= (int) $livre['id'] ?>/supprimer" data-confirm-book-delete="<?= htmlspecialchars($livre['titre'], ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton(), ENT_QUOTES, 'UTF-8') ?>">
                                <button class="btn btn-danger btn-sm" type="submit" aria-label="Supprimer <?= htmlspecialchars($livre['titre'], ENT_QUOTES, 'UTF-8') ?>">Supprimer</button>
                            </form>
                        <?php else: ?><span class="catalog-action-placeholder" aria-hidden="true"></span>
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php endif; ?>
                </div></td>
            </tr>
        <?php endforeach; endif; ?></tbody>
    </table></div></div>
    <?php Flight::render('partials/pagination', array('page' => $page, 'totalPages' => $totalPages, 'urlBase' => $urlPage)); ?>
