<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($titre ?? 'Bibliothèque') ?></title>
    <link rel="stylesheet" href="/css/bootstrap.min.css">
    <link rel="stylesheet" href="/css/app.css">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container">
        <a class="navbar-brand" href="/">Bibliothèque</a>
        <?php $utilisateur = Auth::utilisateur(); ?>
        <div class="navbar-nav">
            <?php if ($utilisateur): ?>
                <a class="nav-link" href="/">Tableau de bord</a>
                <a class="nav-link" href="/livres">Livres</a>
                <a class="nav-link" href="/clients">Clients</a>
                <a class="nav-link" href="/emprunts">Emprunts</a>
                <a class="nav-link" href="/profil">Profil</a>
                <?php if (($utilisateur['role_code'] ?? '') === 'gestionnaire' || ($utilisateur['role_code'] ?? '') === 'admin'): ?>
                    <a class="nav-link" href="/journal">Journal</a>
                <?php endif; ?>
                <?php if (($utilisateur['role_code'] ?? '') === 'admin'): ?>
                    <a class="nav-link" href="/comptes">Comptes</a>
                <?php endif; ?>
                <form method="post" action="/deconnexion" class="d-inline">
                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton()) ?>">
                    <button type="submit" class="nav-link btn btn-link">Déconnexion</button>
                </form>
            <?php else: ?>
                <a class="nav-link" href="/connexion">Connexion</a>
                <a class="nav-link" href="/inscription">Inscription</a>
            <?php endif; ?>
        </div>
    </div>
</nav>
<main class="container py-4">
    <?php Flight::render('partials/messages'); ?>
    <?= $contenu ?>
</main>
<footer class="border-top py-3 text-center text-muted">
    <div class="container">Application de gestion de bibliothèque</div>
</footer>
<script>
(function () {
  document.querySelectorAll('form').forEach(function (form) {
    form.addEventListener('submit', function () {
      var bouton = form.querySelector('button[type="submit"]');
      if (bouton) { bouton.disabled = true; bouton.textContent = 'Enregistrement…'; }
    });
  });
})();
</script>
</body>
</html>
