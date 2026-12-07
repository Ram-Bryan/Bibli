<div class="mb-4">
    <a class="text-decoration-none" href="/emprunts">← Retour aux emprunts</a>
    <h1 class="mt-2 mb-0">Nouvel emprunt</h1>
</div>

<div class="row justify-content-center">
    <div class="col-xl-9">
        <div class="card">
            <div class="card-header py-3">
                <h2 class="h5 mb-0">Informations de l’emprunt</h2>
            </div>
            <div class="card-body p-4">
                <form method="post" action="/emprunts/nouveau">
                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::jeton()) ?>">

                    <div class="mb-4">
                        <label class="form-label" for="id-client">Client</label>
                        <select id="id-client" class="form-select" name="id_client" required>
                            <option value="">Choisir un client</option>
                            <?php foreach ($clients as $client): ?>
                                <option value="<?= (int) $client['id'] ?>">
                                    <?= htmlspecialchars($client['prenom'] . ' ' . $client['nom']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <fieldset>
                        <legend class="form-label">Livres disponibles</legend>

                        <?php if (!$livres): ?>
                            <div class="alert alert-warning" role="status">
                                Aucun livre disponible pour le moment.
                            </div>
                        <?php else: ?>
                            <div class="row g-3">
                                <?php foreach ($livres as $livre): ?>
                                    <div class="col-md-6">
                                        <label class="card h-100 p-3 d-flex flex-row gap-3 align-items-start">
                                            <input class="form-check-input mt-1" type="checkbox" name="livres[]" value="<?= (int) $livre['id'] ?>">
                                            <span>
                                                <strong class="d-block"><?= htmlspecialchars($livre['titre']) ?></strong>
                                                <span class="text-muted d-block"><?= htmlspecialchars($livre['auteur']) ?></span>
                                                <?php if ($livre['isbn']): ?>
                                                    <span class="reference text-muted small">ISBN <?= htmlspecialchars($livre['isbn']) ?></span>
                                                <?php endif; ?>
                                            </span>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </fieldset>

                    <div class="d-flex justify-content-end gap-2 mt-4">
                        <a class="btn btn-secondary" href="/emprunts">Annuler</a>
                        <button class="btn btn-primary" type="submit" <?= !$livres ? 'disabled' : '' ?>>Créer l’emprunt</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
