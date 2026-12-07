<?php $messages = Flash::afficher(); ?>
<?php if (!empty($messages['success']) || !empty($messages['error'])): ?>
    <div class="flash-stack">
        <?php foreach (($messages['success'] ?? array()) as $message): ?>
            <div class="alert alert--success" role="status">
                <span class="material-symbols-outlined alert-icon" aria-hidden="true">check_circle</span>
                <span class="alert-message"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></span>
                <button class="alert-close" type="button" data-dismiss-alert aria-label="Fermer le message">
                    <span class="material-symbols-outlined" aria-hidden="true">close</span>
                </button>
            </div>
        <?php endforeach; ?>
        <?php foreach (($messages['error'] ?? array()) as $message): ?>
            <div class="alert alert--error" role="alert">
                <span class="material-symbols-outlined alert-icon" aria-hidden="true">error</span>
                <span class="alert-message"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></span>
                <button class="alert-close" type="button" data-dismiss-alert aria-label="Fermer le message">
                    <span class="material-symbols-outlined" aria-hidden="true">close</span>
                </button>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
