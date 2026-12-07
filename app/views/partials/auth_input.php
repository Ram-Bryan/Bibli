<?php $minlength = $minlength ?? null; $desactive = $desactive ?? false; ?>
<span class="input-wrap">
    <?php if ($icon === 'email'): ?>
        <svg class="icon-left" viewBox="0 0 24 24" aria-hidden="true"><path d="M3.5 6.5h17v11h-17zM4 7l8 6 8-6"/></svg>
    <?php elseif ($icon === 'lock'): ?>
        <svg class="icon-left" viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v3"/></svg>
    <?php endif; ?>
    <input id="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>" name="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>" type="<?= htmlspecialchars($type, ENT_QUOTES, 'UTF-8') ?>" autocomplete="<?= htmlspecialchars($autocomplete, ENT_QUOTES, 'UTF-8') ?>" class="auth-control"<?= $value !== '' || $type !== 'text' ? ' value="' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . '"' : '' ?><?= in_array($id, array('email', 'password', 'prenom', 'nom', 'confirmation'), true) ? ' required' : '' ?><?= $minlength !== null ? ' minlength="' . (int) $minlength . '"' : '' ?><?= $desactive ? ' disabled' : '' ?>>
    <?php if ($toggle): ?>
        <button class="toggle" type="button" data-toggle-password="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>" aria-label="Afficher le mot de passe" aria-pressed="false"<?= $desactive ? ' disabled' : '' ?>>Afficher</button>
    <?php endif; ?>
</span>
