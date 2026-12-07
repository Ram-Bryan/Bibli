<header class="auth-card-header">
    <h2>Créer un compte</h2>
    <p>Créez votre compte personnel pour accéder à l’espace de gestion.</p>
</header>

<form method="post" action="/inscription" class="auth-form" data-submit-label="Création en cours…" novalidate>
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton(), ENT_QUOTES, 'UTF-8') ?>">

    <div class="form-grid">
        <label class="field" for="prenom">
            <span class="field-label">Prénom <span class="required" aria-hidden="true">*</span></span>
            <?php $id = 'prenom'; $name = 'prenom'; $type = 'text'; $autocomplete = 'given-name'; $icon = ''; $value = (string) Flash::saisie('prenom'); $toggle = false; include __DIR__ . '/../partials/auth_input.php'; ?>
        </label>

        <label class="field" for="nom">
            <span class="field-label">Nom <span class="required" aria-hidden="true">*</span></span>
            <?php $id = 'nom'; $name = 'nom'; $type = 'text'; $autocomplete = 'family-name'; $icon = ''; $value = (string) Flash::saisie('nom'); $toggle = false; include __DIR__ . '/../partials/auth_input.php'; ?>
        </label>
    </div>

    <label class="field" for="email">
        <span class="field-label">Adresse e-mail <span class="required" aria-hidden="true">*</span></span>
        <?php $id = 'email'; $name = 'email'; $type = 'email'; $autocomplete = 'email'; $icon = 'email'; $value = (string) Flash::saisie('email'); $toggle = false; include __DIR__ . '/../partials/auth_input.php'; ?>
    </label>

    <label class="field" for="password">
        <span class="field-label">Mot de passe <span class="required" aria-hidden="true">*</span></span>
        <?php $id = 'password'; $name = 'password'; $type = 'password'; $autocomplete = 'new-password'; $icon = 'lock'; $value = ''; $toggle = true; $minlength = 6; include __DIR__ . '/../partials/auth_input.php'; ?>
        <div class="password-meter" data-password-meter aria-hidden="true">
            <span class="password-meter-bars"><span></span><span></span><span></span><span></span></span>
            <span class="password-meter-label" data-password-label>Faible</span>
        </div>
        <div class="password-requirements" data-password-requirements>
            <span class="password-requirement" data-rule="length"><span class="material-symbols-outlined" aria-hidden="true">check_circle</span>6 caractères min.</span>
            <span class="password-requirement" data-rule="upper"><span class="material-symbols-outlined" aria-hidden="true">check_circle</span>Une majuscule</span>
            <span class="password-requirement" data-rule="lower"><span class="material-symbols-outlined" aria-hidden="true">check_circle</span>Une minuscule</span>
            <span class="password-requirement" data-rule="digit"><span class="material-symbols-outlined" aria-hidden="true">check_circle</span>Un chiffre</span>
            <span class="password-requirement" data-rule="special"><span class="material-symbols-outlined" aria-hidden="true">check_circle</span>Un caractère spécial</span>
        </div>
    </label>

    <label class="field" for="confirmation">
        <span class="field-label">Confirmer le mot de passe <span class="required" aria-hidden="true">*</span></span>
        <?php $id = 'confirmation'; $name = 'confirmation'; $type = 'password'; $autocomplete = 'new-password'; $icon = 'lock'; $value = ''; $toggle = true; $minlength = 6; include __DIR__ . '/../partials/auth_input.php'; ?>
    </label>

    <button class="auth-submit" type="submit">
        <span class="material-symbols-outlined" aria-hidden="true">person_add</span>
        Créer mon compte
    </button>
</form>

<footer class="auth-card-footer">
    <p>Vous avez déjà un compte ? <a href="/connexion">Se connecter</a></p>
</footer>
