<?php
session_start();
require_once __DIR__ . '/../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    send_json(405, ['ok' => false, 'code' => 'METHOD_NOT_ALLOWED', 'message' => 'Use POST for save_session.php.']);
}

if (!isset($_SESSION['user_id'])) {
    send_json(401, ['ok' => false, 'code' => 'AUTH_REQUIRED', 'message' => 'You must log in before saving a completed run.']);
}

$data = read_json_body();
if ($data === null) {
    send_json(400, ['ok' => false, 'code' => 'INVALID_JSON', 'message' => 'Request body must be valid JSON.']);
}
require_api_csrf($data);

$allowedSizes = [3, 4, 6, 8, 10];
$allowedModes = ['Snowfall', 'Aurora', 'Gift Glow'];
$allowedDiffs = ['easy', 'normal', 'hard'];

$runToken = $data['run_token'] ?? null;
$boardSize = $data['board_size'] ?? null;
$modeName = $data['mode_name'] ?? null;
$difficulty = $data['difficulty'] ?? null;
$shuffleDepth = $data['shuffle_depth'] ?? null;
$moves = $data['moves'] ?? null;
$durationSec = $data['duration_sec'] ?? null;
$assisted = $data['assisted'] ?? 0;
$initialBoard = $data['initial_board'] ?? [];
$solutionPath = $data['solution_path'] ?? [];

if (!is_string($runToken) || trim($runToken) === '' || strlen($runToken) > 64) {
    send_json(422, ['ok' => false, 'code' => 'VALIDATION_ERROR', 'message' => 'run_token must be a non-empty string up to 64 characters.']);
}
if (!is_int($boardSize) || !in_array($boardSize, $allowedSizes, true)) {
    send_json(422, ['ok' => false, 'code' => 'VALIDATION_ERROR', 'message' => 'board_size must be an integer in [3, 4, 6, 8, 10].']);
}
if (!is_string($modeName) || !in_array($modeName, $allowedModes, true)) {
    send_json(422, ['ok' => false, 'code' => 'VALIDATION_ERROR', 'message' => 'mode_name must be Snowfall, Aurora, or Gift Glow.']);
}
if (!is_string($difficulty) || !in_array($difficulty, $allowedDiffs, true)) {
    send_json(422, ['ok' => false, 'code' => 'VALIDATION_ERROR', 'message' => 'difficulty must be easy, normal, or hard.']);
}
if (!is_int($shuffleDepth) || $shuffleDepth < 1 || $shuffleDepth > 500) {
    send_json(422, ['ok' => false, 'code' => 'VALIDATION_ERROR', 'message' => 'shuffle_depth must be an integer from 1 to 500.']);
}
if (!is_int($moves) || $moves < 1 || $moves > 100000) {
    send_json(422, ['ok' => false, 'code' => 'VALIDATION_ERROR', 'message' => 'moves must be an integer from 1 to 100000.']);
}
if (!is_int($durationSec) || $durationSec < 0 || $durationSec > 86400) {
    send_json(422, ['ok' => false, 'code' => 'VALIDATION_ERROR', 'message' => 'duration_sec must be an integer from 0 to 86400.']);
}
if (!is_int($assisted) || ($assisted !== 0 && $assisted !== 1)) {
    send_json(422, ['ok' => false, 'code' => 'VALIDATION_ERROR', 'message' => 'assisted must be 0 or 1.']);
}
if (!is_array($initialBoard) || count($initialBoard) !== ($boardSize * $boardSize)) {
    send_json(422, ['ok' => false, 'code' => 'VALIDATION_ERROR', 'message' => 'initial_board must contain exactly board_size * board_size tiles.']);
}

$userId = (int)$_SESSION['user_id'];
$initialBoardJson = json_encode($initialBoard);
$solutionPathJson = json_encode(is_array($solutionPath) ? $solutionPath : []);

$conn = null;
try {
    $conn = get_db_connection();
    $conn->begin_transaction();

    // Prevent duplicate submission of the exact same run_token
    $dupStmt = $conn->prepare('SELECT id FROM game_sessions WHERE run_token = ? LIMIT 1');
    $dupStmt->bind_param('s', $runToken);
    $dupStmt->execute();
    $dupRow = $dupStmt->get_result()->fetch_assoc();
    $dupStmt->close();

    if ($dupRow) {
        $conn->rollback();
        $conn->close();
        send_json(409, [
            'ok' => false,
            'code' => 'DUPLICATE_RUN',
            'message' => 'This completed run was already recorded. Duplicate save rejected.'
        ]);
    }

    // 1. Insert puzzle record
    $pStmt = $conn->prepare('INSERT INTO puzzles (board_size, mode_name, difficulty, shuffle_depth, initial_board_json, solution_path_json) VALUES (?, ?, ?, ?, ?, ?)');
    $pStmt->bind_param('ississ', $boardSize, $modeName, $difficulty, $shuffleDepth, $initialBoardJson, $solutionPathJson);
    $pStmt->execute();
    $puzzleId = (int)$conn->insert_id;
    $pStmt->close();

    // 2. Insert completed session
    $sStmt = $conn->prepare('INSERT INTO game_sessions (user_id, puzzle_id, run_token, board_size, mode_name, difficulty, shuffle_depth, moves, duration_sec, assisted, completed) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)');
    $sStmt->bind_param('iisissiiii', $userId, $puzzleId, $runToken, $boardSize, $modeName, $difficulty, $shuffleDepth, $moves, $durationSec, $assisted);
    $sStmt->execute();
    $sessionId = (int)$conn->insert_id;
    $sStmt->close();

    // 3. Award +1 magic token and advance story chapter up to chapter 4
    $uStmt = $conn->prepare('UPDATE users SET magic_tokens = magic_tokens + 1, story_chapter = LEAST(4, story_chapter + 1) WHERE id = ?');
    $uStmt->bind_param('i', $userId);
    $uStmt->execute();
    $uStmt->close();

    // 4. Evaluate unique milestone gifts (UNIQUE(user_id, gift_code) prevents duplicates)
    $newGifts = [];
    $awardGift = function ($code, $name) use ($conn, $userId, &$newGifts) {
        $gStmt = $conn->prepare('INSERT IGNORE INTO user_gifts (user_id, gift_code, gift_name) VALUES (?, ?, ?)');
        $gStmt->bind_param('iss', $userId, $code, $name);
        $gStmt->execute();
        $added = $gStmt->affected_rows > 0;
        $gStmt->close();
        if ($added) {
            $newGifts[] = $name;
        }
    };

    $awardGift('first_solve', 'First Solve');
    if ($durationSec <= 60) {
        $awardGift('speed_finisher', 'Speed Finisher');
    }

    $mStmt = $conn->prepare('SELECT COUNT(DISTINCT mode_name) AS mode_count FROM game_sessions WHERE user_id = ? AND completed = 1');
    $mStmt->bind_param('i', $userId);
    $mStmt->execute();
    $modeCount = (int)$mStmt->get_result()->fetch_assoc()['mode_count'];
    $mStmt->close();

    if ($modeCount >= 3) {
        $awardGift('three_mode_explorer', 'Three-Mode Explorer');
    }

    // 5. Log analytics event
    $metaJson = json_encode([
        'session_id' => $sessionId,
        'difficulty' => $difficulty,
        'moves' => $moves,
        'duration_sec' => $durationSec,
        'assisted' => $assisted
    ]);
    $evType = 'session_completed';
    $aStmt = $conn->prepare('INSERT INTO analytics_events (user_id, event_type, board_size, mode_name, metadata_json) VALUES (?, ?, ?, ?, ?)');
    $aStmt->bind_param('isiss', $userId, $evType, $boardSize, $modeName, $metaJson);
    $aStmt->execute();
    $aStmt->close();

    // Read authoritative user state back inside transaction
    $readUser = $conn->prepare('SELECT magic_tokens, story_chapter FROM users WHERE id = ? LIMIT 1');
    $readUser->bind_param('i', $userId);
    $readUser->execute();
    $uRow = $readUser->get_result()->fetch_assoc();
    $readUser->close();

    $readGifts = $conn->prepare('SELECT gift_code, gift_name, earned_at FROM user_gifts WHERE user_id = ? ORDER BY earned_at ASC');
    $readGifts->bind_param('i', $userId);
    $readGifts->execute();
    $allGifts = $readGifts->get_result()->fetch_all(MYSQLI_ASSOC);
    $readGifts->close();

    $conn->commit();
    $conn->close();

    send_json(201, [
        'ok' => true,
        'session_id' => $sessionId,
        'puzzle_id' => $puzzleId,
        'magic_tokens' => (int)$uRow['magic_tokens'],
        'story_chapter' => (int)$uRow['story_chapter'],
        'new_gifts' => $newGifts,
        'gifts' => $allGifts
    ]);
} catch (Throwable $e) {
    if ($conn instanceof mysqli) {
        try {
            $conn->rollback();
            $conn->close();
        } catch (Throwable $ignore) {
            // ignore rollback errors
        }
    }
    send_json(503, [
        'ok' => false,
        'code' => 'DB_UNAVAILABLE',
        'message' => 'Database temporarily unavailable. Results are kept in memory for this visit only.'
    ]);
}
