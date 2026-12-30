<?php
// ============================================================
// database/auth.php : requêtes sur la table users.
// ============================================================

require_once __DIR__ . '/crud.php';

// Crée un compte membre et renvoie son id.
function registerUser($displayName, $email, $password)
{
    return create('users', [
        'display_name' => $displayName,
        'email' => $email,
        // On enregistre une empreinte (hash), jamais le mot de passe.
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'role' => 'member',
    ]);
}

// Cherche un utilisateur par e-mail, sans tenir compte des majuscules.
function getUserByEmail($email)
{
    return queryOne('SELECT * FROM users WHERE lower(email) = lower(?)', [$email]);
}

// Cherche un utilisateur par id, sans récupérer son mot de passe.
function getUserById($id)
{
    return queryOne(
        'SELECT id, display_name, email, role, registered_at FROM users WHERE id = ?',
        [$id]
    );
}

// Renvoie true si un autre compte utilise déjà cet e-mail.
// $ignoredId sert dans le profil, pour ne pas compter son propre compte.
function emailExists($email, $ignoredId = 0)
{
    $user = queryOne(
        'SELECT id FROM users WHERE lower(email) = lower(?) AND id <> ?',
        [$email, $ignoredId]
    );

    return $user !== null;
}
