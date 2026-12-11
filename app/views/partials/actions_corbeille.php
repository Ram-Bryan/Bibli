<?php
$elementLabel = (string) ($elementLabel ?? 'cet élément');
$restaurerAction = (string) ($restaurerAction ?? '');
$messageRestauration = (string) ($messageRestauration ?? 'Restaurer ' . $elementLabel . ' ?');
$titreRestauration = (string) ($titreRestauration ?? 'Restaurer cet élément');
$confirmerRestauration = (bool) ($confirmerRestauration ?? false);
$supprimerAction = (string) ($supprimerAction ?? '');
$messageSuppression = (string) ($messageSuppression ?? 'Cette action est irréversible.');
$titreSuppression = (string) ($titreSuppression ?? 'Supprimer définitivement cet élément');
?>
<?php if ($restaurerAction !== ''): ?>
    <form method="post" action="<?= htmlspecialchars($restaurerAction, ENT_QUOTES, 'UTF-8') ?>"
        <?= $confirmerRestauration ? 'data-confirm' : '' ?>
        <?= $confirmerRestauration ? 'data-confirm-title="' . htmlspecialchars($titreRestauration, ENT_QUOTES, 'UTF-8') . '"' : '' ?>
        <?= $confirmerRestauration ? 'data-confirm-message="' . htmlspecialchars($messageRestauration, ENT_QUOTES, 'UTF-8') . '"' : '' ?>
        <?= $confirmerRestauration ? 'data-confirm-button="Restaurer"' : '' ?>>
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton(), ENT_QUOTES, 'UTF-8') ?>">
        <button class="icon-btn" type="submit" aria-label="Restaurer <?= htmlspecialchars($elementLabel, ENT_QUOTES, 'UTF-8') ?>" title="Restaurer">
            <span class="material-symbols-outlined" aria-hidden="true">undo</span>
        </button>
    </form>
<?php endif; ?>

<?php if ($supprimerAction !== ''): ?>
    <form method="post" action="<?= htmlspecialchars($supprimerAction, ENT_QUOTES, 'UTF-8') ?>"
          data-confirm
          data-confirm-title="<?= htmlspecialchars($titreSuppression, ENT_QUOTES, 'UTF-8') ?>"
          data-confirm-message="<?= htmlspecialchars($messageSuppression, ENT_QUOTES, 'UTF-8') ?>"
          data-confirm-button="Supprimer définitivement">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton(), ENT_QUOTES, 'UTF-8') ?>">
        <button class="icon-btn icon-btn--danger" type="submit" aria-label="Supprimer définitivement <?= htmlspecialchars($elementLabel, ENT_QUOTES, 'UTF-8') ?>" title="Supprimer définitivement">
            <span class="material-symbols-outlined" aria-hidden="true">delete_forever</span>
        </button>
    </form>
<?php endif; ?>
