<?php
$empruntEnCours = false;
foreach ($emprunt['lignes'] as $ligne) {
    if ($ligne['rendu_le'] === null) {
        $empruntEnCours = true;
        break;
    }
}
?>

<div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-4">
    <div>
        <a class="text-decoration-none" href="/emprunts">← Retour aux emprunts</a>
        <p class="text-uppercase text-muted fw-semibold mb-1 mt-3 small">Fiche emprunt</p>
        <h1 class="mb-0"><?= htmlspecialchars($titre_page) ?></h1>
    </div>
    <?php if ($empruntEnCours): ?>
        <span class="badge bg-warning">Emprunt en cours</span>
    <?php else: ?>
        <span class="badge bg-success">Tous les livres sont rendus</span>
    <?php endif; ?>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card h-100"><div class="card-body">
            <p class="text-muted mb-1">Client</p>
            <a class="fw-semibold text-decoration-none" href="/clients/<?= (int) $emprunt['id_client'] ?>">
                <?= htmlspecialchars($emprunt['client_prenom'] . ' ' . $emprunt['client_nom']) ?>
            </a>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card h-100"><div class="card-body">
            <p class="text-muted mb-1">Saisi par</p>
            <strong><?= htmlspecialchars($emprunt['utilisateur_prenom'] . ' ' . $emprunt['utilisateur_nom']) ?></strong>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card h-100"><div class="card-body">
            <p class="text-muted mb-1">Date de l’emprunt</p>
            <strong><?= htmlspecialchars(substr($emprunt['emprunte_le'], 0, 10)) ?></strong>
        </div></div>
    </div>
</div>

<div class="table-responsive">
    <table class="table table-hover mb-0">
        <thead>
            <tr>
                <th>Livre</th>
                <th>Auteur</th>
                <th>Échéance</th>
                <th>Statut</th>
                <th class="text-end">Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($emprunt['lignes'] as $ligne): ?>
                <?php $retard = $ligne['rendu_le'] === null && $ligne['retour_prevu_le'] < date('Y-m-d'); ?>
                <tr>
                    <td>
                        <a class="fw-semibold text-decoration-none" href="/livres/<?= (int) $ligne['id_livre'] ?>">
                            <?= htmlspecialchars($ligne['titre']) ?>
                        </a>
                        <?php if ($ligne['isbn']): ?>
                            <span class="d-block text-muted reference small">ISBN <?= htmlspecialchars($ligne['isbn']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($ligne['auteur']) ?></td>
                    <td><?= htmlspecialchars(substr($ligne['retour_prevu_le'], 0, 10)) ?></td>
                    <td>
                        <?php if ($ligne['rendu_le'] !== null): ?>
                            <span class="badge bg-success">Rendu le <?= htmlspecialchars(substr($ligne['rendu_le'], 0, 10)) ?></span>
                        <?php elseif ($retard): ?>
                            <span class="badge bg-danger">En retard</span>
                        <?php else: ?>
                            <span class="badge bg-warning">En cours</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-end">
                        <?php if ($ligne['rendu_le'] === null): ?>
                            <form method="post" action="/emprunts/lignes/<?= (int) $ligne['id'] ?>/rendre">
                                <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton()) ?>">
                                <button class="btn btn-sm btn-primary" type="submit">Rendre</button>
                            </form>
                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
