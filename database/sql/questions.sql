-- Questions métier TripMate
-- Les réservations confirmées sont les seules à occuper des places (RG5).

-- 1. Liste des excursions avec le nom de leur organisateur
SELECT e.id, e.title, u.display_name AS organisateur
FROM excursions e
JOIN users u ON u.id = e.organizer_id
ORDER BY e.starts_at;

-- 2. Combien d'excursions chaque utilisateur organise-t-il ?
SELECT u.id, u.display_name, COUNT(e.id) AS nb_excursions
FROM users u
LEFT JOIN excursions e ON e.organizer_id = u.id
GROUP BY u.id, u.display_name
ORDER BY nb_excursions DESC, u.display_name;

-- 3. Quelles destinations sont associées à chaque excursion ?
SELECT e.id, e.title, d.name AS destination, d.country
FROM excursions e
JOIN excursion_destinations ed ON ed.excursion_id = e.id
JOIN destinations d ON d.id = ed.destination_id
ORDER BY e.id, d.name;

-- 4. Combien d'excursions sont associées à chaque destination ?
SELECT d.id, d.name, d.country, COUNT(ed.excursion_id) AS nb_excursions
FROM destinations d
LEFT JOIN excursion_destinations ed ON ed.destination_id = d.id
GROUP BY d.id, d.name, d.country
ORDER BY nb_excursions DESC, d.name;

-- 5. Combien d'excursions et quel prix moyen par pays de destination ?
-- DISTINCT évite de compter deux fois une excursion liée à deux villes du même pays.
SELECT country,
       COUNT(*) AS nb_excursions,
       ROUND(AVG(price), 2) AS prix_moyen
FROM (
    SELECT DISTINCT d.country, e.id, e.price
    FROM destinations d
    JOIN excursion_destinations ed ON ed.destination_id = d.id
    JOIN excursions e ON e.id = ed.excursion_id
) AS excursions_par_pays
GROUP BY country
ORDER BY country;

-- 6. Quelles destinations sont associées à au moins 3 excursions ?
SELECT d.id, d.name, COUNT(ed.excursion_id) AS nb_excursions
FROM destinations d
JOIN excursion_destinations ed ON ed.destination_id = d.id
GROUP BY d.id, d.name
HAVING COUNT(ed.excursion_id) >= 3
ORDER BY nb_excursions DESC, d.name;

-- 7. Quels utilisateurs n'organisent aucune excursion ?
SELECT u.id, u.display_name, u.email
FROM users u
LEFT JOIN excursions e ON e.organizer_id = u.id
WHERE e.id IS NULL
ORDER BY u.display_name;

-- 8. Quelles destinations ne sont associées à aucune excursion ?
SELECT d.id, d.name, d.country
FROM destinations d
LEFT JOIN excursion_destinations ed ON ed.destination_id = d.id
WHERE ed.excursion_id IS NULL
ORDER BY d.name;

-- 9. Les 3 organisateurs qui proposent le plus de places au total
SELECT u.id, u.display_name, SUM(e.capacity) AS places_totales
FROM users u
JOIN excursions e ON e.organizer_id = u.id
GROUP BY u.id, u.display_name
ORDER BY places_totales DESC, u.display_name
LIMIT 3;

-- 10. Combien de participants sont inscrits à chaque excursion ?
SELECT e.id, e.title,
       COALESCE(SUM(r.participants) FILTER (WHERE r.status = 'confirmee'), 0) AS participants_inscrits
FROM excursions e
LEFT JOIN reservations r ON r.excursion_id = e.id
GROUP BY e.id, e.title
ORDER BY e.id;

-- 11. Quelles excursions n'ont aucune réservation ?
SELECT e.id, e.title
FROM excursions e
LEFT JOIN reservations r ON r.excursion_id = e.id
WHERE r.id IS NULL
ORDER BY e.title;

-- 12. Quels membres ont réservé au moins 2 excursions ?
SELECT u.id, u.display_name, COUNT(DISTINCT r.excursion_id) AS nb_excursions_reservees
FROM users u
JOIN reservations r ON r.user_id = u.id
WHERE r.status IN ('en_attente', 'confirmee')
GROUP BY u.id, u.display_name
HAVING COUNT(DISTINCT r.excursion_id) >= 2
ORDER BY nb_excursions_reservees DESC, u.display_name;

-- 13. Combien de places restent disponibles pour chaque excursion ?
SELECT e.id, e.title, e.capacity,
       COALESCE(SUM(r.participants) FILTER (WHERE r.status = 'confirmee'), 0) AS places_prises,
       e.capacity - COALESCE(SUM(r.participants) FILTER (WHERE r.status = 'confirmee'), 0) AS places_restantes
FROM excursions e
LEFT JOIN reservations r ON r.excursion_id = e.id
GROUP BY e.id, e.title, e.capacity
ORDER BY e.id;

-- 14. Quelles excursions ont atteint leur capacité maximale ?
SELECT e.id, e.title, e.capacity,
       COALESCE(SUM(r.participants) FILTER (WHERE r.status = 'confirmee'), 0) AS participants_inscrits
FROM excursions e
LEFT JOIN reservations r ON r.excursion_id = e.id
GROUP BY e.id, e.title, e.capacity
HAVING COALESCE(SUM(r.participants) FILTER (WHERE r.status = 'confirmee'), 0) >= e.capacity
ORDER BY e.title;
