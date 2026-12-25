CREATE DATABASE IF NOT EXISTS covoitgo
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE covoitgo;

DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS reservations;
DROP TABLE IF EXISTS trips;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
  id_user  INT AUTO_INCREMENT PRIMARY KEY,
  name     VARCHAR(100) NOT NULL,
  email    VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  type     ENUM('conducteur','passager')
);

CREATE TABLE trips (
  id_trip       INT AUTO_INCREMENT PRIMARY KEY,
  id_conducteur INT NOT NULL,
  depart_city   VARCHAR(100) NOT NULL,
  arrival_city  VARCHAR(100) NOT NULL,
  hour_trip     TIME NOT NULL,
  date_trip     DATE NOT NULL,
  price         DECIMAL(10,2) NOT NULL,
  dispo_seats   INT NOT NULL,
  status        ENUM('open','full','cancelled') NOT NULL DEFAULT 'open',

  FOREIGN KEY (id_conducteur) REFERENCES users(id_user)
);

CREATE TABLE reservations (
  id_reservation   INT AUTO_INCREMENT PRIMARY KEY,
  id_passager      INT NOT NULL,
  id_trip          INT NOT NULL,
  nb_places        INT NOT NULL,
  status           ENUM('en_attente','confirmee','annulee') NOT NULL DEFAULT 'en_attente',
  date_reservation DATETIME NOT NULL,

  FOREIGN KEY (id_passager) REFERENCES users(id_user),
  FOREIGN KEY (id_trip)     REFERENCES trips(id_trip)
);

CREATE TABLE reviews (
  id_review      INT AUTO_INCREMENT PRIMARY KEY,
  id_reservation INT NOT NULL UNIQUE,
  note           INT NOT NULL,
  avis           TEXT NOT NULL,
  date_review    DATETIME NOT NULL,

  FOREIGN KEY (id_reservation) REFERENCES reservations(id_reservation)
);

INSERT INTO users (id_user, name, email, password, type) VALUES
(1, 'Yassine El Amrani', 'yassine@demo.com', 'password1', 'conducteur'),
(2, 'Salma Benali',      'salma@demo.com',   'password2', 'passager'),
(3, 'Omar Idrissi',      'omar@demo.com',    'password3', 'conducteur'),
(4, 'Sara Lahlou',       'sara@demo.com',    'password4', 'passager'),
(5, 'Mehdi Alaoui',      'mehdi@demo.com',   'password5', 'passager');

INSERT INTO trips (id_trip, id_conducteur, depart_city, arrival_city, hour_trip, date_trip, price, dispo_seats, status) VALUES
(1, 1, 'Rabat',      'Casablanca', '09:00:00', '2027-01-05',  40.00, 4, 'open'),
(2, 1, 'Rabat',      'Fès',        '08:30:00', '2026-12-15',  60.00, 3, 'full'),
(3, 3, 'Casablanca', 'Marrakech',  '14:00:00', '2027-01-12', 120.00, 5, 'open'),
(4, 3, 'Rabat',      'Tanger',     '07:00:00', '2026-12-10',  90.00, 2, 'full'),
(5, 1, 'Casablanca', 'Rabat',      '18:00:00', '2027-01-02',  35.00, 3, 'open'),
(6, 3, 'Fès',        'Rabat',      '10:00:00', '2027-01-20',  55.00, 4, 'open');

INSERT INTO reservations (id_reservation, id_passager, id_trip, nb_places, status, date_reservation) VALUES
(1, 2, 2, 1, 'confirmee',  '2026-12-05 10:00:00'),
(2, 4, 2, 2, 'confirmee',  '2026-12-06 11:00:00'),
(3, 5, 4, 1, 'confirmee',  '2026-11-30 09:00:00'),
(4, 2, 1, 2, 'en_attente', '2026-12-20 15:00:00'),
(5, 4, 3, 1, 'en_attente', '2026-12-19 15:00:00'),
(6, 5, 5, 1, 'annulee',    '2026-12-18 15:00:00'),
(7, 2, 6, 1, 'en_attente', '2026-12-21 15:00:00'),
(8, 4, 4, 1, 'confirmee',  '2026-11-28 09:00:00');

INSERT INTO reviews (id_review, id_reservation, note, avis, date_review) VALUES
(1, 1, 5, 'Très bon trajet, conducteur ponctuel.', '2026-12-17 10:00:00'),
(2, 2, 4, 'Voiture propre et ambiance sympa.',     '2026-12-18 10:00:00'),
(3, 3, 5, 'Rapide et confortable. Je recommande.', '2026-12-13 10:00:00');