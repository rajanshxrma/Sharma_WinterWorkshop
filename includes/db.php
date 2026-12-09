<?php
// CSC 4370 Project 3 - Codd MySQL Connection Helper
// Reads PUZZLE_DB_* environment variables first, then falls back to gitignored includes/db_config.local.php.

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function send_json($statusCode, $payload) {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($payload);
    exit;
}

function is_simulated_db_failure() {
    if (isset($_GET['simulate_db_down']) && $_GET['simulate_db_down'] === '1') {
        return true;
    }
    if (isset($_SERVER['HTTP_X_SIMULATE_DB_ERROR']) && $_SERVER['HTTP_X_SIMULATE_DB_ERROR'] === '1') {
        return true;
    }
    return false;
}

function get_db_config() {
    $localFile = __DIR__ . '/db_config.local.php';
    $local = file_exists($localFile) ? require $localFile : [];

    return [
        'host' => getenv('PUZZLE_DB_HOST') ?: ($local['host'] ?? 'localhost'),
        'port' => (int)(getenv('PUZZLE_DB_PORT') ?: ($local['port'] ?? 3306)),
        'name' => getenv('PUZZLE_DB_NAME') ?: ($local['name'] ?? ''),
        'user' => getenv('PUZZLE_DB_USER') ?: ($local['user'] ?? ''),
        'pass' => getenv('PUZZLE_DB_PASS') ?: ($local['pass'] ?? '')
    ];
}

function get_db_connection() {
    if (is_simulated_db_failure()) {
        throw new RuntimeException('Simulated application-scoped database connection outage.');
    }

    $cfg = get_db_config();
    if ($cfg['name'] === '' || $cfg['user'] === '') {
        throw new RuntimeException('Database configuration is missing on the server.');
    }

    $conn = new mysqli($cfg['host'], $cfg['user'], $cfg['pass'], $cfg['name'], $cfg['port']);
    $conn->set_charset('utf8mb4');
    return $conn;
}

function read_json_body() {
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return null;
    }
    $decoded = json_decode($raw, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
        return null;
    }
    return $decoded;
}

function get_csrf_token() {
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token($provided) {
    if (empty($_SESSION['csrf_token']) || !is_string($provided) || $provided === '') {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $provided);
}

function require_api_csrf($data = null) {
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if ($token === '' && is_array($data) && isset($data['csrf_token']) && is_string($data['csrf_token'])) {
        $token = $data['csrf_token'];
    }
    if (!verify_csrf_token($token)) {
        send_json(403, [
            'ok' => false,
            'code' => 'CSRF_INVALID',
            'message' => 'Missing or invalid CSRF token. Reload the page and try again.'
        ]);
    }
}
