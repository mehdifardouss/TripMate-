<?php
// ============================================================
// connection.php : ouvre la connexion avec PostgreSQL grâce à PDO.
// ============================================================

// Renvoie toujours la même connexion pendant l'exécution d'une page.
function getDbConnection()
{
    // "static" : la variable garde sa valeur entre deux appels de la fonction.
    static $pdo = null;

    if ($pdo !== null) {
        return $pdo;
    }

    // Les identifiants viennent du fichier .env, jamais du code.
    $host = getenv('DB_HOST');
    $port = getenv('DB_PORT');
    $dbName = getenv('DB_NAME');
    $user = getenv('DB_USER');
    $password = getenv('DB_PASS');

    if (!$host || !$port || !$dbName || !$user || $password === false) {
        die('Configuration de la base de données manquante.');
    }

    try {
        $address = "pgsql:host=$host;port=$port;dbname=$dbName";
        $pdo = new PDO($address, $user, $password);

        // En cas d'erreur SQL, PDO lance une exception.
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        // Chaque ligne est un tableau associatif : $row['title'].
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        return $pdo;
    } catch (PDOException $error) {
        die('Erreur de connexion à la base de données.');
    }
}
