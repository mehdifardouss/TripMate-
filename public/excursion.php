<?php
// ============================================================
// Détail d'une excursion et formulaire de réservation.
// ============================================================

// 1. Charger les outils
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../database/queries.php';

// 2. Charger l'excursion demandée dans l'URL
$id = $_GET['id'] ?? '';
if (!isValidId($id)) {
    setFlash('error', 'Excursion introuvable.');
    redirect('index.php');
}

$excursion = getExcursionDetails((int) $id);
if (!$excursion) {
    setFlash('error', 'Excursion introuvable.');
    redirect('index.php');
}

// 3. Préparer les informations à afficher
$seatsLeft = $excursion['capacity'] - $excursion['registered'];
$hasStarted = strtotime($excursion['starts_at']) <= time();
$errors = getFormErrors();

$user = currentUser();
$alreadyBooked = null;
$isOrganizer = false;

if ($user) {
    $alreadyBooked = getActiveReservation($user['id'], $excursion['id']);
    $isOrganizer = $user['id'] == $excursion['organizer_id'];
}

// 4. Afficher la page
$pageTitle = $excursion['title'];
require __DIR__ . '/../includes/header.php';
?>
<article class="detail">
    <img class="detail-image" src="<?= escapeHtml($excursion['image_path']) ?>" alt="<?= escapeHtml($excursion['title']) ?>">
    <p class="badge"><?= escapeHtml(difficultyLabel($excursion['difficulty'])) ?></p>
    <h1><?= escapeHtml($excursion['title']) ?></h1>
    <p><?= escapeHtml($excursion['description']) ?></p>
    <ul class="meta">
        <li>Organisateur : <?= escapeHtml($excursion['organizer_name']) ?></li>
        <li>Destinations : <?= escapeHtml($excursion['destinations']) ?></li>
        <li>Départ : <?= escapeHtml(formatDateTime($excursion['starts_at'])) ?></li>
        <li>Rendez-vous : <?= escapeHtml($excursion['meeting_point']) ?></li>
        <li>Prix : <?= escapeHtml(formatPrice($excursion['price'])) ?></li>
        <li>Participants inscrits : <?= escapeHtml($excursion['registered']) ?></li>
        <li>Places restantes : <?= escapeHtml($seatsLeft) ?> / <?= escapeHtml($excursion['capacity']) ?></li>
    </ul>

    <!-- Un seul de ces blocs s'affiche, selon la situation du visiteur -->
    <?php if (!$user): ?>
        <p><a class="btn" href="../auth/login.php">Connectez-vous pour réserver</a></p>
    <?php elseif ($isOrganizer): ?>
        <p class="alert">Vous organisez cette excursion, vous ne pouvez pas la réserver.</p>
        <a class="btn" href="../pages/member/excursion-form.php?id=<?= escapeHtml($excursion['id']) ?>">Modifier mon excursion</a>
    <?php elseif ($alreadyBooked): ?>
        <p class="alert alert-success">Vous avez déjà une réservation active (<?= escapeHtml(statusLabel($alreadyBooked['status'])) ?>).</p>
        <a class="btn" href="../pages/member/reservations.php">Voir mes réservations</a>
    <?php elseif ($seatsLeft <= 0): ?>
        <p class="alert alert-error">Cette excursion est complète.</p>
    <?php elseif ($hasStarted): ?>
        <p class="alert">Cette excursion a déjà commencé.</p>
    <?php else: ?>
        <form class="stack-form" method="POST" action="../pages/member/reserve.php">
            <input type="hidden" name="excursion_id" value="<?= escapeHtml($excursion['id']) ?>">
            <label for="participants">Nombre de participants</label>
            <input type="number" id="participants" name="participants" min="1" max="<?= escapeHtml($seatsLeft) ?>" value="<?= escapeHtml(formValue('participants', '1')) ?>">
            <?php if (!empty($errors['participants'])): ?>
                <span class="field-error"><?= escapeHtml($errors['participants']) ?></span>
            <?php endif; ?>
            <button class="btn" type="submit">Réserver</button>
        </form>
    <?php endif; ?>
</article>
<?php require __DIR__ . '/../includes/footer.php'; ?>
