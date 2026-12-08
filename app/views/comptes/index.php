<?php
$moi = Auth::utilisateur();
$moiId = (int) ($moi['id'] ?? 0);
$filtreActif = $recherche !== '' || $etat !== 'actifs';
$etatCorbeille = $etat === 'supprimes';
$urlCorbeille = '/comptes?' . http_build_query(['q' => $recherche, 'etat' => $etatCorbeille ? 'actifs' : 'supprimes', 'page' => 1]);
?>

<header class="page-header">
    <div class="page-header__main">
        <p class="page-eyebrow">Administration</p>
        <h1 class="page-title">Comptes du personnel</h1>
        <p class="page-subtitle">Gérez les accès, les rôles et l’état des comptes de la bibliothèque.</p>
    </div>
    <div class="page-actions">
        <a class="icon-btn" href="<?= htmlspecialchars($urlCorbeille, ENT_QUOTES, 'UTF-8') ?>" aria-label="<?= $etatCorbeille ? 'Retour aux comptes actifs' : 'Ouvrir la corbeille des comptes' ?>" title="<?= $etatCorbeille ? 'Comptes actifs' : 'Corbeille' ?>">
            <span class="material-symbols-outlined" aria-hidden="true"><?= $etatCorbeille ? 'arrow_back' : 'delete_outline' ?></span>
        </a>
        <a class="btn btn--primary" href="/comptes/nouveau">
            <span class="material-symbols-outlined" aria-hidden="true">person_add</span>
            Créer un compte
        </a>
    </div>
</header>

<section class="card filter-card" aria-label="Recherche de comptes">
    <form method="get" action="/comptes" class="filter-form">
        <div class="field field--search">
            <label class="field-label" for="q">Rechercher un compte</label>
            <div class="search-wrap">
                <span class="material-symbols-outlined input-icon" aria-hidden="true">search</span>
                <input class="input" id="q" name="q" value="<?= htmlspecialchars($recherche, ENT_QUOTES, 'UTF-8') ?>" placeholder="Nom, prénom ou e-mail">
            </div>
        </div>
        <div class="field field--compact">
            <label class="field-label" for="etat">État du compte</label>
            <select class="select" id="etat" name="etat">
                <option value="actifs" <?= $etat === 'actifs' ? 'selected' : '' ?>>Actifs</option>
                <option value="supprimes" <?= $etat === 'supprimes' ? 'selected' : '' ?>>Supprimés</option>
                <option value="tous" <?= $etat === 'tous' ? 'selected' : '' ?>>Tous</option>
            </select>
        </div>
        <div class="filter-actions">
            <button class="btn btn--primary" type="submit">
                <span class="material-symbols-outlined" aria-hidden="true">search</span>
                Rechercher
            </button>
            <?php if ($filtreActif): ?>
                <a class="filter-reset" href="/comptes">
                    <span class="material-symbols-outlined" aria-hidden="true">restart_alt</span>
                    Réinitialiser
                </a>
            <?php endif; ?>
        </div>
    </form>
</section>

<p class="filter-summary">
    <span><strong><?= number_format((int) $total, 0, ',', ' ') ?></strong> compte<?= $total > 1 ? 's' : '' ?> au total</span>
</p>

<?php if (empty($comptes)): ?>
    <div class="card">
        <?php Flight::render('partials/liste_vide', [
            'icone' => 'manage_accounts',
            'titre' => 'Aucun compte trouvé',
            'message' => $filtreActif
                ? 'Aucun compte ne correspond à votre recherche.'
                : 'Aucun compte de personnel enregistré pour le moment.',
            'actionUrl' => '/comptes/nouveau',
            'actionLabel' => 'Créer un compte',
        ]); ?>
    </div>
<?php else: ?>
    <div class="table-card">
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Nom</th>
                        <th scope="col">E-mail</th>
                        <th scope="col">Rôle</th>
                        <th scope="col">État</th>
                        <th scope="col" class="cell-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($comptes as $compte): ?>
                        <?php
                        $nomComplet = trim($compte['prenom'] . ' ' . $compte['nom']);
                        $initiales = strtoupper(substr((string) $compte['prenom'], 0, 1) . substr((string) $compte['nom'], 0, 1));
                        $supprime = $compte['supprime_le'] !== null;
                        $estMoi = (int) $compte['id'] === $moiId;
                        ?>
                        <tr>
                            <td>
                                <div class="person-cell">
                                    <span class="avatar" aria-hidden="true"><?= htmlspecialchars($initiales, ENT_QUOTES, 'UTF-8') ?></span>
                                    <span>
                                        <span class="cell-title"><?= htmlspecialchars($nomComplet, ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php if ($estMoi): ?>
                                            <span class="cell-sub">Vous</span>
                                        <?php endif; ?>
                                    </span>
                                </div>
                            </td>
                            <td>
                                <a class="muted" href="mailto:<?= htmlspecialchars($compte['email'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($compte['email'], ENT_QUOTES, 'UTF-8') ?></a>
                            </td>
                            <td>
                                <?php if (!$supprime): ?>
                                    <form method="post" action="/comptes/<?= (int) $compte['id'] ?>/role" class="role-form" data-role-form>
                                        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton(), ENT_QUOTES, 'UTF-8') ?>">
                                        <select class="select" name="id_role" aria-label="Rôle de <?= htmlspecialchars($nomComplet, ENT_QUOTES, 'UTF-8') ?>" data-initial-value="<?= (int) $compte['id_role'] ?>">
                                            <?php foreach ($roles as $role): ?>
                                                <option value="<?= (int) $role['id'] ?>" <?= (int) $role['id'] === (int) $compte['id_role'] ? 'selected' : '' ?>><?= htmlspecialchars($role['libelle'], ENT_QUOTES, 'UTF-8') ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button class="btn btn--primary btn--sm role-save" type="submit">Enregistrer</button>
                                    </form>
                                <?php else: ?>
                                    <span class="badge badge--role"><?= htmlspecialchars($compte['role_libelle'], ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($supprime): ?>
                                    <span class="badge badge--neutral">Supprimé</span>
                                <?php else: ?>
                                    <span class="badge badge--success">Actif</span>
                                <?php endif; ?>
                            </td>
                            <td class="cell-actions">
                                <div class="row-actions">
                                    <?php if (!$supprime): ?>
                                        <a class="icon-btn" href="/comptes/<?= (int) $compte['id'] ?>/modifier" aria-label="Modifier le compte de <?= htmlspecialchars($nomComplet, ENT_QUOTES, 'UTF-8') ?>" title="Modifier">
                                            <span class="material-symbols-outlined" aria-hidden="true">edit</span>
                                        </a>
                                        <?php if (!$estMoi): ?>
                                            <form method="post" action="/comptes/<?= (int) $compte['id'] ?>/supprimer"
                                                  data-confirm
                                                  data-confirm-title="Supprimer ce compte"
                                                  data-confirm-message="Le compte de <?= htmlspecialchars($nomComplet, ENT_QUOTES, 'UTF-8') ?> sera désactivé. Cette action est réversible."
                                                  data-confirm-button="Supprimer">
                                                <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton(), ENT_QUOTES, 'UTF-8') ?>">
                                                <button class="icon-btn icon-btn--danger" type="submit" aria-label="Supprimer le compte de <?= htmlspecialchars($nomComplet, ENT_QUOTES, 'UTF-8') ?>" title="Supprimer">
                                                    <span class="material-symbols-outlined" aria-hidden="true">delete</span>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <form method="post" action="/comptes/<?= (int) $compte['id'] ?>/restaurer"
                                              data-confirm
                                              data-confirm-title="Restaurer ce compte"
                                              data-confirm-message="Le compte de <?= htmlspecialchars($nomComplet, ENT_QUOTES, 'UTF-8') ?> sera de nouveau actif."
                                              data-confirm-button="Restaurer">
                                            <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton(), ENT_QUOTES, 'UTF-8') ?>">
                                            <button class="icon-btn" type="submit" aria-label="Restaurer le compte de <?= htmlspecialchars($nomComplet, ENT_QUOTES, 'UTF-8') ?>" title="Restaurer">
                                                <span class="material-symbols-outlined" aria-hidden="true">undo</span>
                                            </button>
                                        </form>
                                        <form method="post" action="/comptes/<?= (int) $compte['id'] ?>/supprimer-definitivement"
                                              data-confirm
                                              data-confirm-title="Supprimer définitivement ce compte"
                                              data-confirm-message="Cette action est irréversible. Le compte sera conservé s’il est lié à l’historique des emprunts."
                                              data-confirm-button="Supprimer définitivement">
                                            <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton(), ENT_QUOTES, 'UTF-8') ?>">
                                            <button class="icon-btn icon-btn--danger" type="submit" aria-label="Supprimer définitivement le compte de <?= htmlspecialchars($nomComplet, ENT_QUOTES, 'UTF-8') ?>" title="Supprimer définitivement">
                                                <span class="material-symbols-outlined" aria-hidden="true">delete_forever</span>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php Flight::render('partials/pagination', [
            'page' => $page,
            'totalPages' => $pages,
            'urlBase' => '/comptes?' . http_build_query(['q' => $recherche, 'etat' => $etat, 'page' => '__PAGE__']),
            'total' => $total,
            'parPage' => (int) ($par_page ?? 20),
            'libelle' => 'compte',
        ]); ?>
    </div>
<?php endif; ?>
