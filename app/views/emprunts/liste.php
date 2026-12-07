<?php
$filtre = $filtre ?? 'tous';
$recherche = $recherche ?? '';
?>

<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <p class="text-uppercase text-muted fw-semibold mb-1 small">Mouvements des livres</p>
        <h1 class="mb-0">Emprunts</h1>
    </div>
    <a class="btn btn-primary" href="/emprunts/nouveau">+ Nouvel emprunt</a>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="get" action="/emprunts" class="row g-3 align-items-end">
            <div class="col-md-5">
                <label class="form-label" for="recherche-emprunts">Rechercher</label>
                <input id="recherche-emprunts" class="form-control" type="search" name="q" value="<?= htmlspecialchars($recherche) ?>" placeholder="Client ou titre">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="filtre-emprunts">Statut</label>
                <select id="filtre-emprunts" class="form-select" name="filtre">
                    <option value="tous" <?= $filtre === 'tous' ? 'selected' : '' ?>>Tous</option>
                    <option value="cours" <?= $filtre === 'cours' ? 'selected' : '' ?>>En cours</option>
                    <option value="retard" <?= $filtre === 'retard' ? 'selected' : '' ?>>En retard</option>
                    <option value="rendus" <?= $filtre === 'rendus' ? 'selected' : '' ?>>Rendus</option>
                </select>
            </div>
            <div class="col-md-3 d-grid">
                <button class="btn btn-primary" type="submit">Filtrer</button>
            </div>
        </form>
    </div>
</div>

<p class="text-muted"><strong><?= (int) $total ?></strong> emprunt<?= $total > 1 ? 's' : '' ?></p>

<?php if (!$emprunts): ?>
    <div class="card">
        <div class="card-body py-5 text-center">
            <h2 class="h5">Aucun emprunt trouvé</h2>
            <p class="text-muted mb-3">Modifiez les filtres ou créez un nouvel emprunt.</p>
            <a class="btn btn-primary" href="/emprunts/nouveau">Créer un emprunt</a>
        </div>
    </div>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Référence</th>
                    <th>Client</th>
                    <th>Date</th>
                    <th>Livres</th>
                    <th>Échéance</th>
                    <th>Statut</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($emprunts as $emprunt): ?>
                    <?php
                    $enRetard = (int) ($emprunt['livres_en_cours'] ?? 0) > 0
                        && $emprunt['prochain_retour']
                        && $emprunt['prochain_retour'] < date('Y-m-d');
                    ?>
                    <tr>
                        <td class="fw-semibold reference">#<?= str_pad((string) $emprunt['id'], 6, '0', STR_PAD_LEFT) ?></td>
                        <td><?= htmlspecialchars($emprunt['client_prenom'] . ' ' . $emprunt['client_nom']) ?></td>
                        <td><?= htmlspecialchars(substr($emprunt['emprunte_le'], 0, 10)) ?></td>
                        <td><?= (int) $emprunt['nombre_livres'] ?></td>
                        <td><?= $emprunt['prochain_retour'] ? htmlspecialchars(substr($emprunt['prochain_retour'], 0, 10)) : '—' ?></td>
                        <td>
                            <?php if ((int) $emprunt['livres_en_cours'] === 0): ?>
                                <span class="badge bg-success">Rendu</span>
                            <?php elseif ($enRetard): ?>
                                <span class="badge bg-danger">En retard</span>
                            <?php else: ?>
                                <span class="badge bg-warning">En cours</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <a class="btn btn-sm btn-secondary" href="/emprunts/<?= (int) $emprunt['id'] ?>">Voir</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php
    $urlBase = '/emprunts?' . http_build_query(['filtre' => $filtre, 'q' => $recherche]) . '&page=__PAGE__';
    Flight::render('partials/pagination', [
        'page' => $page,
        'totalPages' => $totalPages,
        'urlBase' => $urlBase,
    ]);
    ?>
<?php endif; ?>
