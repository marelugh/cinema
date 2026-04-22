<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pdo = getDbConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'remove') {
        removeCartItem((int) ($_POST['cart_index'] ?? -1));
        flashSet('success', 'Билет удален из корзины.');
        redirectTo('cart.php');
    }

    if ($action === 'clear') {
        clearCart();
        flashSet('success', 'Корзина очищена.');
        redirectTo('cart.php');
    }

    if ($action === 'checkout') {
        requireAuth();

        $user = refreshCurrentUser();
        $cartItems = getCartItems();

        if ($user === null) {
            flashSet('error', 'Не удалось определить пользователя.');
            redirectTo('login.php');
        }

        if ($cartItems === []) {
            flashSet('error', 'Корзина пуста.');
            redirectTo('cart.php');
        }

        try {
            $pdo->beginTransaction();

            $seatCheck = $pdo->prepare(
                'SELECT COUNT(*) FROM ticket
                 WHERE id_session = :id_session AND row_number = :row_number AND seat_number = :seat_number'
            );

            foreach ($cartItems as $item) {
                $seatCheck->execute([
                    'id_session' => (int) $item['id_session'],
                    'row_number' => (int) $item['row_number'],
                    'seat_number' => (int) $item['seat_number'],
                ]);

                if ((int) $seatCheck->fetchColumn() > 0) {
                    throw new RuntimeException(
                        'Место ' . $item['row_number'] . '-' . $item['seat_number'] . ' уже занято.'
                    );
                }
            }

            $purchaseStmt = $pdo->prepare(
                'INSERT INTO purchase (purchase_datetime, total_amount, id_visitor)
                 VALUES (NOW(), :total_amount, :id_visitor)'
            );
            $purchaseStmt->execute([
                'total_amount' => cartTotal(),
                'id_visitor' => (int) $user['id_visitor'],
            ]);

            $purchaseId = (int) $pdo->lastInsertId();

            $ticketStmt = $pdo->prepare(
                'INSERT INTO ticket (row_number, seat_number, price, id_purchase, id_session)
                 VALUES (:row_number, :seat_number, :price, :id_purchase, :id_session)'
            );

            foreach ($cartItems as $item) {
                $ticketStmt->execute([
                    'row_number' => (int) $item['row_number'],
                    'seat_number' => (int) $item['seat_number'],
                    'price' => (float) $item['ticket_price'],
                    'id_purchase' => $purchaseId,
                    'id_session' => (int) $item['id_session'],
                ]);
            }

            $pdo->commit();

            clearCart();
            flashSet('success', 'Покупка успешно оформлена.');
            redirectTo('profile.php');
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            flashSet('error', 'Не удалось оформить заказ: ' . $exception->getMessage());
            redirectTo('cart.php');
        }
    }
}

$items = getCartItems();
$successMessage = flashGet('success');
$errorMessage = flashGet('error');

$pageTitle = 'Кинотеатр Аврора - Корзина';

require __DIR__ . '/includes/header.php';
?>
<section class="page-heading">
    <div>
        <p class="eyebrow">Корзина</p>
        <h1>Ваши выбранные билеты</h1>
        <p class="lead">Здесь собраны выбранные билеты перед окончательным оформлением покупки.</p>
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
        <?php if ($items === []): ?>
            <p class="empty-state">Корзина пуста. Перейдите в афишу и выберите подходящий сеанс.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                    <tr>
                        <th>Фильм</th>
                        <th>Дата</th>
                        <th>Время</th>
                        <th>Зал</th>
                        <th>Ряд</th>
                        <th>Место</th>
                        <th>Цена</th>
                        <th>Действие</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($items as $index => $item): ?>
                        <tr>
                            <td><?= e(translateDemoValue((string) $item['title'])) ?></td>
                            <td><?= e(formatDateRu((string) $item['session_date'])) ?></td>
                            <td><?= e(formatTimeShort((string) $item['session_time'])) ?></td>
                            <td>Зал <?= e((string) $item['hall_number']) ?></td>
                            <td><?= e((string) $item['row_number']) ?></td>
                            <td><?= e((string) $item['seat_number']) ?></td>
                            <td><?= e(number_format((float) $item['ticket_price'], 2, ',', ' ')) ?> ₽</td>
                            <td>
                                <form method="post" class="inline-form">
                                    <input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="cart_index" value="<?= e((string) $index) ?>">
                                    <button class="button danger small" type="submit">Удалить</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </article>

    <article class="card">
        <h2>Итог</h2>
        <div class="feature-pills">
            <span>Билетов: <?= e((string) cartCount()) ?></span>
            <span>Сумма: <?= e(number_format(cartTotal(), 2, ',', ' ')) ?> ₽</span>
        </div>

        <div class="stack-form cart-actions">
            <?php if ($items !== []): ?>
                <?php if (!isAuthenticated()): ?>
                    <p class="show-note">Чтобы завершить покупку, сначала войдите в систему или зарегистрируйтесь.</p>
                    <div class="actions-row">
                        <a class="button" href="login.php">Войти</a>
                        <a class="button secondary" href="register.php">Регистрация</a>
                    </div>
                <?php else: ?>
                    <form method="post">
                        <input type="hidden" name="action" value="checkout">
                        <button class="button" type="submit">Оформить покупку</button>
                    </form>
                <?php endif; ?>

                <form method="post">
                    <input type="hidden" name="action" value="clear">
                    <button class="button secondary" type="submit">Очистить корзину</button>
                </form>
            <?php endif; ?>
        </div>
    </article>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
