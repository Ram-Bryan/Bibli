<header class="page-heading accounts-heading">
    <div><h1>Comptes du personnel</h1></div>
    <a class="btn btn-primary" href="/comptes/nouveau">Créer un compte</a>
</header>

<form method="get" action="/comptes" class="accounts-search">
    <div class="accounts-search-field">
        <label for="q">Rechercher un compte</label>
        <input class="form-control" id="q" name="q" value="<?= htmlspecialchars($recherche, ENT_QUOTES, 'UTF-8') ?>" placeholder="Nom, prénom ou e-mail">
    </div>
    <div class="accounts-search-state">
        <label for="etat">État</label>
        <select class="form-select" id="etat" name="etat">
            <option value="actifs" <?= $etat === 'actifs' ? 'selected' : '' ?>>Actifs</option>
            <option value="supprimes" <?= $etat === 'supprimes' ? 'selected' : '' ?>>Supprimés</option>
            <option value="tous" <?= $etat === 'tous' ? 'selected' : '' ?>>Tous</option>
        </select>
    </div>
    <button class="btn btn-primary accounts-search-button" type="submit">Rechercher</button>
</form>

<?php if (empty($comptes)): ?>
    <?php Flight::render('partials/liste_vide', array('message' => 'Aucun compte trouvé.')); ?>
<?php else: ?>
    <div class="accounts-table-frame">
        <div class="table-responsive accounts-table-scroll">
            <table class="accounts-table">
                <colgroup><col class="col-name"><col class="col-email"><col class="col-role"><col class="col-state"><col class="col-actions"></colgroup>
                <thead><tr><th scope="col">Nom</th><th scope="col">E-mail</th><th scope="col">Rôle</th><th scope="col" class="state-heading">État</th><th scope="col" class="actions-heading">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($comptes as $compte): ?>
                    <?php $nomComplet = trim($compte['prenom'] . ' ' . $compte['nom']); ?>
                    <tr>
                        <td><?= htmlspecialchars($nomComplet, ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($compte['email'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <?php if ($compte['supprime_le'] === null): ?>
                                <form method="post" action="/comptes/<?= (int) $compte['id'] ?>/role" class="role-form" data-role-form>
                                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton(), ENT_QUOTES, 'UTF-8') ?>">
                                    <select class="form-select role-select" name="id_role" aria-label="Rôle de <?= htmlspecialchars($nomComplet, ENT_QUOTES, 'UTF-8') ?>" data-initial-value="<?= (int) $compte['id_role'] ?>">
                                        <?php foreach ($roles as $role): ?>
                                            <option value="<?= (int) $role['id'] ?>" <?= (int) $role['id'] === (int) $compte['id_role'] ? 'selected' : '' ?>><?= htmlspecialchars($role['libelle'], ENT_QUOTES, 'UTF-8') ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button class="btn btn-primary btn-sm role-save" type="submit">Enregistrer</button>
                                </form>
                            <?php else: ?>
                                <?= htmlspecialchars($compte['role_libelle'], ENT_QUOTES, 'UTF-8') ?>
                            <?php endif; ?>
                        </td>
                        <td class="state-cell"><span class="status-badge <?= $compte['supprime_le'] === null ? 'status-active' : 'status-inactive' ?>"><?= $compte['supprime_le'] === null ? 'Actif' : 'Supprimé' ?></span></td>
                        <td>
                            <div class="account-actions">
                                <?php if ($compte['supprime_le'] === null): ?>
                                    <a class="btn btn-secondary btn-sm" href="/comptes/<?= (int) $compte['id'] ?>/modifier">Modifier</a>
                                    <?php if ((int) $compte['id'] !== (int) Auth::utilisateur()['id']): ?>
                                        <form method="post" action="/comptes/<?= (int) $compte['id'] ?>/supprimer" class="account-action-form" data-confirm-delete="<?= htmlspecialchars($nomComplet, ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton(), ENT_QUOTES, 'UTF-8') ?>">
                                            <button class="btn btn-danger btn-sm" type="submit" aria-label="Supprimer le compte de <?= htmlspecialchars($nomComplet, ENT_QUOTES, 'UTF-8') ?>">Supprimer</button>
                                        </form>
                                    <?php else: ?><span class="action-placeholder" aria-hidden="true"></span><?php endif; ?>
                                <?php else: ?>
                                    <span class="action-placeholder" aria-hidden="true"></span>
                                    <form method="post" action="/comptes/<?= (int) $compte['id'] ?>/restaurer" class="account-action-form">
                                        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton(), ENT_QUOTES, 'UTF-8') ?>">
                                        <button class="btn btn-secondary btn-sm" type="submit">Restaurer</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php Flight::render('partials/pagination', array('page' => $page, 'totalPages' => $pages, 'urlBase' => '/comptes?' . http_build_query(array('q' => $recherche, 'etat' => $etat, 'page' => '__PAGE__')))); ?>
<?php endif; ?>
