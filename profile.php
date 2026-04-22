<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

requireAuth();

$user = refreshCurrentUser();

if ($user === null) {
    flashSet('error', 'Сессия устарела. Войдите снова.');
    redirectTo('login.php');
}

$pdo = getDbConnection();
$stmt = $pdo->prepare(
    'SELECT
        p.id_purchase,
        p.purchase_datetime,
        p.total_amount,
        t.id_ticket,
        t.row_number,
        t.seat_number,
        t.price,
        f.title,
        ms.session_date,
        ms.session_time,
        h.hall_number
    FROM purchase AS p
    LEFT JOIN ticket AS t ON t.id_purchase = p.id_purchase
    LEFT JOIN movie_session AS ms ON ms.id_session = t.id_session
    LEFT JOIN film AS f ON f.id_film = ms.id_film
    LEFT JOIN cinema_hall AS h ON h.id_hall = ms.id_hall
    WHERE p.id_visitor = :id_visitor
    ORDER BY p.purchase_datetime DESC, t.id_ticket ASC'
);
$stmt->execute(['id_visitor' => $user['id_visitor']]);
$purchaseRows = $stmt->fetchAll();

$orders = [];
$totalSpent = 0.0;
$ticketCount = 0;

foreach ($purchaseRows as $row) {
    $purchaseId = (int) $row['id_purchase'];

    if (!isset($orders[$purchaseId])) {
        $orders[$purchaseId] = [
            'purchase_datetime' => (string) $row['purchase_datetime'],
            'total_amount' => (float) $row['total_amount'],
            'tickets' => [],
        ];
        $totalSpent += (float) $row['total_amount'];
    }

    if ($row['id_ticket'] !== null) {
        $ticketCount++;
        $orders[$purchaseId]['tickets'][] = [
            'title' => translateDemoValue((string) $row['title']),
            'session_date' => (string) $row['session_date'],
            'session_time' => (string) $row['session_time'],
            'hall_number' => (string) $row['hall_number'],
            'row_number' => (string) $row['row_number'],
            'seat_number' => (string) $row['seat_number'],
            'price' => (float) $row['price'],
        ];
    }
}

$pageTitle = 'Кинотеатр Аврора - Личный кабинет';
$successMessage = flashGet('success');
$errorMessage = flashGet('error');

require __DIR__ . '/includes/header.php';
?>
<section class="page-heading">
    <div>
        <p class="eyebrow">Профиль</p>
        <h1>Личный кабинет</h1>
        <p class="lead">Здесь хранятся ваши данные и оформленные покупки билетов.</p>
    </div>
</section>

<?php if ($successMessage !== ''): ?>
    <div class="flash success"><?= e($successMessage) ?></div>
<?php endif; ?>

<?php if ($errorMessage !== ''): ?>
    <div class="flash error"><?= e($errorMessage) ?></div>
<?php endif; ?>

<section class="summary-grid">
    <article class="info-panel">
        <h2>Данные пользователя</h2>
        <table class="simple-table">
            <tbody>
            <tr>
                <td>Логин</td>
                <td><?= e($user['login']) ?></td>
            </tr>
            <tr>
                <td>E-mail</td>
                <td><?= e($user['email']) ?></td>
            </tr>
            <tr>
                <td>Дата регистрации</td>
                <td><?= e(formatDateRu((string) $user['registration_date'])) ?></td>
            </tr>
            </tbody>
        </table>
    </article>

    <article class="info-panel">
        <h2>Статистика покупок</h2>
        <div class="feature-pills">
            <span>Заказов: <?= e((string) count($orders)) ?></span>
            <span>Билетов: <?= e((string) $ticketCount) ?></span>
            <span>Потрачено: <?= e(number_format($totalSpent, 2, ',', ' ')) ?> ₽</span>
        </div>
    </article>
</section>

<section class="home-section">
    <div class="section-head">
        <div>
            <p class="eyebrow">История</p>
            <h2>Ваши покупки</h2>
        </div>
    </div>

    <?php if ($orders === []): ?>
        <article class="card">
            <p class="empty-state">Покупок пока нет. Выберите сеанс и добавьте билет в корзину.</p>
        </article>
    <?php else: ?>
        <div class="profile-orders">
            <?php foreach ($orders as $purchaseId => $order): ?>
                <article class="card">
                    <h2>Заказ №<?= e((string) $purchaseId) ?></h2>
                    <p class="show-meta">
                        Оформлен <?= e(formatDateTimeRu($order['purchase_datetime'])) ?> ·
                        Сумма <?= e(number_format($order['total_amount'], 2, ',', ' ')) ?> ₽
                    </p>
                    <table class="simple-table">
                        <thead>
                        <tr>
                            <th>Фильм</th>
                            <th>Дата</th>
                            <th>Время</th>
                            <th>Зал</th>
                            <th>Ряд</th>
                            <th>Место</th>
                            <th>Цена</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($order['tickets'] as $ticket): ?>
                            <tr>
                                <td><?= e($ticket['title']) ?></td>
                                <td><?= e(formatDateRu($ticket['session_date'])) ?></td>
                                <td><?= e(formatTimeShort($ticket['session_time'])) ?></td>
                                <td>Зал <?= e($ticket['hall_number']) ?></td>
                                <td><?= e($ticket['row_number']) ?></td>
                                <td><?= e($ticket['seat_number']) ?></td>
                                <td><?= e(number_format($ticket['price'], 2, ',', ' ')) ?> ₽</td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
