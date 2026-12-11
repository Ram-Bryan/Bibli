<?php
$dateFr = function ($valeur) {
    return $valeur ? date('d/m/Y', strtotime($valeur)) : '—';
};
$reference = function ($id, $date) {
    $annee = $date ? date('Y', strtotime($date)) : date('Y');
    return 'EMP-' . $annee . '-' . str_pad((string) $id, 3, '0', STR_PAD_LEFT);
};
$initiales = function ($prenom, $nom) {
    return strtoupper(substr((string) $prenom, 0, 1) . substr((string) $nom, 0, 1));
};
?>

<?php if (!$complet): ?>
    <header class="page-header">
        <div class="page-header__main">
            <p class="page-eyebrow"><?= htmlspecialchars(Traduction::texte('general_view'), ENT_QUOTES, 'UTF-8') ?></p>
            <h1 class="page-title"><?= htmlspecialchars(Traduction::texte('dashboard'), ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="page-subtitle"><?= htmlspecialchars(Traduction::texte('dashboard_subtitle_user'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <div class="page-actions">
            <a class="btn btn--primary" href="/emprunts/nouveau">
                <span class="material-symbols-outlined" aria-hidden="true">add</span>
                <?= htmlspecialchars(Traduction::texte('new_loan'), ENT_QUOTES, 'UTF-8') ?>
            </a>
        </div>
    </header>

    <section class="kpi-grid">
        <article class="card kpi-card">
            <div class="kpi-head">
                <p class="kpi-label"><?= htmlspecialchars(Traduction::texte('late_to_follow_up'), ENT_QUOTES, 'UTF-8') ?></p>
                <span class="kpi-icon kpi-icon--danger" aria-hidden="true">
                    <span class="material-symbols-outlined">schedule</span>
                </span>
            </div>
            <div class="kpi-body">
                <p class="kpi-value kpi-value--danger"><?= (int) $donnees['retards'] ?></p>
                <p class="kpi-meta"><?= htmlspecialchars(Traduction::texte('due_passed_today'), ENT_QUOTES, 'UTF-8') ?></p>
                <p class="kpi-calculation">Calculé le <?= htmlspecialchars($donnees['dateCalcul'], ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        </article>

        <article class="card kpi-card">
            <div class="kpi-head">
                <p class="kpi-label"><?= htmlspecialchars(Traduction::texte('reader_quota'), ENT_QUOTES, 'UTF-8') ?></p>
                <span class="kpi-icon" aria-hidden="true">
                    <span class="material-symbols-outlined">library_books</span>
                </span>
            </div>
            <div class="kpi-body">
                <p class="kpi-value"><?= (int) $donnees['maxLivres'] ?></p>
                <p class="kpi-meta"><?= htmlspecialchars(Traduction::texte('max_simultaneous_books'), ENT_QUOTES, 'UTF-8') ?></p>
                <p class="kpi-calculation">Calculé le <?= htmlspecialchars($donnees['dateCalcul'], ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        </article>
    </section>

    <div class="dashboard-grid">
        <article class="card">
            <header class="card-header">
                <div>
                    <h2 class="card-title"><?= htmlspecialchars(Traduction::texte('latest_loans'), ENT_QUOTES, 'UTF-8') ?></h2>
                    <p class="card-subtitle"><?= htmlspecialchars(Traduction::texte('latest_catalog_moves'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <a class="card-link" href="/emprunts"><?= htmlspecialchars(Traduction::texte('view_all'), ENT_QUOTES, 'UTF-8') ?> <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span></a>
            </header>
            <?php if (!$donnees['derniers']): ?>
                <div class="empty-state">
                    <span class="empty-icon" aria-hidden="true"><span class="material-symbols-outlined">swap_horiz</span></span>
                    <h3 class="empty-title">Aucun emprunt enregistré</h3>
                    <p class="empty-text">Créez un premier emprunt pour voir l’activité apparaître ici.</p>
                    <a class="btn btn--primary" href="/emprunts/nouveau"><span class="material-symbols-outlined" aria-hidden="true">add</span>Nouvel emprunt</a>
                </div>
            <?php else: ?>
                <div class="table-scroll">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th scope="col">Référence</th>
                                <th scope="col">Client</th>
                                <th scope="col">Date</th>
                                <th scope="col" class="cell-actions">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($donnees['derniers'] as $emprunt): ?>
                                <tr>
                                    <td><span class="cell-mono"><?= htmlspecialchars($reference($emprunt['id'], $emprunt['emprunte_le']), ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td>
                                        <div class="person-cell">
                                            <span class="avatar" aria-hidden="true"><?= htmlspecialchars($initiales($emprunt['client_prenom'], $emprunt['client_nom']), ENT_QUOTES, 'UTF-8') ?></span>
                                            <span class="cell-title"><?= htmlspecialchars($emprunt['client_prenom'] . ' ' . $emprunt['client_nom'], ENT_QUOTES, 'UTF-8') ?></span>
                                        </div>
                                    </td>
                                    <td class="cell-nowrap"><?= htmlspecialchars($dateFr($emprunt['emprunte_le']), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="cell-actions">
                                        <a class="icon-btn" href="/emprunts/<?= (int) $emprunt['id'] ?>" aria-label="Voir l’emprunt <?= htmlspecialchars($reference($emprunt['id'], $emprunt['emprunte_le']), ENT_QUOTES, 'UTF-8') ?>">
                                            <span class="material-symbols-outlined" aria-hidden="true">visibility</span>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </article>

        <article class="card">
            <header class="card-header">
                <div>
                    <h2 class="card-title"><?= htmlspecialchars(Traduction::texte('late_books'), ENT_QUOTES, 'UTF-8') ?></h2>
                    <p class="card-subtitle"><?= htmlspecialchars(Traduction::texte('follow_up_priority'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <a class="card-link" href="/emprunts?filtre=retard">Voir les emprunts en retard <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span></a>
            </header>
            <div class="card-body">
                <?php if (!$donnees['listeRetards']): ?>
                    <div class="status-note status-note--success">
                        <span class="material-symbols-outlined" aria-hidden="true">check_circle</span>
                        <span><?= htmlspecialchars(Traduction::texte('no_late_loans'), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                <?php else: ?>
                    <div class="activity-list">
                        <?php foreach ($donnees['listeRetards'] as $retard): ?>
                            <div class="activity-item">
                                <span class="activity-icon activity-icon--danger" aria-hidden="true"><span class="material-symbols-outlined">schedule</span></span>
                                <div class="activity-body">
                                    <p class="activity-title"><?= htmlspecialchars($retard['titre'], ENT_QUOTES, 'UTF-8') ?></p>
                                    <p class="activity-meta">
                                        <span><?= htmlspecialchars($retard['client_prenom'] . ' ' . $retard['client_nom'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <span class="late">Échéance <?= htmlspecialchars($dateFr($retard['retour_prevu_le']), ENT_QUOTES, 'UTF-8') ?></span>
                                    </p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </article>
    </div>

<?php else: ?>
    <header class="page-header">
        <div class="page-header__main">
            <p class="page-eyebrow"><?= htmlspecialchars(Traduction::texte('general_view'), ENT_QUOTES, 'UTF-8') ?></p>
            <h1 class="page-title"><?= htmlspecialchars(Traduction::texte('dashboard'), ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="page-subtitle"><?= htmlspecialchars(Traduction::texte('dashboard_subtitle_manager'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <div class="page-actions">
            <a class="btn btn--secondary" href="/livres">
                <span class="material-symbols-outlined" aria-hidden="true">menu_book</span>
                Catalogue
            </a>
            <a class="btn btn--primary" href="/emprunts/nouveau">
                <span class="material-symbols-outlined" aria-hidden="true">add</span>
                <?= htmlspecialchars(Traduction::texte('new_loan'), ENT_QUOTES, 'UTF-8') ?>
            </a>
        </div>
    </header>

    <section class="kpi-grid">
        <article class="card kpi-card">
            <div class="kpi-head">
                <p class="kpi-label"><?= htmlspecialchars(Traduction::texte('catalog_books'), ENT_QUOTES, 'UTF-8') ?></p>
                <span class="kpi-icon" aria-hidden="true"><span class="material-symbols-outlined">menu_book</span></span>
            </div>
            <div class="kpi-body">
                <p class="kpi-value"><?= number_format((int) $donnees['livres'], 0, ',', ' ') ?></p>
                <p class="kpi-meta"><?= number_format((int) $donnees['disponibles'], 0, ',', ' ') ?> <?= htmlspecialchars(Traduction::texte('available_to_loan'), ENT_QUOTES, 'UTF-8') ?></p>
                <p class="kpi-calculation">Calculé le <?= htmlspecialchars($donnees['dateCalcul'], ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        </article>

        <article class="card kpi-card">
            <div class="kpi-head">
                <p class="kpi-label"><?= htmlspecialchars(Traduction::texte('active_clients'), ENT_QUOTES, 'UTF-8') ?></p>
                <span class="kpi-icon kpi-icon--info" aria-hidden="true"><span class="material-symbols-outlined">group</span></span>
            </div>
            <div class="kpi-body">
                <p class="kpi-value"><?= number_format((int) $donnees['clients'], 0, ',', ' ') ?></p>
                <p class="kpi-meta"><?= htmlspecialchars(Traduction::texte('registered_readers'), ENT_QUOTES, 'UTF-8') ?></p>
                <p class="kpi-calculation">Calculé le <?= htmlspecialchars($donnees['dateCalcul'], ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        </article>

        <article class="card kpi-card">
            <div class="kpi-head">
                <p class="kpi-label"><?= htmlspecialchars(Traduction::texte('loans_in_progress'), ENT_QUOTES, 'UTF-8') ?></p>
                <span class="kpi-icon kpi-icon--success" aria-hidden="true"><span class="material-symbols-outlined">swap_horiz</span></span>
            </div>
            <div class="kpi-body">
                <p class="kpi-value"><?= number_format((int) $donnees['empruntes'], 0, ',', ' ') ?></p>
                <p class="kpi-meta">Max. <?= (int) $donnees['maxLivres'] ?> livres par lecteur</p>
                <p class="kpi-calculation">Calculé le <?= htmlspecialchars($donnees['dateCalcul'], ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        </article>

        <article class="card kpi-card">
            <div class="kpi-head">
                <p class="kpi-label"><?= htmlspecialchars(Traduction::texte('late_to_follow_up'), ENT_QUOTES, 'UTF-8') ?></p>
                <span class="kpi-icon kpi-icon--danger" aria-hidden="true"><span class="material-symbols-outlined">schedule</span></span>
            </div>
            <div class="kpi-body">
                <p class="kpi-value kpi-value--danger"><?= number_format((int) $donnees['retards'], 0, ',', ' ') ?></p>
                <p class="kpi-meta">Échéance dépassée (&gt; <?= (int) $donnees['dureePret'] ?> j)</p>
                <p class="kpi-calculation">Calculé le <?= htmlspecialchars($donnees['dateCalcul'], ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        </article>
    </section>

    <div class="dashboard-grid">
        <article class="card chart-card">
            <header class="card-header">
                <div>
                    <h2 class="card-title"><?= htmlspecialchars(Traduction::texte('activity'), ENT_QUOTES, 'UTF-8') ?></h2>
                    <p class="card-subtitle"><?= number_format((int) $donnees['empruntsPeriode'], 0, ',', ' ') ?> emprunt<?= $donnees['empruntsPeriode'] > 1 ? 's' : '' ?> sur les <?= (int) $donnees['jours'] ?> derniers jours. Calculé le <?= htmlspecialchars($donnees['dateCalcul'], ENT_QUOTES, 'UTF-8') ?>.</p>
                </div>
                <div class="segmented" role="group" aria-label="Période du graphique">
                    <a href="/?jours=7" class="<?= (int) $donnees['jours'] === 7 ? 'active' : '' ?>"<?= (int) $donnees['jours'] === 7 ? ' aria-current="true"' : '' ?>>7 jours</a>
                    <a href="/?jours=30" class="<?= (int) $donnees['jours'] === 30 ? 'active' : '' ?>"<?= (int) $donnees['jours'] === 30 ? ' aria-current="true"' : '' ?>>30 jours</a>
                </div>
            </header>
            <div class="card-body">
                <?php if (!$donnees['parJour']): ?>
                    <div class="empty-state" style="padding: 42px 16px;">
                        <span class="empty-icon" aria-hidden="true"><span class="material-symbols-outlined">bar_chart</span></span>
                        <h3 class="empty-title">Aucune activité sur la période</h3>
                        <p class="empty-text">Les emprunts enregistrés apparaîtront ici jour après jour.</p>
                    </div>
                <?php else: ?>
                    <div class="chart-wrap">
                        <canvas id="emprunts-par-jour" role="img" aria-label="Graphique du nombre d’emprunts par jour"></canvas>
                    </div>
                    <script src="/js/chart.umd.min.js"></script>
                    <script>
                        (function () {
                            var jours = <?= json_encode(array_column($donnees['parJour'], 'jour'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
                            var totaux = <?= json_encode(array_map('intval', array_column($donnees['parJour'], 'total'))) ?>;
                            var canvas = document.getElementById('emprunts-par-jour');
                            if (!canvas || typeof Chart === 'undefined') return;

                            new Chart(canvas, {
                                type: 'bar',
                                data: {
                                    labels: jours.map(function (jour) {
                                        return new Date(jour + 'T00:00:00').toLocaleDateString('fr-FR', { day: '2-digit', month: '2-digit' });
                                    }),
                                    datasets: [{
                                        label: 'Emprunts',
                                        data: totaux,
                                        backgroundColor: '#600125',
                                        hoverBackgroundColor: '#7f1d3a',
                                        borderRadius: 5,
                                        maxBarThickness: 26
                                    }]
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    plugins: {
                                        legend: { display: false },
                                        tooltip: {
                                            displayColors: false,
                                            backgroundColor: '#23191a',
                                            padding: 10,
                                            titleFont: { family: 'Outfit', size: 12 },
                                            bodyFont: { family: 'Outfit', size: 12 },
                                            callbacks: {
                                                label: function (context) {
                                                    return context.parsed.y + ' emprunt' + (context.parsed.y > 1 ? 's' : '');
                                                }
                                            }
                                        }
                                    },
                                    scales: {
                                        x: {
                                            grid: { display: false },
                                            ticks: { color: '#564245', maxRotation: 0, autoSkip: true, maxTicksLimit: 10, font: { family: 'Outfit', size: 11 } },
                                            border: { display: false }
                                        },
                                        y: {
                                            beginAtZero: true,
                                            ticks: { precision: 0, color: '#897174', font: { family: 'Outfit', size: 11 } },
                                            grid: { color: '#f1dee0' },
                                            border: { display: false }
                                        }
                                    }
                                }
                            });
                        })();
                    </script>
                <?php endif; ?>
            </div>
        </article>

        <article class="card">
            <header class="card-header">
                <div>
                    <h2 class="card-title"><?= htmlspecialchars(Traduction::texte('late_books'), ENT_QUOTES, 'UTF-8') ?></h2>
                    <p class="card-subtitle"><?= htmlspecialchars(Traduction::texte('follow_up'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <span class="badge badge--danger badge--plain"><?= (int) $donnees['retards'] ?></span>
                <a class="card-link" href="/emprunts?filtre=retard"><?= htmlspecialchars(Traduction::texte('view_late_loans'), ENT_QUOTES, 'UTF-8') ?> <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span></a>
            </header>
            <div class="card-body">
                <?php if (!$donnees['listeRetards']): ?>
                    <div class="status-note status-note--success">
                        <span class="material-symbols-outlined" aria-hidden="true">check_circle</span>
                        <span><?= htmlspecialchars(Traduction::texte('no_late_loans'), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                <?php else: ?>
                    <div class="activity-list">
                        <?php foreach (array_slice($donnees['listeRetards'], 0, 5) as $retard): ?>
                            <div class="activity-item">
                                <span class="activity-icon activity-icon--danger" aria-hidden="true"><span class="material-symbols-outlined">schedule</span></span>
                                <div class="activity-body">
                                    <p class="activity-title"><?= htmlspecialchars($retard['titre'], ENT_QUOTES, 'UTF-8') ?></p>
                                    <p class="activity-meta">
                                        <span><?= htmlspecialchars($retard['client_prenom'] . ' ' . $retard['client_nom'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <span class="late"><?= htmlspecialchars($dateFr($retard['retour_prevu_le']), ENT_QUOTES, 'UTF-8') ?></span>
                                    </p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </article>
    </div>

    <article class="card dashboard-table-card">
        <header class="card-header">
            <div>
                <h2 class="card-title">Derniers emprunts</h2>
                <p class="card-subtitle">Suivi rapide des mouvements récents.</p>
            </div>
            <a class="card-link" href="/emprunts">Voir tout <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span></a>
        </header>
        <?php if (!$donnees['derniers']): ?>
            <div class="empty-state">
                <span class="empty-icon" aria-hidden="true"><span class="material-symbols-outlined">swap_horiz</span></span>
                <h3 class="empty-title">Aucun emprunt enregistré</h3>
                <p class="empty-text">Créez un premier emprunt pour animer le tableau de bord.</p>
                <a class="btn btn--primary" href="/emprunts/nouveau"><span class="material-symbols-outlined" aria-hidden="true">add</span>Nouvel emprunt</a>
            </div>
        <?php else: ?>
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Référence</th>
                            <th scope="col">Client</th>
                            <th scope="col">Date d’emprunt</th>
                            <th scope="col">Statut</th>
                            <th scope="col" class="cell-actions">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($donnees['derniers'] as $emprunt): ?>
                            <tr>
                                <td><span class="cell-mono"><?= htmlspecialchars($reference($emprunt['id'], $emprunt['emprunte_le']), ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td>
                                    <div class="person-cell">
                                        <span class="avatar" aria-hidden="true"><?= htmlspecialchars($initiales($emprunt['client_prenom'], $emprunt['client_nom']), ENT_QUOTES, 'UTF-8') ?></span>
                                        <span class="cell-title"><?= htmlspecialchars($emprunt['client_prenom'] . ' ' . $emprunt['client_nom'], ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                </td>
                                <td class="cell-nowrap"><?= htmlspecialchars($dateFr($emprunt['emprunte_le']), ENT_QUOTES, 'UTF-8') ?></td>
                                <td><span class="badge badge--info">Enregistré</span></td>
                                <td class="cell-actions">
                                    <a class="icon-btn" href="/emprunts/<?= (int) $emprunt['id'] ?>" aria-label="Voir l’emprunt <?= htmlspecialchars($reference($emprunt['id'], $emprunt['emprunte_le']), ENT_QUOTES, 'UTF-8') ?>">
                                        <span class="material-symbols-outlined" aria-hidden="true">visibility</span>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </article>
<?php endif; ?>
