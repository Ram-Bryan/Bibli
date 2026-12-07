<?php
$estEdition = $compte !== null;
$saisie = $_SESSION['_saisie'] ?? array();
$prenom = array_key_exists('prenom', $saisie) ? $saisie['prenom'] : ($compte['prenom'] ?? '');
$nom = array_key_exists('nom', $saisie) ? $saisie['nom'] : ($compte['nom'] ?? '');
$email = array_key_exists('email', $saisie) ? $saisie['email'] : ($compte['email'] ?? '');
?>
<header class="account-page-heading">
    <a class="account-back-link" href="/comptes">← Comptes</a>
    <h1><?= $estEdition ? 'Modifier un compte' : 'Nouveau compte' ?></h1>
    <p><?= $estEdition ? 'Modifiez les informations du compte du personnel.' : 'Créez un accès pour un membre du personnel.' ?></p>
</header>

<article class="card account-form-card">
    <?php Flight::render('partials/messages'); ?>
    <form method="post" action="<?= $estEdition ? '/comptes/' . (int) $compte['id'] . '/modifier' : '/comptes/nouveau' ?>" class="account-form" data-submit-label="Enregistrement…">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton(), ENT_QUOTES, 'UTF-8') ?>">

        <div class="account-fields-grid">
            <div class="account-field">
                <label for="prenom">Prénom</label>
                <?php $erreur = Flash::erreurChamp('prenom'); ?>
                <input class="form-control<?= $erreur ? ' is-invalid' : '' ?>" id="prenom" name="prenom" autocomplete="given-name" required value="<?= htmlspecialchars((string) $prenom, ENT_QUOTES, 'UTF-8') ?>"<?= $erreur ? ' aria-invalid="true" aria-describedby="erreur-prenom"' : '' ?>>
                <?php if ($erreur): ?><small class="field-error" id="erreur-prenom"><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
            </div>
            <div class="account-field">
                <label for="nom">Nom</label>
                <?php $erreur = Flash::erreurChamp('nom'); ?>
                <input class="form-control<?= $erreur ? ' is-invalid' : '' ?>" id="nom" name="nom" autocomplete="family-name" required value="<?= htmlspecialchars((string) $nom, ENT_QUOTES, 'UTF-8') ?>"<?= $erreur ? ' aria-invalid="true" aria-describedby="erreur-nom"' : '' ?>>
                <?php if ($erreur): ?><small class="field-error" id="erreur-nom"><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
            </div>
            <div class="account-field account-field-wide">
                <label for="email">Adresse e-mail</label>
                <?php $erreur = Flash::erreurChamp('email'); ?>
                <input class="form-control<?= $erreur ? ' is-invalid' : '' ?>" id="email" name="email" type="email" autocomplete="email" required value="<?= htmlspecialchars((string) $email, ENT_QUOTES, 'UTF-8') ?>"<?= $erreur ? ' aria-invalid="true" aria-describedby="erreur-email"' : '' ?>>
                <?php if ($erreur): ?><small class="field-error" id="erreur-email"><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
            </div>

            <?php if (!$estEdition): ?>
                <div class="account-field">
                    <label for="id_role">Rôle</label>
                    <select class="form-select" id="id_role" name="id_role" required>
                        <?php foreach ($roles as $role): ?>
                            <option value="<?= (int) $role['id'] ?>" <?= (int) ($saisie['id_role'] ?? 0) === (int) $role['id'] ? 'selected' : '' ?>><?= htmlspecialchars($role['libelle'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="account-field account-field-wide">
                    <label for="password">Mot de passe (6 caractères minimum, avec majuscule, minuscule, chiffre et caractère spécial)</label>
                    <input class="form-control" id="password" name="password" type="password" minlength="6" autocomplete="new-password" required>
                </div>
            <?php endif; ?>
        </div>
        <footer class="account-form-actions">
            <button class="btn btn-primary" type="submit"><?= $estEdition ? 'Enregistrer les modifications' : 'Créer le compte' ?></button>
            <a class="btn btn-secondary" href="/comptes">Annuler</a>
        </footer>
    </form>
</article>
