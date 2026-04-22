USE cinema_lab3;

-- Полный многотабличный вывод с сортировкой по возрастанию
SELECT
    f.title,
    f.release_year,
    f.duration,
    f.age_rating,
    g.name AS genre_name,
    h.hall_number,
    h.format,
    ms.session_date,
    ms.session_time,
    ms.ticket_price
FROM film AS f
JOIN genre AS g ON g.id_genre = f.id_genre
JOIN movie_session AS ms ON ms.id_film = f.id_film
JOIN cinema_hall AS h ON h.id_hall = ms.id_hall
ORDER BY f.release_year ASC, f.title ASC;

-- Полный многотабличный вывод с сортировкой по убыванию
SELECT
    f.title,
    f.release_year,
    f.duration,
    f.age_rating,
    g.name AS genre_name,
    h.hall_number,
    h.format,
    ms.session_date,
    ms.session_time,
    ms.ticket_price
FROM film AS f
JOIN genre AS g ON g.id_genre = f.id_genre
JOIN movie_session AS ms ON ms.id_film = f.id_film
JOIN cinema_hall AS h ON h.id_hall = ms.id_hall
ORDER BY f.release_year DESC, f.title DESC;

-- Пример фильтра
SELECT
    f.title,
    g.name AS genre_name,
    h.hall_number,
    ms.session_date,
    ms.session_time,
    ms.ticket_price
FROM film AS f
JOIN genre AS g ON g.id_genre = f.id_genre
JOIN movie_session AS ms ON ms.id_film = f.id_film
JOIN cinema_hall AS h ON h.id_hall = ms.id_hall
WHERE g.name = 'Научная фантастика'
  AND ms.session_time >= '18:00:00'
ORDER BY ms.ticket_price DESC;

-- Примеры CRUD для таблицы MEMORY
INSERT INTO temp_film_memory
    (title, genre_name, duration, age_rating, release_year, poster_path, status)
VALUES
    ('Шерлок Холмс', 'Детектив', 128, '12+', 2009, 'assets/images/posters/sherlock_holmes.svg', 'draft');

UPDATE temp_film_memory
SET status = 'ready',
    release_year = 2010
WHERE id_film_memory = 1;

DELETE FROM temp_film_memory
WHERE id_film_memory = 2;
