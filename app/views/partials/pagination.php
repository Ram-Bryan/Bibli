<?php
$pageCourante = max(1, (int) ($page ?? 1));
$totalPages = max(1, (int) ($totalPages ?? 1));
$urlBase = (string) ($urlBase ?? '?page=__PAGE__');
$total = isset($total) ? (int) $total : null;
$parPage = isset($parPage) ? (int) $parPage : 20;
$libelle = (string) ($libelle ?? 'élément');

$urlPage = function ($numero) use ($urlBase) {
    return str_replace('__PAGE__', (string) $numero, $urlBase);
};

$debut = $total !== null ? (($pageCourante - 1) * $parPage) + 1 : null;
$fin = $total !== null ? min($total, $pageCourante * $parPage) : null;

$pages = array();
if ($totalPages <= 7) {
    for ($i = 1; $i <= $totalPages; $i++) {
        $pages[] = $i;
    }
} else {
    $pages[] = 1;
    $start = max(2, $pageCourante - 1);
    $end = min($totalPages - 1, $pageCourante + 1);
    if ($start > 2) {
        $pages[] = '...';
    }
    for ($i = $start; $i <= $end; $i++) {
        $pages[] = $i;
    }
    if ($end < $totalPages - 1) {
        $pages[] = '...';
    }
    $pages[] = $totalPages;
}
?>
<?php if ($totalPages > 1 || $total !== null): ?>
    <div class="pagination-bar">
        <p class="pagination-summary">
            <?php if ($total !== null): ?>
                <?php if ($total === 0): ?>
                    Aucun <?= htmlspecialchars($libelle, ENT_QUOTES, 'UTF-8') ?>
                <?php else: ?>
                    Affichage <strong><?= $debut ?>–<?= $fin ?></strong> sur <strong><?= $total ?></strong> <?= htmlspecialchars($libelle, ENT_QUOTES, 'UTF-8') ?><?= $total > 1 ? 's' : '' ?>
                <?php endif; ?>
            <?php else: ?>
                Page <strong><?= $pageCourante ?></strong> sur <strong><?= $totalPages ?></strong>
            <?php endif; ?>
        </p>

        <?php if ($totalPages > 1): ?>
            <nav class="pagination" aria-label="Pagination">
                <a class="page-btn<?= $pageCourante <= 1 ? ' disabled' : '' ?>" href="<?= htmlspecialchars($urlPage(max(1, $pageCourante - 1)), ENT_QUOTES, 'UTF-8') ?>" aria-label="Page précédente"<?= $pageCourante <= 1 ? ' tabindex="-1" aria-disabled="true"' : '' ?>>
                    <span class="material-symbols-outlined" aria-hidden="true">chevron_left</span>
                </a>
                <?php foreach ($pages as $item): ?>
                    <?php if ($item === '...'): ?>
                        <span class="page-ellipsis" aria-hidden="true">…</span>
                    <?php else: ?>
                        <a class="page-btn<?= (int) $item === $pageCourante ? ' active' : '' ?>" href="<?= htmlspecialchars($urlPage((int) $item), ENT_QUOTES, 'UTF-8') ?>"<?= (int) $item === $pageCourante ? ' aria-current="page"' : '' ?>><?= (int) $item ?></a>
                    <?php endif; ?>
                <?php endforeach; ?>
                <a class="page-btn<?= $pageCourante >= $totalPages ? ' disabled' : '' ?>" href="<?= htmlspecialchars($urlPage(min($totalPages, $pageCourante + 1)), ENT_QUOTES, 'UTF-8') ?>" aria-label="Page suivante"<?= $pageCourante >= $totalPages ? ' tabindex="-1" aria-disabled="true"' : '' ?>>
                    <span class="material-symbols-outlined" aria-hidden="true">chevron_right</span>
                </a>
            </nav>
        <?php endif; ?>
    </div>
<?php endif; ?>
