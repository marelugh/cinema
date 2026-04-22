<?php

declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function ensureAuthSchema(): void
{
    static $initialized = false;

    if ($initialized) {
        return;
    }

    $initialized = true;

    $pdo = getDbConnection();
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS site_user (
            id_user INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            login VARCHAR(50) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            registration_date DATE NOT NULL,
            email VARCHAR(120) NOT NULL UNIQUE,
            id_visitor INT UNSIGNED NOT NULL UNIQUE,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_site_user_visitor
                FOREIGN KEY (id_visitor) REFERENCES visitor(id_visitor)
                ON UPDATE CASCADE
                ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
}

function currentUser(): ?array
{
    return isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
}

function isAuthenticated(): bool
{
    return currentUser() !== null;
}

function loginUser(array $user): void
{
    $_SESSION['user'] = [
        'id_user' => (int) $user['id_user'],
        'login' => (string) $user['login'],
        'email' => (string) $user['email'],
        'registration_date' => (string) $user['registration_date'],
        'id_visitor' => (int) $user['id_visitor'],
    ];
}

function logoutUser(): void
{
    unset($_SESSION['user']);
}

function fetchUserByLogin(string $login): ?array
{
    ensureAuthSchema();

    $pdo = getDbConnection();
    $stmt = $pdo->prepare(
        'SELECT su.id_user, su.login, su.password_hash, su.registration_date, su.email, su.id_visitor
         FROM site_user AS su
         WHERE su.login = :login'
    );
    $stmt->execute(['login' => $login]);

    $user = $stmt->fetch();

    return $user !== false ? $user : null;
}

function fetchUserById(int $idUser): ?array
{
    ensureAuthSchema();

    $pdo = getDbConnection();
    $stmt = $pdo->prepare(
        'SELECT su.id_user, su.login, su.password_hash, su.registration_date, su.email, su.id_visitor
         FROM site_user AS su
         WHERE su.id_user = :id_user'
    );
    $stmt->execute(['id_user' => $idUser]);

    $user = $stmt->fetch();

    return $user !== false ? $user : null;
}

function refreshCurrentUser(): ?array
{
    $user = currentUser();

    if ($user === null) {
        return null;
    }

    $freshUser = fetchUserById((int) $user['id_user']);

    if ($freshUser === null) {
        logoutUser();

        return null;
    }

    loginUser($freshUser);

    return currentUser();
}

function registerSiteUser(string $login, string $password, string $registrationDate, string $email): array
{
    ensureAuthSchema();

    $login = trim($login);
    $registrationDate = trim($registrationDate);
    $email = trim($email);

    if ($login === '' || $password === '' || $registrationDate === '' || $email === '') {
        return [false, 'Все поля регистрации обязательны.', null];
    }

    $registrationTimestamp = strtotime($registrationDate);

    if ($registrationTimestamp === false || date('Y-m-d', $registrationTimestamp) !== $registrationDate) {
        return [false, 'Укажите корректную дату регистрации.', null];
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return [false, 'Укажите корректный e-mail.', null];
    }

    if (function_exists('mb_strlen')) {
        if (mb_strlen($login, 'UTF-8') < 3) {
            return [false, 'Логин должен содержать минимум 3 символа.', null];
        }
    } elseif (strlen($login) < 3) {
        return [false, 'Логин должен содержать минимум 3 символа.', null];
    }

    if (strlen($password) < 6) {
        return [false, 'Пароль должен содержать минимум 6 символов.', null];
    }

    $pdo = getDbConnection();

    $checkUser = $pdo->prepare('SELECT COUNT(*) FROM site_user WHERE login = :login OR email = :email');
    $checkUser->execute([
        'login' => $login,
        'email' => $email,
    ]);

    if ((int) $checkUser->fetchColumn() > 0) {
        return [false, 'Пользователь с таким логином или e-mail уже существует.', null];
    }

    $checkVisitor = $pdo->prepare('SELECT COUNT(*) FROM visitor WHERE email = :email');
    $checkVisitor->execute(['email' => $email]);

    if ((int) $checkVisitor->fetchColumn() > 0) {
        return [false, 'Такой e-mail уже используется в базе посетителей.', null];
    }

    try {
        $pdo->beginTransaction();

        $visitorStmt = $pdo->prepare(
            'INSERT INTO visitor (surname, name, patronymic, phone_number, email)
             VALUES (:surname, :name, :patronymic, :phone_number, :email)'
        );
        $visitorStmt->execute([
            'surname' => $login,
            'name' => 'Пользователь',
            'patronymic' => null,
            'phone_number' => 'не указан',
            'email' => $email,
        ]);

        $visitorId = (int) $pdo->lastInsertId();

        $userStmt = $pdo->prepare(
            'INSERT INTO site_user (login, password_hash, registration_date, email, id_visitor)
             VALUES (:login, :password_hash, :registration_date, :email, :id_visitor)'
        );
        $userStmt->execute([
            'login' => $login,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'registration_date' => $registrationDate,
            'email' => $email,
            'id_visitor' => $visitorId,
        ]);

        $userId = (int) $pdo->lastInsertId();

        $pdo->commit();

        $user = fetchUserById($userId);

        return [true, 'Регистрация прошла успешно.', $user];
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        return [false, 'Не удалось зарегистрировать пользователя: ' . $exception->getMessage(), null];
    }
}

function authenticateUser(string $login, string $password): array
{
    $user = fetchUserByLogin(trim($login));

    if ($user === null || !password_verify($password, (string) $user['password_hash'])) {
        return [false, 'Неверный логин или пароль.', null];
    }

    return [true, '', $user];
}

function normalizeAuthContext(string $context): string
{
    return $context === 'register' ? 'register' : 'login';
}

function buildCaptchaCode(int $length = 6): string
{
    $alphabet = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
    $maxIndex = strlen($alphabet) - 1;
    $code = '';

    for ($index = 0; $index < $length; $index++) {
        $code .= $alphabet[random_int(0, $maxIndex)];
    }

    return $code;
}

function refreshAuthCaptcha(string $context): array
{
    $context = normalizeAuthContext($context);

    if (!isset($_SESSION['auth_captcha']) || !is_array($_SESSION['auth_captcha'])) {
        $_SESSION['auth_captcha'] = [];
    }

    $_SESSION['auth_captcha'][$context] = [
        'code' => buildCaptchaCode(),
        'created_at' => time(),
        'expires_at' => time() + 600,
    ];

    return $_SESSION['auth_captcha'][$context];
}

function getAuthCaptcha(string $context): array
{
    $context = normalizeAuthContext($context);

    if (
        !isset($_SESSION['auth_captcha'][$context]) ||
        !is_array($_SESSION['auth_captcha'][$context]) ||
        !isset($_SESSION['auth_captcha'][$context]['code'], $_SESSION['auth_captcha'][$context]['created_at'], $_SESSION['auth_captcha'][$context]['expires_at']) ||
        (int) $_SESSION['auth_captcha'][$context]['expires_at'] < time()
    ) {
        return refreshAuthCaptcha($context);
    }

    return $_SESSION['auth_captcha'][$context];
}

function validateAuthCaptcha(string $context, string $answer): bool
{
    $captcha = getAuthCaptcha($context);
    $normalizedAnswer = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', trim($answer)));
    $expected = strtoupper((string) $captcha['code']);

    return $normalizedAnswer !== '' && hash_equals($expected, $normalizedAnswer);
}

function clearAuthCaptcha(string $context): void
{
    $context = normalizeAuthContext($context);

    if (isset($_SESSION['auth_captcha'][$context])) {
        unset($_SESSION['auth_captcha'][$context]);
    }
}

function findCaptchaFontPath(): ?string
{
    static $fontPath = false;

    if ($fontPath !== false) {
        return $fontPath;
    }

    $candidates = [
        'C:\\Windows\\Fonts\\trebucbd.ttf',
        'C:\\Windows\\Fonts\\verdanab.ttf',
        'C:\\Windows\\Fonts\\arialbd.ttf',
        'C:\\Windows\\Fonts\\georgiab.ttf',
        '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
        '/usr/share/fonts/truetype/liberation2/LiberationSans-Bold.ttf',
    ];

    foreach ($candidates as $candidate) {
        if (is_file($candidate)) {
            $fontPath = $candidate;

            return $fontPath;
        }
    }

    $fontPath = null;

    return null;
}

function sendCaptchaHeaders(string $contentType): void
{
    header('Content-Type: ' . $contentType);
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
}

function renderAuthCaptchaImage(string $context): void
{
    $context = normalizeAuthContext($context);

    if (function_exists('imagecreatetruecolor') && function_exists('imagepng')) {
        renderAuthCaptchaPng($context);

        return;
    }

    renderAuthCaptchaSvg($context);
}

function renderAuthCaptchaPng(string $context): void
{
    $captcha = getAuthCaptcha($context);
    $code = (string) $captcha['code'];
    $width = 250;
    $height = 90;
    $image = imagecreatetruecolor($width, $height);

    if ($image === false) {
        renderAuthCaptchaSvg($context);

        return;
    }

    if (function_exists('imageantialias')) {
        imageantialias($image, true);
    }

    $background = imagecolorallocate($image, 252, 248, 243);
    $panel = imagecolorallocate($image, 247, 238, 230);
    imagefilledrectangle($image, 0, 0, $width, $height, $background);
    imagefilledrectangle($image, 4, 4, $width - 5, $height - 5, $panel);

    for ($index = 0; $index < 7; $index++) {
        $lineColor = imagecolorallocate(
            $image,
            random_int(180, 225),
            random_int(150, 205),
            random_int(140, 190)
        );
        imageline(
            $image,
            random_int(0, (int) ($width / 3)),
            random_int(0, $height),
            random_int((int) ($width * 0.6), $width),
            random_int(0, $height),
            $lineColor
        );
    }

    for ($index = 0; $index < 900; $index++) {
        $dotColor = imagecolorallocate(
            $image,
            random_int(165, 225),
            random_int(130, 195),
            random_int(120, 185)
        );
        imagesetpixel($image, random_int(0, $width - 1), random_int(0, $height - 1), $dotColor);
    }

    $fontPath = function_exists('imagettftext') ? findCaptchaFontPath() : null;

    if ($fontPath !== null) {
        $x = 20;
        $characters = str_split($code);

        foreach ($characters as $character) {
            $size = random_int(28, 34);
            $angle = random_int(-22, 22);
            $y = random_int(56, 74);
            $color = imagecolorallocate(
                $image,
                random_int(85, 135),
                random_int(35, 75),
                random_int(25, 70)
            );

            imagettftext($image, $size, $angle, $x, $y, $color, $fontPath, $character);
            $x += random_int(33, 38);
        }
    } else {
        $x = 18;
        $characters = str_split($code);

        foreach ($characters as $character) {
            $color = imagecolorallocate(
                $image,
                random_int(85, 135),
                random_int(35, 75),
                random_int(25, 70)
            );
            imagestring($image, 5, $x, random_int(24, 38), $character, $color);
            $x += 34;
        }
    }

    for ($index = 0; $index < 4; $index++) {
        $overlayColor = imagecolorallocate(
            $image,
            random_int(110, 155),
            random_int(55, 90),
            random_int(45, 80)
        );
        imageline(
            $image,
            random_int(0, (int) ($width / 4)),
            random_int(0, $height),
            random_int((int) ($width * 0.7), $width),
            random_int(0, $height),
            $overlayColor
        );
    }

    sendCaptchaHeaders('image/png');
    imagepng($image);
    imagedestroy($image);
    exit;
}

function renderAuthCaptchaSvg(string $context): void
{
    $captcha = getAuthCaptcha($context);
    $code = str_split((string) $captcha['code']);
    $width = 250;
    $height = 90;
    $fonts = ['Trebuchet MS', 'Verdana', 'Arial', 'Georgia'];
    $parts = [];

    $parts[] = '<rect x="0" y="0" width="250" height="90" rx="16" fill="#fcf8f3" />';
    $parts[] = '<rect x="4" y="4" width="242" height="82" rx="14" fill="#f7eee6" />';

    for ($index = 0; $index < 8; $index++) {
        $parts[] = sprintf(
            '<path d="M%d %d Q %d %d %d %d" fill="none" stroke="rgb(%d,%d,%d)" stroke-opacity="0.45" stroke-width="%d" />',
            random_int(0, 40),
            random_int(0, $height),
            random_int(70, 160),
            random_int(0, $height),
            random_int(180, $width),
            random_int(0, $height),
            random_int(180, 220),
            random_int(145, 190),
            random_int(130, 180),
            random_int(1, 3)
        );
    }

    for ($index = 0; $index < 120; $index++) {
        $parts[] = sprintf(
            '<circle cx="%d" cy="%d" r="%d" fill="rgb(%d,%d,%d)" fill-opacity="0.4" />',
            random_int(0, $width),
            random_int(0, $height),
            random_int(1, 2),
            random_int(175, 220),
            random_int(135, 190),
            random_int(120, 175)
        );
    }

    $x = 23;
    foreach ($code as $character) {
        $parts[] = sprintf(
            '<text x="%d" y="%d" font-family="%s" font-size="%d" font-weight="700" fill="rgb(%d,%d,%d)" transform="rotate(%d %d %d)">%s</text>',
            $x,
            random_int(55, 72),
            $fonts[array_rand($fonts)],
            random_int(30, 36),
            random_int(85, 135),
            random_int(35, 75),
            random_int(25, 70),
            random_int(-22, 22),
            $x,
            45,
            e($character)
        );
        $x += random_int(33, 38);
    }

    sendCaptchaHeaders('image/svg+xml; charset=UTF-8');
    echo '<svg xmlns="http://www.w3.org/2000/svg" width="' . $width . '" height="' . $height . '" viewBox="0 0 ' . $width . ' ' . $height . '" role="img" aria-label="Защитный код">';
    echo implode('', $parts);
    echo '</svg>';
    exit;
}

function getAuthGuardConfig(): array
{
    return [
        'window_seconds' => 900,
        'max_attempts' => 5,
        'lock_seconds' => 300,
    ];
}

function getAuthGuardState(string $context): array
{
    $context = normalizeAuthContext($context);
    $config = getAuthGuardConfig();
    $now = time();

    if (!isset($_SESSION['auth_guard']) || !is_array($_SESSION['auth_guard'])) {
        $_SESSION['auth_guard'] = [];
    }

    $state = isset($_SESSION['auth_guard'][$context]) && is_array($_SESSION['auth_guard'][$context])
        ? $_SESSION['auth_guard'][$context]
        : ['attempts' => [], 'locked_until' => 0];

    $attempts = [];
    if (isset($state['attempts']) && is_array($state['attempts'])) {
        foreach ($state['attempts'] as $attemptTime) {
            $attemptTime = (int) $attemptTime;
            if ($attemptTime >= $now - $config['window_seconds']) {
                $attempts[] = $attemptTime;
            }
        }
    }

    $lockedUntil = isset($state['locked_until']) ? (int) $state['locked_until'] : 0;
    if ($lockedUntil < $now) {
        $lockedUntil = 0;
    }

    $state = [
        'attempts' => $attempts,
        'locked_until' => $lockedUntil,
    ];

    $_SESSION['auth_guard'][$context] = $state;

    return $state;
}

function isAuthActionLocked(string $context): bool
{
    $state = getAuthGuardState($context);

    return (int) $state['locked_until'] > time();
}

function registerAuthFailure(string $context): void
{
    $context = normalizeAuthContext($context);
    $config = getAuthGuardConfig();
    $state = getAuthGuardState($context);
    $state['attempts'][] = time();

    if (count($state['attempts']) >= $config['max_attempts']) {
        $state['attempts'] = [];
        $state['locked_until'] = time() + $config['lock_seconds'];
    }

    $_SESSION['auth_guard'][$context] = $state;
}

function clearAuthGuard(string $context): void
{
    $context = normalizeAuthContext($context);

    if (isset($_SESSION['auth_guard'][$context])) {
        unset($_SESSION['auth_guard'][$context]);
    }
}

function getAuthLockMessage(string $context): string
{
    $context = normalizeAuthContext($context);
    $state = getAuthGuardState($context);
    $secondsLeft = max(1, (int) $state['locked_until'] - time());
    $minutesLeft = (int) ceil($secondsLeft / 60);
    $action = $context === 'register' ? 'регистрации' : 'входа';

    if ($minutesLeft <= 1) {
        return 'Слишком много попыток ' . $action . '. Попробуйте снова примерно через минуту.';
    }

    return 'Слишком много попыток ' . $action . '. Попробуйте снова через ' . $minutesLeft . ' мин.';
}

function requireAuth(): void
{
    if (!isAuthenticated()) {
        flashSet('error', 'Для продолжения нужно войти в систему.');
        redirectTo('login.php');
    }
}
