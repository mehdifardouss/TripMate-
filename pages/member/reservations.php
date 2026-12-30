<?php
// ============================================================
// Liste des réservations du membre, avec un bouton pour annuler.
// ============================================================

// 1. Charger les outils et vérifier l'accès
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../database/queries.php';

requireLogin();
$user = currentUser();

// 2. Annuler une réservation si le formulaire est envoyé
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reservationId = $_POST['reservation_id'] ?? '';

    if (!isValidId($reservationId)) {
        setFlash('error', 'Réservation introuvable.');
        redirect('reservations.php');
    }

    $reservation = findById('reservations', (int) $reservationId);
    if (!$reservation || $reservation['user_id'] != $user['id']) {
        setFlash('error', 'Vous ne pouvez annuler que vos propres réservations.');
        redirect('reservations.php');
    }

    if ($reservation['status'] === 'annulee') {
        setFlash('error', 'Cette réservation est déjà annulée.');
        redirect('reservations.php');
    }

    // On garde la ligne et on change seulement son statut.
    update('reservations', ['status' => 'annulee'], [
        'id' => (int) $reservationId,
        'user_id' => $user['id'],
    ]);

    setFlash('success', 'Réservation annulée.');
    redirect('reservations.php');
}

// 3. Charger les données et afficher la page
$reservations = getMemberReservations($user['id']);
$pageTitle = 'Mes réservations';
require __DIR__ . '/../../includes/header.php';
?>
<section class="hero">
    <h1>Mes réservations</h1>
    <p>Consultez le statut de chaque réservation et annulez celles qui sont encore actives.</p>
</section>

<?php if (empty($reservations)): ?>
    <p class="empty">Vous n'avez encore aucune réservation.</p>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Excursion</th>
                    <th>Départ</th>
                    <th>Participants</th>
                    <th>Statut</th>
                    <th>Réservée le</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reservations as $reservation): ?>
                    <tr>
                        <td>
                            <a href="../../public/excursion.php?id=<?= escapeHtml($reservation['excursion_id']) ?>">
                                <?= escapeHtml($reservation['title']) ?>
                            </a>
                        </td>
                        <td><?= escapeHtml(formatDateTime($reservation['starts_at'])) ?></td>
                        <td><?= escapeHtml($reservation['participants']) ?></td>
                        <td><?= escapeHtml(statusLabel($reservation['status'])) ?></td>
                        <td><?= escapeHtml(formatDateTime($reservation['reserved_at'])) ?></td>
                        <td>
                            <?php if ($reservation['status'] !== 'annulee'): ?>
                                <form method="POST" onsubmit="return confirm('Annuler cette réservation ?');">
                                    <input type="hidden" name="reservation_id" value="<?= escapeHtml($reservation['id']) ?>">
                                    <button class="btn btn-small btn-danger" type="submit">Annuler</button>
                                </form>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
