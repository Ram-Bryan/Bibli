<?php
$estEdition = $livre !== null;
$saisie = $_SESSION['_saisie'] ?? [];
$valeur = function ($cle, $defaut = '') use ($saisie) {
    return array_key_exists($cle, $saisie) ? $saisie[$cle] : $defaut;
};
$selectionCategorie = array_key_exists('categorie_existante', $saisie)
    ? (string) $saisie['categorie_existante']
    : (empty($livre['id_categorie']) ? '' : (string) $livre['id_categorie']);
$nouvelleCategorie = $selectionCategorie === '__nouvelle__' ? (string) ($saisie['categorie'] ?? '') : '';
$selectionAuteur = array_key_exists('auteur_existante', $saisie)
    ? (string) $saisie['auteur_existante']
    : (empty($livre['id_auteur']) ? '' : (string) $livre['id_auteur']);
$nouvelAuteur = $selectionAuteur === '__nouveau__' ? (string) ($saisie['auteur'] ?? '') : '';
$retour = $estEdition ? '/livres/' . (int) $livre['id'] : '/livres';

$erreurs = [
    'titre' => Flash::erreurChamp('titre'),
    'auteur_existante' => Flash::erreurChamp('auteur_existante'),
    'auteur' => Flash::erreurChamp('auteur'),
    'isbn' => Flash::erreurChamp('isbn'),
    'annee' => Flash::erreurChamp('annee'),
    'categorie_existante' => Flash::erreurChamp('categorie_existante'),
    'categorie' => Flash::erreurChamp('categorie'),
];
?>

<header class="page-header">
    <div class="page-header__main">
        <div class="header-with-back">
            <a class="back-link" href="<?= htmlspecialchars($retour, ENT_QUOTES, 'UTF-8') ?>" aria-label="Retour">
                <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
            </a>
            <div>
                <p class="page-eyebrow">Catalogue</p>
                <h1 class="page-title"><?= $estEdition ? 'Modifier le livre' : 'Nouveau livre' ?></h1>
                <p class="page-subtitle"><?= $estEdition ? 'Mettez à jour la fiche de cet ouvrage.' : 'Ajoutez un nouvel ouvrage au fonds documentaire.' ?></p>
            </div>
        </div>
    </div>
</header>

<div class="form-card form-card--wide">
    <article class="card">
        <div class="card-body">
            <div class="form-intro">
                <span class="material-symbols-outlined" aria-hidden="true">menu_book</span>
                <span>Le titre et l’auteur sont obligatoires. L’ISBN et l’année sont facultatifs mais facilitent le catalogage.</span>
            </div>

            <form method="post" action="<?= $estEdition ? '/livres/' . (int) $livre['id'] . '/modifier' : '/livres/nouveau' ?>" data-submit-label="<?= $estEdition ? 'Enregistrement…' : 'Création…' ?>">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton(), ENT_QUOTES, 'UTF-8') ?>">
                <?php if (!$estEdition): ?>
                    <input type="hidden" name="_idempotence" value="<?= htmlspecialchars($cleIdempotence, ENT_QUOTES, 'UTF-8') ?>">
                <?php endif; ?>

                <div class="form-grid">
                    <div class="field field--wide">
                        <label class="field-label" for="livre-titre">Titre <span class="required" aria-hidden="true">*</span></label>
                        <input class="input" id="livre-titre" name="titre" value="<?= htmlspecialchars((string) $valeur('titre', $livre['titre'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required
                            <?= $erreurs['titre'] ? 'aria-invalid="true" aria-describedby="erreur-livre-titre"' : '' ?>>
                        <?php if ($erreurs['titre']): ?>
                            <small class="field-error" id="erreur-livre-titre"><span class="material-symbols-outlined" aria-hidden="true">error</span><?= htmlspecialchars($erreurs['titre'], ENT_QUOTES, 'UTF-8') ?></small>
                        <?php endif; ?>
                    </div>

                    <div class="field field--wide">
                        <label class="field-label" for="livre-auteur-existante">Auteur <span class="required" aria-hidden="true">*</span></label>
                        <select class="select" id="livre-auteur-existante" name="auteur_existante" data-author-select
                            <?= $erreurs['auteur_existante'] ? 'aria-invalid="true" aria-describedby="erreur-auteur-existante"' : '' ?>>
                            <option value="" <?= $selectionAuteur === '' ? 'selected' : '' ?>>Choisissez un auteur</option>
                            <?php foreach ($auteurs as $auteurOption): ?>
                                <option value="<?= (int) $auteurOption['id'] ?>" <?= $selectionAuteur === (string) $auteurOption['id'] ? 'selected' : '' ?>><?= htmlspecialchars($auteurOption['nom'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                            <option value="__nouveau__" <?= $selectionAuteur === '__nouveau__' ? 'selected' : '' ?>>Nouvel auteur…</option>
                        </select>
                        <?php if ($erreurs['auteur_existante']): ?>
                            <small class="field-error" id="erreur-auteur-existante"><span class="material-symbols-outlined" aria-hidden="true">error</span><?= htmlspecialchars($erreurs['auteur_existante'], ENT_QUOTES, 'UTF-8') ?></small>
                        <?php endif; ?>
                    </div>

                    <div class="field field--wide" data-custom-author>
                        <label class="field-label" for="livre-auteur">Nom du nouvel auteur</label>
                        <input class="input" id="livre-auteur" name="auteur" value="<?= htmlspecialchars($nouvelAuteur, ENT_QUOTES, 'UTF-8') ?>" placeholder="Saisir un nouvel auteur"
                            <?= $erreurs['auteur'] ? 'aria-invalid="true" aria-describedby="erreur-livre-auteur"' : '' ?>>
                        <?php if ($erreurs['auteur']): ?>
                            <small class="field-error" id="erreur-livre-auteur"><span class="material-symbols-outlined" aria-hidden="true">error</span><?= htmlspecialchars($erreurs['auteur'], ENT_QUOTES, 'UTF-8') ?></small>
                        <?php endif; ?>
                    </div>

                    <div class="field">
                        <label class="field-label" for="livre-isbn">ISBN</label>
                        <input class="input isbn" id="livre-isbn" name="isbn" value="<?= htmlspecialchars((string) $valeur('isbn', $livre['isbn'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                            <?= $erreurs['isbn'] ? 'aria-invalid="true" aria-describedby="erreur-livre-isbn"' : '' ?>>
                        <?php if ($erreurs['isbn']): ?>
                            <small class="field-error" id="erreur-livre-isbn"><span class="material-symbols-outlined" aria-hidden="true">error</span><?= htmlspecialchars($erreurs['isbn'], ENT_QUOTES, 'UTF-8') ?></small>
                        <?php endif; ?>
                    </div>

                    <div class="field">
                        <label class="field-label" for="livre-annee">Année</label>
                        <input class="input" id="livre-annee" name="annee" type="number" min="0" max="<?= (int) date('Y') + 1 ?>" value="<?= htmlspecialchars((string) $valeur('annee', $livre['annee'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                            <?= $erreurs['annee'] ? 'aria-invalid="true" aria-describedby="erreur-livre-annee"' : '' ?>>
                        <?php if ($erreurs['annee']): ?>
                            <small class="field-error" id="erreur-livre-annee"><span class="material-symbols-outlined" aria-hidden="true">error</span><?= htmlspecialchars($erreurs['annee'], ENT_QUOTES, 'UTF-8') ?></small>
                        <?php endif; ?>
                    </div>

                    <div class="field">
                        <label class="field-label" for="livre-categorie-existante">Catégorie</label>
                        <select class="select" id="livre-categorie-existante" name="categorie_existante" data-category-select
                            <?= $erreurs['categorie_existante'] ? 'aria-invalid="true" aria-describedby="erreur-categorie-existante"' : '' ?>>
                            <option value="" <?= $selectionCategorie === '' ? 'selected' : '' ?>>Aucune catégorie</option>
                            <?php foreach ($categories as $categorieOption): ?>
                                <option value="<?= (int) $categorieOption['id'] ?>" <?= $selectionCategorie === (string) $categorieOption['id'] ? 'selected' : '' ?>><?= htmlspecialchars($categorieOption['libelle'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                            <option value="__nouvelle__" <?= $selectionCategorie === '__nouvelle__' ? 'selected' : '' ?>>Nouvelle catégorie…</option>
                        </select>
                        <?php if ($erreurs['categorie_existante']): ?>
                            <small class="field-error" id="erreur-categorie-existante"><span class="material-symbols-outlined" aria-hidden="true">error</span><?= htmlspecialchars($erreurs['categorie_existante'], ENT_QUOTES, 'UTF-8') ?></small>
                        <?php endif; ?>
                    </div>

                    <div class="field" data-custom-category>
                        <label class="field-label" for="livre-categorie">Nom de la nouvelle catégorie</label>
                        <input class="input" id="livre-categorie" name="categorie" value="<?= htmlspecialchars($nouvelleCategorie, ENT_QUOTES, 'UTF-8') ?>" placeholder="Saisir une nouvelle catégorie"
                            <?= $erreurs['categorie'] ? 'aria-invalid="true" aria-describedby="erreur-livre-categorie"' : '' ?>>
                        <?php if ($erreurs['categorie']): ?>
                            <small class="field-error" id="erreur-livre-categorie"><span class="material-symbols-outlined" aria-hidden="true">error</span><?= htmlspecialchars($erreurs['categorie'], ENT_QUOTES, 'UTF-8') ?></small>
                        <?php endif; ?>
                    </div>

                    <div class="field field--wide">
                        <label class="field-label" for="livre-description">Description</label>
                        <textarea class="textarea" id="livre-description" name="description" rows="4" placeholder="Résumé, notes de catalogage, mots-clés…"><?= htmlspecialchars((string) $valeur('description', $livre['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>
                </div>

                <div class="form-actions">
                    <a class="btn btn--secondary" href="<?= htmlspecialchars($retour, ENT_QUOTES, 'UTF-8') ?>">Annuler</a>
                    <button class="btn btn--primary" type="submit">
                        <span class="material-symbols-outlined" aria-hidden="true"><?= $estEdition ? 'save' : 'add' ?></span>
                        <span data-submit-text><?= $estEdition ? 'Enregistrer les modifications' : 'Créer le livre' ?></span>
                    </button>
                </div>
            </form>
        </div>
    </article>
</div>
