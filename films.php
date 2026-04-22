<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pdo = getDbConnection();

$genres = $pdo->query('SELECT id_genre, name FROM genre ORDER BY name')->fetchAll();
$halls = $pdo->query('SELECT id_hall, hall_number, format FROM cinema_hall ORDER BY hall_number')->fetchAll();
$ratings = $pdo->query('SELECT DISTINCT age_rating FROM film ORDER BY age_rating')->fetchAll(PDO::FETCH_COLUMN);

$genreId = isset($_GET['genre_id']) ? (int) $_GET['genre_id'] : 0;
$hallId = isset($_GET['hall_id']) ? (int) $_GET['hall_id'] : 0;
$ageRating = trim((string) ($_GET['age_rating'] ?? ''));
$titleQuery = trim((string) ($_GET['title'] ?? ''));
$sortBy = (string) ($_GET['sort_by'] ?? 'release_year');
$sortDirRaw = strtolower((string) ($_GET['sort_dir'] ?? 'asc'));
$onlyEvening = isset($_GET['only_evening']);
$successMessage = flashGet('success');
$errorMessage = flashGet('error');

$cartSeatKeysBySession = [];

foreach (getCartItems() as $cartItem) {
    $cartSessionId = (int) $cartItem['id_session'];

    if (!isset($cartSeatKeysBySession[$cartSessionId])) {
        $cartSeatKeysBySession[$cartSessionId] = [];
    }

    $cartSeatKeysBySession[$cartSessionId][makeSeatKey((int) $cartItem['row_number'], (int) $cartItem['seat_number'])] = true;
}

$sortColumns = [
    'title' => 'f.title',
    'release_year' => 'f.release_year',
    'ticket_price' => 'ms.ticket_price',
    'session_date' => 'ms.session_date',
];

if (!isset($sortColumns[$sortBy])) {
    $sortBy = 'release_year';
}

$sortDir = $sortDirRaw === 'desc' ? 'DESC' : 'ASC';

$sql = "
    SELECT
        f.id_film,
        f.title,
        f.duration,
        f.age_rating,
        f.release_year,
        f.poster_path,
        g.name AS genre_name,
        h.hall_number,
        h.capacity,
        h.format,
        h.screen_type,
        ms.id_session,
        ms.session_date,
        ms.session_time,
        ms.ticket_price,
        COUNT(t.id_ticket) AS booked_count
    FROM film AS f
    INNER JOIN genre AS g ON g.id_genre = f.id_genre
    INNER JOIN movie_session AS ms ON ms.id_film = f.id_film
    INNER JOIN cinema_hall AS h ON h.id_hall = ms.id_hall
    LEFT JOIN ticket AS t ON t.id_session = ms.id_session
";

$conditions = [];
$params = [];

if ($genreId > 0) {
    $conditions[] = 'g.id_genre = :genre_id';
    $params['genre_id'] = $genreId;
}

if ($hallId > 0) {
    $conditions[] = 'h.id_hall = :hall_id';
    $params['hall_id'] = $hallId;
}

if ($ageRating !== '') {
    $conditions[] = 'f.age_rating = :age_rating';
    $params['age_rating'] = $ageRating;
}

if ($onlyEvening) {
    $conditions[] = 'ms.session_time >= :evening_time';
    $params['evening_time'] = '18:00:00';
}

if ($conditions !== []) {
    $sql .= ' WHERE ' . implode(' AND ', $conditions);
}

$sql .= "
    GROUP BY
        f.id_film,
        f.title,
        f.duration,
        f.age_rating,
        f.release_year,
        f.poster_path,
        g.name,
        h.hall_number,
        h.capacity,
        h.format,
        h.screen_type,
        ms.id_session,
        ms.session_date,
        ms.session_time,
        ms.ticket_price";

$sql .= ' ORDER BY ' . $sortColumns[$sortBy] . ' ' . $sortDir . ', ms.session_time ASC, f.title ASC';

$stmt = $pdo->prepare($sql);

foreach ($params as $name => $value) {
    if (is_int($value)) {
        $stmt->bindValue(':' . $name, $value, PDO::PARAM_INT);
    } else {
        $stmt->bindValue(':' . $name, $value);
    }
}

$stmt->execute();
$rows = $stmt->fetchAll();

foreach ($rows as $index => $row) {
    $sessionId = (int) $row['id_session'];
    $cartReservedCount = isset($cartSeatKeysBySession[$sessionId]) ? count($cartSeatKeysBySession[$sessionId]) : 0;
    $rows[$index]['available_count'] = max(0, (int) $row['capacity'] - (int) $row['booked_count'] - $cartReservedCount);
}

if ($titleQuery !== '') {
    $rows = array_values(array_filter(
        $rows,
        static function (array $row) use ($titleQuery): bool {
            return matchesDemoSearchValue((string) $row['title'], $titleQuery);
        }
    ));
}

$pageTitle = 'Кинотеатр Аврора - Афиша и билеты';
$bodyClass = 'page-films';

require __DIR__ . '/includes/header.php';
?>
<section class="page-heading">
    <div>
        <p class="eyebrow">Афиша</p>
        <h1>Афиша и билеты</h1>
        <p class="lead">Выберите фильм, найдите удобный сеанс и сразу перейдите к выбору мест без отдельного шага с оформлением заказа.</p>
    </div>
</section>

<?php if ($successMessage !== ''): ?>
    <div class="flash success"><?= e($successMessage) ?></div>
<?php endif; ?>

<?php if ($errorMessage !== ''): ?>
    <div class="flash error"><?= e($errorMessage) ?></div>
<?php endif; ?>

<section class="card filter-card">
    <form method="get" class="filters-grid">
        <label>
            <span>Жанр</span>
            <select name="genre_id">
                <option value="0">Все жанры</option>
                <?php foreach ($genres as $genre): ?>
                    <option value="<?= e($genre['id_genre']) ?>" <?= selected($genreId, $genre['id_genre']) ?>>
                        <?= e(translateDemoValue((string) $genre['name'])) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>
            <span>Зал</span>
            <select name="hall_id">
                <option value="0">Все залы</option>
                <?php foreach ($halls as $hall): ?>
                    <option value="<?= e($hall['id_hall']) ?>" <?= selected($hallId, $hall['id_hall']) ?>>
                        Зал <?= e($hall['hall_number']) ?> / <?= e(translateDemoValue((string) $hall['format'])) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>
            <span>Возрастной рейтинг</span>
            <select name="age_rating">
                <option value="">Все рейтинги</option>
                <?php foreach ($ratings as $rating): ?>
                    <option value="<?= e($rating) ?>" <?= selected($ageRating, $rating) ?>>
                        <?= e($rating) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>
            <span>Название фильма</span>
            <input type="text" name="title" value="<?= e($titleQuery) ?>" placeholder="Например, Интерстеллар">
        </label>

        <label>
            <span>Сортировать по</span>
            <select name="sort_by">
                <option value="release_year" <?= selected($sortBy, 'release_year') ?>>Году выпуска</option>
                <option value="title" <?= selected($sortBy, 'title') ?>>Названию</option>
                <option value="ticket_price" <?= selected($sortBy, 'ticket_price') ?>>Цене билета</option>
                <option value="session_date" <?= selected($sortBy, 'session_date') ?>>Дате сеанса</option>
            </select>
        </label>

        <fieldset class="choice-group">
            <legend>Направление сортировки</legend>
            <label class="inline-choice">
                <input type="radio" name="sort_dir" value="asc" <?= checked($sortDir === 'ASC') ?>>
                <span>По возрастанию</span>
            </label>
            <label class="inline-choice">
                <input type="radio" name="sort_dir" value="desc" <?= checked($sortDir === 'DESC') ?>>
                <span>По убыванию</span>
            </label>
        </fieldset>

        <label class="checkbox-line">
            <input type="checkbox" name="only_evening" value="1" <?= checked($onlyEvening) ?>>
            <span>Показывать только вечерние сеансы после 18:00</span>
        </label>

        <div class="actions-row">
            <button class="button" type="submit">Применить фильтры</button>
            <a class="button secondary" href="films.php">Сбросить</a>
        </div>
    </form>
</section>

<section class="results-meta" id="sessions">
    <p>Найдено сеансов: <strong><?= e((string) count($rows)) ?></strong></p>
    <p>Покупка начинается здесь: выберите подходящий сеанс и откройте схему зала.</p>
</section>

<section class="table-wrap">
    <table class="data-table">
        <colgroup>
            <col class="films-col-poster">
            <col class="films-col-title">
            <col class="films-col-genre">
            <col class="films-col-duration">
            <col class="films-col-age">
            <col class="films-col-hall-format">
            <col class="films-col-session">
            <col class="films-col-price">
            <col class="films-col-availability">
            <col class="films-col-action">
        </colgroup>
        <thead>
        <tr>
            <th>Постер</th>
            <th>Фильм</th>
            <th>Жанр</th>
            <th>Длит.</th>
            <th>Возраст</th>
            <th>Зал и формат</th>
            <th>Сеанс</th>
            <th class="session-price-col">Цена</th>
            <th class="session-availability-col">Мест</th>
            <th class="session-action-col">Купить</th>
        </tr>
        </thead>
        <tbody>
        <?php if ($rows === []): ?>
            <tr>
                <td colspan="10" class="empty-state">По выбранным фильтрам сеансы не найдены.</td>
            </tr>
        <?php else: ?>
            <?php foreach ($rows as $row): ?>
                <?php $availableCount = (int) $row['available_count']; ?>
                <tr>
                    <td>
                        <button
                            class="poster-preview-button"
                            type="button"
                            data-poster-src="<?= e((string) $row['poster_path']) ?>"
                            data-poster-title="<?= e(translateDemoValue((string) $row['title'])) ?>"
                            style="padding: 0; border: 0; outline: none; background: transparent; box-shadow: none; appearance: none; -webkit-appearance: none; overflow: hidden; line-height: 0;"
                        >
                            <img class="poster" src="<?= e((string) $row['poster_path']) ?>" alt="<?= e(translateDemoValue((string) $row['title'])) ?>" loading="lazy" style="display: block; border: 0; outline: none; background: transparent; box-shadow: none; border-radius: 12px;">
                        </button>
                    </td>
                    <td>
                        <strong><?= e(translateDemoValue((string) $row['title'])) ?></strong>
                        <span class="films-table-meta"><?= e($row['release_year']) ?> год</span>
                    </td>
                    <td><?= e(translateDemoValue((string) $row['genre_name'])) ?></td>
                    <td><?= e($row['duration']) ?> мин</td>
                    <td><?= e($row['age_rating']) ?></td>
                    <td>
                        <strong>Зал <?= e($row['hall_number']) ?></strong>
                        <span class="films-table-meta"><?= e(translateDemoValue((string) $row['format'])) ?>, <?= e(translateDemoValue((string) $row['screen_type'])) ?></span>
                        <span class="films-table-meta"><?= e($row['capacity']) ?> мест</span>
                    </td>
                    <td>
                        <strong><?= e(formatDateRu((string) $row['session_date'])) ?></strong>
                        <span class="films-table-meta"><?= e(formatTimeShort((string) $row['session_time'])) ?></span>
                    </td>
                    <td class="session-price-col"><?= e(number_format((float) $row['ticket_price'], 2, ',', ' ')) ?> руб.</td>
                    <td class="session-availability-col"><?= e((string) $availableCount) ?></td>
                    <td class="session-action-col">
                        <?php if ($availableCount > 0): ?>
                            <a class="button small session-action-button" href="seat_selection.php?id_session=<?= e((string) $row['id_session']) ?>">Купить</a>
                        <?php else: ?>
                            <span class="pill pill-dark session-action-placeholder">Нет мест</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</section>

<div
    id="posterModal"
    hidden
    aria-hidden="true"
    style="position: fixed; inset: 0; z-index: 2000; display: none; align-items: center; justify-content: center; padding: 18px; background: rgba(29, 20, 13, 0.84);"
>
    <div
        style="position: relative; display: flex; flex-direction: column; align-items: center; gap: 10px; width: auto; max-width: 96vw; max-height: 94vh; padding: 24px 24px 14px; border-radius: 24px; background: #fffaf5; box-shadow: 0 26px 60px rgba(29, 20, 13, 0.32);"
    >
        <button
            type="button"
            data-poster-close
            aria-label="Закрыть"
            style="position: absolute; top: 12px; right: 12px; width: 46px; height: 46px; border: 0; border-radius: 999px; background: rgba(143, 45, 31, 0.12); color: #8f2d1f; font-size: 30px; line-height: 1; cursor: pointer;"
        >&times;</button>
        <img
            id="posterModalImage"
            src=""
            alt=""
            style="display: block; width: auto; max-width: min(92vw, 1200px); height: min(80vh, 1200px); max-height: 80vh; object-fit: contain; border-radius: 18px; background: #fcf8f3;"
        >
        <p
            id="posterModalTitle"
            style="margin: 0; font-family: 'Palatino Linotype', Georgia, serif; font-size: 1.4rem; line-height: 1.2; text-align: center;"
        ></p>
    </div>
</div>

<script>
    (function () {
        var modal = document.getElementById('posterModal');
        var modalImage = document.getElementById('posterModalImage');
        var modalTitle = document.getElementById('posterModalTitle');
        var triggers = document.querySelectorAll('.poster-preview-button');
        var closeButton = document.querySelector('[data-poster-close]');

        if (!modal || !modalImage || !modalTitle || triggers.length === 0) {
            return;
        }

        function closeModal() {
            modal.style.display = 'none';
            modal.hidden = true;
            modal.setAttribute('aria-hidden', 'true');
            modalImage.setAttribute('src', '');
            document.body.style.overflow = '';
        }

        function openModal(src, title) {
            modalImage.src = src;
            modalImage.alt = title;
            modalTitle.textContent = title;
            modal.hidden = false;
            modal.style.display = 'flex';
            modal.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
        }

        for (var i = 0; i < triggers.length; i++) {
            triggers[i].addEventListener('click', function () {
                openModal(this.getAttribute('data-poster-src') || '', this.getAttribute('data-poster-title') || '');
            });
        }

        if (closeButton) {
            closeButton.addEventListener('click', closeModal);
        }

        modal.addEventListener('click', function (event) {
            if (event.target === modal) {
                closeModal();
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !modal.hidden) {
                closeModal();
            }
        });
    })();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
