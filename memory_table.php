<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pdo = getDbConnection();

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS temp_film_memory (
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
    ) ENGINE=MEMORY DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);

$errorMessage = '';
$messageCode = (string) ($_GET['msg'] ?? '');
$editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$editRow = null;

$ageRatings = ['0+', '6+', '12+', '16+', '18+'];
$statuses = ['draft', 'ready', 'archived'];

$addFormData = [
    'title' => '',
    'genre_name' => '',
    'duration' => '',
    'age_rating' => '12+',
    'release_year' => (string) date('Y'),
    'poster_name' => '',
    'status' => 'draft',
];
$editFormData = null;

function memoryPosterDirectory(): string
{
    return 'assets/images/posters/';
}

function normalizeMemoryPosterName(string $value): string
{
    $value = trim($value);

    if ($value === '') {
        return '';
    }

    return basename(str_replace('\\', '/', $value));
}

function buildMemoryPosterPath(string $posterName): string
{
    return memoryPosterDirectory() . ltrim(normalizeMemoryPosterName($posterName), '/');
}

function extractMemoryPosterName(string $posterPath): string
{
    return basename(str_replace('\\', '/', trim($posterPath)));
}

function validateMemoryForm(array $input, array $ageRatings, array $statuses): array
{
    $data = [
        'title' => trim((string) ($input['title'] ?? '')),
        'genre_name' => trim((string) ($input['genre_name'] ?? '')),
        'duration' => trim((string) ($input['duration'] ?? '')),
        'age_rating' => trim((string) ($input['age_rating'] ?? '12+')),
        'release_year' => trim((string) ($input['release_year'] ?? '')),
        'poster_name' => normalizeMemoryPosterName((string) ($input['poster_name'] ?? $input['poster_path'] ?? '')),
        'status' => trim((string) ($input['status'] ?? 'draft')),
    ];

    if (
        $data['title'] === '' ||
        $data['genre_name'] === '' ||
        $data['duration'] === '' ||
        $data['release_year'] === '' ||
        $data['poster_name'] === ''
    ) {
        return [$data, 'Все поля формы обязательны.'];
    }

    if (!ctype_digit($data['duration']) || (int) $data['duration'] < 1) {
        return [$data, 'Длительность должна быть положительным целым числом.'];
    }

    if (!ctype_digit($data['release_year'])) {
        return [$data, 'Год выхода должен состоять только из цифр.'];
    }

    $releaseYear = (int) $data['release_year'];
    $currentYear = (int) date('Y');

    if ($releaseYear < 1900 || $releaseYear > $currentYear + 5) {
        return [$data, 'Укажите корректный год выхода фильма.'];
    }

    if (!in_array($data['age_rating'], $ageRatings, true)) {
        return [$data, 'Неизвестный возрастной рейтинг.'];
    }

    if (!in_array($data['status'], $statuses, true)) {
        return [$data, 'Неизвестный статус фильма.'];
    }

    $data['poster_path'] = buildMemoryPosterPath($data['poster_name']);

    return [$data, ''];
}

function mapMemoryRowToFormData(array $row): array
{
    return [
        'title' => translateDemoValue((string) $row['title']),
        'genre_name' => translateDemoValue((string) $row['genre_name']),
        'duration' => (string) $row['duration'],
        'age_rating' => (string) $row['age_rating'],
        'release_year' => (string) $row['release_year'],
        'poster_name' => extractMemoryPosterName((string) $row['poster_path']),
        'status' => (string) $row['status'],
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    try {
        if ($action === 'add') {
            list($addFormData, $errorMessage) = validateMemoryForm($_POST, $ageRatings, $statuses);

            if ($errorMessage === '') {
                $stmt = $pdo->prepare(
                    'INSERT INTO temp_film_memory
                    (title, genre_name, duration, age_rating, release_year, poster_path, status)
                    VALUES (:title, :genre_name, :duration, :age_rating, :release_year, :poster_path, :status)'
                );

                $stmt->execute([
                    'title' => $addFormData['title'],
                    'genre_name' => $addFormData['genre_name'],
                    'duration' => (int) $addFormData['duration'],
                    'age_rating' => $addFormData['age_rating'],
                    'release_year' => (int) $addFormData['release_year'],
                    'poster_path' => $addFormData['poster_path'],
                    'status' => $addFormData['status'],
                ]);

                redirectTo('memory_table.php?msg=added');
            }
        } elseif ($action === 'update') {
            $editId = (int) ($_POST['id_film_memory'] ?? 0);
            list($editFormData, $errorMessage) = validateMemoryForm($_POST, $ageRatings, $statuses);

            if ($editId < 1) {
                $errorMessage = 'Некорректный идентификатор записи для обновления.';
            }

            if ($errorMessage === '') {
                $stmt = $pdo->prepare(
                    'UPDATE temp_film_memory
                     SET title = :title,
                         genre_name = :genre_name,
                         duration = :duration,
                         age_rating = :age_rating,
                         release_year = :release_year,
                         poster_path = :poster_path,
                         status = :status
                     WHERE id_film_memory = :id_film_memory'
                );

                $stmt->execute([
                    'title' => $editFormData['title'],
                    'genre_name' => $editFormData['genre_name'],
                    'duration' => (int) $editFormData['duration'],
                    'age_rating' => $editFormData['age_rating'],
                    'release_year' => (int) $editFormData['release_year'],
                    'poster_path' => $editFormData['poster_path'],
                    'status' => $editFormData['status'],
                    'id_film_memory' => $editId,
                ]);

                redirectTo('memory_table.php?msg=updated');
            }
        } elseif ($action === 'delete') {
            $deleteId = (int) ($_POST['id_film_memory'] ?? 0);

            if ($deleteId > 0) {
                $stmt = $pdo->prepare('DELETE FROM temp_film_memory WHERE id_film_memory = :id_film_memory');
                $stmt->execute(['id_film_memory' => $deleteId]);
                redirectTo('memory_table.php?msg=deleted');
            }

            $errorMessage = 'Некорректный идентификатор записи для удаления.';
        }
    } catch (PDOException $exception) {
        $errorMessage = 'Ошибка базы данных: ' . $exception->getMessage();
    }
}

if ($editId > 0) {
    $editStmt = $pdo->prepare('SELECT * FROM temp_film_memory WHERE id_film_memory = :id_film_memory');
    $editStmt->execute(['id_film_memory' => $editId]);
    $editRow = $editStmt->fetch();

    if ($editRow === false) {
        $editId = 0;

        if ($errorMessage === '') {
            $errorMessage = 'Фильм для редактирования не найден.';
        }
    } elseif ($editFormData === null) {
        $editFormData = mapMemoryRowToFormData($editRow);
    }
}

$rows = $pdo->query(
    'SELECT * FROM temp_film_memory ORDER BY created_at DESC, id_film_memory DESC'
)->fetchAll();

$messages = [
    'added' => 'Фильм добавлен в таблицу MEMORY.',
    'updated' => 'Карточка фильма успешно обновлена.',
    'deleted' => 'Фильм удален из таблицы MEMORY.',
];

$pageTitle = 'Кинотеатр Аврора - Добавление фильма';
$bodyClass = 'page-memory';

require __DIR__ . '/includes/header.php';
?>
<section class="page-heading">
    <div>
        <p class="eyebrow">ENGINE = MEMORY</p>
        <h1>Добавление фильма</h1>
    </div>
</section>

<?php if ($messageCode !== '' && isset($messages[$messageCode])): ?>
    <div class="flash success"><?= e($messages[$messageCode]) ?></div>
<?php endif; ?>

<?php if ($errorMessage !== ''): ?>
    <div class="flash error"><?= e($errorMessage) ?></div>
<?php endif; ?>

<section class="forms-grid">
    <article class="card">
        <h2>Новый фильм</h2>
        <form method="post" class="stack-form">
            <input type="hidden" name="action" value="add">

            <label>
                <span>Название фильма</span>
                <input type="text" name="title" value="<?= e($addFormData['title']) ?>" required>
            </label>

            <label>
                <span>Жанр</span>
                <input type="text" name="genre_name" value="<?= e($addFormData['genre_name']) ?>" required>
            </label>

            <label>
                <span>Длительность, мин</span>
                <input type="number" name="duration" min="1" value="<?= e($addFormData['duration']) ?>" required>
            </label>

            <label>
                <span>Возрастной рейтинг</span>
                <select name="age_rating">
                    <?php foreach ($ageRatings as $ageRating): ?>
                        <option value="<?= e($ageRating) ?>" <?= selected($addFormData['age_rating'], $ageRating) ?>>
                            <?= e($ageRating) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label>
                <span>Год выхода</span>
                <input type="number" name="release_year" min="1900" max="2100" value="<?= e($addFormData['release_year']) ?>" required>
            </label>

            <label>
                <span>Имя файла постера</span>
                <input type="text" name="poster_name" value="<?= e($addFormData['poster_name']) ?>" placeholder="interstellar.svg" required>
            </label>

            <label>
                <span>Статус</span>
                <select name="status">
                    <?php foreach ($statuses as $status): ?>
                        <option value="<?= e($status) ?>" <?= selected($addFormData['status'], $status) ?>>
                            <?= e(translateFilmMemoryStatus($status)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <div class="actions-row">
                <button class="button" type="submit">Добавить фильм</button>
            </div>
        </form>
    </article>

    <article class="card">
        <h2>Что можно сделать</h2>
        <table class="simple-table compact-table">
            <tbody>
            <tr>
                <td>INSERT</td>
                <td>Создает временную карточку фильма через форму</td>
            </tr>
            <tr>
                <td>UPDATE</td>
                <td>Редактирует данные фильма прямо в строке таблицы</td>
            </tr>
            <tr>
                <td>DELETE</td>
                <td>Удаляет фильм из таблицы `MEMORY`</td>
            </tr>
            <tr>
                <td>SELECT</td>
                <td>Показывает список всех временно добавленных фильмов</td>
            </tr>
            </tbody>
        </table>
    </article>
</section>

<?php if ($rows !== []): ?>
    <section class="table-wrap" id="memory-film-table">
        <table class="data-table memory-data-table">
            <colgroup>
                <col class="memory-col-id">
                <col class="memory-col-poster">
                <col class="memory-col-title">
                <col class="memory-col-genre">
                <col class="memory-col-duration">
                <col class="memory-col-age">
                <col class="memory-col-year">
                <col class="memory-col-status">
                <col class="memory-col-created">
                <col class="memory-col-actions">
            </colgroup>
            <thead>
            <tr>
                <th>ID</th>
                <th>Постер</th>
                <th>Название</th>
                <th>Жанр</th>
                <th>Длительность</th>
                <th>Возраст</th>
                <th>Год</th>
                <th>Статус</th>
                <th>Создано</th>
                <th>Действия</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <?php
                $rowId = (int) $row['id_film_memory'];
                $isEditing = $rowId === $editId && $editFormData !== null;
                $inlineFormId = 'memory-edit-' . $rowId;
                $rowAnchorId = 'memory-film-' . $rowId;
                ?>
                <?php if ($isEditing): ?>
                    <tr id="<?= e($rowAnchorId) ?>" class="inline-edit-row">
                        <td>
                            <form id="<?= e($inlineFormId) ?>" method="post">
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="id_film_memory" value="<?= e((string) $rowId) ?>">
                            </form>
                            <?= e((string) $rowId) ?>
                        </td>
                        <td class="edit-cell-poster">
                            <div class="inline-edit-stack poster-preview-stack">
                                <img class="poster" src="<?= e(buildMemoryPosterPath($editFormData['poster_name'])) ?>" alt="<?= e($editFormData['title']) ?>">
                                <input
                                    form="<?= e($inlineFormId) ?>"
                                    class="inline-input-poster"
                                    style="width: 112px; min-width: 112px; max-width: 112px;"
                                    type="text"
                                    name="poster_name"
                                    value="<?= e($editFormData['poster_name']) ?>"
                                    required
                                >
                            </div>
                        </td>
                        <td>
                            <input
                                form="<?= e($inlineFormId) ?>"
                                class="inline-input-title"
                                style="width: 84px; min-width: 84px; max-width: 84px;"
                                type="text"
                                name="title"
                                value="<?= e($editFormData['title']) ?>"
                                required
                            >
                        </td>
                        <td>
                            <input
                                form="<?= e($inlineFormId) ?>"
                                class="inline-input-genre"
                                style="width: 84px; min-width: 84px; max-width: 84px;"
                                type="text"
                                name="genre_name"
                                value="<?= e($editFormData['genre_name']) ?>"
                                required
                            >
                        </td>
                        <td class="edit-cell-duration">
                            <input
                                form="<?= e($inlineFormId) ?>"
                                class="inline-input-duration"
                                style="width: 58px; min-width: 58px; max-width: 58px;"
                                type="text"
                                inputmode="numeric"
                                pattern="[0-9]*"
                                maxlength="4"
                                name="duration"
                                value="<?= e($editFormData['duration']) ?>"
                                required
                            >
                        </td>
                        <td class="edit-cell-age">
                            <select
                                form="<?= e($inlineFormId) ?>"
                                class="inline-select-age"
                                style="width: 72px; min-width: 72px; max-width: 72px;"
                                name="age_rating"
                            >
                                <?php foreach ($ageRatings as $ageRating): ?>
                                    <option value="<?= e($ageRating) ?>" <?= selected($editFormData['age_rating'], $ageRating) ?>>
                                        <?= e($ageRating) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td class="edit-cell-year">
                            <input
                                form="<?= e($inlineFormId) ?>"
                                class="inline-input-year"
                                style="width: 68px; min-width: 68px; max-width: 68px;"
                                type="text"
                                inputmode="numeric"
                                pattern="[0-9]*"
                                maxlength="4"
                                name="release_year"
                                value="<?= e($editFormData['release_year']) ?>"
                                required
                            >
                        </td>
                        <td class="edit-cell-status">
                            <select
                                form="<?= e($inlineFormId) ?>"
                                class="inline-select-status"
                                style="width: 92px; min-width: 92px; max-width: 92px;"
                                name="status"
                            >
                                <?php foreach ($statuses as $status): ?>
                                    <option value="<?= e($status) ?>" <?= selected($editFormData['status'], $status) ?>>
                                        <?= e(translateFilmMemoryStatus($status)) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td><?= e(formatDateTimeRu((string) $row['created_at'])) ?></td>
                        <td class="edit-cell-actions">
                            <div class="inline-edit-actions">
                                <button class="button small" form="<?= e($inlineFormId) ?>" type="submit">Сохранить</button>
                                <a class="button secondary small" href="memory_table.php#<?= e($rowAnchorId) ?>">Отмена</a>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <tr id="<?= e($rowAnchorId) ?>">
                        <td><?= e((string) $rowId) ?></td>
                        <td>
                            <img class="poster" src="<?= e((string) $row['poster_path']) ?>" alt="<?= e(translateDemoValue((string) $row['title'])) ?>">
                        </td>
                        <td>
                            <strong><?= e(translateDemoValue((string) $row['title'])) ?></strong>
                        </td>
                        <td><?= e(translateDemoValue((string) $row['genre_name'])) ?></td>
                        <td><?= e((string) $row['duration']) ?> мин</td>
                        <td><?= e((string) $row['age_rating']) ?></td>
                        <td><?= e((string) $row['release_year']) ?></td>
                        <td>
                            <span class="status-pill status-<?= e(strtolower((string) $row['status'])) ?>">
                                <?= e(translateFilmMemoryStatus((string) $row['status'])) ?>
                            </span>
                        </td>
                        <td><?= e(formatDateTimeRu((string) $row['created_at'])) ?></td>
                        <td>
                            <div class="table-actions">
                                <a class="button tertiary small" href="memory_table.php?edit=<?= e((string) $rowId) ?>#<?= e($rowAnchorId) ?>">Изменить</a>
                                <form method="post" class="inline-form">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id_film_memory" value="<?= e((string) $rowId) ?>">
                                    <button class="button danger small" type="submit">Удалить</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
<?php else: ?>
    <article class="card">
        <p class="empty-state">Список временно добавленных фильмов появится здесь после первого добавления.</p>
    </article>
<?php endif; ?>

<?php if ($editId > 0): ?>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        var row = document.getElementById('memory-film-<?= e((string) $editId) ?>');

        if (!row) {
            return;
        }

        var currentScroll = window.pageYOffset || document.documentElement.scrollTop || 0;
        var rowTop = row.getBoundingClientRect().top + currentScroll;
        var targetTop = rowTop - 130;

        window.scrollTo(0, targetTop > 0 ? targetTop : 0);
    });
    </script>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
