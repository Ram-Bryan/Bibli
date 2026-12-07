<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <p class="text-uppercase text-muted fw-semibold mb-1 small">Vue générale</p>
        <h1 class="mb-0">Tableau de bord</h1>
    </div>
    <?php if ($complet): ?>
        <form method="get" action="/" class="d-flex align-items-center gap-2">
            <label class="form-label mb-0" for="periode">Période</label>
            <select id="periode" class="form-select" name="jours" onchange="this.form.submit()">
                <option value="7" <?= $donnees['jours'] === 7 ? 'selected' : '' ?>>7 jours</option>
                <option value="30" <?= $donnees['jours'] === 30 ? 'selected' : '' ?>>30 jours</option>
            </select>
        </form>
    <?php endif; ?>
</div>

<?php if (!$complet): ?>
    <div class="row g-4">
        <div class="col-md-4">
            <div class="card h-100"><div class="card-body p-4">
                <p class="text-muted mb-1">Livres en retard aujourd’hui</p>
                <p class="display-6 fw-semibold mb-0 reference"><?= (int) $donnees['retards'] ?></p>
            </div></div>
        </div>
        <div class="col-md-8">
            <div class="card h-100"><div class="card-body p-4">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h2 class="h5 mb-0">Derniers emprunts</h2>
                    <a class="text-decoration-none" href="/emprunts">Voir tout</a>
                </div>
                <?php if (!$donnees['derniers']): ?>
                    <p class="text-muted mb-0">Aucun emprunt enregistré.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead><tr><th>Référence</th><th>Client</th><th>Date</th></tr></thead>
                            <tbody>
                                <?php foreach ($donnees['derniers'] as $emprunt): ?>
                                    <tr>
                                        <td><a class="text-decoration-none" href="/emprunts/<?= (int) $emprunt['id'] ?>">#<?= str_pad((string) $emprunt['id'], 6, '0', STR_PAD_LEFT) ?></a></td>
                                        <td><?= htmlspecialchars($emprunt['client_prenom'] . ' ' . $emprunt['client_nom']) ?></td>
                                        <td><?= htmlspecialchars(substr($emprunt['emprunte_le'], 0, 10)) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div></div>
        </div>
    </div>
<?php else: ?>
    <p class="text-muted small mb-3">Données calculées le <?= htmlspecialchars(date('d/m/Y')) ?>.</p>

    <div class="row g-3 mb-4">
        <?php
        $cartes = [
            ['Livres au total', $donnees['livres'], 'menu_book'],
            ['Disponibles', $donnees['disponibles'], 'check_circle'],
            ['Empruntés', $donnees['empruntes'], 'swap_horiz'],
            ['En retard', $donnees['retards'], 'warning'],
            ['Clients', $donnees['clients'], 'group'],
            ['Emprunts sur ' . $donnees['jours'] . ' j', $donnees['empruntsPeriode'], 'history'],
        ];
        foreach ($cartes as $carte):
        ?>
            <div class="col-sm-6 col-xl-2">
                <div class="card h-100"><div class="card-body">
                    <p class="text-muted mb-1 small"><?= htmlspecialchars($carte[0]) ?></p>
                    <p class="display-6 fw-semibold mb-0 reference"><?= (int) $carte[1] ?></p>
                </div></div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="row g-4">
        <div class="col-xl-7">
            <div class="card h-100">
                <div class="card-header py-3"><h2 class="h5 mb-0">Emprunts par jour</h2></div>
                <div class="card-body">
                    <?php if (!$donnees['parJour']): ?>
                        <p class="text-muted mb-0">Aucun emprunt sur cette période.</p>
                    <?php else: ?>
                        <?php
                        $maximum = 1;
                        foreach ($donnees['parJour'] as $jour) {
                            $maximum = max($maximum, (int) $jour['total']);
                        }
                        ?>
                        <div class="d-flex align-items-end gap-2" style="height: 220px;">
                            <?php foreach ($donnees['parJour'] as $jour): ?>
                                <?php $hauteur = round(((int) $jour['total'] / $maximum) * 170); ?>
                                <div class="flex-fill text-center">
                                    <div class="rounded-top mx-auto" title="<?= (int) $jour['total'] ?> emprunt(s)" style="width: 100%; max-width: 38px; height: <?= (int) $hauteur ?>px; min-height: 4px; background: var(--color-primary);"></div>
                                    <div class="small text-muted mt-2"><?= htmlspecialchars(substr($jour['jour'], 5, 5)) ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-xl-5">
            <div class="card h-100">
                <div class="card-header py-3"><h2 class="h5 mb-0">Livres en retard</h2></div>
                <div class="card-body">
                    <?php if (!$donnees['listeRetards']): ?>
                        <p class="text-muted mb-0">Aucun retard enregistré.</p>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($donnees['listeRetards'] as $retard): ?>
                                <div class="list-group-item px-0">
                                    <strong class="d-block"><?= htmlspecialchars($retard['titre']) ?></strong>
                                    <span class="text-muted">
                                        <?= htmlspecialchars($retard['client_prenom'] . ' ' . $retard['client_nom']) ?>
                                        — échéance <?= htmlspecialchars(substr($retard['retour_prevu_le'], 0, 10)) ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
