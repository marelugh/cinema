USE cinema_lab3;

INSERT INTO genre (name, description) VALUES
('Научная фантастика', 'Истории о будущих технологиях, космосе и альтернативных мирах.'),
('Драма', 'Эмоциональные истории, сосредоточенные на героях и отношениях.'),
('Комедия', 'Легкие фильмы, созданные для развлечения и смеха зрителей.'),
('Анимация', 'Анимационные фильмы для семейной и широкой аудитории.'),
('Детектив', 'Истории, построенные вокруг расследования и тайны.');

INSERT INTO film (title, duration, age_rating, release_year, poster_path, id_genre) VALUES
('Дюна: Часть вторая', 166, '12+', 2024, 'assets/images/posters/dune.svg', 1),
('Интерстеллар', 169, '12+', 2014, 'assets/images/posters/interstellar.svg', 1),
('Зеленая книга', 130, '16+', 2018, 'assets/images/posters/green_book.svg', 2),
('Отель "Гранд Будапешт"', 100, '16+', 2014, 'assets/images/posters/grand_budapest.svg', 3),
('Унесенные призраками', 125, '6+', 2001, 'assets/images/posters/spirited_away.svg', 4),
('Шерлок Холмс', 128, '12+', 2009, 'assets/images/posters/sherlock_holmes.svg', 5);

INSERT INTO cinema_hall (hall_number, capacity, format, screen_type) VALUES
(1, 180, 'IMAX', 'Лазерный'),
(2, 120, '2D', 'Классический'),
(3, 90, 'Премиум', 'Серебряный экран');

INSERT INTO movie_session (session_date, session_time, ticket_price, id_film, id_hall) VALUES
('2026-03-23', '18:00:00', 450.00, 1, 1),
('2026-03-24', '21:00:00', 500.00, 1, 2),
('2026-03-23', '20:30:00', 420.00, 2, 1),
('2026-03-24', '17:30:00', 350.00, 3, 3),
('2026-03-25', '14:00:00', 300.00, 5, 2),
('2026-03-25', '19:15:00', 380.00, 4, 3),
('2026-03-26', '20:00:00', 520.00, 6, 1),
('2026-03-26', '16:45:00', 480.00, 2, 2),
('2026-03-27', '13:00:00', 330.00, 3, 2),
('2026-03-27', '18:30:00', 400.00, 4, 1);

INSERT INTO visitor (surname, name, patronymic, phone_number, email) VALUES
('Иванов', 'Павел', 'Сергеевич', '+7-999-100-10-10', 'pavel.ivanov@example.com'),
('Петрова', 'Анна', 'Владимировна', '+7-999-200-20-20', 'anna.petrova@example.com'),
('Сидоров', 'Никита', 'Олегович', '+7-999-300-30-30', 'nikita.sidorov@example.com');

INSERT INTO purchase (purchase_datetime, total_amount, id_visitor) VALUES
('2026-03-20 10:15:00', 900.00, 1),
('2026-03-21 13:40:00', 350.00, 2),
('2026-03-21 16:05:00', 1040.00, 3);

INSERT INTO ticket (row_number, seat_number, price, id_purchase, id_session) VALUES
(3, 5, 450.00, 1, 1),
(3, 6, 450.00, 1, 1),
(5, 8, 350.00, 2, 4),
(7, 10, 520.00, 3, 7),
(7, 11, 520.00, 3, 7);

INSERT INTO temp_film_memory (title, genre_name, duration, age_rating, release_year, poster_path, status) VALUES
('Интерстеллар', 'Научная фантастика', 169, '12+', 2014, 'assets/images/posters/interstellar.svg', 'ready'),
('Унесенные призраками', 'Анимация', 125, '6+', 2001, 'assets/images/posters/spirited_away.svg', 'draft');
