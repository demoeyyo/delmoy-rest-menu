<?php
session_start();

$dbHost = 'localhost';
$dbName = 'delmoy_rest_menu';
$dbUser = 'root';
$dbPass = '';

try {
    $pdo = new PDO("mysql:host=$dbHost;dbname=$dbName;charset=utf8mb4", $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    die('Database connection failed.');
}

function getSettings(PDO $pdo): array
{
    return $pdo->query("SELECT setting_key, setting_value FROM menu_settings")->fetchAll(PDO::FETCH_KEY_PAIR);
}

function e($v): string
{return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }

    return $_SESSION['csrf'];
}
function csrf_check(): void
{
    if (! hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {http_response_code(403);die('Invalid CSRF token');}
}

// Normalises a WhatsApp number. Returns digits only (e.g. 2348012345678) or false.
function normalize_whatsapp(string $raw)
{
    $n = preg_replace('/[\s\-\(\)]/', '', $raw);
    if (preg_match('/^0[789][01]\d{8}$/', $n)) {
        return '234' . substr($n, 1);
    }
    // 08012345678
    if (preg_match('/^\+?234[789][01]\d{8}$/', $n)) {
        return ltrim($n, '+');
    }
    // +2348012345678
    if (preg_match('/^\+[1-9]\d{9,14}$/', $n)) {
        return substr($n, 1);
    }
    // other international
    return false;
}

function item_image(?string $img): string
{
    return $img ? 'uploads/items/' . rawurlencode($img) : 'data:image/svg+xml;utf8,' . rawurlencode(
        '<svg xmlns="http://www.w3.org/2000/svg" width="400" height="300"><rect width="100%" height="100%" fill="#fde7c8"/><text x="50%" y="55%" font-size="90" text-anchor="middle">🍽️</text></svg>');
}
