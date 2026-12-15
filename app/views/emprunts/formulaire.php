<?php
$maxLivres = (int) Parametre::get('max_livres_client', 3);
$dureePret = (int) Parametre::get('duree_pret_jours', 14);
$retourPrevu = date('d/m/Y', strtotime('+' . $dureePret . ' days'));
$erreurs = $erreurs ?? ['id_client' => null, 'livres' => null];
$idClientSelectionne = (string) ($idClientSelectionne ?? '');
$idsLivresSelectionnes = $idsLivresSelectionnes ?? [];
?>

<header class="page-header">
    <div class="page-header__main">
        <div class="header-with-back">
            <a class="back-link" href="/emprunts" aria-label="Retour aux emprunts">
                <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
            </a>
            <div>
                <p class="page-eyebrow">Circulation</p>
                <h1 class="page-title">Nouvel emprunt</h1>
                <p class="page-subtitle">Choisissez un lecteur puis les ouvrages à lui confier.</p>
            </div>
        </div>
    </div>
</header>

<form method="post" action="/emprunts/nouveau" data-submit-label="Création…">
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton(), ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="_idempotence" value="<?= htmlspecialchars($cleIdempotence, ENT_QUOTES, 'UTF-8') ?>">

    <div class="loan-layout">
        <div class="loan-main">
            <article class="card">
                <header class="card-header">
                    <div>
                        <h2 class="card-title">Lecteur</h2>
                        <p class="card-subtitle">Le client qui emprunte les ouvrages.</p>
                    </div>
                    <span class="kpi-icon" aria-hidden="true"><span class="material-symbols-outlined">person</span></span>
                </header>
                <div class="card-body">
                    <div class="field">
                        <label class="field-label" for="recherche-client">Rechercher un client</label>
                        <div class="search-wrap">
                            <span class="material-symbols-outlined input-icon" aria-hidden="true">search</span>
                            <input id="recherche-client" class="input" type="search" data-client-search placeholder="Nom ou prénom" autocomplete="off" aria-controls="id-client">
                        </div>
                        <label class="field-label" for="id-client">Client <span class="required" aria-hidden="true">*</span></label>
                        <select id="id-client" class="select" name="id_client" required data-client-select <?= !empty($erreurs['id_client']) ? 'aria-invalid="true" aria-describedby="erreur-id-client"' : '' ?>>
                            <option value="">Choisir un client</option>
                            <?php foreach ($clients as $client): ?>
                                <?php $nomComplet = trim($client['prenom'] . ' ' . $client['nom']); ?>
                                <option value="<?= (int) $client['id'] ?>" data-search="<?= htmlspecialchars($nomComplet, ENT_QUOTES, 'UTF-8') ?>" <?= $idClientSelectionne === (string) $client['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($nomComplet, ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (!empty($erreurs['id_client'])): ?>
                            <small class="field-error" id="erreur-id-client">
                                <span class="material-symbols-outlined" aria-hidden="true">error</span>
                                <?= htmlspecialchars($erreurs['id_client'], ENT_QUOTES, 'UTF-8') ?>
                            </small>
                        <?php endif; ?>
                        <span class="field-hint" data-client-count aria-live="polite">
                            <?= count($clients) ?> client<?= count($clients) > 1 ? 's' : '' ?> actif<?= count($clients) > 1 ? 's' : '' ?>
                        </span>
                        <span class="field-hint">
                            <span class="material-symbols-outlined" aria-hidden="true">info</span>
                            Seuls les clients actifs sont proposés.
                        </span>
                    </div>
                </div>
            </article>

            <article class="card">
                <header class="card-header">
                    <div>
                        <h2 class="card-title">Livres disponibles</h2>
                        <p class="card-subtitle">Sélectionnez jusqu’à <?= $maxLivres ?> ouvrage<?= $maxLivres > 1 ? 's' : '' ?> pour ce prêt.</p>
                    </div>
                    <span class="badge badge--primary badge--plain"><?= $maxLivres ?> max.</span>
                </header>

                <?php if (!$livres): ?>
                    <div class="card-body">
                        <div class="status-note status-note--warning" role="status">
                            <span class="material-symbols-outlined" aria-hidden="true">info</span>
                            <span>Aucun livre disponible pour le moment. Tous les ouvrages sont déjà empruntés.</span>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="card-body" data-book-picker data-max-books="<?= $maxLivres ?>" <?= !empty($erreurs['livres']) ? 'aria-describedby="erreur-livres"' : '' ?>>
                        <div class="book-picker-toolbar">
                            <div class="search-wrap">
                                <span class="material-symbols-outlined input-icon" aria-hidden="true">search</span>
                                <input class="input" type="search" placeholder="Rechercher un titre, un auteur, un ISBN" data-book-search aria-label="Rechercher un livre">
                            </div>
                            <span class="picker-count" data-picker-count></span>
                        </div>

                        <?php if (!empty($erreurs['livres'])): ?>
                            <small class="field-error" id="erreur-livres" role="alert">
                                <span class="material-symbols-outlined" aria-hidden="true">error</span>
                                <?= htmlspecialchars($erreurs['livres'], ENT_QUOTES, 'UTF-8') ?>
                            </small>
                        <?php endif; ?>

                        <div class="book-picker">
                            <?php foreach ($livres as $livre): ?>
                                <?php
                                $rechercheLivre = strtolower(trim($livre['titre'] . ' ' . $livre['auteur'] . ' ' . ($livre['isbn'] ?? '')));
                                ?>
                                <label class="book-option" data-book-option data-search="<?= htmlspecialchars($rechercheLivre, ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="checkbox" name="livres[]" value="<?= (int) $livre['id'] ?>" <?= in_array((string) $livre['id'], $idsLivresSelectionnes, true) ? 'checked' : '' ?>>
                                    <span class="check" aria-hidden="true"><span class="material-symbols-outlined">check</span></span>
                                    <span class="book-option-body">
                                        <span class="book-option-title"><?= htmlspecialchars($livre['titre'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <span class="book-option-author"><?= htmlspecialchars($livre['auteur'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php if ($livre['isbn']): ?>
                                            <span class="book-option-isbn">ISBN <?= htmlspecialchars($livre['isbn'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php endif; ?>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
                <?php if (!$livres && !empty($erreurs['livres'])): ?>
                    <div class="card-body">
                        <small class="field-error" id="erreur-livres" role="alert">
                            <span class="material-symbols-outlined" aria-hidden="true">error</span>
                            <?= htmlspecialchars($erreurs['livres'], ENT_QUOTES, 'UTF-8') ?>
                        </small>
                    </div>
                <?php endif; ?>
            </article>
        </div>

        <aside class="loan-summary card">
            <header class="card-header">
                <div>
                    <h2 class="card-title">Résumé de l’emprunt</h2>
                    <p class="card-subtitle">Vérifiez avant validation.</p>
                </div>
                <span class="material-symbols-outlined muted" aria-hidden="true">receipt_long</span>
            </header>
            <div class="card-body">
                <dl class="summary-list">
                    <div class="summary-row">
                        <dt>Ouvrages sélectionnés</dt>
                        <dd><span data-selected-count>0</span> / <?= $maxLivres ?></dd>
                    </div>
                    <div class="summary-row">
                        <dt>Durée du prêt</dt>
                        <dd><?= $dureePret ?> jours</dd>
                    </div>
                    <div class="summary-row">
                        <dt>Retour prévu</dt>
                        <dd><?= htmlspecialchars($retourPrevu, ENT_QUOTES, 'UTF-8') ?></dd>
                    </div>
                </dl>

                <div class="quota-bar" aria-hidden="true"><span data-quota-bar style="width: 0%;"></span></div>
                <p class="picker-count" data-quota-text style="margin: 8px 0 0;">0 / <?= $maxLivres ?> ouvrage<?= $maxLivres > 1 ? 's' : '' ?></p>

                <div class="status-note" style="margin-top: 16px;">
                    <span class="material-symbols-outlined" aria-hidden="true">schedule</span>
                    <span>Le retour est attendu le <?= htmlspecialchars($retourPrevu, ENT_QUOTES, 'UTF-8') ?>. Au-delà, le prêt apparaîtra en retard.</span>
                </div>

                <div class="form-actions" style="flex-direction: column; align-items: stretch;">
                    <button class="btn btn--primary btn--block" type="submit" <?= !$livres ? 'disabled' : '' ?>>
                        <span class="material-symbols-outlined" aria-hidden="true">check</span>
                        <span data-submit-text>Créer l’emprunt</span>
                    </button>
                    <a class="btn btn--secondary btn--block" href="/emprunts">Annuler</a>
                </div>
            </div>
        </aside>
    </div>
</form>
