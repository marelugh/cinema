<?php

declare(strict_types=1);

$pageTitle = $pageTitle ?? 'Кинотеатр Аврора';
$currentPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
$activePage = in_array($currentPage, ['seat_selection.php', 'order.php'], true) ? 'films.php' : $currentPage;
$bodyClass = $bodyClass ?? '';
$headerUser = currentUser();
$cartItemsCount = cartCount();

$primaryLinks = [
    'index.php' => 'Главная',
    'films.php' => 'Афиша и билеты',
    'gallery.php' => 'Галерея',
    'contacts.php' => 'Контакты',
    'guestbook.php' => 'Гостевая книга',
];

$secondaryLinks = [
    'cart.php' => $cartItemsCount > 0 ? 'Корзина (' . $cartItemsCount . ')' : 'Корзина',
];

if ($headerUser !== null) {
    $secondaryLinks['profile.php'] = 'Личный кабинет';
    $secondaryLinks['logout.php'] = 'Выход';
} else {
    $secondaryLinks['login.php'] = 'Вход';
    $secondaryLinks['register.php'] = 'Регистрация';
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body<?= $bodyClass !== '' ? ' class="' . e($bodyClass) . '"' : '' ?>>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="index.php">Кинотеатр Аврора</a>
        <div class="header-navs">
            <nav class="site-nav site-nav-primary">
                <?php foreach ($primaryLinks as $path => $label): ?>
                    <a href="<?= e($path) ?>" class="<?= $activePage === $path ? 'is-active' : '' ?>"><?= e($label) ?></a>
                <?php endforeach; ?>
            </nav>

            <div class="header-tools">
                <?php if ($headerUser !== null): ?>
                    <span class="nav-user">Пользователь: <?= e($headerUser['login']) ?></span>
                <?php endif; ?>

                <nav class="site-nav site-nav-secondary">
                    <?php foreach ($secondaryLinks as $path => $label): ?>
                        <a href="<?= e($path) ?>" class="<?= $activePage === $path ? 'is-active' : '' ?>"><?= e($label) ?></a>
                    <?php endforeach; ?>
                </nav>
            </div>
        </div>
    </div>
</header>
<main class="container">
