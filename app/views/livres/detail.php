<?php
$utilisateur = Auth::utilisateur();
$gestionnaire = in_array($utilisateur['role_code'] ?? '', ['gestionnaire', 'admin'], true);
$classeStatut = $livre['statut'] === 'disponible' ? 'badge--success' : ($livre['statut'] === 'en_retard' ? 'badge--danger' : 'badge--warning');
$libelleStatut = $livre['statut'] === 'disponible' ? 'Disponible' : ($livre['statut'] === 'en_retard' ? 'En retard' : 'Emprunté');
$emprunteur = trim((string) ($livre['client_prenom'] ?? '') . ' ' . (string) ($livre['client_nom'] ?? ''));
if ($emprunteur === '' && !empty($livre['client'])) {
    $emprunteur = (string) $livre['client'];
}
?>

<header class="page-header">
    <div class="page-header__main">
        <div class="header-with-back">
            <a class="back-link" href="/livres" aria-label="Retour aux livres">
                <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
            </a>
            <div>
                <p class="page-eyebrow">Fiche livre</p>
                <h1 class="page-title"><?= htmlspecialchars($livre['titre'], ENT_QUOTES, 'UTF-8') ?></h1>
                <p class="page-subtitle"><?= htmlspecialchars($livre['auteur'], ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        </div>
    </div>
    <?php if ($gestionnaire): ?>
        <div class="page-actions">
            <a class="btn btn--secondary" href="/livres/<?= (int) $livre['id'] ?>/modifier">
                <span class="material-symbols-outlined" aria-hidden="true">edit</span>
                Modifier
            </a>
            <?php if (!$livre['est_emprunte']): ?>
                <form method="post" action="/livres/<?= (int) $livre['id'] ?>/supprimer"
                      data-confirm
                      data-confirm-title="Supprimer ce livre"
                      data-confirm-message="« <?= htmlspecialchars($livre['titre'], ENT_QUOTES, 'UTF-8') ?> » sera retiré du catalogue."
                      data-confirm-button="Supprimer">
                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton(), ENT_QUOTES, 'UTF-8') ?>">
                    <button class="btn btn--danger" type="submit">
                        <span class="material-symbols-outlined" aria-hidden="true">delete</span>
                        Supprimer
                    </button>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</header>

<article class="card">
    <div class="card-body">
        <div class="book-hero">
            <div class="book-cover" aria-hidden="true">
                <span class="book-cover-kicker">Bibliothèque</span>
                <div>
                    <span class="book-cover-title"><?= htmlspecialchars($livre['titre'], ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="book-cover-author"><?= htmlspecialchars($livre['auteur'], ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            </div>

            <div class="book-info">
                <h2 class="book-title"><?= htmlspecialchars($livre['titre'], ENT_QUOTES, 'UTF-8') ?></h2>
                <p class="book-author"><?= htmlspecialchars($livre['auteur'], ENT_QUOTES, 'UTF-8') ?></p>

                <div class="book-tags">
                    <span class="badge <?= $classeStatut ?>"><?= $libelleStatut ?></span>
                    <?php if ($livre['categorie']): ?>
                        <span class="badge badge--neutral"><?= htmlspecialchars($livre['categorie'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php else: ?>
                        <span class="badge badge--neutral">Non classé</span>
                    <?php endif; ?>
                    <?php if ($livre['annee']): ?>
                        <span class="badge badge--primary"><?= (int) $livre['annee'] ?></span>
                    <?php endif; ?>
                </div>

                <?php if ($livre['description']): ?>
                    <div class="book-description">
                        <p><?= nl2br(htmlspecialchars($livre['description'], ENT_QUOTES, 'UTF-8')) ?></p>
                    </div>
                <?php endif; ?>

                <div class="book-meta-grid">
                    <div class="detail-item">
                        <span class="detail-label">ISBN</span>
                        <span class="detail-value isbn"><?= $livre['isbn'] ? htmlspecialchars($livre['isbn'], ENT_QUOTES, 'UTF-8') : '—' ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Catégorie</span>
                        <span class="detail-value"><?= htmlspecialchars($livre['categorie'] ?? 'Non classé', ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Échéance</span>
                        <span class="detail-value"><?= $livre['echeance'] ? htmlspecialchars(date('d/m/Y', strtotime($livre['echeance'])), ENT_QUOTES, 'UTF-8') : '—' ?></span>
                    </div>
                    <?php if ($livre['est_emprunte']): ?>
                        <div class="detail-item">
                            <span class="detail-label">Emprunté par</span>
                            <span class="detail-value">
                                <?php if (!empty($livre['id_client'])): ?>
                                    <a href="/clients/<?= (int) $livre['id_client'] ?>"><?= htmlspecialchars($emprunteur !== '' ? $emprunteur : 'Lecteur', ENT_QUOTES, 'UTF-8') ?></a>
                                <?php else: ?>
                                    <?= htmlspecialchars($emprunteur !== '' ? $emprunteur : 'Lecteur', ENT_QUOTES, 'UTF-8') ?>
                                <?php endif; ?>
                            </span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</article>

<?php if (!empty($historiqueAccessible)): ?>
    <?php Flight::render('emprunts/_historique', ['historique' => $historique ?? []]); ?>
<?php endif; ?>
