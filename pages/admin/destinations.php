<?php
// ============================================================
// Liste des destinations (admin), avec suppression.
// ============================================================

// 1. Charger les outils et vérifier l'accès
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../database/queries.php';

requireAdmin();

// 2. Supprimer une destination si le formulaire est envoyé
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? '';

    if (!isValidId($id)) {
        setFlash('error', 'Destination introuvable.');
        redirect('destinations.php');
    }

    if (destinationIsLinked((int) $id)) {
        setFlash('error', 'Impossible de supprimer une destination encore associée à une excursion.');
        redirect('destinations.php');
    }

    $deleted = delete('destinations', ['id' => (int) $id]);
    if ($deleted) {
        setFlash('success', 'Destination supprimée.');
    } else {
        setFlash('error', 'Suppression impossible.');
    }
    redirect('destinations.php');
}

// 3. Charger les données et afficher la page
$destinations = getDestinations();
$pageTitle = 'Destinations';
require __DIR__ . '/../../includes/header.php';
?>
<section class="hero heading-row">
    <div>
        <h1>Gestion des destinations</h1>
        <p>Ajoutez, modifiez ou supprimez les destinations du catalogue.</p>
    </div>
    <a class="btn" href="destination-form.php">Ajouter une destination</a>
</section>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Identifiant</th>
                <th>Nom</th>
                <th>Pays</th>
                <th>Description</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($destinations as $destination): ?>
                <tr>
                    <td><?= escapeHtml($destination['id']) ?></td>
                    <td><?= escapeHtml($destination['name']) ?></td>
                    <td><?= escapeHtml($destination['country']) ?></td>
                    <td><?= escapeHtml($destination['description']) ?></td>
                    <td class="actions">
                        <a class="btn btn-small" href="destination-form.php?id=<?= escapeHtml($destination['id']) ?>">Modifier</a>
                        <form method="POST" onsubmit="return confirm('Supprimer cette destination ?');">
                            <input type="hidden" name="id" value="<?= escapeHtml($destination['id']) ?>">
                            <button class="btn btn-small btn-danger" type="submit">Supprimer</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
