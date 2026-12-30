-- Création des tables TripMate et des données de test.
-- Ce fichier est exécuté automatiquement au premier démarrage de la base.
-- BEGIN ... COMMIT : tout le script réussit, ou rien n'est créé.
BEGIN;
SET LOCAL TIME ZONE 'Africa/Casablanca';

-- Comptes des membres et des administrateurs
CREATE TABLE users (
    id            INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    display_name  VARCHAR(100) NOT NULL CHECK (btrim(display_name) <> ''),
    email         VARCHAR(254) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role          VARCHAR(10) NOT NULL DEFAULT 'member',
    registered_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT valid_user_role CHECK (role IN ('member', 'admin')),
    CONSTRAINT valid_email CHECK (email ~ '^[^@[:space:]]+@[^@[:space:]]+[.][^@[:space:]]+$'),
    CONSTRAINT valid_hash_format CHECK (
        length(password_hash) >= 60 AND
        (password_hash LIKE '$argon2id$%' OR password_hash LIKE '$2y$%')
    )
);

-- Un e-mail ne peut servir qu'une fois, même avec des majuscules différentes.
CREATE UNIQUE INDEX users_email_unique ON users (lower(email));

-- Villes et lieux visités
CREATE TABLE destinations (
    id          INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name        VARCHAR(120) NOT NULL CHECK (btrim(name) <> ''),
    country     VARCHAR(80) NOT NULL CHECK (btrim(country) <> ''),
    description TEXT NOT NULL CHECK (btrim(description) <> '')
);

CREATE UNIQUE INDEX destinations_name_unique ON destinations (lower(btrim(name)));

-- Excursions. image_path contient seulement le chemin de l'image.
-- ON DELETE CASCADE : supprimer un compte supprime aussi ses excursions.
CREATE TABLE excursions (
    id             INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    title          VARCHAR(150) NOT NULL CHECK (btrim(title) <> ''),
    description    TEXT NOT NULL CHECK (btrim(description) <> ''),
    starts_at      TIMESTAMPTZ NOT NULL CHECK (isfinite(starts_at)),
    meeting_point  VARCHAR(180) NOT NULL CHECK (btrim(meeting_point) <> ''),
    capacity       INTEGER NOT NULL CHECK (capacity > 0),
    price          NUMERIC(10, 2) NOT NULL DEFAULT 0 CHECK (price >= 0 AND price <> 'NaN'),
    difficulty     VARCHAR(15) NOT NULL,
    organizer_id   INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    image_path     VARCHAR(255) NOT NULL CHECK (btrim(image_path) <> ''),

    CONSTRAINT valid_excursion_difficulty CHECK (difficulty IN ('facile', 'intermediaire', 'difficile'))
);

-- Les index accélèrent les recherches sur ces colonnes.
CREATE INDEX excursions_organizer_index ON excursions (organizer_id);
CREATE INDEX excursions_date_index ON excursions (starts_at);
CREATE INDEX excursions_difficulty_index ON excursions (difficulty);

-- Table de liaison (plusieurs à plusieurs) entre excursions et destinations.
-- ON DELETE RESTRICT : interdit de supprimer une destination utilisée.
CREATE TABLE excursion_destinations (
    excursion_id   INTEGER NOT NULL REFERENCES excursions(id) ON DELETE CASCADE,
    destination_id INTEGER NOT NULL REFERENCES destinations(id) ON DELETE RESTRICT,
    PRIMARY KEY (excursion_id, destination_id)
);

CREATE INDEX excursion_destinations_destination_index ON excursion_destinations (destination_id);

-- Réservations faites par les membres
CREATE TABLE reservations (
    id           INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id      INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    excursion_id INTEGER NOT NULL REFERENCES excursions(id) ON DELETE CASCADE,
    reserved_at  TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    participants INTEGER NOT NULL CHECK (participants > 0),
    status       VARCHAR(15) NOT NULL DEFAULT 'confirmee',

    CONSTRAINT valid_reservation_status CHECK (status IN ('en_attente', 'confirmee', 'annulee'))
);

CREATE INDEX reservations_user_index ON reservations (user_id);
CREATE INDEX reservations_excursion_index ON reservations (excursion_id);

-- RG4 : un membre ne peut pas avoir deux réservations actives pour la même excursion.
CREATE UNIQUE INDEX reservations_active_unique
    ON reservations (user_id, excursion_id)
    WHERE status IN ('en_attente', 'confirmee');

-- Trigger 1 : une excursion doit commencer dans le futur.
-- NEW = la nouvelle ligne, OLD = l'ancienne ligne.
CREATE FUNCTION check_excursion_date()
RETURNS TRIGGER LANGUAGE plpgsql AS $$
BEGIN
    IF TG_OP = 'UPDATE' AND NEW.starts_at = OLD.starts_at THEN
        RETURN NEW;
    END IF;

    IF NEW.starts_at <= clock_timestamp() THEN
        RAISE EXCEPTION 'The excursion must start in the future.'
            USING ERRCODE = '23514';
    END IF;
    RETURN NEW;
END;
$$;

CREATE TRIGGER excursion_future_date
BEFORE INSERT OR UPDATE OF starts_at ON excursions
FOR EACH ROW EXECUTE FUNCTION check_excursion_date();

-- Trigger 2 : une excursion doit avoir au moins une destination.
-- INITIALLY DEFERRED : le contrôle attend la fin de la transaction (COMMIT).
CREATE FUNCTION check_excursion_has_destination()
RETURNS TRIGGER LANGUAGE plpgsql AS $$
DECLARE
    target_id INTEGER;
BEGIN
    IF TG_TABLE_NAME = 'excursions' THEN
        target_id := NEW.id;
    ELSE
        target_id := OLD.excursion_id;
    END IF;

    PERFORM id FROM excursions WHERE id = target_id FOR NO KEY UPDATE;
    IF NOT FOUND THEN
        RETURN NULL;
    END IF;

    IF NOT EXISTS (SELECT 1 FROM excursion_destinations WHERE excursion_id = target_id) THEN
        RAISE EXCEPTION 'Excursion % must have at least one destination.', target_id
            USING ERRCODE = '23514';
    END IF;
    RETURN NULL;
END;
$$;

CREATE CONSTRAINT TRIGGER excursion_needs_destination
AFTER INSERT OR UPDATE OF id ON excursions
DEFERRABLE INITIALLY DEFERRED
FOR EACH ROW EXECUTE FUNCTION check_excursion_has_destination();

CREATE CONSTRAINT TRIGGER excursion_keeps_destination
AFTER DELETE OR UPDATE OF excursion_id ON excursion_destinations
DEFERRABLE INITIALLY DEFERRED
FOR EACH ROW EXECUTE FUNCTION check_excursion_has_destination();

-- Trigger 3 : règles de réservation vérifiées une seconde fois par la base.
CREATE FUNCTION check_reservation_rules()
RETURNS TRIGGER LANGUAGE plpgsql AS $$
DECLARE
    organizer INTEGER;
    seats INTEGER;
    taken INTEGER;
BEGIN
    SELECT organizer_id, capacity
      INTO organizer, seats
      FROM excursions
     WHERE id = NEW.excursion_id
     FOR UPDATE;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Unknown excursion.'
            USING ERRCODE = '23503';
    END IF;

    -- RG7 : on ne réserve pas sa propre excursion.
    IF organizer = NEW.user_id THEN
        RAISE EXCEPTION 'Organizer cannot book their own excursion.'
            USING ERRCODE = '23514';
    END IF;

    -- RG5 : seules les réservations confirmées occupent des places.
    IF NEW.status = 'confirmee' THEN
        SELECT COALESCE(SUM(participants), 0)
          INTO taken
          FROM reservations
         WHERE excursion_id = NEW.excursion_id
           AND status = 'confirmee'
           AND id IS DISTINCT FROM NEW.id;

        IF taken + NEW.participants > seats THEN
            RAISE EXCEPTION 'Not enough seats available.'
                USING ERRCODE = '23514';
        END IF;
    END IF;

    RETURN NEW;
END;
$$;

CREATE TRIGGER reservation_business_rules
BEFORE INSERT OR UPDATE OF user_id, excursion_id, participants, status ON reservations
FOR EACH ROW EXECUTE FUNCTION check_reservation_rules();

-- Mot de passe de tous les comptes de test : TripMate2026!
INSERT INTO users (display_name, email, password_hash, role, registered_at) VALUES
    ('Nora El Fassi', 'nora@tripmate.test',
     '$argon2id$v=19$m=65536,t=4,p=1$QUJaa2lEREZjZVBtSWNGdQ$YVaRmn78ToIpi0oCew9URBan3FFadpGznuPAblRqNJE',
     'admin', CURRENT_TIMESTAMP - INTERVAL '140 days'),
    ('Salma Amrani', 'salma@tripmate.test',
     '$argon2id$v=19$m=65536,t=4,p=1$QUJaa2lEREZjZVBtSWNGdQ$YVaRmn78ToIpi0oCew9URBan3FFadpGznuPAblRqNJE',
     'member', CURRENT_TIMESTAMP - INTERVAL '110 days'),
    ('Youssef Bennis', 'youssef@tripmate.test',
     '$argon2id$v=19$m=65536,t=4,p=1$QUJaa2lEREZjZVBtSWNGdQ$YVaRmn78ToIpi0oCew9URBan3FFadpGznuPAblRqNJE',
     'member', CURRENT_TIMESTAMP - INTERVAL '95 days'),
    ('Lina Idrissi', 'lina@tripmate.test',
     '$argon2id$v=19$m=65536,t=4,p=1$QUJaa2lEREZjZVBtSWNGdQ$YVaRmn78ToIpi0oCew9URBan3FFadpGznuPAblRqNJE',
     'member', CURRENT_TIMESTAMP - INTERVAL '80 days'),
    ('Amine Alaoui', 'amine@tripmate.test',
     '$argon2id$v=19$m=65536,t=4,p=1$QUJaa2lEREZjZVBtSWNGdQ$YVaRmn78ToIpi0oCew9URBan3FFadpGznuPAblRqNJE',
     'member', CURRENT_TIMESTAMP - INTERVAL '60 days'),
    ('Hana Mansouri', 'hana@tripmate.test',
     '$argon2id$v=19$m=65536,t=4,p=1$QUJaa2lEREZjZVBtSWNGdQ$YVaRmn78ToIpi0oCew9URBan3FFadpGznuPAblRqNJE',
     'member', CURRENT_TIMESTAMP - INTERVAL '25 days'),
    ('Omar Naji', 'omar@tripmate.test',
     '$argon2id$v=19$m=65536,t=4,p=1$QUJaa2lEREZjZVBtSWNGdQ$YVaRmn78ToIpi0oCew9URBan3FFadpGznuPAblRqNJE',
     'member', CURRENT_TIMESTAMP - INTERVAL '12 days');

INSERT INTO destinations (name, country, description) VALUES
    ('Marrakech', 'Maroc', 'Médina, souks et jardins au pied de l''Atlas.'),
    ('Chefchaouen', 'Maroc', 'Ville bleue du Rif, ruelles et points de vue.'),
    ('Merzouga', 'Maroc', 'Portes du Sahara et dunes de l''Erg Chebbi.'),
    ('Essaouira', 'Maroc', 'Port atlantique, remparts et vent pour le kitesurf.'),
    ('Fès', 'Maroc', 'Médina médiévale, médersas et artisanat.'),
    ('Imlil', 'Maroc', 'Village de départ des randonnées vers le Toubkal.'),
    ('Agadir', 'Maroc', 'Station balnéaire, plage et corniche.'),
    ('Lisbonne', 'Portugal', 'Collines, tramways et belvédères sur le Tage.'),
    ('Barcelone', 'Espagne', 'Architecture moderniste et front de mer.'),
    ('Dakhla', 'Maroc', 'Lagune atlantique encore absente du catalogue.'),
    ('Tanger', 'Maroc', 'Détroit, kasbah et lumière du nord.'),
    ('Ouarzazate', 'Maroc', 'Kasbahs, cinéma et portes du désert.');

INSERT INTO excursions (title, description, starts_at, meeting_point, capacity, price, difficulty, organizer_id, image_path) VALUES
    ('Randonnée dans l''Atlas', 'Journée de marche entre villages berbères et terrasses cultivées.',
     CURRENT_DATE + 4 + TIME '07:30', 'Place du village d''Imlil', 12, 180.00, 'difficile', 2,
     '/public/images/excursions/atlas-hike.jpg'),
    ('Médina de Marrakech', 'Visite guidée des souks, de la Koutoubia et des jardins secrets.',
     CURRENT_DATE + 5 + TIME '09:00', 'Fontaine de la place Jemaa el-Fna', 16, 90.00, 'facile', 2,
     '/public/images/excursions/marrakech-medina.jpg'),
    ('Coucher de soleil à Essaouira', 'Balade sur les remparts puis thé face à l''océan.',
     CURRENT_DATE + 6 + TIME '16:00', 'Porte de la Marine', 14, 70.00, 'facile', 2,
     '/public/images/excursions/essaouira-sunset.jpg'),
    ('Dunes de Merzouga', 'Circuit 4x4, coucher de soleil et nuit en bivouac.',
     CURRENT_DATE + 8 + TIME '08:00', 'Parking de l''auberge Kasbah, Merzouga', 10, 420.00, 'intermediaire', 3,
     '/public/images/excursions/merzouga-dunes.jpg'),
    ('Chefchaouen la bleue', 'Découverte des ruelles, de la kasbah et du point de vue espagnol.',
     CURRENT_DATE + 9 + TIME '10:00', 'Place Outa el-Hammam', 15, 110.00, 'facile', 3,
     '/public/images/excursions/chefchaouen.jpg'),
    ('Fès culturelle', 'Médersas, tanneries et ateliers d''artisans dans la médina.',
     CURRENT_DATE + 11 + TIME '09:30', 'Bab Bou Jeloud', 12, 130.00, 'intermediaire', 3,
     '/public/images/excursions/fes-medina.jpg'),
    ('Plage et corniche d''Agadir', 'Matinée libre sur le sable puis déjeuner de poisson grillé.',
     CURRENT_DATE + 7 + TIME '10:00', 'Entrée de la marina d''Agadir', 20, 0.00, 'facile', 4,
     '/public/images/excursions/agadir-beach.jpg'),
    ('Surf débutant à Agadir', 'Initiation au surf avec moniteur, planche et combinaison fournies.',
     CURRENT_DATE + 10 + TIME '08:30', 'École de surf, plage d''Agadir', 8, 250.00, 'intermediaire', 4,
     '/public/images/excursions/agadir-surf.jpg'),
    ('Week-end à Lisbonne', 'Alfama, Belém et belvédères au fil des tramways.',
     CURRENT_DATE + 18 + TIME '09:00', 'Gare de Santa Apolónia', 12, 890.00, 'facile', 4,
     '/public/images/excursions/lisbon.jpg'),
    ('Barcelone moderniste', 'Sagrada Família, Passeig de Gràcia et front de mer.',
     CURRENT_DATE + 20 + TIME '10:00', 'Plaça de Catalunya', 14, 760.00, 'facile', 5,
     '/public/images/excursions/barcelona.jpg'),
    ('Tanger et le détroit', 'Kasbah, grottes d''Hercule et vue sur les deux continents.',
     CURRENT_DATE + 13 + TIME '09:00', 'Grand Socco', 16, 140.00, 'intermediaire', 5,
     '/public/images/excursions/tanger.jpg'),
    ('Nuit sous les étoiles', 'Bivouac dans les dunes, repas nomade et observation du ciel.',
     CURRENT_DATE + 15 + TIME '15:00', 'Auberge du désert, Merzouga', 8, 380.00, 'intermediaire', 5,
     '/public/images/excursions/desert-night.jpg'),
    ('Ascension vers le Toubkal', 'Trek d''approche jusqu''au refuge, rythme soutenu.',
     CURRENT_DATE + 21 + TIME '06:30', 'Bureau des guides d''Imlil', 6, 320.00, 'difficile', 2,
     '/public/images/excursions/toubkal-trek.jpg');

INSERT INTO excursion_destinations (excursion_id, destination_id) VALUES
    (1, 6), (1, 1),
    (2, 1),
    (3, 4),
    (4, 3), (4, 12),
    (5, 2),
    (6, 5),
    (7, 7),
    (8, 7),
    (9, 8),
    (10, 9),
    (11, 11),
    (12, 3),
    (13, 6), (13, 1);

INSERT INTO reservations (user_id, excursion_id, reserved_at, participants, status) VALUES
    (3, 1, CURRENT_TIMESTAMP - INTERVAL '6 days', 2, 'confirmee'),
    (4, 1, CURRENT_TIMESTAMP - INTERVAL '5 days', 1, 'confirmee'),
    (6, 2, CURRENT_TIMESTAMP - INTERVAL '4 days', 3, 'confirmee'),
    (7, 2, CURRENT_TIMESTAMP - INTERVAL '3 days', 2, 'en_attente'),
    (3, 3, CURRENT_TIMESTAMP - INTERVAL '8 days', 2, 'confirmee'),
    (4, 3, CURRENT_TIMESTAMP - INTERVAL '2 days', 1, 'annulee'),
    (2, 4, CURRENT_TIMESTAMP - INTERVAL '7 days', 2, 'confirmee'),
    (6, 4, CURRENT_TIMESTAMP - INTERVAL '4 days', 1, 'confirmee'),
    (4, 5, CURRENT_TIMESTAMP - INTERVAL '5 days', 2, 'confirmee'),
    (7, 5, CURRENT_TIMESTAMP - INTERVAL '3 days', 1, 'confirmee'),
    (2, 6, CURRENT_TIMESTAMP - INTERVAL '6 days', 1, 'confirmee'),
    (6, 7, CURRENT_TIMESTAMP - INTERVAL '2 days', 4, 'confirmee'),
    (3, 7, CURRENT_TIMESTAMP - INTERVAL '1 day', 2, 'confirmee'),
    (5, 8, CURRENT_TIMESTAMP - INTERVAL '3 days', 2, 'confirmee'),
    (7, 9, CURRENT_TIMESTAMP - INTERVAL '4 days', 1, 'confirmee'),
    (2, 10, CURRENT_TIMESTAMP - INTERVAL '5 days', 2, 'confirmee'),
    (6, 11, CURRENT_TIMESTAMP - INTERVAL '2 days', 2, 'confirmee'),
    (3, 13, CURRENT_TIMESTAMP - INTERVAL '9 days', 2, 'confirmee'),
    (4, 13, CURRENT_TIMESTAMP - INTERVAL '8 days', 2, 'confirmee'),
    (6, 13, CURRENT_TIMESTAMP - INTERVAL '7 days', 2, 'confirmee');

COMMIT;
