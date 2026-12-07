<?php
$estEdition = $livre !== null;
$saisie = $_SESSION['_saisie'] ?? array();
$valeur = function ($cle, $defaut = '') use ($saisie) { return array_key_exists($cle, $saisie) ? $saisie[$cle] : $defaut; };
$selectionCategorie = array_key_exists('categorie_existante', $saisie)
    ? (string) $saisie['categorie_existante']
    : (empty($livre['id_categorie']) ? '' : (string) $livre['id_categorie']);
$nouvelleCategorie = $selectionCategorie === '__nouvelle__' ? (string) ($saisie['categorie'] ?? '') : '';
?>
<header class="account-page-heading">
    <a class="account-back-link" href="<?= $estEdition ? '/livres/' . (int) $livre['id'] : '/livres' ?>">← Retour aux livres</a>
    <h1><?= $estEdition ? 'Modifier le livre' : 'Nouveau livre' ?></h1>
</header>
<article class="card account-form-card">
    <?php Flight::render('partials/messages'); ?>
    <form method="post" action="<?= $estEdition ? '/livres/' . (int) $livre['id'] . '/modifier' : '/livres/nouveau' ?>" class="book-form" data-submit-label="<?= $estEdition ? 'Enregistrement…' : 'Création…' ?>">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton(), ENT_QUOTES, 'UTF-8') ?>">
        <div class="book-fields-grid">
            <?php foreach (array('titre' => 'Titre', 'auteur' => 'Auteur') as $key => $label): ?>
                <?php $erreur = Flash::erreurChamp($key); ?>
                <div class="field book-field book-field-wide">
                    <label for="livre-<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?> *</label>
                    <input class="form-control<?= $erreur ? ' is-invalid' : '' ?>" id="livre-<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>" name="<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>" value="<?= htmlspecialchars((string) $valeur($key, $livre[$key] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required<?= $erreur ? ' aria-invalid="true" aria-describedby="erreur-livre-' . htmlspecialchars($key, ENT_QUOTES, 'UTF-8') . '"' : '' ?>>
                    <?php if ($erreur): ?><small class="field-error" id="erreur-livre-<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
                </div>
            <?php endforeach; ?>

            <?php foreach (array('isbn' => 'ISBN', 'annee' => 'Année') as $key => $label): ?>
                <?php $erreur = Flash::erreurChamp($key); ?>
                <div class="field book-field">
                    <label for="livre-<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></label>
                    <input class="form-control<?= $erreur ? ' is-invalid' : '' ?>" id="livre-<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>" name="<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>"<?= $key === 'annee' ? ' type="number" min="0" max="' . ((int) date('Y') + 1) . '"' : '' ?> value="<?= htmlspecialchars((string) $valeur($key, $livre[$key] ?? ''), ENT_QUOTES, 'UTF-8') ?>"<?= $erreur ? ' aria-invalid="true" aria-describedby="erreur-livre-' . htmlspecialchars($key, ENT_QUOTES, 'UTF-8') . '"' : '' ?>>
                    <?php if ($erreur): ?><small class="field-error" id="erreur-livre-<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
                </div>
            <?php endforeach; ?>

            <div class="field book-field">
                <label for="livre-categorie-existante">Catégorie</label>
                <?php $erreur = Flash::erreurChamp('categorie_existante'); ?>
                <select class="form-select<?= $erreur ? ' is-invalid' : '' ?>" id="livre-categorie-existante" name="categorie_existante" data-category-select<?= $erreur ? ' aria-invalid="true" aria-describedby="erreur-categorie-existante"' : '' ?>>
                    <option value="" <?= $selectionCategorie === '' ? 'selected' : '' ?>>Aucune catégorie</option>
                    <?php foreach ($categories as $categorieOption): ?>
                        <option value="<?= (int) $categorieOption['id'] ?>" <?= $selectionCategorie === (string) $categorieOption['id'] ? 'selected' : '' ?>><?= htmlspecialchars($categorieOption['libelle'], ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                    <option value="__nouvelle__" <?= $selectionCategorie === '__nouvelle__' ? 'selected' : '' ?>>Nouvelle catégorie…</option>
                </select>
                <?php if ($erreur): ?><small class="field-error" id="erreur-categorie-existante"><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
            </div>
            <div class="field book-field" data-custom-category>
                <label for="livre-categorie">Nom de la nouvelle catégorie</label>
                <?php $erreur = Flash::erreurChamp('categorie'); ?>
                <input class="form-control<?= $erreur ? ' is-invalid' : '' ?>" id="livre-categorie" name="categorie" value="<?= htmlspecialchars($nouvelleCategorie, ENT_QUOTES, 'UTF-8') ?>" placeholder="Saisir une nouvelle catégorie"<?= $erreur ? ' aria-invalid="true" aria-describedby="erreur-livre-categorie"' : '' ?>>
                <?php if ($erreur): ?><small class="field-error" id="erreur-livre-categorie"><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
            </div>

            <div class="field book-field book-field-wide">
                <label for="livre-description">Description</label>
                <textarea class="form-control" id="livre-description" name="description" rows="4"><?= htmlspecialchars((string) $valeur('description', $livre['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>
        </div>
        <div class="form-actions">
            <button class="btn btn-primary" type="submit"><?= $estEdition ? 'Enregistrer les modifications' : 'Créer le livre' ?></button>
            <a class="btn btn-secondary" href="<?= $estEdition ? '/livres/' . (int) $livre['id'] : '/livres' ?>">Annuler</a>
        </div>
    </form>
</article>
