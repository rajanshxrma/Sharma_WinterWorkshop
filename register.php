<?php
session_start();
require_once __DIR__ . '/includes/db.php';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
$usernameValue = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usernameValue = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid form token. Reload the page and try again.';
    } elseif (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $usernameValue)) {
        $error = 'Username must be 3 to 30 letters, numbers, or underscores.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        try {
            $conn = get_db_connection();
            $check = $conn->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
            $check->bind_param('s', $usernameValue);
            $check->execute();
            $exists = $check->get_result()->fetch_assoc();
            $check->close();

            if ($exists) {
                $error = 'That username is already taken. Choose another one.';
                $conn->close();
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare('INSERT INTO users (username, password_hash, theme_mode, festive_theme, magic_tokens, story_chapter) VALUES (?, ?, "day", "auto", 2, 0)');
                $stmt->bind_param('ss', $usernameValue, $hash);
                $stmt->execute();
                $newUserId = (int)$conn->insert_id;
                $stmt->close();
                $conn->close();

                session_regenerate_id(true);
                $_SESSION['user_id'] = $newUserId;
                $_SESSION['username'] = $usernameValue;
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                header('Location: index.php');
                exit;
            }
        } catch (Throwable $e) {
            $error = 'Database error during registration. Please try again.';
        }
    }
}
$csrfToken = get_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Santa's Workshop</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="theme-day festive-frost_morning">
    <div class="page-wrap auth-box">
        <header class="site-header">
            <h1>Register</h1>
            <nav class="top-nav">
                <a class="nav-link" href="index.php">Back to Puzzle</a>
            </nav>
        </header>

        <main class="panel">
            <h2>Create a Workshop Account</h2>
            <p class="small-note">New accounts start with 2 Magic Tokens and Chapter 0 unlocked.</p>

            <?php if ($error !== ''): ?>
                <div class="message-box error" role="alert"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <form method="post" action="register.php">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                <div class="form-group">
                    <label for="username">Username (3-30 chars)</label>
                    <input type="text" id="username" name="username" required maxlength="30" value="<?php echo htmlspecialchars($usernameValue, ENT_QUOTES, 'UTF-8'); ?>">
                </div>
                <div class="form-group">
                    <label for="password">Password (min 6 chars)</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>
                <button type="submit" class="btn">Create Account</button>
            </form>

            <p class="small-note">Already have an account? <a href="login.php">Log in here</a>.</p>
        </main>
    </div>
</body>
</html>
