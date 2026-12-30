<?php
// ============================================================
// Traite le formulaire de réservation de public/excursion.php.
// ============================================================

// 1. Charger les outils et vérifier l'accès
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../database/queries.php';
require_once __DIR__ . '/../../includes/validation.php';

requireLogin();
$user = currentUser();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/public/index.php');
}

// 2. Lire les données envoyées
$excursionId = $_POST['excursion_id'] ?? '';
if (!isValidId($excursionId)) {
    setFlash('error', 'Excursion introuvable.');
    redirect('/public/index.php');
}

$excursionId = (int) $excursionId;
$backUrl = '/public/excursion.php?id=' . $excursionId;
$data = ['participants' => trim($_POST['participants'] ?? '')];

// 3. Vérifier la saisie
$errors = validateReservationData($data);
if (!empty($errors)) {
    // Le formulaire est sur une autre page : on passe par la session.
    saveFormValues($data);
    saveFormErrors($errors);
    redirect($backUrl);
}

// 4. Essayer de réserver
$error = createReservation($user['id'], $excursionId, (int) $data['participants']);
if ($error !== '') {
    saveFormValues($data);
    setFlash('error', $error);
    redirect($backUrl);
}

// 5. Succès
setFlash('success', 'Réservation confirmée.');
redirect('reservations.php');
