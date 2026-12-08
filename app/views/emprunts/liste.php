<?php
$filtre = $filtre ?? 'tous';
$recherche = $recherche ?? '';
$tri = $tri ?? 'date';
$sens = strtoupper((string) ($sens ?? 'DESC')) === 'ASC' ? 'ASC' : 'DESC';
$sensInverse = $sens === 'ASC' ? 'DESC' : 'ASC';
$dateFr = function ($valeur) {
    return $valeur ? date('d/m/Y', strtotime($valeur)) : '—';
};
$reference = function ($id, $date) {
    $annee = $date ? date('Y', strtotime($date)) : date('Y');
    return 'EMP-' . $annee . '-' . str_pad((string) $id, 3, '0', STR_PAD_LEFT);
};
$filtresActifs = $filtre !== 'tous' || $recherche !== '';
$urlTri = function ($champ) use ($filtre, $recherche, $tri, $sens, $sensInverse) {
    return '/emprunts?' . http_build_query([
        'filtre' => $filtre,
        'q' => $recherche,
        'tri' => $champ,
        'sens' => $tri === $champ ? $sensInverse : 'ASC',
    ]);
};
$urlBase = '/emprunts?' . http_build_query(['filtre' => $filtre, 'q' => $recherche, 'tri' => $tri, 'sens' => $sens]) . '&page=__PAGE__';
?>

<header class="page-header">
    <div class="page-header__main">
        <p class="page-eyebrow">Mouvements des livres</p>
        <h1 class="page-title">Emprunts</h1>
        <p class="page-subtitle">Suivez les prêts en cours, les retours et les échéances dépassées.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn--primary" href="/emprunts/nouveau">
            <span class="material-symbols-outlined" aria-hidden="true">add</span>
            Nouvel emprunt
        </a>
    </div>
</header>

<section class="card filter-card" aria-label="Filtres des emprunts">
    <form method="get" action="/emprunts" class="filter-form">
        <div class="field field--search">
            <label class="field-label" for="recherche-emprunts">Rechercher</label>
            <div class="search-wrap">
                <span class="material-symbols-outlined input-icon" aria-hidden="true">search</span>
                <input id="recherche-emprunts" class="input" type="search" name="q" data-debounce-search="400" value="<?= htmlspecialchars($recherche, ENT_QUOTES, 'UTF-8') ?>" placeholder="Client ou titre">
            </div>
        </div>
        <div class="field field--compact">
            <label class="field-label" for="filtre-emprunts">Statut</label>
            <select id="filtre-emprunts" class="select" name="filtre">
                <option value="tous" <?= $filtre === 'tous' ? 'selected' : '' ?>>Tous</option>
                <option value="cours" <?= $filtre === 'cours' ? 'selected' : '' ?>>En cours</option>
                <option value="retard" <?= $filtre === 'retard' ? 'selected' : '' ?>>En retard</option>
                <option value="rendus" <?= $filtre === 'rendus' ? 'selected' : '' ?>>Rendus</option>
            </select>
        </div>
        <input type="hidden" name="tri" value="<?= htmlspecialchars($tri, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="sens" value="<?= htmlspecialchars($sens, ENT_QUOTES, 'UTF-8') ?>">
        <div class="filter-actions">
            <button class="btn btn--primary" type="submit">
                <span class="material-symbols-outlined" aria-hidden="true">filter_alt</span>
                Filtrer
            </button>
            <?php if ($filtresActifs): ?>
                <a class="filter-reset" href="/emprunts">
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
    <span><strong><?= number_format((int) $total, 0, ',', ' ') ?></strong> emprunt<?= $total > 1 ? 's' : '' ?> enregistré<?= $total > 1 ? 's' : '' ?></span>
</p>

<?php if (!$emprunts): ?>
    <div class="card">
        <?php Flight::render('partials/liste_vide', [
            'icone' => 'swap_horiz',
            'titre' => 'Aucun emprunt trouvé',
            'message' => $filtresActifs
                ? 'Aucun emprunt ne correspond à vos filtres. Essayez une autre recherche.'
                : 'Aucun emprunt enregistré pour le moment. Créez le premier prêt.',
            'actionUrl' => '/emprunts/nouveau',
            'actionLabel' => 'Créer un emprunt',
        ]); ?>
    </div>
<?php else: ?>
    <div class="table-card">
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Référence</th>
                        <?php foreach (['client' => 'Client', 'date' => 'Date', 'livres' => 'Livres', 'echeance' => 'Échéance', 'statut' => 'Statut'] as $champ => $libelle): ?>
                            <th scope="col">
                                <a class="sort-link" href="<?= htmlspecialchars($urlTri($champ), ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars($libelle, ENT_QUOTES, 'UTF-8') ?>
                                    <?php if ($tri === $champ): ?>
                                        <span class="material-symbols-outlined" aria-hidden="true"><?= $sens === 'ASC' ? 'arrow_upward' : 'arrow_downward' ?></span>
                                    <?php endif; ?>
                                </a>
                            </th>
                        <?php endforeach; ?>
                        <th scope="col" class="cell-actions">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($emprunts as $emprunt): ?>
                        <?php
                        $enRetard = (int) ($emprunt['livres_en_cours'] ?? 0) > 0
                            && $emprunt['prochain_retour']
                            && $emprunt['prochain_retour'] < date('Y-m-d');
                        $initiales = strtoupper(substr((string) $emprunt['client_prenom'], 0, 1) . substr((string) $emprunt['client_nom'], 0, 1));
                        $clientNom = trim($emprunt['client_prenom'] . ' ' . $emprunt['client_nom']);
                        $referenceEmprunt = $reference($emprunt['id'], $emprunt['emprunte_le']);
                        ?>
                        <tr>
                            <td><a class="cell-mono" href="/emprunts/<?= (int) $emprunt['id'] ?>"><?= htmlspecialchars($referenceEmprunt, ENT_QUOTES, 'UTF-8') ?></a></td>
                            <td>
                                <div class="person-cell">
                                    <span class="avatar" aria-hidden="true"><?= htmlspecialchars($initiales, ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="cell-title"><?= htmlspecialchars($clientNom, ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                            </td>
                            <td class="cell-nowrap"><?= htmlspecialchars($dateFr($emprunt['emprunte_le']), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="badge badge--neutral badge--plain"><?= (int) $emprunt['nombre_livres'] ?> livre<?= (int) $emprunt['nombre_livres'] > 1 ? 's' : '' ?></span></td>
                            <td class="cell-nowrap"><?= htmlspecialchars($dateFr($emprunt['prochain_retour']), ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <?php if ((int) $emprunt['livres_en_cours'] === 0): ?>
                                    <span class="badge badge--success">Rendu</span>
                                <?php elseif ($enRetard): ?>
                                    <span class="badge badge--danger">En retard</span>
                                <?php else: ?>
                                    <span class="badge badge--warning">En cours</span>
                                <?php endif; ?>
                            </td>
                            <td class="cell-actions">
                                <a class="icon-btn" href="/emprunts/<?= (int) $emprunt['id'] ?>" aria-label="Voir l’emprunt <?= htmlspecialchars($referenceEmprunt, ENT_QUOTES, 'UTF-8') ?>" title="Voir l’emprunt">
                                    <span class="material-symbols-outlined" aria-hidden="true">visibility</span>
                                </a>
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
            'libelle' => 'emprunt',
        ]); ?>
    </div>
<?php endif; ?>
</div>
