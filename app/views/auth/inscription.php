<header class="auth-card-header">
    <h2>Créer un compte</h2>
    <p>Créez votre compte personnel pour accéder à l’espace de gestion.</p>
</header>

<form method="post" action="/inscription" class="auth-form" data-submit-label="Création en cours…" novalidate>
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton(), ENT_QUOTES, 'UTF-8') ?>">
    <label class="field" for="prenom"><span>Prénom</span>
        <?php $id = 'prenom'; $name = 'prenom'; $type = 'text'; $autocomplete = 'given-name'; $icon = ''; $value = (string) Flash::saisie('prenom'); $toggle = false; include __DIR__ . '/../partials/auth_input.php'; ?>
    </label>
    <label class="field" for="nom"><span>Nom</span>
        <?php $id = 'nom'; $name = 'nom'; $type = 'text'; $autocomplete = 'family-name'; $icon = ''; $value = (string) Flash::saisie('nom'); $toggle = false; include __DIR__ . '/../partials/auth_input.php'; ?>
    </label>
    <label class="field" for="email"><span>Adresse e-mail</span>
        <?php $id = 'email'; $name = 'email'; $type = 'email'; $autocomplete = 'email'; $icon = 'email'; $value = (string) Flash::saisie('email'); $toggle = false; include __DIR__ . '/../partials/auth_input.php'; ?>
    </label>
    <label class="field" for="password"><span>Mot de passe</span>
        <?php $id = 'password'; $name = 'password'; $type = 'password'; $autocomplete = 'new-password'; $icon = 'lock'; $value = ''; $toggle = true; $minlength = 6; include __DIR__ . '/../partials/auth_input.php'; ?>
        <small>6 caractères min., majuscule, minuscule, chiffre et caractère spécial</small>
    </label>
    <label class="field" for="confirmation"><span>Confirmer le mot de passe</span>
        <?php $id = 'confirmation'; $name = 'confirmation'; $type = 'password'; $autocomplete = 'new-password'; $icon = 'lock'; $value = ''; $toggle = true; $minlength = 6; include __DIR__ . '/../partials/auth_input.php'; ?>
    </label>
    <button class="auth-submit" type="submit">Créer mon compte</button>
</form>

<footer class="auth-card-footer"><p>Vous avez déjà un compte ? <a href="/connexion">Se connecter</a></p></footer>
