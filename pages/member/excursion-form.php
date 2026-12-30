<?php
// ============================================================
// Formulaire d'excursion : création ET modification.
// excursion-form.php       => création
// excursion-form.php?id=3  => modification de l'excursion 3
// ============================================================

// 1. Charger les outils et vérifier l'accès
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../database/queries.php';
require_once __DIR__ . '/../../includes/validation.php';

requireLogin();
$user = currentUser();

// 2. Préparer les valeurs du formulaire (vides pour une création)
$destinations = getDestinations();
$errors = [];
$excursionId = 0;
$isEdit = false;
$originalDate = '';
$pageTitle = 'Créer une excursion';
$buttonLabel = 'Publier';

$form = [
    'image_path' => '',
    'title' => '',
    'description' => '',
    'starts_at' => '',
    'meeting_point' => '',
    'capacity' => '',
    'price' => '0',
    'difficulty' => '',
    'destination_ids' => [],
];

// 3. En modification, remplir le formulaire avec l'excursion existante
if (isset($_GET['id'])) {
    if (!isValidId($_GET['id'])) {
        setFlash('error', 'Excursion introuvable.');
        redirect('index.php');
    }

    $excursionId = (int) $_GET['id'];
    $excursion = findById('excursions', $excursionId);

    if (!$excursion || $excursion['organizer_id'] != $user['id']) {
        setFlash('error', 'Vous ne pouvez modifier que vos propres excursions.');
        redirect('index.php');
    }

    $isEdit = true;
    $pageTitle = 'Modifier une excursion';
    $buttonLabel = 'Enregistrer';

    // Le champ datetime-local attend le format 2027-01-02T07:30
    $originalDate = date('Y-m-d\TH:i', strtotime($excursion['starts_at']));

    $form = $excursion;
    $form['starts_at'] = $originalDate;
    $form['destination_ids'] = getExcursionDestinationIds($excursionId);
}

// 4. Traiter le formulaire quand il est envoyé
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 4a. Lire ce que l'utilisateur a saisi
    $form['title'] = trim($_POST['title'] ?? '');
    $form['description'] = trim($_POST['description'] ?? '');
    $form['starts_at'] = trim($_POST['starts_at'] ?? '');
    $form['meeting_point'] = trim($_POST['meeting_point'] ?? '');
    $form['capacity'] = trim($_POST['capacity'] ?? '');
    $form['price'] = trim($_POST['price'] ?? '');
    $form['difficulty'] = $_POST['difficulty'] ?? '';
    $form['destination_ids'] = [];

    // On ne garde que les destinations qui existent vraiment.
    $checkedIds = $_POST['destination_ids'] ?? [];
    if (is_array($checkedIds)) {
        foreach ($destinations as $destination) {
            if (in_array($destination['id'], $checkedIds)) {
                $form['destination_ids'][] = (int) $destination['id'];
            }
        }
    }

    // 4b. Vérifier les saisies
    $dateChanged = $form['starts_at'] !== $originalDate;
    $errors = validateExcursionData($form, $dateChanged);

    if ($isEdit && empty($errors['capacity'])) {
        $details = getExcursionDetails($excursionId);
        if ($form['capacity'] < $details['registered']) {
            $errors['capacity'] = 'Le nombre de places ne peut pas être inférieur aux participants déjà inscrits.';
        }
    }

    $image = $_FILES['image'] ?? [];
    $hasNewImage = hasUploadedFile($image);

    if ($hasNewImage) {
        $imageError = validateImage($image);
        if ($imageError !== '') {
            $errors['image'] = $imageError;
        }
    } elseif (!$isEdit) {
        $errors['image'] = 'Ajoutez une image pour cette excursion.';
    }

    // 4c. Enregistrer seulement s'il n'y a aucune erreur
    if (empty($errors)) {
        $imagePath = $form['image_path'];
        if ($hasNewImage) {
            $imagePath = saveExcursionImage($image);
        }

        if ($imagePath === '') {
            $errors['image'] = 'L\'image n\'a pas pu être enregistrée.';
        } else {
            // Uniquement les colonnes de la table excursions.
            $excursionData = [
                'title' => $form['title'],
                'description' => $form['description'],
                'starts_at' => date('Y-m-d H:i:s', strtotime($form['starts_at'])),
                'meeting_point' => $form['meeting_point'],
                'capacity' => (int) $form['capacity'],
                'price' => round($form['price'], 2),
                'difficulty' => $form['difficulty'],
                'image_path' => $imagePath,
            ];

            if (saveExcursion($excursionId, $user['id'], $excursionData, $form['destination_ids'])) {
                if ($isEdit) {
                    setFlash('success', 'Excursion mise à jour.');
                } else {
                    setFlash('success', 'Excursion créée.');
                }
                redirect('index.php');
            }

            setFlash('error', 'Impossible d\'enregistrer l\'excursion. Vérifiez la date et les destinations.');
        }
    }
    // S'il y a des erreurs, la suite de la page réaffiche le formulaire avec $form.
}

// 5. Afficher la page
$difficulties = ['facile', 'intermediaire', 'difficile'];
require __DIR__ . '/../../includes/header.php';
?>
<section class="hero">
    <h1><?= escapeHtml($pageTitle) ?></h1>
</section>

<!-- enctype="multipart/form-data" est obligatoire pour envoyer un fichier -->
<form class="stack-form panel" method="POST" enctype="multipart/form-data">
    <label for="image">Image de l'excursion</label>
    <?php if ($isEdit): ?>
        <img class="form-preview" src="<?= escapeHtml($form['image_path']) ?>" alt="Image actuelle de l'excursion">
    <?php endif; ?>
    <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp">
    <?php if (!empty($errors['image'])): ?>
        <span class="field-error"><?= escapeHtml($errors['image']) ?></span>
    <?php endif; ?>

    <label for="title">Titre</label>
    <input type="text" id="title" name="title" value="<?= escapeHtml($form['title']) ?>">
    <?php if (!empty($errors['title'])): ?>
        <span class="field-error"><?= escapeHtml($errors['title']) ?></span>
    <?php endif; ?>

    <label for="description">Description</label>
    <textarea id="description" name="description" rows="5"><?= escapeHtml($form['description']) ?></textarea>
    <?php if (!empty($errors['description'])): ?>
        <span class="field-error"><?= escapeHtml($errors['description']) ?></span>
    <?php endif; ?>

    <label for="starts_at">Date et heure de départ</label>
    <input type="datetime-local" id="starts_at" name="starts_at" value="<?= escapeHtml($form['starts_at']) ?>">
    <?php if (!empty($errors['starts_at'])): ?>
        <span class="field-error"><?= escapeHtml($errors['starts_at']) ?></span>
    <?php endif; ?>

    <label for="meeting_point">Lieu de rendez-vous</label>
    <input type="text" id="meeting_point" name="meeting_point" value="<?= escapeHtml($form['meeting_point']) ?>">
    <?php if (!empty($errors['meeting_point'])): ?>
        <span class="field-error"><?= escapeHtml($errors['meeting_point']) ?></span>
    <?php endif; ?>

    <label for="capacity">Nombre de places</label>
    <input type="number" id="capacity" name="capacity" min="1" value="<?= escapeHtml($form['capacity']) ?>">
    <?php if (!empty($errors['capacity'])): ?>
        <span class="field-error"><?= escapeHtml($errors['capacity']) ?></span>
    <?php endif; ?>

    <label for="price">Prix par participant</label>
    <input type="number" id="price" name="price" min="0" step="0.01" value="<?= escapeHtml($form['price']) ?>">
    <?php if (!empty($errors['price'])): ?>
        <span class="field-error"><?= escapeHtml($errors['price']) ?></span>
    <?php endif; ?>

    <label for="difficulty">Difficulté</label>
    <select id="difficulty" name="difficulty">
        <option value="">Choisir</option>
        <?php foreach ($difficulties as $difficulty): ?>
            <option value="<?= $difficulty ?>" <?php if ($form['difficulty'] === $difficulty): ?>selected<?php endif; ?>>
                <?= difficultyLabel($difficulty) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <?php if (!empty($errors['difficulty'])): ?>
        <span class="field-error"><?= escapeHtml($errors['difficulty']) ?></span>
    <?php endif; ?>

    <fieldset>
        <legend>Destinations</legend>
        <?php foreach ($destinations as $destination): ?>
            <label class="checkbox">
                <!-- Les [] permettent de recevoir plusieurs cases dans un tableau -->
                <input type="checkbox" name="destination_ids[]" value="<?= escapeHtml($destination['id']) ?>"
                    <?php if (in_array($destination['id'], $form['destination_ids'])): ?>checked<?php endif; ?>>
                <?= escapeHtml($destination['name']) ?> (<?= escapeHtml($destination['country']) ?>)
            </label>
        <?php endforeach; ?>
        <?php if (!empty($errors['destination_ids'])): ?>
            <span class="field-error"><?= escapeHtml($errors['destination_ids']) ?></span>
        <?php endif; ?>
    </fieldset>

    <button class="btn" type="submit"><?= escapeHtml($buttonLabel) ?></button>
</form>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
