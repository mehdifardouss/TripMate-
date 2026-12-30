<?php
// ============================================================
// Traite les formulaires de connexion et d'inscription.
// Le nom du bouton cliqué indique quelle action faire.
// ============================================================

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../database/auth.php';
require_once __DIR__ . '/../includes/validation.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('login.php');
}

// ---------------- Connexion ----------------
if (isset($_POST['login_submit'])) {
    $data = [
        'email' => trim($_POST['email'] ?? ''),
        'password' => $_POST['password'] ?? '',
    ];

    // 1. Vérifier la saisie
    $errors = validateLoginData($data);
    if (!empty($errors)) {
        saveFormValues($data);
        saveFormErrors($errors);
        redirect('login.php');
    }

    // 2. Chercher le compte et comparer le mot de passe avec son hash
    $user = getUserByEmail($data['email']);
    if (!$user || !password_verify($data['password'], $user['password_hash'])) {
        saveFormValues($data);
        setFlash('error', 'E-mail ou mot de passe incorrect.');
        redirect('login.php');
    }

    // 3. Connecter l'utilisateur
    loginUser($user);
    setFlash('success', 'Connexion réussie.');
    redirect('/public/index.php');
}

// ---------------- Inscription ----------------
if (isset($_POST['register_submit'])) {
    $data = [
        'display_name' => trim($_POST['display_name'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'password' => $_POST['password'] ?? '',
        'confirmation' => $_POST['confirmation'] ?? '',
    ];

    // 1. Vérifier la saisie
    $errors = validateRegisterData($data);
    if (empty($errors['email']) && emailExists($data['email'])) {
        $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
    }

    if (!empty($errors)) {
        saveFormValues($data);
        saveFormErrors($errors);
        redirect('register.php');
    }

    // 2. Créer le compte
    registerUser($data['display_name'], $data['email'], $data['password']);

    setFlash('success', 'Compte créé. Vous pouvez vous connecter.');
    redirect('login.php');
}

redirect('login.php');
