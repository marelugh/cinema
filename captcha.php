<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$context = (string) ($_GET['context'] ?? 'login');
$refresh = isset($_GET['refresh']) && (string) $_GET['refresh'] === '1';

if ($refresh) {
    refreshAuthCaptcha($context);
} else {
    getAuthCaptcha($context);
}

renderAuthCaptchaImage($context);
