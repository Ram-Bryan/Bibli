<?php
$filtres = $filtres ?? [];
$q = (string) ($filtres['q'] ?? '');
$etat = (string) ($filtres['etat'] ?? 'actifs');
$tri = (string) ($filtres['tri'] ?? 'nom');
$sens = strtoupper((string) ($filtres['sens'] ?? 'ASC')) === 'DESC' ? 'DESC' : 'ASC';
$sensInverse = $sens === 'ASC' ? 'DESC' : 'ASC';
$utilisateur = Auth::utilisateur();

$parametresUrl = [
    'q' => $q,
    'etat' => $etat,
    'tri' => $tri,
    'sens' => $sens,
];
$chaineUrl = http_build_query($parametresUrl);
$urlBase = '/clients?' . $chaineUrl . '&page=__PAGE__';
?>

<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <p class="text-uppercase text-muted fw-semibold mb-1 small">Gestion des lecteurs</p>
        <h1 class="mb-0">Clients</h1>
    </div>
    <a class="btn btn-primary" href="/clients/nouveau">
        + Nouveau client
    </a>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="get" action="/clients" class="row g-3 align-items-end">
            <div class="col-lg-5">
                <label class="form-label" for="recherche-clients">Rechercher</label>
                <input
                    id="recherche-clients"
                    class="form-control"
                    type="search"
                    name="q"
                    value="<?= htmlspecialchars($q) ?>"
                    placeholder="Nom, prénom, téléphone ou e-mail"
                >
            </div>
            <div class="col-sm-6 col-lg-3">
                <label class="form-label" for="etat-clients">État</label>
                <select id="etat-clients" class="form-select" name="etat">
                    <option value="actifs" <?= $etat === 'actifs' ? 'selected' : '' ?>>Actifs</option>
                    <option value="supprimes" <?= $etat === 'supprimes' ? 'selected' : '' ?>>Supprimés</option>
                    <option value="tous" <?= $etat === 'tous' ? 'selected' : '' ?>>Tous les clients</option>
                </select>
            </div>
            <div class="col-sm-6 col-lg-2">
                <label class="form-label" for="tri-clients">Trier par</label>
                <select id="tri-clients" class="form-select" name="tri">
                    <option value="nom" <?= $tri === 'nom' ? 'selected' : '' ?>>Nom</option>
                    <option value="prenom" <?= $tri === 'prenom' ? 'selected' : '' ?>>Prénom</option>
                    <option value="telephone" <?= $tri === 'telephone' ? 'selected' : '' ?>>Téléphone</option>
                    <option value="email" <?= $tri === 'email' ? 'selected' : '' ?>>E-mail</option>
                    <option value="cree_le" <?= $tri === 'cree_le' ? 'selected' : '' ?>>Date de création</option>
                </select>
            </div>
            <input type="hidden" name="sens" value="<?= htmlspecialchars($sens) ?>">
            <div class="col-sm-12 col-lg-2 d-grid d-lg-block">
                <button class="btn btn-primary w-100" type="submit">Filtrer</button>
            </div>
        </form>
    </div>
</div>

<div class="d-flex align-items-center justify-content-between mb-2">
    <p class="text-muted mb-0"><strong><?= (int) $total ?></strong> client<?= $total > 1 ? 's' : '' ?></p>
    <?php if ($q !== '' || $etat !== 'actifs'): ?>
        <a class="text-decoration-none" href="/clients">Réinitialiser les filtres</a>
    <?php endif; ?>
</div>

<?php if (!$clients): ?>
    <div class="card">
        <div class="card-body py-5 text-center">
            <h2 class="h5">Aucun client trouvé</h2>
            <p class="text-muted mb-3">Modifiez vos filtres ou ajoutez un nouveau lecteur.</p>
            <a class="btn btn-primary" href="/clients/nouveau">Créer un client</a>
        </div>
    </div>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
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
                        $nouveauSens = $tri === $champ ? $sensInverse : 'ASC';
                    ?>
                        <th scope="col">
                            <a class="text-decoration-none text-reset" href="/clients?<?= htmlspecialchars(http_build_query(['q' => $q, 'etat' => $etat, 'tri' => $champ, 'sens' => $nouveauSens])) ?>">
                                <?= htmlspecialchars($libelle) ?>
                                <?php if ($tri === $champ): ?><?= $sens === 'ASC' ? '↑' : '↓' ?><?php endif; ?>
                            </a>
                        </th>
                    <?php endforeach; ?>
                    <th scope="col">État</th>
                    <th scope="col" class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($clients as $client): ?>
                    <tr>
                        <td class="fw-semibold">
                            <?php if ($client['supprime_le']): ?>
                                <?= htmlspecialchars($client['nom']) ?>
                            <?php else: ?>
                                <a href="/clients/<?= (int) $client['id'] ?>" class="text-decoration-none">
                                    <?= htmlspecialchars($client['nom']) ?>
                                </a>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($client['prenom']) ?></td>
                        <td><?= htmlspecialchars($client['telephone'] ?? '—') ?></td>
                        <td><?= htmlspecialchars($client['email'] ?? '—') ?></td>
                        <td>
                            <?php if ($client['supprime_le']): ?>
                                <span class="badge bg-secondary">Supprimé</span>
                            <?php else: ?>
                                <span class="badge bg-success">Actif</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <?php if ($client['supprime_le']): ?>
                                <?php if (($utilisateur['role_code'] ?? '') === 'gestionnaire' || ($utilisateur['role_code'] ?? '') === 'admin'): ?>
                                    <form method="post" action="/clients/<?= (int) $client['id'] ?>/restaurer" class="d-inline" onsubmit="return confirm('Confirmer la restauration de ce client ?');">
                                        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton()) ?>">
                                        <button class="btn btn-sm btn-secondary" type="submit">Restaurer</button>
                                    </form>
                                <?php endif; ?>
                            <?php else: ?>
                                <a class="btn btn-sm btn-secondary" href="/clients/<?= (int) $client['id'] ?>">Voir</a>
                            <?php endif; ?>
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
    ]); ?>
<?php endif; ?>
