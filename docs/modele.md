# Modèle de données TripMate

## MCD / ERD

![Modèle entité-association TripMate](erd.png)

### Cardinalités

- Un utilisateur organise **0,N** excursions. Une excursion est organisée par **1,1** utilisateur. *(RG1)*
- Une excursion concerne **1,N** destinations. Une destination figure dans **0,N** excursions. *(RG2)*
- Un utilisateur effectue **0,N** réservations. Une excursion reçoit **0,N** réservations. *(RG3)*
- Une réservation concerne **1,1** membre et **1,1** excursion.

La relation **Many-to-Many** entre excursion et destination est représentée par l'entité associative `EXCURSION_DESTINATION`.

## Modèle relationnel

```
users (
  id PK,
  display_name,
  email UK,
  password_hash,
  role,
  registered_at
)

destinations (
  id PK,
  name UK,
  country,
  description
)

excursions (
  id PK,
  title,
  description,
  starts_at,
  meeting_point,
  capacity,
  price,
  difficulty,
  organizer_id FK → users.id,
  image_path
)

excursion_destinations (
  excursion_id FK → excursions.id,
  destination_id FK → destinations.id,
  PK (excursion_id, destination_id)
)

reservations (
  id PK,
  user_id FK → users.id,
  excursion_id FK → excursions.id,
  reserved_at,
  participants,
  status
)
```

La table `excursion_destinations` est indispensable : une clé étrangère unique dans `excursions` ne pourrait stocker qu'une seule destination.

## Choix RG13

La suppression d'un utilisateur **supprime en cascade** les excursions qu'il organise. Une excursion ne peut pas exister sans organisateur (RG1). Les réservations et les liens vers les destinations de ces excursions disparaissent aussi (RG12). Les destinations elles-mêmes restent en base.

Les réservations faites par l'utilisateur sur les excursions des autres sont également supprimées avec son compte.
