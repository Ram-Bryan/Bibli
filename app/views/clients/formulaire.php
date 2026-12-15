<?php
$client = $client ?? null;
$valeursModifiees = isset($_SESSION['_saisie']);
$retour = $client ? '/clients/' . (int) $client['id'] : '/clients';

$nom = $valeursModifiees ? Flash::saisie('nom') : ($client['nom'] ?? '');
$prenom = $valeursModifiees ? Flash::saisie('prenom') : ($client['prenom'] ?? '');
$telephone = $valeursModifiees ? Flash::saisie('telephone') : ($client['telephone'] ?? '');
$email = $valeursModifiees ? Flash::saisie('email') : ($client['email'] ?? '');

$erreurs = [
    'nom' => Flash::erreurChamp('nom'),
    'prenom' => Flash::erreurChamp('prenom'),
    'telephone' => Flash::erreurChamp('telephone'),
    'email' => Flash::erreurChamp('email'),
];
?>

<header class="page-header">
    <div class="page-header__main">
        <div class="header-with-back">
            <a class="back-link" href="<?= htmlspecialchars($retour, ENT_QUOTES, 'UTF-8') ?>" aria-label="Retour">
                <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
            </a>
            <div>
                <p class="page-eyebrow"><?= $client ? 'Modification' : 'Inscription' ?></p>
                <h1 class="page-title"><?= htmlspecialchars($titre_page, ENT_QUOTES, 'UTF-8') ?></h1>
                <p class="page-subtitle"><?= $client ? 'Mettez à jour les coordonnées du lecteur.' : 'Ajoutez un nouveau lecteur à la bibliothèque.' ?></p>
            </div>
        </div>
    </div>
</header>

<div class="form-card">
    <article class="card">
        <div class="card-body">
            <div class="form-intro">
                <span class="material-symbols-outlined" aria-hidden="true">badge</span>
                <span>Le nom et le prénom sont obligatoires. Le téléphone et l’e-mail facilitent les relances et l’identification.</span>
            </div>

            <form method="post" action="<?= htmlspecialchars($action, ENT_QUOTES, 'UTF-8') ?>" novalidate data-submit-label="<?= $client ? 'Enregistrement…' : 'Création…' ?>">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton(), ENT_QUOTES, 'UTF-8') ?>">
                <?php if (!$client): ?>
                    <input type="hidden" name="_idempotence" value="<?= htmlspecialchars($cleIdempotence, ENT_QUOTES, 'UTF-8') ?>">
                <?php endif; ?>

                <div class="form-grid">
                    <div class="field">
                        <label class="field-label" for="nom">Nom <span class="required" aria-hidden="true">*</span></label>
                        <input
                            id="nom"
                            class="input"
                            type="text"
                            name="nom"
                            value="<?= htmlspecialchars($nom, ENT_QUOTES, 'UTF-8') ?>"
                            maxlength="100"
                            required
                            autocomplete="family-name"
                            <?= $erreurs['nom'] ? 'aria-invalid="true" aria-describedby="erreur-nom"' : '' ?>
                        >
                        <?php if ($erreurs['nom']): ?>
                            <small class="field-error" id="erreur-nom">
                                <span class="material-symbols-outlined" aria-hidden="true">error</span>
                                <?= htmlspecialchars($erreurs['nom'], ENT_QUOTES, 'UTF-8') ?>
                            </small>
                        <?php endif; ?>
                    </div>

                    <div class="field">
                        <label class="field-label" for="prenom">Prénom <span class="required" aria-hidden="true">*</span></label>
                        <input
                            id="prenom"
                            class="input"
                            type="text"
                            name="prenom"
                            value="<?= htmlspecialchars($prenom, ENT_QUOTES, 'UTF-8') ?>"
                            maxlength="100"
                            required
                            autocomplete="given-name"
                            <?= $erreurs['prenom'] ? 'aria-invalid="true" aria-describedby="erreur-prenom"' : '' ?>
                        >
                        <?php if ($erreurs['prenom']): ?>
                            <small class="field-error" id="erreur-prenom">
                                <span class="material-symbols-outlined" aria-hidden="true">error</span>
                                <?= htmlspecialchars($erreurs['prenom'], ENT_QUOTES, 'UTF-8') ?>
                            </small>
                        <?php endif; ?>
                    </div>

                    <div class="field">
                        <label class="field-label" for="telephone">Téléphone</label>
                        <input
                            id="telephone"
                            class="input"
                            type="tel"
                            name="telephone"
                            value="<?= htmlspecialchars($telephone, ENT_QUOTES, 'UTF-8') ?>"
                            maxlength="30"
                            autocomplete="tel"
                            placeholder="06 12 34 56 78"
                            <?= $erreurs['telephone'] ? 'aria-invalid="true" aria-describedby="erreur-telephone"' : '' ?>
                        >
                        <?php if ($erreurs['telephone']): ?>
                            <small class="field-error" id="erreur-telephone">
                                <span class="material-symbols-outlined" aria-hidden="true">error</span>
                                <?= htmlspecialchars($erreurs['telephone'], ENT_QUOTES, 'UTF-8') ?>
                            </small>
                        <?php endif; ?>
                    </div>

                    <div class="field">
                        <label class="field-label" for="email">E-mail</label>
                        <input
                            id="email"
                            class="input"
                            type="email"
                            name="email"
                            value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                            autocomplete="email"
                            placeholder="lecteur@exemple.fr"
                            <?= $erreurs['email'] ? 'aria-invalid="true" aria-describedby="erreur-email"' : '' ?>
                        >
                        <?php if ($erreurs['email']): ?>
                            <small class="field-error" id="erreur-email">
                                <span class="material-symbols-outlined" aria-hidden="true">error</span>
                                <?= htmlspecialchars($erreurs['email'], ENT_QUOTES, 'UTF-8') ?>
                            </small>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-actions">
                    <a class="btn btn--secondary" href="<?= htmlspecialchars($retour, ENT_QUOTES, 'UTF-8') ?>">Annuler</a>
                    <button class="btn btn--primary" type="submit">
                        <span class="material-symbols-outlined" aria-hidden="true"><?= $client ? 'save' : 'person_add' ?></span>
                        <span data-submit-text><?= htmlspecialchars($bouton, ENT_QUOTES, 'UTF-8') ?></span>
                    </button>
                </div>
            </form>
        </div>
    </article>
</div>
