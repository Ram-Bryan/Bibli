<?php
$utilisateur = Auth::utilisateur();
$gestionnaire = in_array($utilisateur['role_code'] ?? '', ['gestionnaire', 'admin'], true);
?>

<div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-4">
    <div>
        <a class="text-decoration-none" href="/clients">← Retour aux clients</a>
        <p class="text-uppercase text-muted fw-semibold mb-1 mt-3 small">Fiche lecteur</p>
        <h1 class="mb-0"><?= htmlspecialchars($titre_page) ?></h1>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-secondary" href="/clients/<?= (int) $client['id'] ?>/modifier">Modifier</a>
        <?php if ($gestionnaire): ?>
            <form
                method="post"
                action="/clients/<?= (int) $client['id'] ?>/supprimer"
                onsubmit="return confirm('Confirmer la suppression de ce client ?');"
            >
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton()) ?>">
                <button class="btn btn-danger" type="submit">Supprimer</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header py-3">
                <h2 class="h5 mb-0">Informations personnelles</h2>
            </div>
            <div class="card-body p-4">
                <dl class="row mb-0 gy-3">
                    <dt class="col-sm-4 text-muted">Nom</dt>
                    <dd class="col-sm-8 fw-semibold mb-0"><?= htmlspecialchars($client['nom']) ?></dd>

                    <dt class="col-sm-4 text-muted">Prénom</dt>
                    <dd class="col-sm-8 fw-semibold mb-0"><?= htmlspecialchars($client['prenom']) ?></dd>

                    <dt class="col-sm-4 text-muted">Téléphone</dt>
                    <dd class="col-sm-8 mb-0"><?= htmlspecialchars($client['telephone'] ?: 'Non renseigné') ?></dd>

                    <dt class="col-sm-4 text-muted">E-mail</dt>
                    <dd class="col-sm-8 mb-0">
                        <?php if ($client['email']): ?>
                            <a href="mailto:<?= htmlspecialchars($client['email']) ?>"><?= htmlspecialchars($client['email']) ?></a>
                        <?php else: ?>
                            Non renseigné
                        <?php endif; ?>
                    </dd>

                    <dt class="col-sm-4 text-muted">Créé le</dt>
                    <dd class="col-sm-8 mb-0"><time><?= htmlspecialchars(substr($client['cree_le'], 0, 10)) ?></time></dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-body p-4">
                <p class="text-muted mb-1">Livres actuellement empruntés</p>
                <p class="display-6 fw-semibold mb-3 reference"><?= (int) $livres_en_cours ?></p>

                <?php if ($livres_en_cours > 0): ?>
                    <div class="alert alert-warning mb-0" role="status">
                        La suppression est bloquée tant qu’au moins un livre est en cours.
                    </div>
                <?php else: ?>
                    <div class="alert alert-success mb-0" role="status">
                        Aucun emprunt en cours pour ce client.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="card mt-4">
    <div class="card-header py-3">
        <h2 class="h5 mb-0">Historique des emprunts</h2>
    </div>

    <?php if (!$emprunts): ?>
        <div class="card-body">
            <p class="text-muted mb-0">Aucun emprunt enregistré pour ce client.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Emprunt</th>
                        <th>Date</th>
                        <th>Livre</th>
                        <th>Échéance</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($emprunts as $emprunt): ?>
                        <?php
                        $retard = $emprunt['rendu_le'] === null
                            && $emprunt['retour_prevu_le'] < date('Y-m-d');
                        ?>
                        <tr>
                            <td>
                                <a class="text-decoration-none reference" href="/emprunts/<?= (int) $emprunt['id'] ?>">
                                    #<?= str_pad((string) $emprunt['id'], 6, '0', STR_PAD_LEFT) ?>
                                </a>
                            </td>
                            <td><?= htmlspecialchars(substr($emprunt['emprunte_le'], 0, 10)) ?></td>
                            <td>
                                <a class="text-decoration-none" href="/livres/<?= (int) $emprunt['livre_id'] ?>">
                                    <?= htmlspecialchars($emprunt['titre']) ?>
                                </a>
                            </td>
                            <td><?= htmlspecialchars(substr($emprunt['retour_prevu_le'], 0, 10)) ?></td>
                            <td>
                                <?php if ($emprunt['rendu_le'] !== null): ?>
                                    <span class="badge bg-success">Rendu</span>
                                <?php elseif ($retard): ?>
                                    <span class="badge bg-danger">En retard</span>
                                <?php else: ?>
                                    <span class="badge bg-warning">En cours</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
