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

    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid form token. Reload the page and try again.';
    } elseif ($usernameValue === '' || $password === '') {
        $error = 'Enter both your username and password.';
    } else {
        try {
            $conn = get_db_connection();
            $stmt = $conn->prepare('SELECT id, username, password_hash FROM users WHERE username = ? LIMIT 1');
            $stmt->bind_param('s', $usernameValue);
            $stmt->execute();
            $res = $stmt->get_result();
            $user = $res->fetch_assoc();
            $stmt->close();
            $conn->close();

            if ($user && password_verify($password, $user['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int)$user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                header('Location: index.php');
                exit;
            } else {
                $error = 'Invalid username or password.';
            }
        } catch (Throwable $e) {
            $error = 'Database is currently unavailable. Please try again shortly.';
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
    <title>Log In - Santa's Workshop</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="theme-day festive-frost_morning">
    <div class="page-wrap auth-box">
        <header class="site-header">
            <h1>Log In</h1>
            <nav class="top-nav">
                <a class="nav-link" href="index.php">Back to Puzzle</a>
            </nav>
        </header>

        <main class="panel">
            <h2>Sign In to Save Progress</h2>
            <p class="small-note">Your puzzle runs, theme preference, gifts, magic tokens, and story chapters save in Codd MySQL.</p>

            <?php if ($error !== ''): ?>
                <div class="message-box error" role="alert"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <form method="post" action="login.php">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required maxlength="50" value="<?php echo htmlspecialchars($usernameValue, ENT_QUOTES, 'UTF-8'); ?>">
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <button type="submit" class="btn">Log In</button>
            </form>

            <p class="small-note">Need an account? <a href="register.php">Register here</a>.</p>
        </main>
    </div>
</body>
</html>
