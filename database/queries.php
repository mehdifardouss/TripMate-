<?php
// ============================================================
// queries.php : requêtes métier, souvent sur plusieurs tables.
// ============================================================

require_once __DIR__ . '/crud.php';

// ------------------------------------------------------------
// Excursions
// ------------------------------------------------------------

// Début commun des requêtes qui lisent des excursions.
// "e" et "u" sont des alias (surnoms) pour excursions et users.
function excursionBaseQuery()
{
    return "
        SELECT e.*,
               u.display_name AS organizer_name,
               -- Nombre de participants confirmés
               (SELECT COALESCE(SUM(r.participants), 0)
                  FROM reservations r
                 WHERE r.excursion_id = e.id
                   AND r.status = 'confirmee') AS registered,
               -- Noms des destinations dans un seul texte : 'Imlil, Marrakech'
               (SELECT STRING_AGG(d.name, ', ' ORDER BY d.name)
                  FROM excursion_destinations ed
                  JOIN destinations d ON d.id = ed.destination_id
                 WHERE ed.excursion_id = e.id) AS destinations
          FROM excursions e
          JOIN users u ON u.id = e.organizer_id
    ";
}

// Excursions à venir, avec des filtres facultatifs.
function getPublicExcursions($search = '', $difficulty = '', $destinationId = '')
{
    $sql = excursionBaseQuery() . ' WHERE e.starts_at > NOW()';
    $values = [];

    if ($search !== '') {
        // ILIKE cherche sans tenir compte des majuscules. % = n'importe quel texte.
        $sql .= ' AND e.title ILIKE ?';
        $values[] = '%' . $search . '%';
    }

    if ($difficulty !== '') {
        $sql .= ' AND e.difficulty = ?';
        $values[] = $difficulty;
    }

    if ($destinationId !== '') {
        $sql .= ' AND e.id IN (SELECT excursion_id FROM excursion_destinations WHERE destination_id = ?)';
        $values[] = $destinationId;
    }

    $sql .= ' ORDER BY e.starts_at';

    return queryAll($sql, $values);
}

function getExcursionDetails($id)
{
    $sql = excursionBaseQuery() . ' WHERE e.id = ?';
    return queryOne($sql, [$id]);
}

function getMemberExcursions($userId)
{
    $sql = excursionBaseQuery() . ' WHERE e.organizer_id = ? ORDER BY e.starts_at';
    return queryAll($sql, [$userId]);
}

// Renvoie la liste des ids des destinations d'une excursion, par exemple [1, 6].
function getExcursionDestinationIds($excursionId)
{
    $rows = select('excursion_destinations', ['excursion_id' => $excursionId]);
    $ids = [];

    foreach ($rows as $row) {
        $ids[] = (int) $row['destination_id'];
    }

    return $ids;
}

// Remplace les destinations d'une excursion.
function saveExcursionDestinations($excursionId, $destinationIds)
{
    delete('excursion_destinations', ['excursion_id' => $excursionId]);

    foreach ($destinationIds as $destinationId) {
        create('excursion_destinations', [
            'excursion_id' => $excursionId,
            'destination_id' => $destinationId,
        ]);
    }
}

// Crée ($excursionId = 0) ou modifie une excursion avec ses destinations.
// Renvoie true si tout est enregistré, false sinon.
function saveExcursion($excursionId, $userId, $data, $destinationIds)
{
    // Transaction : tout est enregistré, ou rien ne l'est.
    $pdo = getDbConnection();
    $pdo->beginTransaction();

    try {
        if ($excursionId > 0) {
            update('excursions', $data, ['id' => $excursionId, 'organizer_id' => $userId]);
        } else {
            $data['organizer_id'] = $userId;
            $excursionId = create('excursions', $data);
        }

        saveExcursionDestinations($excursionId, $destinationIds);

        $pdo->commit(); // On valide.
        return true;
    } catch (Exception $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack(); // On annule tout.
        }
        return false;
    }
}

// ------------------------------------------------------------
// Destinations
// ------------------------------------------------------------

function getDestinations()
{
    return queryAll('SELECT * FROM destinations ORDER BY name');
}

function destinationNameExists($name, $ignoredId = 0)
{
    $destination = queryOne(
        'SELECT id FROM destinations WHERE lower(btrim(name)) = lower(btrim(?)) AND id <> ?',
        [$name, $ignoredId]
    );

    return $destination !== null;
}

// Renvoie true si au moins une excursion utilise cette destination.
function destinationIsLinked($destinationId)
{
    $links = select('excursion_destinations', ['destination_id' => $destinationId]);
    return !empty($links);
}

// ------------------------------------------------------------
// Réservations
// ------------------------------------------------------------

function getMemberReservations($userId)
{
    return queryAll(
        'SELECT r.id, r.participants, r.status, r.reserved_at,
                e.id AS excursion_id, e.title, e.starts_at
           FROM reservations r
           JOIN excursions e ON e.id = r.excursion_id
          WHERE r.user_id = ?
          ORDER BY r.reserved_at DESC',
        [$userId]
    );
}

// Réservation en cours d'un membre pour une excursion, ou null.
function getActiveReservation($userId, $excursionId)
{
    return queryOne(
        "SELECT * FROM reservations
          WHERE user_id = ?
            AND excursion_id = ?
            AND status IN ('en_attente', 'confirmee')",
        [$userId, $excursionId]
    );
}

// Vérifie les règles de réservation.
// Renvoie un message d'erreur, ou '' si la réservation est possible.
function checkReservation($userId, $excursion, $participants)
{
    if (!$excursion) {
        return 'Cette excursion est introuvable.';
    }
    if ($excursion['organizer_id'] == $userId) {
        return 'Vous ne pouvez pas réserver votre propre excursion.';
    }
    if (strtotime($excursion['starts_at']) <= time()) {
        return 'Cette excursion a déjà commencé.';
    }
    if (getActiveReservation($userId, $excursion['id'])) {
        return 'Vous avez déjà une réservation active pour cette excursion.';
    }

    $details = getExcursionDetails($excursion['id']);
    $seatsLeft = $details['capacity'] - $details['registered'];
    if ($participants > $seatsLeft) {
        return 'Il ne reste pas assez de places pour cette réservation.';
    }

    return '';
}

// Crée une réservation confirmée.
// Renvoie '' si elle est créée, sinon un message d'erreur.
function createReservation($userId, $excursionId, $participants)
{
    $pdo = getDbConnection();
    $pdo->beginTransaction();

    try {
        // FOR UPDATE verrouille l'excursion : une autre réservation
        // simultanée attend la fin de celle-ci.
        $excursion = queryOne('SELECT * FROM excursions WHERE id = ? FOR UPDATE', [$excursionId]);

        $error = checkReservation($userId, $excursion, $participants);
        if ($error !== '') {
            $pdo->rollBack();
            return $error;
        }

        create('reservations', [
            'user_id' => $userId,
            'excursion_id' => $excursionId,
            'participants' => $participants,
            'status' => 'confirmee',
        ]);

        $pdo->commit();
        return '';
    } catch (Exception $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return 'La réservation n\'a pas pu être enregistrée.';
    }
}

// ------------------------------------------------------------
// Statistiques
// ------------------------------------------------------------

// LEFT JOIN garde aussi les destinations sans excursion.
function statsDestinationsCount()
{
    return queryAll(
        'SELECT d.name, d.country, COUNT(ed.excursion_id) AS nb_excursions
           FROM destinations d
           LEFT JOIN excursion_destinations ed ON ed.destination_id = d.id
          GROUP BY d.id, d.name, d.country
          ORDER BY nb_excursions DESC, d.name'
    );
}

function statsByCountry()
{
    return queryAll(
        "SELECT country,
                COUNT(*) AS nb_excursions,
                ROUND(AVG(price), 2) AS prix_moyen
           FROM (
                -- DISTINCT : une excursion compte une seule fois par pays.
                SELECT DISTINCT d.country, e.id, e.price
                  FROM destinations d
                  JOIN excursion_destinations ed ON ed.destination_id = d.id
                  JOIN excursions e ON e.id = ed.excursion_id
           ) AS excursions_par_pays
          GROUP BY country
          ORDER BY country"
    );
}

// HAVING filtre les groupes après le GROUP BY.
function statsPopularDestinations()
{
    return queryAll(
        'SELECT d.name, d.country, COUNT(ed.excursion_id) AS nb_excursions
           FROM destinations d
           JOIN excursion_destinations ed ON ed.destination_id = d.id
          GROUP BY d.id, d.name, d.country
         HAVING COUNT(ed.excursion_id) >= 3
          ORDER BY nb_excursions DESC, d.name'
    );
}
