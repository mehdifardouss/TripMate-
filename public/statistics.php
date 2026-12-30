<?php
// ============================================================
// Statistiques sur les destinations et les pays.
// ============================================================

// 1. Charger les outils
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../database/queries.php';

// 2. Charger les données
$byDestination = statsDestinationsCount();
$byCountry = statsByCountry();
$popular = statsPopularDestinations();

// 3. Afficher la page
$pageTitle = 'Statistiques';
require __DIR__ . '/../includes/header.php';
?>
<section class="hero">
    <h1>Statistiques</h1>
    <p>Popularité des destinations et prix moyens par pays.</p>
</section>

<section class="panel">
    <h2>Excursions par destination</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Destination</th><th>Pays</th><th>Excursions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($byDestination as $row): ?>
                    <tr>
                        <td><?= escapeHtml($row['name']) ?></td>
                        <td><?= escapeHtml($row['country']) ?></td>
                        <td><?= escapeHtml($row['nb_excursions']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="panel">
    <h2>Excursions et prix moyen par pays</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Pays</th><th>Excursions</th><th>Prix moyen</th></tr>
            </thead>
            <tbody>
                <?php foreach ($byCountry as $row): ?>
                    <tr>
                        <td><?= escapeHtml($row['country']) ?></td>
                        <td><?= escapeHtml($row['nb_excursions']) ?></td>
                        <td><?= escapeHtml(formatPrice($row['prix_moyen'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="panel">
    <h2>Destinations associées à au moins 3 excursions</h2>
    <?php if (empty($popular)): ?>
        <p class="empty">Aucune destination n'atteint encore ce seuil.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Destination</th><th>Pays</th><th>Excursions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($popular as $row): ?>
                        <tr>
                            <td><?= escapeHtml($row['name']) ?></td>
                            <td><?= escapeHtml($row['country']) ?></td>
                            <td><?= escapeHtml($row['nb_excursions']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
