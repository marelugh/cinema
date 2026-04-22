<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pdo = getDbConnection();
$successMessage = flashGet('success');
$errorMessage = flashGet('error');
$sessionId = (int) ($_GET['id_session'] ?? $_POST['id_session'] ?? 0);

if ($sessionId < 1) {
    flashSet('error', 'Сначала выберите сеанс.');
    redirectTo('films.php#sessions');
}

$cartSeatKeysBySession = [];

foreach (getCartItems() as $cartItem) {
    $cartSessionId = (int) $cartItem['id_session'];

    if (!isset($cartSeatKeysBySession[$cartSessionId])) {
        $cartSeatKeysBySession[$cartSessionId] = [];
    }

    $cartSeatKeysBySession[$cartSessionId][makeSeatKey((int) $cartItem['row_number'], (int) $cartItem['seat_number'])] = true;
}

$sessionStmt = $pdo->prepare(
    'SELECT
        ms.id_session,
        ms.session_date,
        ms.session_time,
        ms.ticket_price,
        f.title,
        f.poster_path,
        f.age_rating,
        h.hall_number,
        h.format,
        h.capacity,
        COUNT(t.id_ticket) AS booked_count
    FROM movie_session AS ms
    INNER JOIN film AS f ON f.id_film = ms.id_film
    INNER JOIN cinema_hall AS h ON h.id_hall = ms.id_hall
    LEFT JOIN ticket AS t ON t.id_session = ms.id_session
    WHERE ms.id_session = :id_session
    GROUP BY
        ms.id_session,
        ms.session_date,
        ms.session_time,
        ms.ticket_price,
        f.title,
        f.poster_path,
        f.age_rating,
        h.hall_number,
        h.format,
        h.capacity'
);
$sessionStmt->execute(['id_session' => $sessionId]);
$session = $sessionStmt->fetch();

if ($session === false) {
    flashSet('error', 'Сеанс не найден.');
    redirectTo('films.php#sessions');
}

$loadOccupiedSeatKeys = function (int $targetSessionId) use ($pdo): array {
    $occupiedStmt = $pdo->prepare(
        'SELECT row_number, seat_number
         FROM ticket
         WHERE id_session = :id_session'
    );
    $occupiedStmt->execute(['id_session' => $targetSessionId]);

    $occupiedSeatKeys = [];

    foreach ($occupiedStmt->fetchAll() as $seatRow) {
        $occupiedSeatKeys[makeSeatKey((int) $seatRow['row_number'], (int) $seatRow['seat_number'])] = true;
    }

    return $occupiedSeatKeys;
};

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string) ($_POST['action'] ?? '') === 'add_to_cart') {
    $selectedSeatValues = isset($_POST['selected_seats']) && is_array($_POST['selected_seats'])
        ? $_POST['selected_seats']
        : [];

    if ($selectedSeatValues === []) {
        flashSet('error', 'Выберите хотя бы одно место на схеме зала.');
        redirectTo('seat_selection.php?id_session=' . $sessionId);
    }

    $seatLayout = buildHallSeatLayout((int) $session['capacity']);
    $validSeatKeys = [];

    foreach ($seatLayout as $rowNumber => $seatNumbers) {
        foreach ($seatNumbers as $seatNumber) {
            $validSeatKeys[makeSeatKey((int) $rowNumber, (int) $seatNumber)] = true;
        }
    }

    $occupiedSeatKeys = $loadOccupiedSeatKeys($sessionId);
    $cartSeatKeys = isset($cartSeatKeysBySession[$sessionId]) ? $cartSeatKeysBySession[$sessionId] : [];
    $uniqueSeatKeys = [];
    $parsedSeats = [];
    $busySeats = [];

    foreach ($selectedSeatValues as $seatValue) {
        if (!is_string($seatValue)) {
            continue;
        }

        $parsedSeat = parseSeatKey($seatValue);

        if ($parsedSeat === null || !isset($validSeatKeys[$parsedSeat['key']])) {
            flashSet('error', 'Часть выбранных мест не распознана. Выберите места на схеме повторно.');
            redirectTo('seat_selection.php?id_session=' . $sessionId);
        }

        if (isset($uniqueSeatKeys[$parsedSeat['key']])) {
            continue;
        }

        if (isset($occupiedSeatKeys[$parsedSeat['key']]) || isset($cartSeatKeys[$parsedSeat['key']])) {
            $busySeats[] = 'ряд ' . $parsedSeat['row_number'] . ', место ' . $parsedSeat['seat_number'];
            continue;
        }

        $uniqueSeatKeys[$parsedSeat['key']] = true;
        $parsedSeats[] = $parsedSeat;
    }

    if ($busySeats !== []) {
        flashSet('error', 'Некоторые места уже недоступны: ' . implode('; ', $busySeats) . '.');
        redirectTo('seat_selection.php?id_session=' . $sessionId);
    }

    if ($parsedSeats === []) {
        flashSet('error', 'Выберите хотя бы одно свободное место.');
        redirectTo('seat_selection.php?id_session=' . $sessionId);
    }

    foreach ($parsedSeats as $parsedSeat) {
        addCartItem([
            'id_session' => $sessionId,
            'title' => (string) $session['title'],
            'poster_path' => (string) $session['poster_path'],
            'hall_number' => (string) $session['hall_number'],
            'format' => (string) $session['format'],
            'session_date' => (string) $session['session_date'],
            'session_time' => (string) $session['session_time'],
            'ticket_price' => (float) $session['ticket_price'],
            'row_number' => (int) $parsedSeat['row_number'],
            'seat_number' => (int) $parsedSeat['seat_number'],
        ]);
    }

    flashSet('success', 'В корзину добавлено билетов: ' . count($parsedSeats) . '.');
    redirectTo('cart.php');
}

$seatLayout = buildHallSeatLayout((int) $session['capacity']);
$occupiedSeatKeys = $loadOccupiedSeatKeys($sessionId);
$cartSeatKeys = isset($cartSeatKeysBySession[$sessionId]) ? $cartSeatKeysBySession[$sessionId] : [];
$availableSeatsCount = max(
    0,
    (int) $session['capacity'] - count($occupiedSeatKeys) - count($cartSeatKeys)
);
$maxSeatsPerRow = 0;

foreach ($seatLayout as $seatNumbers) {
    $maxSeatsPerRow = max($maxSeatsPerRow, count($seatNumbers));
}

$pageTitle = 'Кинотеатр Аврора - Выбор мест';
$bodyClass = 'page-seat-selection';

require __DIR__ . '/includes/header.php';
?>
<section class="page-heading">
    <div>
        <p class="eyebrow">Шаг 2</p>
        <h1>Выбор мест</h1>
        <p class="lead">Отметьте на схеме несколько удобных мест и добавьте их в корзину одним действием.</p>
    </div>
</section>

<?php if ($successMessage !== ''): ?>
    <div class="flash success"><?= e($successMessage) ?></div>
<?php endif; ?>

<?php if ($errorMessage !== ''): ?>
    <div class="flash error"><?= e($errorMessage) ?></div>
<?php endif; ?>

<section class="home-section">
    <div class="section-head">
        <div>
            <p class="eyebrow">Сеанс</p>
            <h2><?= e(translateDemoValue((string) $session['title'])) ?></h2>
        </div>
        <div class="actions-row">
            <a class="button secondary" href="films.php#sessions">Назад к сеансам</a>
            <a class="button tertiary" href="cart.php">Открыть корзину</a>
        </div>
    </div>

    <div class="seat-selection-stack">
        <aside class="card seat-selection-summary">
            <p class="show-meta">
                <?= e(formatDateRu((string) $session['session_date'])) ?> ·
                <?= e(formatTimeShort((string) $session['session_time'])) ?> ·
                Зал <?= e($session['hall_number']) ?>
            </p>

            <div class="feature-pills">
                <span><?= e(translateDemoValue((string) $session['format'])) ?></span>
                <span><?= e($session['age_rating']) ?></span>
                <span>Свободно: <?= e((string) $availableSeatsCount) ?></span>
            </div>

            <div class="seat-summary-box" data-seat-summary data-ticket-price="<?= e((string) $session['ticket_price']) ?>">
                <strong data-seat-count>0</strong>
                <span>мест выбрано</span>
                <p data-seat-total>0 ₽</p>
            </div>

            <div class="seat-summary-list">
                <p><strong>Цена за билет:</strong> <?= e(number_format((float) $session['ticket_price'], 2, ',', ' ')) ?> ₽</p>
                <p><strong>Выбранные места:</strong> <span data-seat-selection-label>пока не выбраны</span></p>
                <p><strong>Подсказка:</strong> после выбора мест они сразу добавятся в корзину, где можно оформить покупку.</p>
            </div>
        </aside>

        <article class="card seat-map-card seat-map-card-wide">
            <div class="seat-legend">
                <span><i class="seat-legend-mark available"></i> Свободно</span>
                <span><i class="seat-legend-mark selected"></i> Выбрано</span>
                <span><i class="seat-legend-mark cart"></i> Уже в вашей корзине</span>
                <span><i class="seat-legend-mark occupied"></i> Занято</span>
            </div>

            <?php if ($availableSeatsCount < 1): ?>
                <p class="empty-state">На этот сеанс свободных мест не осталось. Вернитесь к списку и выберите другой показ.</p>
            <?php else: ?>
                <form method="post" class="stack-form">
                    <input type="hidden" name="action" value="add_to_cart">
                    <input type="hidden" name="id_session" value="<?= e((string) $session['id_session']) ?>">

                    <div class="seat-map-wrap">
                        <div class="seat-map-track" style="--seat-count: <?= e((string) $maxSeatsPerRow) ?>;">
                            <div class="seat-screen-row">
                                <div class="seat-row-label seat-row-label-empty" aria-hidden="true"></div>
                                <div class="seat-screen">Экран</div>
                            </div>

                            <div class="seat-map">
                                <?php foreach ($seatLayout as $rowNumber => $seatNumbers): ?>
                                    <div class="seat-row">
                                        <div class="seat-row-label">Ряд <?= e((string) $rowNumber) ?></div>
                                        <div class="seat-row-seats">
                                            <?php foreach ($seatNumbers as $seatNumber): ?>
                                                <?php
                                                $seatKey = makeSeatKey((int) $rowNumber, (int) $seatNumber);
                                                $isOccupied = isset($occupiedSeatKeys[$seatKey]);
                                                $isInCart = isset($cartSeatKeys[$seatKey]);
                                                ?>
                                                <?php if ($isOccupied || $isInCart): ?>
                                                    <span class="seat-pill <?= $isInCart ? 'seat-cart' : 'seat-occupied' ?>">
                                                        <?= e((string) $seatNumber) ?>
                                                    </span>
                                                <?php else: ?>
                                                    <label class="seat-option">
                                                        <input class="seat-input" type="checkbox" name="selected_seats[]" value="<?= e($seatKey) ?>">
                                                        <span class="seat-pill seat-available"><?= e((string) $seatNumber) ?></span>
                                                    </label>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <div class="actions-row">
                        <button class="button" type="submit">Добавить выбранные места в корзину</button>
                    </div>
                </form>
            <?php endif; ?>
        </article>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var summary = document.querySelector('[data-seat-summary]');

    if (!summary) {
        return;
    }

    var checkboxes = document.querySelectorAll('input[name="selected_seats[]"]');
    var countNode = summary.querySelector('[data-seat-count]');
    var totalNode = summary.querySelector('[data-seat-total]');
    var selectionLabelNode = document.querySelector('[data-seat-selection-label]');
    var ticketPrice = parseFloat(summary.getAttribute('data-ticket-price') || '0');

    var formatCurrency = function (value) {
        return new Intl.NumberFormat('ru-RU', {
            style: 'currency',
            currency: 'RUB',
            maximumFractionDigits: 0
        }).format(value);
    };

    var updateSummary = function () {
        var selectedCount = 0;
        var selectedSeats = [];
        var index;
        var seatParts;

        for (index = 0; index < checkboxes.length; index++) {
            if (checkboxes[index].checked) {
                selectedCount++;
                seatParts = checkboxes[index].value.split('-');

                if (seatParts.length === 2) {
                    selectedSeats.push('ряд ' + seatParts[0] + ', место ' + seatParts[1]);
                }
            }
        }

        countNode.textContent = String(selectedCount);
        totalNode.textContent = selectedCount > 0 ? formatCurrency(selectedCount * ticketPrice) : '0 ₽';
        selectionLabelNode.textContent = selectedSeats.length > 0 ? selectedSeats.join('; ') : 'пока не выбраны';
    };

    for (var index = 0; index < checkboxes.length; index++) {
        checkboxes[index].addEventListener('change', updateSummary);
    }

    updateSummary();
});
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
