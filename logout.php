<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

clearCart();
logoutUser();
flashSet('success', 'Вы вышли из системы.');

redirectTo('login.php');
