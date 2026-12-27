# CovoitGo

Application web de covoiturage développée avec PHP, MySQLi et Docker.

## But du projet
Permettre à des conducteurs de publier leurs trajets et à des passagers de réserver des places, avec gestion des réservations et dépôt d'avis.

## Technologies
- PHP 8.2 (MySQLi)
- MySQL 8.0
- Docker / Docker Compose
- HTML / CSS

## Structure du projet
CovoitGo/
├── assets/
│   └── styles.css
├── config/
│   └── db.php
├── db/
│   ├── base.sql
│   └── utf8.cnf
├── account.php
├── driver.php
├── index.php
├── passenger.php
├── docker-compose.yml
├── Dockerfile
├── .env.example
└── .gitignore

## Base de données
Base : `covoitgo` (4 tables)
- `users` : id_user, name, email, password, type (conducteur / passager)
- `trips` : id_trip, id_conducteur, depart_city, arrival_city, hour_trip, date_trip, price, dispo_seats, status
- `reservations` : id_reservation, id_passager, id_trip, nb_places, status, date_reservation
- `reviews` : id_review, id_reservation, note, avis, date_review
