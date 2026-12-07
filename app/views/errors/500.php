<div class="card error-card">
    <span class="error-icon" aria-hidden="true">
        <span class="material-symbols-outlined">error</span>
    </span>
    <p class="error-code">500</p>
    <h1 class="error-title">Une erreur est survenue</h1>
    <p class="error-text">Le serveur n’a pas pu traiter votre demande. Réessayez dans quelques instants.</p>
    <?php if (!empty($detail)): ?>
        <pre class="error-detail"><?= htmlspecialchars($detail, ENT_QUOTES, 'UTF-8') ?></pre>
    <?php endif; ?>
    <div class="btn-group">
        <a class="btn btn--secondary" href="/">
            <span class="material-symbols-outlined" aria-hidden="true">home</span>
            Retour à l’accueil
        </a>
        <a class="btn btn--primary" href="/livres">
            <span class="material-symbols-outlined" aria-hidden="true">menu_book</span>
            Voir le catalogue
        </a>
    </div>
</div>
