<?php
$icone = $icone ?? 'search_off';
$titreVide = $titre ?? 'Aucun élément';
$messageVide = $message ?? 'Aucun élément à afficher pour le moment.';
?>
<div class="empty-state" role="status">
    <span class="empty-icon" aria-hidden="true">
        <span class="material-symbols-outlined"><?= htmlspecialchars($icone, ENT_QUOTES, 'UTF-8') ?></span>
    </span>
    <h2 class="empty-title"><?= htmlspecialchars($titreVide, ENT_QUOTES, 'UTF-8') ?></h2>
    <p class="empty-text"><?= htmlspecialchars($messageVide, ENT_QUOTES, 'UTF-8') ?></p>
    <?php if (!empty($actionUrl) && !empty($actionLabel)): ?>
        <a class="btn btn--primary" href="<?= htmlspecialchars($actionUrl, ENT_QUOTES, 'UTF-8') ?>">
            <span class="material-symbols-outlined" aria-hidden="true">add</span>
            <?= htmlspecialchars($actionLabel, ENT_QUOTES, 'UTF-8') ?>
        </a>
    <?php endif; ?>
</div>
