DROP DATABASE IF EXISTS cinema_lab3;
CREATE DATABASE cinema_lab3
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE cinema_lab3;

CREATE TABLE genre (
    id_genre INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL,
    description VARCHAR(255) NOT NULL
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

CREATE TABLE film (
    id_film INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(120) NOT NULL,
    duration SMALLINT UNSIGNED NOT NULL,
    age_rating VARCHAR(10) NOT NULL,
    release_year YEAR NOT NULL,
    poster_path VARCHAR(255) NOT NULL,
    id_genre INT UNSIGNED NOT NULL,
    CONSTRAINT fk_film_genre
        FOREIGN KEY (id_genre) REFERENCES genre(id_genre)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cinema_hall (
    id_hall INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    hall_number TINYINT UNSIGNED NOT NULL,
    capacity SMALLINT UNSIGNED NOT NULL,
    format VARCHAR(30) NOT NULL,
    screen_type VARCHAR(40) NOT NULL,
    UNIQUE KEY uq_hall_number (hall_number)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

CREATE TABLE movie_session (
    id_session INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    session_date DATE NOT NULL,
    session_time TIME NOT NULL,
    ticket_price DECIMAL(10,2) NOT NULL,
    id_film INT UNSIGNED NOT NULL,
    id_hall INT UNSIGNED NOT NULL,
    KEY idx_session_film (id_film),
    KEY idx_session_hall (id_hall),
    KEY idx_session_date (session_date, session_time),
    CONSTRAINT fk_session_film
        FOREIGN KEY (id_film) REFERENCES film(id_film)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_session_hall
        FOREIGN KEY (id_hall) REFERENCES cinema_hall(id_hall)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

CREATE TABLE visitor (
    id_visitor INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    surname VARCHAR(80) NOT NULL,
    name VARCHAR(80) NOT NULL,
    patronymic VARCHAR(80) NULL,
    phone_number VARCHAR(25) NOT NULL,
    email VARCHAR(120) NOT NULL,
    UNIQUE KEY uq_visitor_email (email)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

CREATE TABLE purchase (
    id_purchase INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    purchase_datetime DATETIME NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    id_visitor INT UNSIGNED NOT NULL,
    KEY idx_purchase_visitor (id_visitor),
    CONSTRAINT fk_purchase_visitor
        FOREIGN KEY (id_visitor) REFERENCES visitor(id_visitor)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ticket (
    id_ticket INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    row_number TINYINT UNSIGNED NOT NULL,
    seat_number TINYINT UNSIGNED NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    id_purchase INT UNSIGNED NOT NULL,
    id_session INT UNSIGNED NOT NULL,
    KEY idx_ticket_purchase (id_purchase),
    KEY idx_ticket_session (id_session),
    UNIQUE KEY uq_ticket_seat (id_session, row_number, seat_number),
    CONSTRAINT fk_ticket_purchase
        FOREIGN KEY (id_purchase) REFERENCES purchase(id_purchase)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT fk_ticket_session
        FOREIGN KEY (id_session) REFERENCES movie_session(id_session)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

CREATE TABLE temp_film_memory (
    id_film_memory INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(120) NOT NULL,
    genre_name VARCHAR(80) NOT NULL,
    duration SMALLINT UNSIGNED NOT NULL,
    age_rating VARCHAR(10) NOT NULL,
    release_year YEAR NOT NULL,
    poster_path VARCHAR(255) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'draft',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_film_memory_status (status)
) ENGINE=MEMORY
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;
