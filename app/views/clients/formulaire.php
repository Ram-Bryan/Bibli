<?php
$client = $client ?? null;
$valeursModifiees = isset($_SESSION['_saisie']);
?>

<div class="mb-4">
    <a class="text-decoration-none" href="<?= $client ? '/clients/' . (int) $client['id'] : '/clients' ?>">← Retour</a>
    <h1 class="mt-2 mb-0"><?= htmlspecialchars($titre_page) ?></h1>
</div>

<div class="row justify-content-center">
    <div class="col-xl-8">
        <div class="card">
            <div class="card-header py-3">
                <h2 class="h5 mb-0">Informations du client</h2>
            </div>
            <div class="card-body p-4">
                <form method="post" action="<?= htmlspecialchars($action) ?>" novalidate>
                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton()) ?>">

                    <?php
                    $nom = $valeursModifiees ? Flash::saisie('nom') : ($client['nom'] ?? '');
                    $prenom = $valeursModifiees ? Flash::saisie('prenom') : ($client['prenom'] ?? '');
                    $telephone = $valeursModifiees ? Flash::saisie('telephone') : ($client['telephone'] ?? '');
                    $email = $valeursModifiees ? Flash::saisie('email') : ($client['email'] ?? '');
                    ?>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="nom">Nom <span class="text-danger" aria-hidden="true">*</span></label>
                            <input
                                id="nom"
                                class="form-control <?= Flash::erreurChamp('nom') ? 'is-invalid' : '' ?>"
                                type="text"
                                name="nom"
                                value="<?= htmlspecialchars($nom) ?>"
                                maxlength="100"
                                required
                                autocomplete="family-name"
                            >
                            <?php if ($erreur = Flash::erreurChamp('nom')): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($erreur) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="prenom">Prénom <span class="text-danger" aria-hidden="true">*</span></label>
                            <input
                                id="prenom"
                                class="form-control <?= Flash::erreurChamp('prenom') ? 'is-invalid' : '' ?>"
                                type="text"
                                name="prenom"
                                value="<?= htmlspecialchars($prenom) ?>"
                                maxlength="100"
                                required
                                autocomplete="given-name"
                            >
                            <?php if ($erreur = Flash::erreurChamp('prenom')): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($erreur) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="telephone">Téléphone</label>
                            <input
                                id="telephone"
                                class="form-control <?= Flash::erreurChamp('telephone') ? 'is-invalid' : '' ?>"
                                type="tel"
                                name="telephone"
                                value="<?= htmlspecialchars($telephone) ?>"
                                maxlength="30"
                                autocomplete="tel"
                            >
                            <?php if ($erreur = Flash::erreurChamp('telephone')): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($erreur) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="email">E-mail</label>
                            <input
                                id="email"
                                class="form-control <?= Flash::erreurChamp('email') ? 'is-invalid' : '' ?>"
                                type="email"
                                name="email"
                                value="<?= htmlspecialchars($email) ?>"
                                autocomplete="email"
                            >
                            <?php if ($erreur = Flash::erreurChamp('email')): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($erreur) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-end gap-2 mt-4">
                        <a class="btn btn-secondary" href="<?= $client ? '/clients/' . (int) $client['id'] : '/clients' ?>">Annuler</a>
                        <button class="btn btn-primary" type="submit"><?= htmlspecialchars($bouton) ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
