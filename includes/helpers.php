<?php

declare(strict_types=1);

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function selected($left, $right): string
{
    return (string) $left === (string) $right ? 'selected' : '';
}

function checked(bool $condition): string
{
    return $condition ? 'checked' : '';
}

function redirectTo(string $path): void
{
    header('Location: ' . $path);
    exit;
}

function flashSet(string $type, string $message): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    $_SESSION['flash'][$type] = $message;
}

function flashGet(string $type): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (!isset($_SESSION['flash'][$type])) {
        return '';
    }

    $message = (string) $_SESSION['flash'][$type];
    unset($_SESSION['flash'][$type]);

    return $message;
}

function formatDateRu(string $date): string
{
    $timestamp = strtotime($date);

    return $timestamp ? date('d.m.Y', $timestamp) : $date;
}

function formatTimeShort(string $time): string
{
    $timestamp = strtotime($time);

    return $timestamp ? date('H:i', $timestamp) : $time;
}

function formatDateTimeRu(string $datetime): string
{
    $timestamp = strtotime($datetime);

    return $timestamp ? date('d.m.Y H:i', $timestamp) : $datetime;
}

function translateDemoValue(string $value): string
{
    static $translations = [
        'Science Fiction' => 'Научная фантастика',
        'Drama' => 'Драма',
        'Comedy' => 'Комедия',
        'Animation' => 'Анимация',
        'Detective' => 'Детектив',
        'Dune: Part Two' => 'Дюна: Часть вторая',
        'Interstellar' => 'Интерстеллар',
        'Green Book' => 'Зеленая книга',
        'The Grand Budapest Hotel' => 'Отель "Гранд Будапешт"',
        'Spirited Away' => 'Унесенные призраками',
        'Sherlock Holmes' => 'Шерлок Холмс',
        'Laser' => 'Лазерный',
        'Classic' => 'Классический',
        'Silver Screen' => 'Серебряный экран',
        'VIP' => 'Премиум',
        'Olga Morozova' => 'Ольга Морозова',
        'Maksim Belov' => 'Максим Белов',
        'Demo User' => 'Демонстрационный пользователь',
    ];

    return $translations[$value] ?? $value;
}

function buildGalleryDescription(array $film): string
{
    $title = translateDemoValue((string) ($film['title'] ?? ''));
    $genreName = translateDemoValue((string) ($film['genre_name'] ?? ''));

    static $filmDescriptions = [
        'Дюна: Часть вторая' => 'Эпичная фантастика о борьбе за власть, судьбе целой планеты и выборе, который меняет будущее.',
        'Интерстеллар' => 'Космическая драма о путешествии сквозь время и пространство ради спасения человечества.',
        'Зеленая книга' => 'Теплая дорожная история о дружбе, взаимном уважении и переменах, которые приходят в пути.',
        'Отель "Гранд Будапешт"' => 'Стильная и ироничная история о легендарном консьерже, приключениях и потерянном времени.',
        'Унесенные призраками' => 'Волшебное аниме о смелости, взрослении и путешествии девочки через загадочный мир духов.',
        'Шерлок Холмс' => 'Динамичный детектив о знаменитом сыщике, запутанном расследовании и опасном противнике.',
    ];

    if (isset($filmDescriptions[$title])) {
        return $filmDescriptions[$title];
    }

    static $genreDescriptions = [
        'Научная фантастика' => 'История о космосе, будущем, технологиях и открытиях за пределами привычного мира.',
        'Драма' => 'Фильм с сильным эмоциональным акцентом, вниманием к героям и их внутренним переживаниям.',
        'Комедия' => 'Легкая история с яркими персонажами, иронией и настроением для приятного вечернего просмотра.',
        'Анимация' => 'Красочное кино для детей и взрослых с ярким миром, приключениями и запоминающимися героями.',
        'Детектив' => 'Сюжет с тайной, расследованием и постепенным раскрытием деталей, которые держат в напряжении.',
    ];

    if (isset($genreDescriptions[$genreName])) {
        return $genreDescriptions[$genreName];
    }

    return 'Фильм из текущей афиши кинотеатра с удобными сеансами и просмотром на большом экране.';
}

function translateReservationStatus(string $status): string
{
    static $translations = [
        'new' => 'Новая',
        'paid' => 'Оплачена',
        'cancelled' => 'Отменена',
    ];

    return $translations[$status] ?? $status;
}

function translateReservationLabel(string $value): string
{
    return str_replace(
        ['Hall ', 'Row ', 'Seat '],
        ['Зал ', 'Ряд ', 'Место '],
        $value
    );
}

function translateFilmMemoryStatus(string $status): string
{
    static $translations = [
        'draft' => 'Черновик',
        'ready' => 'Готов к показу',
        'archived' => 'Архив',
    ];

    return $translations[$status] ?? $status;
}

function normalizeSearchText(string $value): string
{
    $value = trim($value);

    if (function_exists('mb_strtolower')) {
        return mb_strtolower($value, 'UTF-8');
    }

    return strtolower($value);
}

function matchesDemoSearchValue(string $value, string $query): bool
{
    $query = normalizeSearchText($query);

    if ($query === '') {
        return true;
    }

    $original = normalizeSearchText($value);
    $translated = normalizeSearchText(translateDemoValue($value));

    return strpos($original, $query) !== false || strpos($translated, $query) !== false;
}

function makeSeatKey(int $rowNumber, int $seatNumber): string
{
    return $rowNumber . '-' . $seatNumber;
}

function parseSeatKey(string $value): ?array
{
    $parts = explode('-', trim($value), 2);

    if (count($parts) !== 2 || !ctype_digit($parts[0]) || !ctype_digit($parts[1])) {
        return null;
    }

    $rowNumber = (int) $parts[0];
    $seatNumber = (int) $parts[1];

    if ($rowNumber < 1 || $seatNumber < 1) {
        return null;
    }

    return [
        'row_number' => $rowNumber,
        'seat_number' => $seatNumber,
        'key' => makeSeatKey($rowNumber, $seatNumber),
    ];
}

function buildHallSeatLayout(int $capacity): array
{
    $capacity = max(0, $capacity);

    if ($capacity === 0) {
        return [];
    }

    if ($capacity >= 160) {
        $seatsPerRow = 15;
    } elseif ($capacity >= 110) {
        $seatsPerRow = 12;
    } else {
        $seatsPerRow = 10;
    }

    $layout = [];
    $rowsCount = (int) ceil($capacity / $seatsPerRow);
    $seatCounter = 0;

    for ($rowNumber = 1; $rowNumber <= $rowsCount; $rowNumber++) {
        $layout[$rowNumber] = [];

        for ($seatNumber = 1; $seatNumber <= $seatsPerRow && $seatCounter < $capacity; $seatNumber++) {
            $layout[$rowNumber][] = $seatNumber;
            $seatCounter++;
        }
    }

    return $layout;
}
