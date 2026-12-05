<?php
session_start();
require_once __DIR__ . '/../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    send_json(405, ['ok' => false, 'code' => 'METHOD_NOT_ALLOWED', 'message' => 'Use GET for get_leaderboard.php.']);
}

$allowedSizes = [3, 4, 6, 8, 10];
$allowedDiffs = ['all', 'easy', 'normal', 'hard'];

$size = isset($_GET['size']) ? (int)$_GET['size'] : 4;
$difficulty = isset($_GET['difficulty']) ? trim($_GET['difficulty']) : 'all';
$assisted = isset($_GET['assisted']) ? (int)$_GET['assisted'] : 0;

if (!in_array($size, $allowedSizes, true)) {
    send_json(422, ['ok' => false, 'code' => 'VALIDATION_ERROR', 'message' => 'size must be one of 3, 4, 6, 8, 10.']);
}
if (!in_array($difficulty, $allowedDiffs, true)) {
    send_json(422, ['ok' => false, 'code' => 'VALIDATION_ERROR', 'message' => 'difficulty must be all, easy, normal, or hard.']);
}
if ($assisted !== 0 && $assisted !== 1) {
    send_json(422, ['ok' => false, 'code' => 'VALIDATION_ERROR', 'message' => 'assisted must be 0 or 1.']);
}

try {
    $conn = get_db_connection();

    if ($difficulty === 'all') {
        $sql = 'SELECT u.username, gs.mode_name, gs.difficulty, gs.moves, gs.duration_sec, gs.created_at
                FROM game_sessions gs
                INNER JOIN users u ON u.id = gs.user_id
                WHERE gs.completed = 1 AND gs.board_size = ? AND gs.assisted = ?
                ORDER BY gs.moves ASC, gs.duration_sec ASC, gs.created_at ASC
                LIMIT 15';
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('ii', $size, $assisted);
    } else {
        $sql = 'SELECT u.username, gs.mode_name, gs.difficulty, gs.moves, gs.duration_sec, gs.created_at
                FROM game_sessions gs
                INNER JOIN users u ON u.id = gs.user_id
                WHERE gs.completed = 1 AND gs.board_size = ? AND gs.difficulty = ? AND gs.assisted = ?
                ORDER BY gs.moves ASC, gs.duration_sec ASC, gs.created_at ASC
                LIMIT 15';
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('isi', $size, $difficulty, $assisted);
    }
    $stmt->execute();
    $scores = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    if ($difficulty === 'all') {
        $aggSql = 'SELECT COUNT(*) AS sample_size,
                          COALESCE(ROUND(AVG(moves), 1), 0) AS avg_moves,
                          COALESCE(ROUND(AVG(duration_sec), 1), 0) AS avg_seconds,
                          COALESCE(MIN(moves), 0) AS best_moves
                   FROM game_sessions
                   WHERE completed = 1 AND board_size = ? AND assisted = ?';
        $aggStmt = $conn->prepare($aggSql);
        $aggStmt->bind_param('ii', $size, $assisted);
    } else {
        $aggSql = 'SELECT COUNT(*) AS sample_size,
                          COALESCE(ROUND(AVG(moves), 1), 0) AS avg_moves,
                          COALESCE(ROUND(AVG(duration_sec), 1), 0) AS avg_seconds,
                          COALESCE(MIN(moves), 0) AS best_moves
                   FROM game_sessions
                   WHERE completed = 1 AND board_size = ? AND difficulty = ? AND assisted = ?';
        $aggStmt = $conn->prepare($aggSql);
        $aggStmt->bind_param('isi', $size, $difficulty, $assisted);
    }
    $aggStmt->execute();
    $agg = $aggStmt->get_result()->fetch_assoc();
    $aggStmt->close();

    $conn->close();

    send_json(200, [
        'ok' => true,
        'filters' => [
            'size' => $size,
            'difficulty' => $difficulty,
            'assisted' => $assisted
        ],
        'analytics' => [
            'sample_size' => (int)$agg['sample_size'],
            'avg_moves' => (float)$agg['avg_moves'],
            'avg_seconds' => (float)$agg['avg_seconds'],
            'best_moves' => (int)$agg['best_moves']
        ],
        'scores' => $scores
    ]);
} catch (Throwable $e) {
    send_json(503, [
        'ok' => false,
        'code' => 'DB_UNAVAILABLE',
        'message' => 'Database temporarily unavailable. Leaderboard switched to visit-only fallback.'
    ]);
}
