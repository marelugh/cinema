<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pdo = getDbConnection();

$stats = [
    'films' => (int) $pdo->query('SELECT COUNT(*) FROM film')->fetchColumn(),
    'halls' => (int) $pdo->query('SELECT COUNT(*) FROM cinema_hall')->fetchColumn(),
    'sessions' => (int) $pdo->query('SELECT COUNT(*) FROM movie_session')->fetchColumn(),
    'min_price' => (float) $pdo->query('SELECT MIN(ticket_price) FROM movie_session')->fetchColumn(),
];

$featuredFilms = $pdo->query(
    "SELECT
        f.id_film,
        f.title,
        f.duration,
        f.age_rating,
        f.release_year,
        f.poster_path,
        g.name AS genre_name,
        MIN(TIMESTAMP(ms.session_date, ms.session_time)) AS next_session_at,
        MIN(ms.ticket_price) AS min_ticket_price
    FROM film AS f
    INNER JOIN genre AS g ON g.id_genre = f.id_genre
    LEFT JOIN movie_session AS ms ON ms.id_film = f.id_film
    GROUP BY f.id_film, f.title, f.duration, f.age_rating, f.release_year, f.poster_path, g.name
    ORDER BY COALESCE(MIN(TIMESTAMP(ms.session_date, ms.session_time)), '9999-12-31 23:59:59') ASC, f.title ASC
    LIMIT 6"
)->fetchAll();

$nextSessions = $pdo->query(
    "SELECT
        f.title,
        f.age_rating,
        h.hall_number,
        h.format,
        ms.session_date,
        ms.session_time,
        ms.ticket_price
    FROM movie_session AS ms
    INNER JOIN film AS f ON f.id_film = ms.id_film
    INNER JOIN cinema_hall AS h ON h.id_hall = ms.id_hall
    ORDER BY ms.session_date ASC, ms.session_time ASC, f.title ASC
    LIMIT 5"
)->fetchAll();

$halls = $pdo->query(
    'SELECT hall_number, format, screen_type, capacity FROM cinema_hall ORDER BY hall_number ASC'
)->fetchAll();

$heroSession = $nextSessions[0] ?? null;

$pageTitle = 'Кинотеатр Аврора';

require __DIR__ . '/includes/header.php';
?>
<section class="home-hero">
    <div class="home-hero-copy">
        <p class="eyebrow">Кинотеатр Аврора</p>
        <h1>Кино на каждый вечер: премьеры, классика и удобное расписание</h1>
        <p class="lead">
            Уютный городской кинотеатр с современными залами, понятной афишей и сеансами
            на ближайшие дни. На сайте можно посмотреть фильмы в прокате, выбрать удобный
            сеанс, оформить билет, открыть галерею постеров и сохранить покупки в личном кабинете.
        </p>

        <div class="hero-actions">
            <a class="button" href="films.php">Открыть афишу</a>
            <a class="button secondary" href="films.php#sessions">Купить билет</a>
            <a class="button tertiary" href="<?= isAuthenticated() ? 'profile.php' : 'login.php' ?>">
                <?= isAuthenticated() ? 'Личный кабинет' : 'Войти' ?>
            </a>
        </div>

        <div class="hero-stats">
            <div class="stat-chip">
                <strong><?= e((string) $stats['films']) ?></strong>
                <span>фильмов в афише</span>
            </div>
            <div class="stat-chip">
                <strong><?= e((string) $stats['halls']) ?></strong>
                <span>зала для разных форматов</span>
            </div>
            <div class="stat-chip">
                <strong><?= e((string) $stats['sessions']) ?></strong>
                <span>сеансов на ближайшие даты</span>
            </div>
            <div class="stat-chip">
                <strong>от <?= e(number_format($stats['min_price'], 0, ',', ' ')) ?> ₽</strong>
                <span>стоимость билета</span>
            </div>
        </div>
    </div>

    <aside class="hero-panel">
        <p class="panel-kicker">Ближайший сеанс</p>
        <?php if ($heroSession !== null): ?>
            <h2><?= e(translateDemoValue((string) $heroSession['title'])) ?></h2>
            <p class="panel-time">
                <?= e(formatDateRu((string) $heroSession['session_date'])) ?>
                в <?= e(formatTimeShort((string) $heroSession['session_time'])) ?>
            </p>
            <div class="panel-price"><?= e(number_format((float) $heroSession['ticket_price'], 0, ',', ' ')) ?> ₽</div>
            <ul class="panel-list">
                <li>Зал <?= e($heroSession['hall_number']) ?>, формат <?= e(translateDemoValue((string) $heroSession['format'])) ?></li>
                <li>Возрастное ограничение: <?= e($heroSession['age_rating']) ?></li>
                <li>Билеты доступны на ближайшие даты без длинного поиска по расписанию</li>
            </ul>
            <a class="button" href="films.php#sessions">Выбрать сеанс</a>
        <?php else: ?>
            <h2>Сеансы скоро появятся</h2>
            <p class="lead">Расписание обновляется. Загляните в афишу чуть позже.</p>
        <?php endif; ?>
    </aside>
</section>

<section class="home-grid">
    <article class="info-panel about-panel">
        <p class="eyebrow">О кинотеатре</p>
        <h2>Спокойная атмосфера и понятная афиша без лишнего шума</h2>
        <p>
            "Аврора" сделана как городской кинотеатр на каждый день: здесь удобно выбрать
            фильм, заранее посмотреть формат зала и быстро сориентироваться по времени сеанса.
        </p>
        <div class="feature-pills">
            <span>Ежедневно с 10:00 до 23:30</span>
            <span>Форматы IMAX, 2D и премиум-зал</span>
            <span>Личный кабинет и история покупок</span>
        </div>
    </article>

    <article class="info-panel halls-panel">
        <p class="eyebrow">Залы</p>
        <h2>Выберите привычный формат просмотра</h2>
        <div class="hall-list">
            <?php if ($halls === []): ?>
                <div class="hall-card">
                    <strong>Информация о залах появится позже</strong>
                    <p>Мы обновим этот раздел сразу после загрузки данных по кинотеатру.</p>
                </div>
            <?php else: ?>
                <?php foreach ($halls as $hall): ?>
                    <div class="hall-card">
                        <strong>Зал <?= e($hall['hall_number']) ?></strong>
                        <span><?= e(translateDemoValue((string) $hall['format'])) ?></span>
                        <p><?= e(translateDemoValue((string) $hall['screen_type'])) ?> экран, <?= e($hall['capacity']) ?> мест</p>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </article>
</section>

<section class="home-section" id="movies">
    <div class="section-head">
        <div>
            <p class="eyebrow">Афиша</p>
            <h2>Фильмы в прокате</h2>
        </div>
        <a class="button secondary" href="films.php">Вся афиша и билеты</a>
    </div>

    <div class="show-grid">
        <?php if ($featuredFilms === []): ?>
            <article class="show-card">
                <div class="show-body">
                    <h3>Афиша скоро появится</h3>
                    <p class="show-note">Как только фильмы будут добавлены в базу, они появятся на этой странице автоматически.</p>
                </div>
            </article>
        <?php else: ?>
            <?php foreach ($featuredFilms as $film): ?>
                <article class="show-card">
                    <img class="show-poster" src="<?= e((string) $film['poster_path']) ?>" alt="<?= e(translateDemoValue((string) $film['title'])) ?>">
                    <div class="show-body">
                        <div class="show-topline">
                            <span class="pill"><?= e(translateDemoValue((string) $film['genre_name'])) ?></span>
                            <span class="pill pill-dark"><?= e($film['age_rating']) ?></span>
                        </div>
                        <h3><?= e(translateDemoValue((string) $film['title'])) ?></h3>
                        <p class="show-meta">
                            <?= e((string) $film['release_year']) ?> год · <?= e((string) $film['duration']) ?> мин
                        </p>
                        <?php if (!empty($film['next_session_at'])): ?>
                            <p class="show-note">Ближайший показ: <?= e(formatDateTimeRu((string) $film['next_session_at'])) ?></p>
                            <p class="show-price">от <?= e(number_format((float) $film['min_ticket_price'], 0, ',', ' ')) ?> ₽</p>
                        <?php else: ?>
                            <p class="show-note">Расписание скоро обновится</p>
                        <?php endif; ?>
                        <a class="button tertiary small" href="films.php">Смотреть сеансы</a>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

<section class="home-section">
    <div class="section-head">
        <div>
            <p class="eyebrow">Расписание</p>
            <h2>Ближайшие сеансы</h2>
        </div>
        <a class="button secondary" href="films.php#sessions">Перейти к выбору билетов</a>
    </div>

    <div class="session-grid">
        <?php if ($nextSessions === []): ?>
            <article class="session-card-home">
                <p class="session-date">Расписание</p>
                <h3>Сеансы скоро появятся</h3>
                <p class="session-meta">Этот блок заполнится автоматически, когда в базе появятся новые показы.</p>
            </article>
        <?php else: ?>
            <?php foreach ($nextSessions as $session): ?>
                <article class="session-card-home">
                    <p class="session-date"><?= e(formatDateRu((string) $session['session_date'])) ?></p>
                    <h3><?= e(translateDemoValue((string) $session['title'])) ?></h3>
                    <p class="session-time"><?= e(formatTimeShort((string) $session['session_time'])) ?> · Зал <?= e($session['hall_number']) ?></p>
                    <p class="session-meta"><?= e(translateDemoValue((string) $session['format'])) ?> · <?= e($session['age_rating']) ?></p>
                    <strong><?= e(number_format((float) $session['ticket_price'], 0, ',', ' ')) ?> ₽</strong>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
