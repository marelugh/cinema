<?php

declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

function getCartItems(): array
{
    return isset($_SESSION['cart']) && is_array($_SESSION['cart']) ? $_SESSION['cart'] : [];
}

function cartCount(): int
{
    return count(getCartItems());
}

function addCartItem(array $item): void
{
    $_SESSION['cart'][] = $item;
}

function removeCartItem(int $index): void
{
    if (!isset($_SESSION['cart'][$index])) {
        return;
    }

    unset($_SESSION['cart'][$index]);
    $_SESSION['cart'] = array_values($_SESSION['cart']);
}

function clearCart(): void
{
    $_SESSION['cart'] = [];
}

function cartTotal(): float
{
    $total = 0.0;

    foreach (getCartItems() as $item) {
        $total += (float) $item['ticket_price'];
    }

    return $total;
}
