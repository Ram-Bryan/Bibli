<?php $historique = $historique ?? []; ?>

<article class="card dashboard-table-card" aria-labelledby="historique-livre-title">
    <header class="card-header">
        <div>
            <h2 class="card-title" id="historique-livre-title">Historique des emprunts</h2>
            <p class="card-subtitle">Les prêts enregistrés pour ce livre.</p>
        </div>
        <span class="badge badge--neutral badge--plain"><?= count($historique) ?> emprunt<?= count($historique) > 1 ? 's' : '' ?></span>
    </header>

    <?php if (!$historique): ?>
        <div class="card-body">
            <div class="status-note">
                <span class="material-symbols-outlined" aria-hidden="true">info</span>
                <span>Aucun emprunt n’a encore été enregistré pour ce livre.</span>
            </div>
        </div>
    <?php else: ?>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Client</th>
                        <th scope="col">Emprunté le</th>
                        <th scope="col">Retour prévu</th>
                        <th scope="col">Rendu le</th>
                        <th scope="col">Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($historique as $ligne): ?>
                        <?php
                        if ($ligne['rendu_le'] !== null) {
                            $statut = 'Rendu';
                            $classeStatut = 'badge--success';
                        } elseif ($ligne['retour_prevu_le'] < date('Y-m-d')) {
                            $statut = 'En retard';
                            $classeStatut = 'badge--danger';
                        } else {
                            $statut = 'En cours';
                            $classeStatut = 'badge--warning';
                        }
                        $nomClient = trim($ligne['client_prenom'] . ' ' . $ligne['client_nom']);
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($nomClient, ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="cell-nowrap"><?= htmlspecialchars(date('d/m/Y', strtotime($ligne['emprunte_le'])), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="cell-nowrap"><?= htmlspecialchars(date('d/m/Y', strtotime($ligne['retour_prevu_le'])), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="cell-nowrap"><?= $ligne['rendu_le'] ? htmlspecialchars(date('d/m/Y', strtotime($ligne['rendu_le'])), ENT_QUOTES, 'UTF-8') : '—' ?></td>
                            <td><span class="badge <?= $classeStatut ?>"><?= $statut ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</article>
