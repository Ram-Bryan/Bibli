<?php
$utilisateur = Auth::utilisateur();
$gestionnaire = in_array($utilisateur['role_code'] ?? '', ['gestionnaire', 'admin'], true);
$nomComplet = trim($client['prenom'] . ' ' . $client['nom']);
$initiales = strtoupper(substr((string) $client['prenom'], 0, 1) . substr((string) $client['nom'], 0, 1));
$dateFr = function ($valeur) {
    return $valeur ? date('d/m/Y', strtotime($valeur)) : '—';
};
$reference = function ($id, $date) {
    $annee = $date ? date('Y', strtotime($date)) : date('Y');
    return 'EMP-' . $annee . '-' . str_pad((string) $id, 3, '0', STR_PAD_LEFT);
};
?>

<header class="page-header">
    <div class="page-header__main">
        <div class="header-with-back">
            <a class="back-link" href="/clients" aria-label="Retour aux clients">
                <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
            </a>
            <div>
                <p class="page-eyebrow">Fiche lecteur</p>
                <div class="title-row">
                    <h1 class="page-title"><?= htmlspecialchars($nomComplet, ENT_QUOTES, 'UTF-8') ?></h1>
                    <?php if ($client['supprime_le']): ?>
                        <span class="badge badge--neutral">Supprimé</span>
                    <?php else: ?>
                        <span class="badge badge--success">Actif</span>
                    <?php endif; ?>
                </div>
                <p class="page-subtitle">Inscrit le <?= htmlspecialchars($dateFr($client['cree_le']), ENT_QUOTES, 'UTF-8') ?>.</p>
            </div>
        </div>
    </div>
    <div class="page-actions">
        <a class="btn btn--secondary" href="/clients/<?= (int) $client['id'] ?>/modifier">
            <span class="material-symbols-outlined" aria-hidden="true">edit</span>
            Modifier
        </a>
        <?php if ($gestionnaire): ?>
            <form method="post" action="/clients/<?= (int) $client['id'] ?>/supprimer"
                  data-confirm
                  data-confirm-title="Supprimer ce client"
                  data-confirm-message="Le compte de <?= htmlspecialchars($nomComplet, ENT_QUOTES, 'UTF-8') ?> sera archivé. Cette action est réversible par un gestionnaire."
                  data-confirm-button="Supprimer">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton(), ENT_QUOTES, 'UTF-8') ?>">
                <button class="btn btn--danger" type="submit">
                    <span class="material-symbols-outlined" aria-hidden="true">delete</span>
                    Supprimer
                </button>
            </form>
        <?php endif; ?>
    </div>
</header>

<div class="detail-layout">
    <article class="card">
        <header class="card-header">
            <div>
                <h2 class="card-title">Informations personnelles</h2>
                <p class="card-subtitle">Coordonnées et repères du lecteur.</p>
            </div>
            <span class="avatar avatar--sm" aria-hidden="true"><?= htmlspecialchars($initiales, ENT_QUOTES, 'UTF-8') ?></span>
        </header>
        <div class="card-body">
            <div class="detail-grid">
                <div class="detail-item">
                    <span class="detail-label">Nom</span>
                    <span class="detail-value detail-value--lg"><?= htmlspecialchars($client['nom'], ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Prénom</span>
                    <span class="detail-value detail-value--lg"><?= htmlspecialchars($client['prenom'], ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Téléphone</span>
                    <span class="detail-value">
                        <?php if ($client['telephone']): ?>
                            <a href="tel:<?= htmlspecialchars($client['telephone'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($client['telephone'], ENT_QUOTES, 'UTF-8') ?></a>
                        <?php else: ?>
                            <span class="muted">Non renseigné</span>
                        <?php endif; ?>
                    </span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">E-mail</span>
                    <span class="detail-value">
                        <?php if ($client['email']): ?>
                            <a href="mailto:<?= htmlspecialchars($client['email'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($client['email'], ENT_QUOTES, 'UTF-8') ?></a>
                        <?php else: ?>
                            <span class="muted">Non renseigné</span>
                        <?php endif; ?>
                    </span>
                </div>
                <div class="detail-item detail-item--wide">
                    <span class="detail-label">Date d’inscription</span>
                    <span class="detail-value"><time datetime="<?= htmlspecialchars(substr($client['cree_le'], 0, 10), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($dateFr($client['cree_le']), ENT_QUOTES, 'UTF-8') ?></time></span>
                </div>
            </div>
        </div>
    </article>

    <aside class="card">
        <header class="card-header">
            <div>
                <h2 class="card-title">Prêts en cours</h2>
                <p class="card-subtitle">Situation actuelle du lecteur.</p>
            </div>
        </header>
        <div class="card-body">
            <div class="stat-highlight">
                <span class="stat-highlight-value"><?= (int) $livres_en_cours ?></span>
                <span class="stat-highlight-label">Livre<?= $livres_en_cours > 1 ? 's' : '' ?> actuellement emprunté<?= $livres_en_cours > 1 ? 's' : '' ?></span>
            </div>

            <?php if ($livres_en_cours > 0): ?>
                <div class="status-note status-note--warning" role="status" style="margin-top: 14px;">
                    <span class="material-symbols-outlined" aria-hidden="true">info</span>
                    <span>La suppression est bloquée tant qu’au moins un livre est en cours.</span>
                </div>
            <?php else: ?>
                <div class="status-note status-note--success" role="status" style="margin-top: 14px;">
                    <span class="material-symbols-outlined" aria-hidden="true">check_circle</span>
                    <span>Aucun emprunt en cours. Le lecteur peut être archivé.</span>
                </div>
            <?php endif; ?>
        </div>
    </aside>
</div>

<article class="card" style="margin-top: 20px;">
    <header class="card-header">
        <div>
            <h2 class="card-title">Historique des emprunts</h2>
            <p class="card-subtitle">Tous les mouvements enregistrés pour ce lecteur.</p>
        </div>
        <a class="card-link" href="/emprunts/nouveau">
            <span class="material-symbols-outlined" aria-hidden="true">add</span>
            Nouvel emprunt
        </a>
    </header>

    <?php if (!$emprunts): ?>
        <div class="empty-state">
            <span class="empty-icon" aria-hidden="true"><span class="material-symbols-outlined">swap_horiz</span></span>
            <h3 class="empty-title">Aucun emprunt enregistré</h3>
            <p class="empty-text">Les prêts de ce lecteur apparaîtront ici dès le premier emprunt.</p>
            <a class="btn btn--primary" href="/emprunts/nouveau">
                <span class="material-symbols-outlined" aria-hidden="true">add</span>
                Créer un emprunt
            </a>
        </div>
    <?php else: ?>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Emprunt</th>
                        <th scope="col">Date</th>
                        <th scope="col">Livre</th>
                        <th scope="col">Échéance</th>
                        <th scope="col">Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($emprunts as $emprunt): ?>
                        <?php
                        $retard = $emprunt['rendu_le'] === null && $emprunt['retour_prevu_le'] < date('Y-m-d');
                        ?>
                        <tr>
                            <td>
                                <a class="cell-mono" href="/emprunts/<?= (int) $emprunt['id'] ?>">
                                    <?= htmlspecialchars($reference($emprunt['id'], $emprunt['emprunte_le']), ENT_QUOTES, 'UTF-8') ?>
                                </a>
                            </td>
                            <td class="cell-nowrap"><?= htmlspecialchars($dateFr($emprunt['emprunte_le']), ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <a class="cell-title" href="/livres/<?= (int) $emprunt['livre_id'] ?>"><?= htmlspecialchars($emprunt['titre'], ENT_QUOTES, 'UTF-8') ?></a>
                            </td>
                            <td class="cell-nowrap"><?= htmlspecialchars($dateFr($emprunt['retour_prevu_le']), ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <?php if ($emprunt['rendu_le'] !== null): ?>
                                    <span class="badge badge--success">Rendu</span>
                                <?php elseif ($retard): ?>
                                    <span class="badge badge--danger">En retard</span>
                                <?php else: ?>
                                    <span class="badge badge--warning">En cours</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</article>
