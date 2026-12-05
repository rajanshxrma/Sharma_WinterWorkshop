<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
$chapters = require __DIR__ . '/../includes/story_data.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    send_json(405, ['ok' => false, 'code' => 'METHOD_NOT_ALLOWED', 'message' => 'Use GET for story_access.php.']);
}

if (!isset($_SESSION['user_id'])) {
    send_json(401, ['ok' => false, 'code' => 'AUTH_REQUIRED', 'message' => 'Sign in to read Christmas Story chapters.']);
}

$requested = isset($_GET['chapter']) ? (int)$_GET['chapter'] : 0;
if ($requested < 1 || $requested > 4 || !isset($chapters[$requested])) {
    send_json(422, ['ok' => false, 'code' => 'VALIDATION_ERROR', 'message' => 'chapter must be an integer from 1 to 4.']);
}

$userId = (int)$_SESSION['user_id'];

try {
    $conn = get_db_connection();
    $stmt = $conn->prepare('SELECT story_chapter FROM users WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {
        $conn->close();
        send_json(404, ['ok' => false, 'code' => 'USER_NOT_FOUND', 'message' => 'Account not found.']);
    }

    $unlockedChapter = (int)$row['story_chapter'];
    if ($requested > $unlockedChapter) {
        $evType = 'story_access_denied';
        $meta = json_encode(['requested' => $requested, 'unlocked' => $unlockedChapter]);
        $log = $conn->prepare('INSERT INTO analytics_events (user_id, event_type, metadata_json) VALUES (?, ?, ?)');
        $log->bind_param('iss', $userId, $evType, $meta);
        $log->execute();
        $log->close();
        $conn->close();

        send_json(403, [
            'ok' => false,
            'code' => 'CHAPTER_LOCKED',
            'story_chapter' => $unlockedChapter,
            'message' => 'Chapter ' . $requested . ' is still locked. Finish more puzzles to unlock it.'
        ]);
    }

    $conn->close();
    send_json(200, [
        'ok' => true,
        'chapter' => $requested,
        'story_chapter' => $unlockedChapter,
        'title' => $chapters[$requested]['title'],
        'body' => $chapters[$requested]['body']
    ]);
} catch (Throwable $e) {
    send_json(503, [
        'ok' => false,
        'code' => 'DB_UNAVAILABLE',
        'message' => 'Database temporarily unavailable. Story chapter could not be verified.'
    ]);
}
