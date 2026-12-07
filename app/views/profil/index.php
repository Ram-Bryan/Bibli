<?php
$saisie = $_SESSION['_saisie'] ?? array();
$nom = array_key_exists('nom', $saisie) ? $saisie['nom'] : $utilisateur['nom'];
$prenom = array_key_exists('prenom', $saisie) ? $saisie['prenom'] : $utilisateur['prenom'];
$email = array_key_exists('email', $saisie) ? $saisie['email'] : $utilisateur['email'];
$langue = array_key_exists('langue', $saisie) ? $saisie['langue'] : $utilisateur['langue'];
?>
<header class="account-page-heading">
    <h1>Mon profil</h1>
    <p>Modifiez vos informations personnelles et votre mot de passe.</p>
</header>

<section class="card account-form-card profile-card">
    <h2>Informations personnelles</h2>
    <form method="post" action="/profil" class="account-form">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton(), ENT_QUOTES, 'UTF-8') ?>">
        <div class="account-fields-grid">
            <?php foreach (array('prenom' => array('Prénom', 'given-name', $prenom), 'nom' => array('Nom', 'family-name', $nom)) as $id => $champ): ?>
                <?php $erreur = Flash::erreurChamp($id); ?>
                <div class="account-field">
                    <label for="profil-<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($champ[0], ENT_QUOTES, 'UTF-8') ?></label>
                    <input class="form-control<?= $erreur ? ' is-invalid' : '' ?>" id="profil-<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>" name="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>" autocomplete="<?= htmlspecialchars($champ[1], ENT_QUOTES, 'UTF-8') ?>" required value="<?= htmlspecialchars((string) $champ[2], ENT_QUOTES, 'UTF-8') ?>"<?= $erreur ? ' aria-invalid="true" aria-describedby="erreur-profil-' . htmlspecialchars($id, ENT_QUOTES, 'UTF-8') . '"' : '' ?>>
                    <?php if ($erreur): ?><small class="field-error" id="erreur-profil-<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
                </div>
            <?php endforeach; ?>
            <?php $erreur = Flash::erreurChamp('email'); ?>
            <div class="account-field account-field-wide">
                <label for="profil-email">Adresse e-mail</label>
                <input class="form-control<?= $erreur ? ' is-invalid' : '' ?>" id="profil-email" name="email" type="email" autocomplete="email" required value="<?= htmlspecialchars((string) $email, ENT_QUOTES, 'UTF-8') ?>"<?= $erreur ? ' aria-invalid="true" aria-describedby="erreur-profil-email"' : '' ?>>
                <?php if ($erreur): ?><small class="field-error" id="erreur-profil-email"><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
            </div>
            <?php $erreur = Flash::erreurChamp('langue'); ?>
            <div class="account-field">
                <label for="profil-langue">Langue</label>
                <select class="form-select<?= $erreur ? ' is-invalid' : '' ?>" id="profil-langue" name="langue" required<?= $erreur ? ' aria-invalid="true" aria-describedby="erreur-profil-langue"' : '' ?>>
                    <option value="fr" <?= $langue === 'fr' ? 'selected' : '' ?>>Français</option>
                    <option value="en" <?= $langue === 'en' ? 'selected' : '' ?>>English</option>
                </select>
                <?php if ($erreur): ?><small class="field-error" id="erreur-profil-langue"><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
            </div>
            <?php $erreur = Flash::erreurChamp('mot_de_passe_actuel'); ?>
            <div class="account-field">
                <label for="profil-mot-de-passe-actuel">Mot de passe actuel (pour changer l’e-mail)</label>
                <input class="form-control<?= $erreur ? ' is-invalid' : '' ?>" id="profil-mot-de-passe-actuel" name="mot_de_passe_actuel" type="password" autocomplete="current-password"<?= $erreur ? ' aria-invalid="true" aria-describedby="erreur-profil-mot-de-passe-actuel"' : '' ?>>
                <?php if ($erreur): ?><small class="field-error" id="erreur-profil-mot-de-passe-actuel"><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
            </div>
        </div>
        <div class="account-form-actions"><button class="btn btn-primary" type="submit">Enregistrer</button></div>
    </form>
</section>

<section class="card account-form-card profile-card">
    <h2>Changer le mot de passe</h2>
    <form method="post" action="/profil/mot-de-passe" class="account-form" data-submit-label="Enregistrement…">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton(), ENT_QUOTES, 'UTF-8') ?>">
        <?php foreach (array('ancien_mot_de_passe' => 'Mot de passe actuel', 'nouveau_mot_de_passe' => 'Nouveau mot de passe', 'confirmation_mot_de_passe' => 'Confirmer le nouveau mot de passe') as $id => $libelle): ?>
            <?php $erreur = Flash::erreurChamp($id); ?>
            <div class="account-field profile-password-field">
                <label for="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($libelle, ENT_QUOTES, 'UTF-8') ?></label>
                <input class="form-control<?= $erreur ? ' is-invalid' : '' ?>" id="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>" name="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>" type="password" autocomplete="<?= $id === 'ancien_mot_de_passe' ? 'current-password' : 'new-password' ?>" required<?= $id !== 'ancien_mot_de_passe' ? ' minlength="6"' : '' ?><?= $erreur ? ' aria-invalid="true" aria-describedby="erreur-' . htmlspecialchars($id, ENT_QUOTES, 'UTF-8') . '"' : '' ?>>
                <?php if ($erreur): ?><small class="field-error" id="erreur-<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
            </div>
        <?php endforeach; ?>
        <div class="account-form-actions"><button class="btn btn-primary" type="submit">Changer le mot de passe</button></div>
    </form>
</section>
