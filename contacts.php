<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$successMessage = '';
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $message = trim((string) ($_POST['message'] ?? ''));

    if ($name === '' || $email === '' || $message === '') {
        $errorMessage = 'Заполните все поля формы.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMessage = 'Укажите корректный e-mail.';
    } else {
        $subject = 'Сообщение с сайта кинотеатра Аврора';
        $body = "Имя: {$name}\nE-mail: {$email}\n\nСообщение:\n{$message}";
        $headers = 'From: ' . $email;

        if (@mail('cinema@example.com', $subject, $body, $headers)) {
            $successMessage = 'Сообщение отправлено.';
        } else {
            $errorMessage = 'mail() не смогла отправить письмо. Скорее всего, почтовый сервер в локальной среде не настроен.';
        }
    }
}

$pageTitle = 'Кинотеатр Аврора - Контакты';

require __DIR__ . '/includes/header.php';
?>
<section class="page-heading">
    <div>
        <p class="eyebrow">Контакты</p>
        <h1>Связаться с кинотеатром</h1>
        <p class="lead">Напишите нам через форму обратной связи. Сообщение отправляется через почтовую функцию сервера PHP.</p>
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
        <h2>Форма обратной связи</h2>
        <form method="post" class="stack-form">
            <label>
                <span>Имя</span>
                <input type="text" name="name" value="<?= e((string) ($_POST['name'] ?? '')) ?>" required>
            </label>

            <label>
                <span>E-mail</span>
                <input type="email" name="email" value="<?= e((string) ($_POST['email'] ?? '')) ?>" required>
            </label>

            <label>
                <span>Сообщение</span>
                <textarea name="message" rows="6" required><?= e((string) ($_POST['message'] ?? '')) ?></textarea>
            </label>

            <button class="button" type="submit">Отправить</button>
        </form>
    </article>

    <article class="card">
        <h2>Контактные данные</h2>
        <div class="contact-list">
            <p><strong>Адрес:</strong> г. Москва, ул. Примерная, 12</p>
            <p><strong>Телефон:</strong> +7 (495) 000-00-00</p>
            <p><strong>E-mail:</strong> cinema@example.com</p>
            <p><strong>Режим работы:</strong> ежедневно с 10:00 до 23:30</p>
        </div>
    </article>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
