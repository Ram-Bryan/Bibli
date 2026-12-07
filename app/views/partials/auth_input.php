<?php
$minlength = $minlength ?? null;
$desactive = $desactive ?? false;
$icones = array('email' => 'mail', 'lock' => 'lock');
$icone = $icones[$icon] ?? '';
$avecIcone = $icone !== '';
$avecToggle = !empty($toggle);
$classesWrap = 'input-wrap' . ($avecIcone ? ' input-wrap--icon' : '') . ($avecToggle ? ' input-wrap--password' : '');
?>
<span class="<?= htmlspecialchars($classesWrap, ENT_QUOTES, 'UTF-8') ?>">
    <?php if ($avecIcone): ?>
        <span class="material-symbols-outlined input-icon" aria-hidden="true"><?= htmlspecialchars($icone, ENT_QUOTES, 'UTF-8') ?></span>
    <?php endif; ?>
    <input
        id="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>"
        name="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>"
        type="<?= htmlspecialchars($type, ENT_QUOTES, 'UTF-8') ?>"
        autocomplete="<?= htmlspecialchars($autocomplete, ENT_QUOTES, 'UTF-8') ?>"
        class="input"
        value="<?= htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') ?>"
        <?= in_array($id, array('email', 'password', 'prenom', 'nom', 'confirmation'), true) ? 'required' : '' ?>
        <?= $minlength !== null ? 'minlength="' . (int) $minlength . '"' : '' ?>
        <?= $desactive ? 'disabled' : '' ?>
    >
    <?php if ($avecToggle): ?>
        <button
            class="input-toggle"
            type="button"
            data-toggle-password="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>"
            aria-label="Afficher le mot de passe"
            aria-pressed="false"
            <?= $desactive ? 'disabled' : '' ?>
        >
            <span class="material-symbols-outlined" aria-hidden="true">visibility</span>
        </button>
    <?php endif; ?>
</span>
