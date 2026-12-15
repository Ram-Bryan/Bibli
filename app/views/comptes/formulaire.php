<?php
$estEdition = $compte !== null;
$saisie = $_SESSION['_saisie'] ?? [];
$prenom = array_key_exists('prenom', $saisie) ? $saisie['prenom'] : ($compte['prenom'] ?? '');
$nom = array_key_exists('nom', $saisie) ? $saisie['nom'] : ($compte['nom'] ?? '');
$email = array_key_exists('email', $saisie) ? $saisie['email'] : ($compte['email'] ?? '');

$erreurs = [
    'prenom' => Flash::erreurChamp('prenom'),
    'nom' => Flash::erreurChamp('nom'),
    'email' => Flash::erreurChamp('email'),
];
?>

<header class="page-header">
    <div class="page-header__main">
        <div class="header-with-back">
            <a class="back-link" href="/comptes" aria-label="Retour aux comptes">
                <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
            </a>
            <div>
                <p class="page-eyebrow">Administration</p>
                <h1 class="page-title"><?= $estEdition ? 'Modifier un compte' : 'Nouveau compte' ?></h1>
                <p class="page-subtitle"><?= $estEdition ? 'Modifiez les informations du compte du personnel.' : 'Créez un accès pour un membre du personnel.' ?></p>
            </div>
        </div>
    </div>
</header>

<div class="form-card">
    <article class="card">
        <div class="card-body">
            <div class="form-intro">
                <span class="material-symbols-outlined" aria-hidden="true">shield_person</span>
                <span>Le rôle détermine les actions autorisées. Le mot de passe doit contenir au moins 6 caractères, une majuscule, une minuscule, un chiffre et un caractère spécial.</span>
            </div>

            <form method="post" action="<?= $estEdition ? '/comptes/' . (int) $compte['id'] . '/modifier' : '/comptes/nouveau' ?>" data-submit-label="Enregistrement…">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton(), ENT_QUOTES, 'UTF-8') ?>">
                <?php if (!$estEdition): ?>
                    <input type="hidden" name="_idempotence" value="<?= htmlspecialchars($cleIdempotence, ENT_QUOTES, 'UTF-8') ?>">
                <?php endif; ?>

                <div class="form-grid">
                    <div class="field">
                        <label class="field-label" for="prenom">Prénom <span class="required" aria-hidden="true">*</span></label>
                        <input class="input" id="prenom" name="prenom" autocomplete="given-name" required value="<?= htmlspecialchars((string) $prenom, ENT_QUOTES, 'UTF-8') ?>"
                            <?= $erreurs['prenom'] ? 'aria-invalid="true" aria-describedby="erreur-prenom"' : '' ?>>
                        <?php if ($erreurs['prenom']): ?>
                            <small class="field-error" id="erreur-prenom"><span class="material-symbols-outlined" aria-hidden="true">error</span><?= htmlspecialchars($erreurs['prenom'], ENT_QUOTES, 'UTF-8') ?></small>
                        <?php endif; ?>
                    </div>

                    <div class="field">
                        <label class="field-label" for="nom">Nom <span class="required" aria-hidden="true">*</span></label>
                        <input class="input" id="nom" name="nom" autocomplete="family-name" required value="<?= htmlspecialchars((string) $nom, ENT_QUOTES, 'UTF-8') ?>"
                            <?= $erreurs['nom'] ? 'aria-invalid="true" aria-describedby="erreur-nom"' : '' ?>>
                        <?php if ($erreurs['nom']): ?>
                            <small class="field-error" id="erreur-nom"><span class="material-symbols-outlined" aria-hidden="true">error</span><?= htmlspecialchars($erreurs['nom'], ENT_QUOTES, 'UTF-8') ?></small>
                        <?php endif; ?>
                    </div>

                    <div class="field field--wide">
                        <label class="field-label" for="email">Adresse e-mail <span class="required" aria-hidden="true">*</span></label>
                        <input class="input" id="email" name="email" type="email" autocomplete="email" required value="<?= htmlspecialchars((string) $email, ENT_QUOTES, 'UTF-8') ?>"
                            <?= $erreurs['email'] ? 'aria-invalid="true" aria-describedby="erreur-email"' : '' ?>>
                        <?php if ($erreurs['email']): ?>
                            <small class="field-error" id="erreur-email"><span class="material-symbols-outlined" aria-hidden="true">error</span><?= htmlspecialchars($erreurs['email'], ENT_QUOTES, 'UTF-8') ?></small>
                        <?php endif; ?>
                    </div>

                    <?php if (!$estEdition): ?>
                        <div class="field field--wide">
                            <label class="field-label" for="id_role">Rôle <span class="required" aria-hidden="true">*</span></label>
                            <select class="select" id="id_role" name="id_role" required>
                                <?php foreach ($roles as $role): ?>
                                    <option value="<?= (int) $role['id'] ?>" <?= (int) ($saisie['id_role'] ?? 0) === (int) $role['id'] ? 'selected' : '' ?>><?= htmlspecialchars($role['libelle'], ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="field field--wide">
                            <label class="field-label" for="password">Mot de passe <span class="required" aria-hidden="true">*</span></label>
                            <div class="input-wrap input-wrap--password">
                                <input class="input" id="password" name="password" type="password" minlength="6" autocomplete="new-password" required aria-describedby="password-help">
                                <button class="input-toggle" type="button" data-toggle-password="password" aria-label="Afficher le mot de passe" aria-pressed="false">
                                    <span class="material-symbols-outlined" aria-hidden="true">visibility</span>
                                </button>
                            </div>
                            <div class="password-meter" data-password-meter aria-hidden="true">
                                <div class="password-meter-bars">
                                    <span></span><span></span><span></span><span></span><span></span>
                                </div>
                                <span class="password-meter-label" data-password-label>Faible</span>
                            </div>
                            <div class="password-requirements" id="password-help" data-password-requirements>
                                <span class="password-requirement" data-rule="length"><span class="material-symbols-outlined" aria-hidden="true">check_circle</span>6 caractères</span>
                                <span class="password-requirement" data-rule="upper"><span class="material-symbols-outlined" aria-hidden="true">check_circle</span>Une majuscule</span>
                                <span class="password-requirement" data-rule="lower"><span class="material-symbols-outlined" aria-hidden="true">check_circle</span>Une minuscule</span>
                                <span class="password-requirement" data-rule="digit"><span class="material-symbols-outlined" aria-hidden="true">check_circle</span>Un chiffre</span>
                                <span class="password-requirement" data-rule="special"><span class="material-symbols-outlined" aria-hidden="true">check_circle</span>Un caractère spécial</span>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="form-actions">
                    <a class="btn btn--secondary" href="/comptes">Annuler</a>
                    <button class="btn btn--primary" type="submit">
                        <span class="material-symbols-outlined" aria-hidden="true"><?= $estEdition ? 'save' : 'person_add' ?></span>
                        <span data-submit-text><?= $estEdition ? 'Enregistrer les modifications' : 'Créer le compte' ?></span>
                    </button>
                </div>
            </form>
        </div>
    </article>
</div>

<script src="/js/auth-forms.js" defer></script>
