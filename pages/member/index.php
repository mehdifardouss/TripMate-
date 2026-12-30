<?php
// ============================================================
// Liste des excursions organisées par le membre connecté.
// ============================================================

// 1. Charger les outils et vérifier l'accès
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../database/queries.php';

requireLogin();
$user = currentUser();

// 2. Charger les données
$excursions = getMemberExcursions($user['id']);

// 3. Afficher la page
$pageTitle = 'Mes excursions';
require __DIR__ . '/../../includes/header.php';
?>
<section class="hero heading-row">
    <div>
        <h1>Mes excursions</h1>
        <p>Créez, modifiez ou supprimez uniquement les sorties que vous organisez.</p>
    </div>
    <a class="btn" href="excursion-form.php">Créer une excursion</a>
</section>

<?php if (empty($excursions)): ?>
    <p class="empty">Vous n'organisez encore aucune excursion.</p>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Image</th>
                    <th>Titre</th>
                    <th>Départ</th>
                    <th>Destinations</th>
                    <th>Inscrits</th>
                    <th>Places</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($excursions as $excursion): ?>
                    <tr>
                        <td>
                            <img class="table-image" src="<?= escapeHtml($excursion['image_path']) ?>" alt="<?= escapeHtml($excursion['title']) ?>">
                        </td>
                        <td>
                            <a href="../../public/excursion.php?id=<?= escapeHtml($excursion['id']) ?>">
                                <?= escapeHtml($excursion['title']) ?>
                            </a>
                        </td>
                        <td><?= escapeHtml(formatDateTime($excursion['starts_at'])) ?></td>
                        <td><?= escapeHtml($excursion['destinations']) ?></td>
                        <td><?= escapeHtml($excursion['registered']) ?></td>
                        <td><?= escapeHtml($excursion['capacity']) ?></td>
                        <td class="actions">
                            <a class="btn btn-small" href="excursion-form.php?id=<?= escapeHtml($excursion['id']) ?>">Modifier</a>
                            <form method="POST" action="excursion-delete.php" onsubmit="return confirm('Supprimer cette excursion ?');">
                                <input type="hidden" name="id" value="<?= escapeHtml($excursion['id']) ?>">
                                <button class="btn btn-small btn-danger" type="submit">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
