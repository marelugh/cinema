<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pdo = getDbConnection();
$pdo->exec(
    "CREATE TABLE IF NOT EXISTS guestbook_entry (
        id_entry INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        author_name VARCHAR(80) NOT NULL,
        email VARCHAR(120) NULL,
        message TEXT NOT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);

$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $authorName = trim((string) ($_POST['author_name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $message = trim((string) ($_POST['message'] ?? ''));

    if ($authorName === '' || $message === '') {
        $errorMessage = 'Имя и сообщение обязательны.';
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMessage = 'Укажите корректный e-mail или оставьте поле пустым.';
    } else {
        $stmt = $pdo->prepare(
            'INSERT INTO guestbook_entry (author_name, email, message)
             VALUES (:author_name, :email, :message)'
        );
        $stmt->execute([
            'author_name' => $authorName,
            'email' => $email !== '' ? $email : null,
            'message' => $message,
        ]);

        flashSet('success', 'Сообщение добавлено в гостевую книгу.');
        redirectTo('guestbook.php');
    }
}

$entries = $pdo->query(
    'SELECT author_name, email, message, created_at FROM guestbook_entry ORDER BY created_at DESC'
)->fetchAll();

$pageTitle = 'Кинотеатр Аврора - Гостевая книга';
$successMessage = flashGet('success');

require __DIR__ . '/includes/header.php';
?>
<section class="page-heading">
    <div>
        <p class="eyebrow">Сервис</p>
        <h1>Гостевая книга</h1>
        <p class="lead">Оставьте отзыв о кинотеатре или короткое сообщение для других посетителей.</p>
    </div>
</section>

<?php if ($successMessage !== ''): ?>
    <div class="flash success"><?= e($successMessage) ?></div>
<?php endif; ?>

<?php if ($errorMessage !== ''): ?>
    <div class="flash error"><?= e($errorMessage) ?></div>
<?php endif; ?>

<section class="forms-grid">
    <article class="card">
        <h2>Оставить запись</h2>
        <form method="post" class="stack-form">
            <label>
                <span>Имя</span>
                <input type="text" name="author_name" value="<?= e((string) ($_POST['author_name'] ?? '')) ?>" required>
            </label>

            <label>
                <span>E-mail</span>
                <input type="email" name="email" value="<?= e((string) ($_POST['email'] ?? '')) ?>">
            </label>

            <label>
                <span>Сообщение</span>
                <textarea name="message" rows="5" required><?= e((string) ($_POST['message'] ?? '')) ?></textarea>
            </label>

            <button class="button" type="submit">Опубликовать</button>
        </form>
    </article>

    <article class="card">
        <h2>Последние записи</h2>
        <div class="guestbook-list">
            <?php if ($entries === []): ?>
                <p class="empty-state">Записей пока нет.</p>
            <?php else: ?>
                <?php foreach ($entries as $entry): ?>
                    <article class="guestbook-entry">
                        <strong><?= e((string) $entry['author_name']) ?></strong>
                        <p class="show-meta"><?= e(formatDateTimeRu((string) $entry['created_at'])) ?></p>
                        <p><?= nl2br(e((string) $entry['message'])) ?></p>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </article>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
