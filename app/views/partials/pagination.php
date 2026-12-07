<?php
$pageCourante = (int) ($page ?? 1);
$totalPages = (int) ($totalPages ?? 1);
if ($totalPages > 1):
?>
<nav aria-label="Pagination">
    <ul class="pagination">
        <?php for ($pageItem = 1; $pageItem <= $totalPages; $pageItem++): ?>
            <li class="page-item <?= $pageItem === $pageCourante ? 'active' : '' ?>">
                <a class="page-link" href="<?= htmlspecialchars((string) str_replace('__PAGE__', (string) $pageItem, $urlBase ?? '?page=__PAGE__')) ?>"><?= $pageItem ?></a>
            </li>
        <?php endfor; ?>
    </ul>
</nav>
<?php endif; ?>
