<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (isAuthenticated()) {
    redirectTo('profile.php');
}

$errorMessage = '';
$captcha = getAuthCaptcha('register');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim((string) ($_POST['login'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $registrationDate = trim((string) ($_POST['registration_date'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $captchaCode = trim((string) ($_POST['captcha_code'] ?? ''));

    if (isAuthActionLocked('register')) {
        $errorMessage = getAuthLockMessage('register');
        $captcha = refreshAuthCaptcha('register');
    } elseif (!validateAuthCaptcha('register', $captchaCode)) {
        registerAuthFailure('register');
        $errorMessage = 'Неверно введён код с изображения.';
        $captcha = refreshAuthCaptcha('register');
    } else {
        list($success, $message, $user) = registerSiteUser($login, $password, $registrationDate, $email);

        if ($success && is_array($user)) {
            clearAuthCaptcha('register');
            clearAuthGuard('register');
            loginUser($user);
            flashSet('success', 'Регистрация завершена. Добро пожаловать в личный кабинет.');
            redirectTo('profile.php');
        }

        $errorMessage = $message;
        $captcha = refreshAuthCaptcha('register');
    }
}

$pageTitle = 'Кинотеатр Аврора - Регистрация';
$captchaUrl = 'captcha.php?context=register&v=' . urlencode((string) $captcha['created_at']);

require __DIR__ . '/includes/header.php';
?>
<section class="page-heading">
    <div>
        <p class="eyebrow">Аккаунт</p>
        <h1>Регистрация</h1>
        <p class="lead">Создайте учётную запись, чтобы покупать билеты, пользоваться корзиной и видеть историю заказов в личном кабинете.</p>
    </div>
</section>

<?php if ($errorMessage !== ''): ?>
    <div class="flash error"><?= e($errorMessage) ?></div>
<?php endif; ?>

<section class="auth-wrap">
    <article class="card">
        <form method="post" class="stack-form">
            <label>
                <span>Логин</span>
                <input type="text" name="login" value="<?= e((string) ($_POST['login'] ?? '')) ?>" autocomplete="username" required>
            </label>

            <label>
                <span>Пароль</span>
                <input type="password" name="password" autocomplete="new-password" required>
            </label>

            <label>
                <span>Дата регистрации</span>
                <input type="date" name="registration_date" value="<?= e((string) ($_POST['registration_date'] ?? date('Y-m-d'))) ?>" required>
            </label>

            <label>
                <span>E-mail</span>
                <input type="email" name="email" value="<?= e((string) ($_POST['email'] ?? '')) ?>" autocomplete="email" required>
            </label>

            <div class="captcha-block">
                <span>Защитный код</span>
                <div class="captcha-panel">
                    <img
                        id="registerCaptchaImage"
                        class="captcha-image"
                        src="<?= e($captchaUrl) ?>"
                        alt="Защитный код"
                        width="250"
                        height="90"
                    >
                    <button
                        class="button secondary small captcha-refresh-button"
                        type="button"
                        data-captcha-target="registerCaptchaImage"
                        data-captcha-context="register"
                    >Обновить код</button>
                </div>
                <input
                    type="text"
                    name="captcha_code"
                    maxlength="6"
                    autocomplete="off"
                    autocapitalize="characters"
                    spellcheck="false"
                    required
                >
            </div>

            <div class="actions-row">
                <button class="button" type="submit">Зарегистрироваться</button>
                <a class="button secondary" href="login.php">Уже есть аккаунт</a>
            </div>
        </form>
    </article>
</section>

<script>
    (function () {
        var buttons = document.querySelectorAll('.captcha-refresh-button');

        for (var i = 0; i < buttons.length; i++) {
            buttons[i].addEventListener('click', function () {
                var targetId = this.getAttribute('data-captcha-target');
                var context = this.getAttribute('data-captcha-context') || 'register';
                var image = document.getElementById(targetId);

                if (!image) {
                    return;
                }

                image.src = 'captcha.php?context=' + encodeURIComponent(context) + '&refresh=1&t=' + Date.now();
            });
        }
    })();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
