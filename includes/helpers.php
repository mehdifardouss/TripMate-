<?php
// ============================================================
// helpers.php : petites fonctions utiles dans toutes les pages.
// Guide complet : docs/guide.html
// ============================================================

// La session garde des informations d'une page à l'autre.
// On la démarre une seule fois, ici.
session_start();

// ------------------------------------------------------------
// Affichage et navigation
// ------------------------------------------------------------

// Protège un texte avant de l'afficher dans le HTML.
// Exemple : escapeHtml('<b>') renvoie '&lt;b&gt;'
function escapeHtml($text)
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

// Envoie le navigateur vers une autre page et arrête le script.
function redirect($url)
{
    header('Location: ' . $url);
    exit();
}

// Renvoie true si la valeur reçue est un identifiant valide (que des chiffres).
function isValidId($id)
{
    if (!is_string($id)) {
        return false;
    }

    // 9 chiffres maximum pour rester dans la limite d'un entier PostgreSQL.
    return ctype_digit($id) && strlen($id) <= 9;
}

// ------------------------------------------------------------
// Messages temporaires (affichés une seule fois)
// ------------------------------------------------------------

// Garde un message pour la prochaine page.
// $type vaut 'success' ou 'error'.
function setFlash($type, $message)
{
    $_SESSION['flash'][$type] = $message;
}

// Lit le message puis l'efface. Renvoie null s'il n'y en a pas.
function getFlash($type)
{
    $message = $_SESSION['flash'][$type] ?? null;
    unset($_SESSION['flash'][$type]);
    return $message;
}

// ------------------------------------------------------------
// Valeurs et erreurs d'un formulaire, gardées le temps d'une redirection
// ------------------------------------------------------------

function saveFormValues($values)
{
    // On ne garde jamais un mot de passe dans la session.
    unset($values['password'], $values['confirmation']);
    $_SESSION['form_values'] = $values;
}

// Renvoie la valeur tapée précédemment, ou $default si elle n'existe pas.
function formValue($field, $default = '')
{
    return $_SESSION['form_values'][$field] ?? $default;
}

function clearFormValues()
{
    unset($_SESSION['form_values']);
}

function saveFormErrors($errors)
{
    $_SESSION['form_errors'] = $errors;
}

// Lit les erreurs puis les efface. Renvoie un tableau vide s'il n'y en a pas.
function getFormErrors()
{
    $errors = $_SESSION['form_errors'] ?? [];
    unset($_SESSION['form_errors']);
    return $errors;
}

// ------------------------------------------------------------
// Utilisateur connecté
// ------------------------------------------------------------

// Renvoie l'utilisateur connecté, ou null pour un visiteur.
function currentUser()
{
    return $_SESSION['user'] ?? null;
}

function loginUser($user)
{
    // Un nouvel identifiant de session protège contre le vol de session.
    session_regenerate_id(true);

    // On garde seulement l'essentiel, jamais le mot de passe.
    $_SESSION['user'] = [
        'id' => (int) $user['id'],
        'display_name' => $user['display_name'],
        'email' => $user['email'],
        'role' => $user['role'],
    ];
}

// Bloque la page si personne n'est connecté.
function requireLogin()
{
    if (!currentUser()) {
        setFlash('error', 'Connectez-vous pour accéder à cette page.');
        redirect('/auth/login.php');
    }
}

// Bloque la page si l'utilisateur n'est pas administrateur.
function requireAdmin()
{
    requireLogin();

    $user = currentUser();
    if ($user['role'] !== 'admin') {
        setFlash('error', 'Accès réservé à l\'administrateur.');
        redirect('/public/index.php');
    }
}

// Une personne déjà connectée n'a pas besoin des pages de connexion.
function requireGuest()
{
    if (currentUser()) {
        redirect('/public/index.php');
    }
}

// ------------------------------------------------------------
// Mise en forme des données
// ------------------------------------------------------------

function difficultyLabel($difficulty)
{
    if ($difficulty === 'facile') {
        return 'Facile';
    }
    if ($difficulty === 'intermediaire') {
        return 'Intermédiaire';
    }
    if ($difficulty === 'difficile') {
        return 'Difficile';
    }
    return $difficulty;
}

function statusLabel($status)
{
    if ($status === 'en_attente') {
        return 'En attente';
    }
    if ($status === 'confirmee') {
        return 'Confirmée';
    }
    if ($status === 'annulee') {
        return 'Annulée';
    }
    return $status;
}

// Exemple : formatPrice(180) renvoie '180,00 MAD'
function formatPrice($price)
{
    if ($price == 0) {
        return 'Gratuit';
    }
    return number_format($price, 2, ',', ' ') . ' MAD';
}

// Exemple : '2027-01-02 07:30:00' devient '02/01/2027 07:30'
function formatDateTime($date)
{
    return date('d/m/Y H:i', strtotime($date));
}

// ------------------------------------------------------------
// Images des excursions
// ------------------------------------------------------------

// Renvoie true si l'utilisateur a choisi un fichier.
function hasUploadedFile($file)
{
    return isset($file['error']) && $file['error'] !== UPLOAD_ERR_NO_FILE;
}

// Renvoie l'extension ('jpg', 'png', 'webp') selon le vrai contenu du fichier,
// ou '' si ce n'est pas une image acceptée.
function imageExtension($filePath)
{
    $info = getimagesize($filePath);

    if ($info === false) {
        return '';
    }
    if ($info['mime'] === 'image/jpeg') {
        return 'jpg';
    }
    if ($info['mime'] === 'image/png') {
        return 'png';
    }
    if ($info['mime'] === 'image/webp') {
        return 'webp';
    }
    return '';
}

// Enregistre l'image sur le disque et renvoie son chemin web.
// Seul ce chemin sera enregistré dans la base de données.
// Renvoie '' en cas d'échec.
function saveExcursionImage($file)
{
    $extension = imageExtension($file['tmp_name']);
    if ($extension === '') {
        return '';
    }

    // Un nom unique évite d'écraser une autre image.
    $fileName = uniqid('excursion-', true) . '.' . $extension;
    $folder = __DIR__ . '/../public/images/excursions/';

    if (!move_uploaded_file($file['tmp_name'], $folder . $fileName)) {
        return '';
    }

    return '/public/images/excursions/' . $fileName;
}
