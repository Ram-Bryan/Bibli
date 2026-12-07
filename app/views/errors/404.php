<div class="card error-card">
    <span class="error-icon" aria-hidden="true">
        <span class="material-symbols-outlined">search_off</span>
    </span>
    <p class="error-code">404</p>
    <h1 class="error-title">Page introuvable</h1>
    <p class="error-text">La page demandée n’existe pas ou a été déplacée.</p>
    <?php if (!empty($detail)): ?>
        <p class="error-detail"><?= htmlspecialchars($detail, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>
    <div class="btn-group">
        <a class="btn btn--secondary" href="/livres">
            <span class="material-symbols-outlined" aria-hidden="true">menu_book</span>
            Voir le catalogue
        </a>
        <a class="btn btn--primary" href="/">
            <span class="material-symbols-outlined" aria-hidden="true">home</span>
            Retour à l’accueil
        </a>
    </div>
</div>
