<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pdo = getDbConnection();
$films = $pdo->query(
    'SELECT
        f.title,
        f.poster_path,
        f.release_year,
        f.duration,
        f.age_rating,
        g.name AS genre_name
    FROM film AS f
    INNER JOIN genre AS g ON g.id_genre = f.id_genre
    ORDER BY f.release_year DESC, f.title ASC'
)->fetchAll();

$pageTitle = 'Кинотеатр Аврора - Галерея';

require __DIR__ . '/includes/header.php';
?>
<section class="page-heading">
    <div>
        <p class="eyebrow">Галерея</p>
        <h1>Постеры фильмов</h1>
        <p class="lead">Подборка постеров фильмов из текущей афиши кинотеатра.</p>
    </div>
</section>

<section class="home-section">
    <?php if ($films === []): ?>
        <article class="card">
            <p class="empty-state">Постеры появятся здесь после добавления фильмов в базу данных.</p>
        </article>
    <?php else: ?>
        <div class="show-grid">
            <?php foreach ($films as $film): ?>
                <article class="show-card gallery-card">
                    <img class="show-poster" src="<?= e((string) $film['poster_path']) ?>" alt="<?= e(translateDemoValue((string) $film['title'])) ?>" loading="lazy">
                    <div class="show-body">
                        <h3><?= e(translateDemoValue((string) $film['title'])) ?></h3>
                        <p class="show-meta">
                            <?= e((string) $film['release_year']) ?> год /
                            <?= e(translateDemoValue((string) $film['genre_name'])) ?> /
                            <?= e((string) $film['duration']) ?> мин /
                            <?= e((string) $film['age_rating']) ?>
                        </p>
                        <p class="show-description"><?= e(buildGalleryDescription($film)) ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
