<?php
session_start();
require_once __DIR__ . '/../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    send_json(405, ['ok' => false, 'code' => 'METHOD_NOT_ALLOWED', 'message' => 'Use POST for use_powerup.php.']);
}

if (!isset($_SESSION['user_id'])) {
    send_json(401, ['ok' => false, 'code' => 'AUTH_REQUIRED', 'message' => 'Sign in to spend Magic Tokens.']);
}

$data = read_json_body();
if ($data === null) {
    send_json(400, ['ok' => false, 'code' => 'INVALID_JSON', 'message' => 'Request body must be valid JSON.']);
}
require_api_csrf($data);

$type = $data['type'] ?? '';
$boardSize = isset($data['board_size']) && is_int($data['board_size']) ? $data['board_size'] : 4;
$modeName = isset($data['mode_name']) && is_string($data['mode_name']) ? $data['mode_name'] : 'Snowfall';

if (!in_array($type, ['hint', 'preview'], true)) {
    send_json(422, ['ok' => false, 'code' => 'VALIDATION_ERROR', 'message' => 'type must be hint or preview.']);
}

$userId = (int)$_SESSION['user_id'];
$conn = null;

try {
    $conn = get_db_connection();
    $conn->begin_transaction();

    $stmt = $conn->prepare('SELECT magic_tokens FROM users WHERE id = ? FOR UPDATE');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {
        $conn->rollback();
        $conn->close();
        send_json(404, ['ok' => false, 'code' => 'USER_NOT_FOUND', 'message' => 'Account not found.']);
    }

    $currentTokens = (int)$row['magic_tokens'];
    if ($currentTokens <= 0) {
        $conn->rollback();
        $conn->close();
        send_json(409, [
            'ok' => false,
            'code' => 'INSUFFICIENT_TOKENS',
            'magic_tokens' => 0,
            'message' => 'Out of Magic Tokens (0 left). Complete a puzzle to earn +1 token.'
        ]);
    }

    $newTokens = $currentTokens - 1;
    $upd = $conn->prepare('UPDATE users SET magic_tokens = ? WHERE id = ?');
    $upd->bind_param('ii', $newTokens, $userId);
    $upd->execute();
    $upd->close();

    $evType = 'powerup_used';
    $metaJson = json_encode(['powerup_type' => $type, 'tokens_after' => $newTokens]);
    $log = $conn->prepare('INSERT INTO analytics_events (user_id, event_type, board_size, mode_name, metadata_json) VALUES (?, ?, ?, ?, ?)');
    $log->bind_param('isiss', $userId, $evType, $boardSize, $modeName, $metaJson);
    $log->execute();
    $log->close();

    $conn->commit();
    $conn->close();

    send_json(200, [
        'ok' => true,
        'type' => $type,
        'magic_tokens' => $newTokens,
        'message' => 'Spent 1 Magic Token for ' . $type . '.'
    ]);
} catch (Throwable $e) {
    if ($conn instanceof mysqli) {
        try {
            $conn->rollback();
            $conn->close();
        } catch (Throwable $ignore) {
            // ignore
        }
    }
    send_json(503, [
        'ok' => false,
        'code' => 'DB_UNAVAILABLE',
        'message' => 'Database temporarily unavailable. Token balance could not be updated.'
    ]);
}
