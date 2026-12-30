<?php
// ============================================================
// Accueil : liste des excursions à venir, avec des filtres.
// ============================================================

// 1. Charger les outils
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../database/queries.php';

// 2. Lire les filtres dans l'URL (exemple : index.php?q=atlas)
$difficulties = ['facile', 'intermediaire', 'difficile'];
$search = trim($_GET['q'] ?? '');
$difficulty = $_GET['difficulty'] ?? '';
$destinationId = $_GET['destination_id'] ?? '';

// On ignore les filtres invalides.
if (!in_array($difficulty, $difficulties)) {
    $difficulty = '';
}
if (!isValidId($destinationId)) {
    $destinationId = '';
}

// 3. Charger les données
$excursions = getPublicExcursions($search, $difficulty, $destinationId);
$destinations = getDestinations();

// 4. Afficher la page
$pageTitle = 'Excursions';
require __DIR__ . '/../includes/header.php';
?>
<section class="hero">
    <h1>Excursions disponibles</h1>
    <p>Parcourez les sorties, filtrez par destination ou difficulté, puis ouvrez le détail pour réserver.</p>
</section>

<!-- En GET, les filtres apparaissent dans l'URL -->
<form class="filters-bar" method="GET" action="index.php">
    <input type="search" name="q" placeholder="Rechercher par titre" value="<?= escapeHtml($search) ?>">
    <select name="destination_id">
        <option value="">Toutes les destinations</option>
        <?php foreach ($destinations as $destination): ?>
            <option value="<?= escapeHtml($destination['id']) ?>" <?php if ($destinationId == $destination['id']): ?>selected<?php endif; ?>>
                <?= escapeHtml($destination['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <select name="difficulty">
        <option value="">Toutes les difficultés</option>
        <?php foreach ($difficulties as $option): ?>
            <option value="<?= $option ?>" <?php if ($difficulty === $option): ?>selected<?php endif; ?>>
                <?= difficultyLabel($option) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <button class="btn" type="submit">Filtrer</button>
</form>

<?php if (empty($excursions)): ?>
    <p class="empty">Aucune excursion ne correspond à votre recherche.</p>
<?php else: ?>
    <div class="card-grid">
        <?php foreach ($excursions as $excursion): ?>
            <article class="card">
                <img class="card-image" src="<?= escapeHtml($excursion['image_path']) ?>" alt="<?= escapeHtml($excursion['title']) ?>">
                <div class="card-body">
                    <p class="badge"><?= escapeHtml(difficultyLabel($excursion['difficulty'])) ?></p>
                    <h2><a href="excursion.php?id=<?= escapeHtml($excursion['id']) ?>"><?= escapeHtml($excursion['title']) ?></a></h2>
                    <p><?= escapeHtml($excursion['destinations']) ?></p>
                    <ul class="meta">
                        <li>Organisateur : <?= escapeHtml($excursion['organizer_name']) ?></li>
                        <li>Départ : <?= escapeHtml(formatDateTime($excursion['starts_at'])) ?></li>
                        <li>Prix : <?= escapeHtml(formatPrice($excursion['price'])) ?></li>
                        <li>Inscrits : <?= escapeHtml($excursion['registered']) ?> / <?= escapeHtml($excursion['capacity']) ?></li>
                    </ul>
                    <a class="btn btn-small" href="excursion.php?id=<?= escapeHtml($excursion['id']) ?>">Voir le détail</a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
