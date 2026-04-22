<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (isAuthenticated()) {
    redirectTo('profile.php');
}

$errorMessage = flashGet('error');
$successMessage = flashGet('success');
$captcha = getAuthCaptcha('login');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim((string) ($_POST['login'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $captchaCode = trim((string) ($_POST['captcha_code'] ?? ''));

    if (isAuthActionLocked('login')) {
        $errorMessage = getAuthLockMessage('login');
        $captcha = refreshAuthCaptcha('login');
    } elseif (!validateAuthCaptcha('login', $captchaCode)) {
        registerAuthFailure('login');
        $errorMessage = 'Неверно введён код с изображения.';
        $captcha = refreshAuthCaptcha('login');
    } else {
        list($success, $message, $user) = authenticateUser($login, $password);

        if ($success && is_array($user)) {
            clearAuthCaptcha('login');
            clearAuthGuard('login');
            loginUser($user);
            flashSet('success', 'Вы успешно вошли в систему.');
            redirectTo('profile.php');
        }

        registerAuthFailure('login');
        $errorMessage = $message;
        $captcha = refreshAuthCaptcha('login');
    }
}

$pageTitle = 'Кинотеатр Аврора - Вход';
$captchaUrl = 'captcha.php?context=login&v=' . urlencode((string) $captcha['created_at']);

require __DIR__ . '/includes/header.php';
?>
<section class="page-heading">
    <div>
        <p class="eyebrow">Аккаунт</p>
        <h1>Вход</h1>
        <p class="lead">Введите логин и пароль, чтобы открыть личный кабинет, посмотреть покупки и завершить оформление билетов.</p>
    </div>
</section>

<?php if ($successMessage !== ''): ?>
    <div class="flash success"><?= e($successMessage) ?></div>
<?php endif; ?>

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
                <input type="password" name="password" autocomplete="current-password" required>
            </label>

            <div class="captcha-block">
                <span>Защитный код</span>
                <div class="captcha-panel">
                    <img
                        id="loginCaptchaImage"
                        class="captcha-image"
                        src="<?= e($captchaUrl) ?>"
                        alt="Защитный код"
                        width="250"
                        height="90"
                    >
                    <button
                        class="button secondary small captcha-refresh-button"
                        type="button"
                        data-captcha-target="loginCaptchaImage"
                        data-captcha-context="login"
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
                <button class="button" type="submit">Войти</button>
                <a class="button secondary" href="register.php">Регистрация</a>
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
                var context = this.getAttribute('data-captcha-context') || 'login';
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
