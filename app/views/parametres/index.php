<?php
$champs = array(
    'duree_pret_jours' => array(
        'libelle' => 'Durée d’un prêt',
        'description' => 'Nombre de jours accordés avant la date de retour prévue.',
        'min' => 1,
        'max' => 365,
        'unite' => 'jours',
    ),
    'max_livres_client' => array(
        'libelle' => 'Livres simultanément empruntés',
        'description' => 'Nombre maximal de livres qu’un client peut garder en même temps.',
        'min' => 1,
        'max' => 20,
        'unite' => 'livres',
    ),
    'max_echecs_connexion' => array(
        'libelle' => 'Échecs de connexion avant blocage',
        'description' => 'Nombre d’échecs consécutifs autorisés avant le blocage temporaire.',
        'min' => 1,
        'max' => 20,
        'unite' => 'échecs',
    ),
    'blocage_minutes' => array(
        'libelle' => 'Durée du blocage de connexion',
        'description' => 'Temps pendant lequel une adresse e-mail bloquée ne peut pas se reconnecter.',
        'min' => 1,
        'max' => 1440,
        'unite' => 'minutes',
    ),
    'max_demandes_reinitialisation' => array(
        'libelle' => 'Demandes de réinitialisation autorisées',
        'description' => 'Nombre maximal de demandes par adresse e-mail.',
        'min' => 1,
        'max' => 20,
        'unite' => 'demandes',
    ),
    'fenetre_demandes_reinitialisation_minutes' => array(
        'libelle' => 'Période de limitation des réinitialisations',
        'description' => 'Durée de la période pendant laquelle les demandes sont comptées.',
        'min' => 1,
        'max' => 1440,
        'unite' => 'minutes',
    ),
);
?>

<header class="page-header">
    <div class="page-header__main">
        <p class="page-eyebrow">Administration</p>
        <h1 class="page-title">Paramètres</h1>
        <p class="page-subtitle">Réglez les règles de prêt et la protection des connexions.</p>
    </div>
</header>

<article class="card">
    <div class="card-body">
        <h2 class="profile-section-title">Règles de la bibliothèque</h2>
        <p class="profile-section-sub">Ces valeurs s’appliquent aux prochains emprunts et aux prochaines connexions.</p>

        <form method="post" action="/parametres" data-submit-label="Enregistrement…">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton(), ENT_QUOTES, 'UTF-8') ?>">

            <div class="form-grid">
                <?php foreach ($champs as $cle => $champ): ?>
                    <?php $erreur = $erreurs[$cle] ?? null; ?>
                    <div class="field">
                        <label class="field-label" for="parametre-<?= htmlspecialchars($cle, ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($champ['libelle'], ENT_QUOTES, 'UTF-8') ?>
                        </label>
                        <input class="input" id="parametre-<?= htmlspecialchars($cle, ENT_QUOTES, 'UTF-8') ?>"
                               name="<?= htmlspecialchars($cle, ENT_QUOTES, 'UTF-8') ?>" type="number"
                               min="<?= (int) $champ['min'] ?>" max="<?= (int) $champ['max'] ?>"
                               step="1" required value="<?= htmlspecialchars((string) ($valeurs[$cle] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                               aria-describedby="aide-<?= htmlspecialchars($cle, ENT_QUOTES, 'UTF-8') ?><?= $erreur ? ' erreur-' . htmlspecialchars($cle, ENT_QUOTES, 'UTF-8') : '' ?>"
                               <?= $erreur ? 'aria-invalid="true"' : '' ?>>
                        <small class="field-hint" id="aide-<?= htmlspecialchars($cle, ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($champ['description'], ENT_QUOTES, 'UTF-8') ?> Plage : <?= (int) $champ['min'] ?> à <?= (int) $champ['max'] ?> <?= htmlspecialchars($champ['unite'], ENT_QUOTES, 'UTF-8') ?>.
                        </small>
                        <?php if ($erreur): ?>
                            <small class="field-error" id="erreur-<?= htmlspecialchars($cle, ENT_QUOTES, 'UTF-8') ?>">
                                <span class="material-symbols-outlined" aria-hidden="true">error</span>
                                <?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?>
                            </small>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="form-actions">
                <button class="btn btn--primary" type="submit">
                    <span class="material-symbols-outlined" aria-hidden="true">save</span>
                    <span data-submit-text>Enregistrer les paramètres</span>
                </button>
            </div>
        </form>
    </div>
</article>
