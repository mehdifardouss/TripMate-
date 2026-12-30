<?php
// ============================================================
// Supprime une excursion. Cette page n'affiche rien : elle redirige.
// ============================================================

// 1. Charger les outils et vérifier l'accès
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../database/crud.php';

requireLogin();
$user = currentUser();

// 2. Accepter uniquement l'envoi d'un formulaire
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

// 3. Vérifier l'identifiant
$id = $_POST['id'] ?? '';
if (!isValidId($id)) {
    setFlash('error', 'Excursion introuvable.');
    redirect('index.php');
}

// 4. Supprimer seulement si l'excursion appartient à l'utilisateur
$deleted = delete('excursions', [
    'id' => (int) $id,
    'organizer_id' => $user['id'],
]);

// 5. Prévenir l'utilisateur et revenir à la liste
if ($deleted) {
    setFlash('success', 'Excursion supprimée.');
} else {
    setFlash('error', 'Suppression impossible.');
}

redirect('index.php');
