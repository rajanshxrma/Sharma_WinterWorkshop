<?php
session_start();
require_once __DIR__ . '/../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    send_json(405, ['ok' => false, 'code' => 'METHOD_NOT_ALLOWED', 'message' => 'Use GET for get_profile.php.']);
}

if (!isset($_SESSION['user_id'])) {
    send_json(401, ['ok' => false, 'code' => 'AUTH_REQUIRED', 'message' => 'Sign in to load your profile.']);
}

$userId = (int)$_SESSION['user_id'];

try {
    $conn = get_db_connection();

    $stmt = $conn->prepare('SELECT id, username, theme_mode, festive_theme, magic_tokens, story_chapter FROM users WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $profile = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$profile) {
        $conn->close();
        send_json(404, ['ok' => false, 'code' => 'USER_NOT_FOUND', 'message' => 'Account not found.']);
    }

    $gStmt = $conn->prepare('SELECT gift_code, gift_name, earned_at FROM user_gifts WHERE user_id = ? ORDER BY earned_at ASC');
    $gStmt->bind_param('i', $userId);
    $gStmt->execute();
    $gifts = $gStmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $gStmt->close();

    $rStmt = $conn->prepare('SELECT board_size, mode_name, difficulty, shuffle_depth, moves, duration_sec, assisted, created_at FROM game_sessions WHERE user_id = ? AND completed = 1 ORDER BY created_at DESC LIMIT 10');
    $rStmt->bind_param('i', $userId);
    $rStmt->execute();
    $recentDesc = $rStmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $rStmt->close();

    $conn->close();

    send_json(200, [
        'ok' => true,
        'profile' => [
            'id' => (int)$profile['id'],
            'username' => $profile['username'],
            'theme_mode' => $profile['theme_mode'],
            'festive_theme' => $profile['festive_theme'],
            'magic_tokens' => (int)$profile['magic_tokens'],
            'story_chapter' => (int)$profile['story_chapter']
        ],
        'gifts' => $gifts,
        'recent_runs' => array_reverse($recentDesc)
    ]);
} catch (Throwable $e) {
    send_json(503, [
        'ok' => false,
        'code' => 'DB_UNAVAILABLE',
        'message' => 'Database is temporarily unavailable. Profile could not be loaded.'
    ]);
}
