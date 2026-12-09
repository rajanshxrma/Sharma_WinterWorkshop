<?php
session_start();
require_once __DIR__ . '/../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    send_json(405, ['ok' => false, 'code' => 'METHOD_NOT_ALLOWED', 'message' => 'Use POST for update_theme.php.']);
}

if (!isset($_SESSION['user_id'])) {
    send_json(401, ['ok' => false, 'code' => 'AUTH_REQUIRED', 'message' => 'Sign in to save theme preferences.']);
}

$data = read_json_body();
if ($data === null) {
    send_json(400, ['ok' => false, 'code' => 'INVALID_JSON', 'message' => 'Request body must be valid JSON.']);
}
require_api_csrf($data);

$themeMode = $data['theme_mode'] ?? '';
$festiveTheme = $data['festive_theme'] ?? '';

$allowedModes = ['day', 'night'];
$allowedFestive = ['auto', 'frost_morning', 'starlight_night', 'golden_master'];

if (!in_array($themeMode, $allowedModes, true)) {
    send_json(422, ['ok' => false, 'code' => 'VALIDATION_ERROR', 'message' => 'theme_mode must be day or night.']);
}
if (!in_array($festiveTheme, $allowedFestive, true)) {
    send_json(422, ['ok' => false, 'code' => 'VALIDATION_ERROR', 'message' => 'festive_theme must be auto, frost_morning, starlight_night, or golden_master.']);
}

$userId = (int)$_SESSION['user_id'];

try {
    $conn = get_db_connection();
    $stmt = $conn->prepare('UPDATE users SET theme_mode = ?, festive_theme = ? WHERE id = ?');
    $stmt->bind_param('ssi', $themeMode, $festiveTheme, $userId);
    $stmt->execute();
    $stmt->close();

    $read = $conn->prepare('SELECT theme_mode, festive_theme FROM users WHERE id = ? LIMIT 1');
    $read->bind_param('i', $userId);
    $read->execute();
    $row = $read->get_result()->fetch_assoc();
    $read->close();
    $conn->close();

    send_json(200, [
        'ok' => true,
        'theme_mode' => $row['theme_mode'],
        'festive_theme' => $row['festive_theme']
    ]);
} catch (Throwable $e) {
    send_json(503, [
        'ok' => false,
        'code' => 'DB_UNAVAILABLE',
        'message' => 'Database temporarily unavailable. Theme preference was not saved.'
    ]);
}
