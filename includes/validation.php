<?php
// ============================================================
// validation.php : vérifie les données envoyées par les formulaires.
//
// Deux sortes de fonctions :
// - validateEmail, validatePassword, validateImage : renvoient un message
//   d'erreur, ou '' si tout va bien.
// - validate...Data : renvoient un tableau ['champ' => 'message'].
//   Un tableau vide veut dire que le formulaire est valide.
// ============================================================

function validateEmail($email)
{
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'Adresse e-mail invalide.';
    }
    return '';
}

function validatePassword($password)
{
    if (strlen($password) < 8) {
        return 'Le mot de passe doit contenir au moins 8 caractères.';
    }
    return '';
}

// Renvoie true pour un nombre entier supérieur à 0, comme '12'.
function isPositiveInteger($value)
{
    return ctype_digit((string) $value) && strlen((string) $value) <= 9 && $value > 0;
}

function validateLoginData($data)
{
    $errors = [];

    $emailError = validateEmail($data['email']);
    if ($emailError !== '') {
        $errors['email'] = $emailError;
    }

    if ($data['password'] === '') {
        $errors['password'] = 'Le mot de passe est obligatoire.';
    }

    return $errors;
}

function validateRegisterData($data)
{
    // On réutilise les contrôles de l'e-mail et du mot de passe.
    $errors = validateLoginData($data);

    if ($data['display_name'] === '') {
        $errors['display_name'] = 'Le nom affiché est obligatoire.';
    } elseif (strlen($data['display_name']) > 100) {
        $errors['display_name'] = 'Le nom affiché est trop long.';
    }

    $passwordError = validatePassword($data['password']);
    if ($passwordError !== '') {
        $errors['password'] = $passwordError;
    }

    if ($data['password'] !== $data['confirmation']) {
        $errors['confirmation'] = 'Les mots de passe ne correspondent pas.';
    }

    return $errors;
}

function validateProfileData($data)
{
    $errors = [];

    if ($data['display_name'] === '') {
        $errors['display_name'] = 'Le nom affiché est obligatoire.';
    }

    $emailError = validateEmail($data['email']);
    if ($emailError !== '') {
        $errors['email'] = $emailError;
    }

    // Le mot de passe est facultatif : on le vérifie seulement s'il est rempli.
    if ($data['password'] !== '') {
        $passwordError = validatePassword($data['password']);
        if ($passwordError !== '') {
            $errors['password'] = $passwordError;
        }
        if ($data['password'] !== $data['confirmation']) {
            $errors['confirmation'] = 'Les mots de passe ne correspondent pas.';
        }
    }

    return $errors;
}

function validateDestinationData($data)
{
    $errors = [];

    if ($data['name'] === '') {
        $errors['name'] = 'Le nom est obligatoire.';
    }
    if ($data['country'] === '') {
        $errors['country'] = 'Le pays est obligatoire.';
    }
    if ($data['description'] === '') {
        $errors['description'] = 'La description est obligatoire.';
    }

    return $errors;
}

// $checkFutureDate = false quand on modifie une excursion sans changer sa date.
function validateExcursionData($data, $checkFutureDate = true)
{
    $errors = [];

    if ($data['title'] === '') {
        $errors['title'] = 'Le titre est obligatoire.';
    }
    if ($data['description'] === '') {
        $errors['description'] = 'La description est obligatoire.';
    }
    if ($data['meeting_point'] === '') {
        $errors['meeting_point'] = 'Le lieu de rendez-vous est obligatoire.';
    }

    // strtotime transforme une date en nombre de secondes, ou renvoie false.
    $startTime = strtotime($data['starts_at']);
    if ($startTime === false) {
        $errors['starts_at'] = 'La date et l\'heure de départ sont obligatoires.';
    } elseif ($checkFutureDate && $startTime <= time()) {
        $errors['starts_at'] = 'La date de l\'excursion doit être dans le futur.';
    }

    if (!isPositiveInteger($data['capacity'])) {
        $errors['capacity'] = 'Le nombre de places doit être un entier strictement positif.';
    }

    if (!is_numeric($data['price']) || $data['price'] < 0) {
        $errors['price'] = 'Le prix ne peut pas être négatif.';
    }

    $difficulties = ['facile', 'intermediaire', 'difficile'];
    if (!in_array($data['difficulty'], $difficulties)) {
        $errors['difficulty'] = 'Choisissez un niveau de difficulté.';
    }

    if (empty($data['destination_ids'])) {
        $errors['destination_ids'] = 'Choisissez au moins une destination.';
    }

    return $errors;
}

// $file est un élément de $_FILES. Utilise imageExtension() de helpers.php.
function validateImage($file)
{
    $maxSize = 2 * 1024 * 1024; // 2 Mo en octets

    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['size'] > $maxSize) {
        return 'L\'image ne doit pas dépasser 2 Mo.';
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return 'L\'image n\'a pas pu être envoyée.';
    }
    if (imageExtension($file['tmp_name']) === '') {
        return 'Choisissez une image JPG, PNG ou WEBP.';
    }

    return '';
}

function validateReservationData($data)
{
    $errors = [];

    if (!isPositiveInteger($data['participants'])) {
        $errors['participants'] = 'Le nombre de participants doit être un entier strictement positif.';
    }

    return $errors;
}
