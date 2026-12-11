<?php
$emailChangeEnAttente = $emailChangeEnAttente ?? null;
?>
<?php
$saisie = $_SESSION['_saisie'] ?? [];
$nom = array_key_exists('nom', $saisie) ? $saisie['nom'] : $utilisateur['nom'];
$prenom = array_key_exists('prenom', $saisie) ? $saisie['prenom'] : $utilisateur['prenom'];
$email = array_key_exists('email', $saisie) ? $saisie['email'] : $utilisateur['email'];
$langue = array_key_exists('langue', $saisie) ? $saisie['langue'] : $utilisateur['langue'];
$nomComplet = trim($utilisateur['prenom'] . ' ' . $utilisateur['nom']);
$initiales = strtoupper(substr((string) $utilisateur['prenom'], 0, 1) . substr((string) $utilisateur['nom'], 0, 1));
$membreDepuis = !empty($utilisateur['cree_le']) ? date('d/m/Y', strtotime($utilisateur['cree_le'])) : null;

$erreurs = [
    'prenom' => Flash::erreurChamp('prenom'),
    'nom' => Flash::erreurChamp('nom'),
    'email' => Flash::erreurChamp('email'),
    'langue' => Flash::erreurChamp('langue'),
    'mot_de_passe_actuel' => Flash::erreurChamp('mot_de_passe_actuel'),
    'ancien_mot_de_passe' => Flash::erreurChamp('ancien_mot_de_passe'),
    'nouveau_mot_de_passe' => Flash::erreurChamp('nouveau_mot_de_passe'),
    'confirmation_mot_de_passe' => Flash::erreurChamp('confirmation_mot_de_passe'),
];
?>

<header class="page-header">
    <div class="page-header__main">
        <p class="page-eyebrow"><?= htmlspecialchars(Traduction::texte('profile_eyebrow'), ENT_QUOTES, 'UTF-8') ?></p>
        <h1 class="page-title"><?= htmlspecialchars(Traduction::texte('my_profile'), ENT_QUOTES, 'UTF-8') ?></h1>
        <p class="page-subtitle"><?= htmlspecialchars(Traduction::texte('profile_subtitle'), ENT_QUOTES, 'UTF-8') ?></p>
    </div>
</header>

<section class="profile-hero">
    <div class="identity">
        <span class="avatar avatar--lg" aria-hidden="true"><?= htmlspecialchars($initiales, ENT_QUOTES, 'UTF-8') ?></span>
        <div class="identity-body">
            <h2 class="identity-name"><?= htmlspecialchars($nomComplet, ENT_QUOTES, 'UTF-8') ?></h2>
            <div class="identity-meta">
                <span class="material-symbols-outlined" aria-hidden="true">mail</span>
                <span><?= htmlspecialchars($utilisateur['email'], ENT_QUOTES, 'UTF-8') ?></span>
                <span class="badge badge--role"><?= htmlspecialchars($utilisateur['role_libelle'], ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        </div>
    </div>
    <?php if ($membreDepuis): ?>
        <div class="identity-meta">
            <span class="material-symbols-outlined" aria-hidden="true">calendar_today</span>
            <span>Membre depuis le <?= htmlspecialchars($membreDepuis, ENT_QUOTES, 'UTF-8') ?></span>
        </div>
    <?php endif; ?>
</section>

<div class="profile-layout">
    <article class="card">
        <div class="card-body">
            <h2 class="profile-section-title"><?= htmlspecialchars(Traduction::texte('personal_information'), ENT_QUOTES, 'UTF-8') ?></h2>
            <p class="profile-section-sub"><?= htmlspecialchars(Traduction::texte('personal_information_help'), ENT_QUOTES, 'UTF-8') ?></p>

            <form method="post" action="/profil" data-submit-label="Enregistrement…">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton(), ENT_QUOTES, 'UTF-8') ?>">

                <div class="form-grid">
                    <div class="field">
                        <label class="field-label" for="profil-prenom">Prénom <span class="required" aria-hidden="true">*</span></label>
                        <input class="input" id="profil-prenom" name="prenom" autocomplete="given-name" required value="<?= htmlspecialchars((string) $prenom, ENT_QUOTES, 'UTF-8') ?>"
                            <?= $erreurs['prenom'] ? 'aria-invalid="true" aria-describedby="erreur-profil-prenom"' : '' ?>>
                        <?php if ($erreurs['prenom']): ?>
                            <small class="field-error" id="erreur-profil-prenom"><span class="material-symbols-outlined" aria-hidden="true">error</span><?= htmlspecialchars($erreurs['prenom'], ENT_QUOTES, 'UTF-8') ?></small>
                        <?php endif; ?>
                    </div>

                    <div class="field">
                        <label class="field-label" for="profil-nom">Nom <span class="required" aria-hidden="true">*</span></label>
                        <input class="input" id="profil-nom" name="nom" autocomplete="family-name" required value="<?= htmlspecialchars((string) $nom, ENT_QUOTES, 'UTF-8') ?>"
                            <?= $erreurs['nom'] ? 'aria-invalid="true" aria-describedby="erreur-profil-nom"' : '' ?>>
                        <?php if ($erreurs['nom']): ?>
                            <small class="field-error" id="erreur-profil-nom"><span class="material-symbols-outlined" aria-hidden="true">error</span><?= htmlspecialchars($erreurs['nom'], ENT_QUOTES, 'UTF-8') ?></small>
                        <?php endif; ?>
                    </div>

                    <div class="field field--wide">
                        <label class="field-label" for="profil-email">Adresse e-mail <span class="required" aria-hidden="true">*</span></label>
                        <input class="input" id="profil-email" name="email" type="email" autocomplete="email" required value="<?= htmlspecialchars((string) $email, ENT_QUOTES, 'UTF-8') ?>"
                            <?= $erreurs['email'] ? 'aria-invalid="true" aria-describedby="erreur-profil-email"' : '' ?>>
                        <?php if ($erreurs['email']): ?>
                            <small class="field-error" id="erreur-profil-email"><span class="material-symbols-outlined" aria-hidden="true">error</span><?= htmlspecialchars($erreurs['email'], ENT_QUOTES, 'UTF-8') ?></small>
                        <?php endif; ?>
                    </div>

                    <div class="field">
                        <label class="field-label" for="profil-langue"><?= htmlspecialchars(Traduction::texte('language'), ENT_QUOTES, 'UTF-8') ?></label>
                        <select class="select" id="profil-langue" name="langue" required
                            <?= $erreurs['langue'] ? 'aria-invalid="true" aria-describedby="erreur-profil-langue"' : '' ?>>
                            <option value="fr" <?= $langue === 'fr' ? 'selected' : '' ?>>Français</option>
                            <option value="en" <?= $langue === 'en' ? 'selected' : '' ?>>English</option>
                        </select>
                        <?php if ($erreurs['langue']): ?>
                            <small class="field-error" id="erreur-profil-langue"><span class="material-symbols-outlined" aria-hidden="true">error</span><?= htmlspecialchars($erreurs['langue'], ENT_QUOTES, 'UTF-8') ?></small>
                        <?php endif; ?>
                    </div>

                    <div class="field field--wide">
                        <label class="field-label" for="profil-mot-de-passe-actuel">Mot de passe actuel</label>
                        <div class="input-wrap input-wrap--password">
                            <input class="input" id="profil-mot-de-passe-actuel" name="mot_de_passe_actuel" type="password" autocomplete="current-password"
                                <?= $erreurs['mot_de_passe_actuel'] ? 'aria-invalid="true" aria-describedby="erreur-profil-mot-de-passe-actuel"' : '' ?>>
                            <button class="input-toggle" type="button" data-toggle-password="profil-mot-de-passe-actuel" aria-label="Afficher le mot de passe" aria-pressed="false">
                                <span class="material-symbols-outlined" aria-hidden="true">visibility</span>
                            </button>
                        </div>
                        <span class="field-hint">
                            <span class="material-symbols-outlined" aria-hidden="true">lock</span>
                            Requis uniquement si vous modifiez l’adresse e-mail.
                        </span>
                        <?php if ($erreurs['mot_de_passe_actuel']): ?>
                            <small class="field-error" id="erreur-profil-mot-de-passe-actuel"><span class="material-symbols-outlined" aria-hidden="true">error</span><?= htmlspecialchars($erreurs['mot_de_passe_actuel'], ENT_QUOTES, 'UTF-8') ?></small>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-actions">
                    <button class="btn btn--primary" type="submit">
                        <span class="material-symbols-outlined" aria-hidden="true">save</span>
                        <span data-submit-text><?= htmlspecialchars(Traduction::texte('save'), ENT_QUOTES, 'UTF-8') ?></span>
                    </button>
                </div>
            </form>

            <?php if ($emailChangeEnAttente): ?>
            <div class="status-note status-note--warning">
                <span class="material-symbols-outlined" aria-hidden="true">pending_actions</span>
                <span>Changement en attente vers <strong><?= htmlspecialchars($emailChangeEnAttente, ENT_QUOTES, 'UTF-8') ?></strong>. L’adresse actuelle reste valable jusqu’à confirmation.</span>
            </div>
            <?php endif; ?>
        </div>
    </article>

    <article class="card">
        <div class="card-body">
            <h2 class="profile-section-title"><?= htmlspecialchars(Traduction::texte('change_password'), ENT_QUOTES, 'UTF-8') ?></h2>
            <p class="profile-section-sub"><?= htmlspecialchars(Traduction::texte('robust_password'), ENT_QUOTES, 'UTF-8') ?></p>

            <form method="post" action="/profil/mot-de-passe" data-submit-label="Enregistrement…">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton(), ENT_QUOTES, 'UTF-8') ?>">

                <?php
                $champsMotDePasse = [
                    'ancien_mot_de_passe' => ['Mot de passe actuel', 'current-password'],
                    'nouveau_mot_de_passe' => ['Nouveau mot de passe', 'new-password'],
                    'confirmation_mot_de_passe' => ['Confirmer le nouveau mot de passe', 'new-password'],
                ];
                foreach ($champsMotDePasse as $id => $champ):
                ?>
                    <div class="field" style="margin-bottom: 16px;">
                        <label class="field-label" for="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($champ[0], ENT_QUOTES, 'UTF-8') ?> <span class="required" aria-hidden="true">*</span></label>
                        <div class="input-wrap input-wrap--password">
                            <input class="input" id="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>" name="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>" type="password" autocomplete="<?= htmlspecialchars($champ[1], ENT_QUOTES, 'UTF-8') ?>" required<?= $id !== 'ancien_mot_de_passe' ? ' minlength="6"' : '' ?>
                                <?= $erreurs[$id] ? 'aria-invalid="true" aria-describedby="erreur-' . htmlspecialchars($id, ENT_QUOTES, 'UTF-8') . '"' : '' ?>>
                            <button class="input-toggle" type="button" data-toggle-password="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>" aria-label="Afficher le mot de passe" aria-pressed="false">
                                <span class="material-symbols-outlined" aria-hidden="true">visibility</span>
                            </button>
                        </div>
                        <?php if ($erreurs[$id]): ?>
                            <small class="field-error" id="erreur-<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>"><span class="material-symbols-outlined" aria-hidden="true">error</span><?= htmlspecialchars($erreurs[$id], ENT_QUOTES, 'UTF-8') ?></small>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>

                <div class="status-note">
                    <span class="material-symbols-outlined" aria-hidden="true">info</span>
                    <span>6 caractères minimum, avec majuscule, minuscule, chiffre et caractère spécial.</span>
                </div>

                <div class="form-actions">
                    <button class="btn btn--primary" type="submit">
                        <span class="material-symbols-outlined" aria-hidden="true">key</span>
                        <span data-submit-text><?= htmlspecialchars(Traduction::texte('change_password'), ENT_QUOTES, 'UTF-8') ?></span>
                    </button>
                </div>
            </form>
        </div>
    </article>

    <article class="card">
        <div class="card-body">
            <h2 class="profile-section-title"><?= htmlspecialchars(Traduction::texte('notification_preferences'), ENT_QUOTES, 'UTF-8') ?></h2>
            <p class="profile-section-sub"><?= htmlspecialchars(Traduction::texte('notification_preferences_help'), ENT_QUOTES, 'UTF-8') ?></p>

            <form method="post" action="/profil/preferences" data-submit-label="Enregistrement…">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton(), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="notifications_actives" value="0">
                <label class="preference-control" for="notifications-actives">
                    <span>
                        <strong><?= htmlspecialchars(Traduction::texte('receive_notifications'), ENT_QUOTES, 'UTF-8') ?></strong>
                        <small><?= htmlspecialchars(Traduction::texte('saved_to_account'), ENT_QUOTES, 'UTF-8') ?></small>
                    </span>
                    <input id="notifications-actives" name="notifications_actives" type="checkbox" value="1" <?= !empty($preferences['notifications_actives']) ? 'checked' : '' ?>>
                </label>
                <div class="form-actions">
                    <button class="btn btn--primary" type="submit">
                        <span class="material-symbols-outlined" aria-hidden="true">save</span>
                        <span data-submit-text><?= htmlspecialchars(Traduction::texte('save'), ENT_QUOTES, 'UTF-8') ?></span>
                    </button>
                </div>
            </form>
        </div>
    </article>
</div>

<script src="/js/auth-forms.js" defer></script>
