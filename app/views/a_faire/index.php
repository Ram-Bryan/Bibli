<div class="card error-card">
    <span class="error-icon" aria-hidden="true">
        <span class="material-symbols-outlined">construction</span>
    </span>
    <h1 class="error-title"><?= htmlspecialchars($titre ?? 'À faire', ENT_QUOTES, 'UTF-8') ?></h1>
    <p class="error-text">Cette fonctionnalité est en cours de préparation. Elle sera bientôt disponible.</p>
    <div class="btn-group">
        <a class="btn btn--secondary" href="/">
            <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
            Retour à l’accueil
        </a>
        <a class="btn btn--primary" href="/livres">
            <span class="material-symbols-outlined" aria-hidden="true">menu_book</span>
            Voir le catalogue
        </a>
    </div>
</div>
