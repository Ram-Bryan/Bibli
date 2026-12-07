<?php $messages = Flash::afficher(); ?>
<?php foreach (($messages['success'] ?? array()) as $message): ?>
    <div class="alert alert-success" role="alert"><?= htmlspecialchars($message) ?></div>
<?php endforeach; ?>
<?php foreach (($messages['error'] ?? array()) as $message): ?>
    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($message) ?></div>
<?php endforeach; ?>
