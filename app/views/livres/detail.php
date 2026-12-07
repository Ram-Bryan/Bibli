<?php
$utilisateur = Auth::utilisateur();
$gestionnaire = in_array($utilisateur['role_code'] ?? '', array('gestionnaire', 'admin'), true);
?>
<header class="page-heading">
    <div><a class="account-back-link" href="/livres">← Retour aux livres</a><h1><?= htmlspecialchars($livre['titre'], ENT_QUOTES, 'UTF-8') ?></h1></div>
    <?php if ($gestionnaire): ?><div class="detail-actions"><a class="btn btn-secondary" href="/livres/<?= (int) $livre['id'] ?>/modifier">Modifier</a><?php if (!$livre['est_emprunte']): ?><form method="post" action="/livres/<?= (int) $livre['id'] ?>/supprimer" data-confirm-delete="<?= htmlspecialchars($livre['titre'], ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton(), ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-danger" type="submit">Supprimer</button></form><?php endif; ?></div><?php endif; ?>
</header>
<section class="card book-detail-card">
    <div class="book-detail-grid">
        <div><span class="detail-label">Auteur</span><p><?= htmlspecialchars($livre['auteur'], ENT_QUOTES, 'UTF-8') ?></p></div>
        <div><span class="detail-label">Catégorie</span><p><?= htmlspecialchars($livre['categorie'] ?? 'Non classé', ENT_QUOTES, 'UTF-8') ?></p></div>
        <div><span class="detail-label">Statut</span><p><span class="badge <?= $livre['statut'] === 'disponible' ? 'bg-success' : ($livre['statut'] === 'en_retard' ? 'bg-danger' : 'bg-warning') ?>"><?= $livre['statut'] === 'disponible' ? 'Disponible' : ($livre['statut'] === 'en_retard' ? 'En retard' : 'Emprunté') ?></span></p></div>
        <div><span class="detail-label">Échéance</span><p><?= $livre['echeance'] ? htmlspecialchars(substr($livre['echeance'], 0, 10), ENT_QUOTES, 'UTF-8') : '—' ?></p></div>
        <?php if ($livre['est_emprunte'] && $utilisateur): ?><div class="book-detail-wide"><span class="detail-label">Emprunté par</span><p><?= htmlspecialchars(trim(($livre['client_prenom'] ?? '') . ' ' . ($livre['client_nom'] ?? '')), ENT_QUOTES, 'UTF-8') ?></p></div><?php endif; ?>
        <?php if ($livre['isbn']): ?><div><span class="detail-label">ISBN</span><p class="reference"><?= htmlspecialchars($livre['isbn'], ENT_QUOTES, 'UTF-8') ?></p></div><?php endif; ?>
        <?php if ($livre['annee']): ?><div><span class="detail-label">Année</span><p><?= (int) $livre['annee'] ?></p></div><?php endif; ?>
        <?php if ($livre['description']): ?><div class="book-detail-wide"><span class="detail-label">Description</span><p><?= nl2br(htmlspecialchars($livre['description'], ENT_QUOTES, 'UTF-8')) ?></p></div><?php endif; ?>
    </div>
</section>
