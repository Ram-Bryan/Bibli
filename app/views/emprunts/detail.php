<?php
$empruntEnCours = false;
$livresEnCours = 0;
$empruntAnnulable = !empty($emprunt['lignes']);
foreach ($emprunt['lignes'] as $ligne) {
    if ($ligne['rendu_le'] === null) {
        $empruntEnCours = true;
        $livresEnCours++;
        if ($ligne['retour_prevu_le'] < date('Y-m-d')) {
            $empruntAnnulable = false;
        }
    } else {
        $empruntAnnulable = false;
    }
}
$dateFr = function ($valeur) {
    return $valeur ? date('d/m/Y', strtotime($valeur)) : '—';
};
$reference = function ($id, $date) {
    $annee = $date ? date('Y', strtotime($date)) : date('Y');
    return 'EMP-' . $annee . '-' . str_pad((string) $id, 3, '0', STR_PAD_LEFT);
};
$referenceEmprunt = $reference($emprunt['id'], $emprunt['emprunte_le']);
$clientNom = trim($emprunt['client_prenom'] . ' ' . $emprunt['client_nom']);
$initialesClient = strtoupper(substr((string) $emprunt['client_prenom'], 0, 1) . substr((string) $emprunt['client_nom'], 0, 1));
$libellesStatuts = array('en_cours' => 'En cours', 'en_retard' => 'En retard', 'rendu' => 'Rendu', 'annule' => 'Annulé');
$historiqueStatuts = $historiqueStatuts ?? array();
?>

<header class="page-header">
    <div class="page-header__main">
        <div class="header-with-back">
            <a class="back-link" href="/emprunts" aria-label="Retour aux emprunts">
                <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
            </a>
            <div>
                <p class="page-eyebrow">Fiche emprunt</p>
                <div class="title-row">
                    <h1 class="page-title"><?= htmlspecialchars($referenceEmprunt, ENT_QUOTES, 'UTF-8') ?></h1>
                    <?php if ($empruntEnCours): ?>
                        <span class="badge badge--warning">En cours</span>
                    <?php else: ?>
                        <span class="badge badge--success">Clôturé</span>
                    <?php endif; ?>
                </div>
                <p class="page-subtitle">Emprunt de <?= htmlspecialchars($clientNom, ENT_QUOTES, 'UTF-8') ?> enregistré le <?= htmlspecialchars($dateFr($emprunt['emprunte_le']), ENT_QUOTES, 'UTF-8') ?>.</p>
            </div>
        </div>
    </div>
    <div class="page-actions">
        <?php if ($empruntAnnulable && $empruntEnCours && $livresEnCours === count($emprunt['lignes'])): ?>
            <form method="post" action="/emprunts/<?= (int) $emprunt['id'] ?>/annuler"
                  data-confirm
                  data-confirm-title="Annuler cet emprunt ?"
                  data-confirm-message="L’emprunt sera supprimé définitivement et ses livres redeviendront disponibles. Cette action est impossible si un livre a été rendu ou est en retard."
                  data-confirm-button="Annuler l’emprunt"
                  data-submit-label="Annulation…">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton(), ENT_QUOTES, 'UTF-8') ?>">
                <button class="btn btn--danger-solid" type="submit">
                    <span class="material-symbols-outlined" aria-hidden="true">cancel</span>
                    Annuler l’emprunt
                </button>
            </form>
        <?php endif; ?>
        <a class="btn btn--secondary" href="/clients/<?= (int) $emprunt['id_client'] ?>">
            <span class="material-symbols-outlined" aria-hidden="true">person</span>
            Fiche client
        </a>
        <a class="btn btn--primary" href="/emprunts/nouveau">
            <span class="material-symbols-outlined" aria-hidden="true">add</span>
            Nouvel emprunt
        </a>
    </div>
</header>

<article class="card">
    <div class="card-body">
        <div class="detail-grid detail-grid--4">
            <div class="detail-item">
                <span class="detail-label">Client</span>
                <div class="person-cell" style="margin-top: 2px;">
                    <span class="avatar" aria-hidden="true"><?= htmlspecialchars($initialesClient, ENT_QUOTES, 'UTF-8') ?></span>
                    <span>
                        <a class="cell-title" href="/clients/<?= (int) $emprunt['id_client'] ?>"><?= htmlspecialchars($clientNom, ENT_QUOTES, 'UTF-8') ?></a>
                    </span>
                </div>
            </div>
            <div class="detail-item">
                <span class="detail-label">Saisi par</span>
                <span class="detail-value"><?= htmlspecialchars(trim($emprunt['utilisateur_prenom'] . ' ' . $emprunt['utilisateur_nom']), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <div class="detail-item">
                <span class="detail-label">Date de l’emprunt</span>
                <span class="detail-value"><?= htmlspecialchars($dateFr($emprunt['emprunte_le']), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <div class="detail-item">
                <span class="detail-label">Ouvrages</span>
                <span class="detail-value"><?= count($emprunt['lignes']) ?> livre<?= count($emprunt['lignes']) > 1 ? 's' : '' ?><?php if ($livresEnCours > 0): ?><span class="detail-note"><?= $livresEnCours ?> encore en prêt</span><?php endif; ?></span>
            </div>
        </div>
    </div>
</article>

<article class="card" style="margin-top: 20px;">
    <header class="card-header">
        <div>
            <h2 class="card-title">Historique des statuts</h2>
            <p class="card-subtitle">Changements de statut pour les livres de cet emprunt.</p>
        </div>
    </header>
    <?php if (!$historiqueStatuts): ?>
        <div class="card-body"><p class="muted">Aucun changement enregistré.</p></div>
    <?php else: ?>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr><th scope="col">Date</th><th scope="col">Livre</th><th scope="col">Statut</th><th scope="col">Effectué par</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($historiqueStatuts as $evenement): ?>
                        <?php $acteur = trim(($evenement['utilisateur_prenom'] ?? '') . ' ' . ($evenement['utilisateur_nom'] ?? '')); ?>
                        <tr>
                            <td class="cell-nowrap"><?= htmlspecialchars(date('d/m/Y H:i', strtotime($evenement['cree_le'] . ' UTC')), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($evenement['livre_titre'] ?? 'Livre supprimé', ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($libellesStatuts[$evenement['nouveau_statut']] ?? $evenement['nouveau_statut'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($acteur !== '' ? $acteur : 'Système', ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</article>

<article class="card" style="margin-top: 20px;">
    <header class="card-header">
        <div>
            <h2 class="card-title">Ouvrages de l’emprunt</h2>
            <p class="card-subtitle">Suivez chaque livre et enregistrez les retours.</p>
        </div>
    </header>

    <div class="table-scroll">
        <table class="data-table">
            <thead>
                <tr>
                    <th scope="col">Livre</th>
                    <th scope="col">Auteur</th>
                    <th scope="col">Échéance</th>
                    <th scope="col">Statut</th>
                    <th scope="col" class="cell-actions">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($emprunt['lignes'] as $ligne): ?>
                    <?php $retard = $ligne['rendu_le'] === null && $ligne['retour_prevu_le'] < date('Y-m-d'); ?>
                    <tr>
                        <td>
                            <div class="book-cell">
                                <span class="book-spine" aria-hidden="true"><span class="material-symbols-outlined">menu_book</span></span>
                                <span>
                                    <a class="cell-title" href="/livres/<?= (int) $ligne['id_livre'] ?>"><?= htmlspecialchars($ligne['titre'], ENT_QUOTES, 'UTF-8') ?></a>
                                    <?php if ($ligne['isbn']): ?>
                                        <span class="cell-sub isbn">ISBN <?= htmlspecialchars($ligne['isbn'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php endif; ?>
                                </span>
                            </div>
                        </td>
                        <td><?= htmlspecialchars($ligne['auteur'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="cell-nowrap"><?= htmlspecialchars($dateFr($ligne['retour_prevu_le']), ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <?php if ($ligne['rendu_le'] !== null): ?>
                                <span class="badge badge--success">Rendu le <?= htmlspecialchars($dateFr($ligne['rendu_le']), ENT_QUOTES, 'UTF-8') ?></span>
                            <?php elseif ($retard): ?>
                                <span class="badge badge--danger">En retard</span>
                            <?php else: ?>
                                <span class="badge badge--warning">En cours</span>
                            <?php endif; ?>
                        </td>
                        <td class="cell-actions">
                            <?php if ($ligne['rendu_le'] === null): ?>
                                <form method="post" action="/emprunts/lignes/<?= (int) $ligne['id'] ?>/rendre" data-submit-label="Retour…">
                                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton(), ENT_QUOTES, 'UTF-8') ?>">
                                    <button class="btn btn--primary btn--sm" type="submit">
                                        <span class="material-symbols-outlined" aria-hidden="true">assignment_turned_in</span>
                                        Rendre
                                    </button>
                                </form>
                            <?php else: ?>
                                <span class="muted">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</article>
