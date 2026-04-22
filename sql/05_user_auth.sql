USE cinema_lab3;

CREATE TABLE IF NOT EXISTS site_user (
    id_user INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    login VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    registration_date DATE NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    id_visitor INT UNSIGNED NOT NULL UNIQUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_site_user_visitor
        FOREIGN KEY (id_visitor) REFERENCES visitor(id_visitor)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

INSERT INTO visitor (surname, name, patronymic, phone_number, email)
SELECT 'Демо', 'Пользователь', NULL, 'не указан', 'demo@example.com'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1
    FROM visitor
    WHERE email = 'demo@example.com'
);

INSERT INTO site_user (login, password_hash, registration_date, email, id_visitor)
SELECT
    'demo',
    '$2y$10$rubMe9ziUQgh1pch8SmKPutbOEYab.7SXZuB7Zxxy9OTYfofjoIuO',
    '2026-03-22',
    'demo@example.com',
    v.id_visitor
FROM visitor AS v
WHERE v.email = 'demo@example.com'
  AND NOT EXISTS (
      SELECT 1
      FROM site_user
      WHERE login = 'demo' OR email = 'demo@example.com'
  );
