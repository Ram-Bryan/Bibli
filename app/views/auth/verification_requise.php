<?php $verifie = $verifie ?? false; ?>
<header class="auth-card-header">
    <span class="auth-status-icon" aria-hidden="true"><span class="material-symbols-outlined">mark_email_unread</span></span>
    <h2>Vérifiez votre adresse e-mail</h2>
    <p>Un lien de vérification a été préparé pour <strong><?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?></strong>.</p>
</header>

<div class="status-note status-note--warning">
    <span class="material-symbols-outlined" aria-hidden="true">lock</span>
    <span>Votre compte reste bloqué jusqu’à la vérification de cette adresse.</span>
</div>

<p class="auth-help">Ouvrez <code>data/emails.log</code>, trouvez le dernier lien envoyé à cette adresse puis cliquez dessus.</p>

<div class="status-note" role="status" aria-live="polite">
    <span class="material-symbols-outlined" aria-hidden="true">schedule</span>
    <span>En attente de la vérification. Aucun compte n’est confirmé tant que le lien n’a pas été ouvert.</span>
</div>

<form method="post" action="/verification/renvoyer" class="auth-form" data-submit-label="Préparation en cours…">
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton(), ENT_QUOTES, 'UTF-8') ?>">
    <button class="auth-submit" type="submit">
        <span class="material-symbols-outlined" aria-hidden="true">forward_to_inbox</span>
        Renvoyer le lien
    </button>
</form>

<form method="post" action="/verification-confirmer" class="auth-form" data-submit-label="Vérification…">
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton(), ENT_QUOTES, 'UTF-8') ?>">
    <button class="auth-submit" type="submit">
        <span class="material-symbols-outlined" aria-hidden="true">check_circle</span>
        J’ai vérifié mon adresse e-mail
    </button>
</form>

<footer class="auth-card-footer">
    <a class="filter-reset" href="/connexion">Retour à la connexion</a>
</footer>
