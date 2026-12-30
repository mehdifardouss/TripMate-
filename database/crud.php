<?php
// ============================================================
// crud.php : fonctions génériques pour une seule table.
// CRUD = Create (créer), Read (lire), Update (modifier), Delete (supprimer).
//
// Toutes suivent les mêmes étapes :
// 1. écrire la requête SQL avec des "?" à la place des valeurs
// 2. prepare() : préparer la requête
// 3. execute() : l'exécuter avec les valeurs
//
// Attention : les noms de colonnes doivent être écrits dans le code.
// Ne jamais passer $_POST directement à ces fonctions.
// ============================================================

require_once __DIR__ . '/connection.php';

// Liste blanche : seules ces tables sont acceptées.
function tableIsAllowed($table)
{
    $allowedTables = [
        'users',
        'destinations',
        'excursions',
        'excursion_destinations',
        'reservations',
    ];

    return in_array($table, $allowedTables);
}

// Lit plusieurs lignes.
// select('destinations')                         => SELECT * FROM destinations
// select('excursions', ['organizer_id' => 2])    => ... WHERE organizer_id = ?
function select($table, $conditions = [])
{
    if (!tableIsAllowed($table)) {
        return [];
    }

    $sql = "SELECT * FROM $table";
    $values = [];

    if (!empty($conditions)) {
        $whereParts = [];
        foreach ($conditions as $column => $value) {
            $whereParts[] = "$column = ?";
            $values[] = $value;
        }
        // ['a = ?', 'b = ?'] devient 'a = ? AND b = ?'
        $sql .= ' WHERE ' . implode(' AND ', $whereParts);
    }

    $pdo = getDbConnection();
    $statement = $pdo->prepare($sql);
    $statement->execute($values);

    return $statement->fetchAll();
}

// Lit une ligne grâce à son id. Renvoie null si elle n'existe pas.
function findById($table, $id)
{
    $rows = select($table, ['id' => $id]);

    if (empty($rows)) {
        return null;
    }

    return $rows[0];
}

// Ajoute une ligne et renvoie son id.
// create('destinations', ['name' => 'Rabat', ...])
function create($table, $data)
{
    if (!tableIsAllowed($table) || empty($data)) {
        return false;
    }

    $columns = [];
    $placeholders = [];
    $values = [];

    foreach ($data as $column => $value) {
        $columns[] = $column;
        $placeholders[] = '?';
        $values[] = $value;
    }

    $columnList = implode(', ', $columns);
    $placeholderList = implode(', ', $placeholders);

    // RETURNING * demande à PostgreSQL de renvoyer la ligne créée.
    $sql = "INSERT INTO $table ($columnList) VALUES ($placeholderList) RETURNING *";

    $pdo = getDbConnection();
    $statement = $pdo->prepare($sql);
    $statement->execute($values);
    $newRow = $statement->fetch();

    // La table de liaison excursion_destinations n'a pas de colonne id.
    if (!isset($newRow['id'])) {
        return true;
    }

    return (int) $newRow['id'];
}

// Modifie les lignes qui respectent les conditions.
// update('reservations', ['status' => 'annulee'], ['id' => 5])
function update($table, $data, $conditions)
{
    // Sans condition, on modifierait toute la table : on refuse.
    if (!tableIsAllowed($table) || empty($data) || empty($conditions)) {
        return false;
    }

    $setParts = [];
    $whereParts = [];
    $values = [];

    foreach ($data as $column => $value) {
        $setParts[] = "$column = ?";
        $values[] = $value;
    }

    foreach ($conditions as $column => $value) {
        $whereParts[] = "$column = ?";
        $values[] = $value;
    }

    $setSql = implode(', ', $setParts);
    $whereSql = implode(' AND ', $whereParts);
    $sql = "UPDATE $table SET $setSql WHERE $whereSql";

    $pdo = getDbConnection();
    $statement = $pdo->prepare($sql);
    $statement->execute($values);

    // true si au moins une ligne a été modifiée.
    return $statement->rowCount() > 0;
}

// Supprime les lignes qui respectent les conditions.
// delete('destinations', ['id' => 10])
function delete($table, $conditions)
{
    // Sans condition, on viderait toute la table : on refuse.
    if (!tableIsAllowed($table) || empty($conditions)) {
        return false;
    }

    $whereParts = [];
    $values = [];

    foreach ($conditions as $column => $value) {
        $whereParts[] = "$column = ?";
        $values[] = $value;
    }

    $sql = "DELETE FROM $table WHERE " . implode(' AND ', $whereParts);

    $pdo = getDbConnection();
    $statement = $pdo->prepare($sql);
    $statement->execute($values);

    return $statement->rowCount() > 0;
}

// Exécute une requête SELECT écrite à la main et renvoie toutes les lignes.
// queryAll('SELECT * FROM users WHERE id = ?', [2])
function queryAll($sql, $values = [])
{
    $pdo = getDbConnection();
    $statement = $pdo->prepare($sql);
    $statement->execute($values);

    return $statement->fetchAll();
}

// Comme queryAll, mais renvoie une seule ligne, ou null.
function queryOne($sql, $values = [])
{
    $rows = queryAll($sql, $values);

    if (empty($rows)) {
        return null;
    }

    return $rows[0];
}
