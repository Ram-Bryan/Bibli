<header class="auth-card-header">
    <span class="auth-status-icon auth-status-icon--success" aria-hidden="true"><span class="material-symbols-outlined">verified</span></span>
    <h2>Adresse e-mail vérifiée</h2>
    <p><strong><?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?></strong> est maintenant confirmée.</p>
</header>

<div class="status-note status-note--success">
    <span class="material-symbols-outlined" aria-hidden="true">check_circle</span>
    <span>Vous pouvez revenir dans l’onglet d’attente puis vous connecter.</span>
</div>

<footer class="auth-card-footer">
    <a class="auth-submit" href="/verification-requise">Revenir à l’attente de vérification</a>
</footer>
