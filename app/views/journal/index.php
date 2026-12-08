<header class="page-heading"><div><h1>Journal des actions</h1><p>Historique des opérations de gestion.</p></div></header>
<form method="get" action="/journal" class="catalog-filter card">
    <div><label for="action">Action</label><select class="form-select" id="action" name="action"><option value="">Toutes les actions</option><?php foreach ($actions as $option): ?><option value="<?= htmlspecialchars($option, ENT_QUOTES, 'UTF-8') ?>" <?= $action === $option ? 'selected' : '' ?>><?= htmlspecialchars(ucfirst($option), ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></div>
    <button class="btn btn-primary" type="submit">Filtrer</button>
    <?php if ($action !== ''): ?><a class="catalog-reset" href="/journal">Réinitialiser</a><?php endif; ?>
</form>
<div class="card catalog-table-card"><div class="table-responsive catalog-table-scroll"><table class="catalog-table journal-table">
    <thead><tr><th scope="col">Date (UTC)</th><th scope="col">Utilisateur</th><th scope="col">Action</th><th scope="col">Entité</th></tr></thead>
    <tbody>
    <?php if (!$lignes): ?><tr><td colspan="4" class="catalog-empty">Aucune action enregistrée.</td></tr>
    <?php else: foreach ($lignes as $ligne): ?>
        <tr>
            <td><?= htmlspecialchars($ligne['date'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars($ligne['utilisateur'] ?? 'Système', ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars(ucfirst($ligne['action'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars(ucfirst($ligne['entite'] ?? '') . ' #' . (int) ($ligne['entite_id'] ?? 0), ENT_QUOTES, 'UTF-8') ?></td>
        </tr>
    <?php endforeach; endif; ?>
    </tbody>
</table></div></div>
<?php Flight::render('partials/pagination', array('page' => $page, 'totalPages' => $totalPages, 'urlBase' => '/journal?' . http_build_query(array('action' => $action, 'page' => '__PAGE__')))); ?>
