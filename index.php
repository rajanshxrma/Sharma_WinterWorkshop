<?php
session_start();
require_once __DIR__ . '/includes/db.php';
$loggedIn = isset($_SESSION['user_id']) && isset($_SESSION['username']);
$currentUsername = $loggedIn ? $_SESSION['username'] : '';
$csrfToken = get_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Santa's Workshop - 15 Puzzle | CSC 4370 Project 3</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="theme-day festive-frost_morning">
    <a href="#main-content" class="skip-link">Skip to main content</a>

    <div class="page-wrap">
        <header class="site-header">
            <div>
                <h1>Santa's Workshop - 15 Puzzle</h1>
                <p class="subtitle">Rajan Sharma - CSC 4370 Project 3</p>
            </div>
            <nav class="top-nav" aria-label="Main navigation">
                <a class="nav-link active" href="index.php">Play Workshop</a>
                <?php if ($loggedIn): ?>
                    <span class="subtitle">Signed in as <strong><?php echo htmlspecialchars($currentUsername, ENT_QUOTES, 'UTF-8'); ?></strong></span>
                    <form method="post" action="logout.php" class="inline-form">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                        <button type="submit" class="nav-link">Log Out</button>
                    </form>
                <?php else: ?>
                    <a class="nav-link" href="login.php">Log In</a>
                    <a class="nav-link" href="register.php">Register</a>
                <?php endif; ?>
                <a class="nav-link" href="../web/hw1/index.html">Course Homepage</a>
            </nav>
        </header>

        <main id="main-content">
            <section class="panel" aria-labelledby="puzzle-heading">
                <h2 id="puzzle-heading">Winter Image Puzzle Board</h2>
                <p>Slide tiles next to the empty space to restore the winter scene. Use click/tap, Tab + Enter, or Arrow keys on the board.</p>

                <div class="row-wrap" role="group" aria-label="Puzzle visual modes">
                    <span><strong>Mode:</strong></span>
                    <button type="button" class="btn btn-mode active" data-mode="Snowfall">Snowfall</button>
                    <button type="button" class="btn btn-secondary btn-mode" data-mode="Aurora">Aurora</button>
                    <button type="button" class="btn btn-secondary btn-mode" data-mode="Gift Glow">Gift Glow</button>
                </div>

                <div class="row-wrap">
                    <div>
                        <label for="boardSize">Size:</label>
                        <select id="boardSize">
                            <option value="3">3x3 (8 tiles)</option>
                            <option value="4" selected>4x4 (15 tiles)</option>
                            <option value="6">6x6 (35 tiles)</option>
                            <option value="8">8x8 (63 tiles)</option>
                            <option value="10">10x10 (99 tiles)</option>
                        </select>
                    </div>
                    <div>
                        <label for="difficultyMode">Difficulty:</label>
                        <select id="difficultyMode">
                            <option value="adaptive" selected>Adaptive (Last 3 Runs)</option>
                            <option value="easy">Easy (8 slide steps)</option>
                            <option value="normal">Normal (30 slide steps)</option>
                            <option value="hard">Hard (70 slide steps)</option>
                        </select>
                    </div>
                    <button type="button" id="shuffleBtn" class="btn">Shuffle Board</button>
                    <button type="button" id="resetBtn" class="btn btn-secondary">Reset</button>
                    <button type="button" id="anchorBtn" class="btn btn-secondary">Load Test Board</button>
                </div>

                <div class="row-wrap">
                    <button type="button" id="hintBtn" class="btn">Magic Hint</button>
                    <button type="button" id="previewBtn" class="btn btn-secondary">3s Preview</button>
                    <button type="button" id="musicBtn" class="btn btn-secondary">Start Music</button>
                    <div>
                        <label for="themeMode">Light/Dark:</label>
                        <select id="themeMode">
                            <option value="day">Day</option>
                            <option value="night">Night</option>
                        </select>
                    </div>
                    <div>
                        <label for="festiveRule">Festive Theme:</label>
                        <select id="festiveRule">
                            <option value="auto">Auto (Time + Skill)</option>
                            <option value="frost_morning">Frost Morning</option>
                            <option value="starlight_night">Starlight Night</option>
                            <option value="golden_master">Golden Master</option>
                        </select>
                    </div>
                </div>

                <p class="status-bar">
                    Mode: <span id="activeModeText">Snowfall</span>
                    Effective Difficulty: <span id="effectiveDiffText">normal</span>
                    Moves: <span id="movesText">0</span>
                    Time: <span id="timerText">0s</span>
                    Magic Tokens: <span id="tokensText">2</span>
                    Assists Left: <span id="assistsText">2 hints / 1 preview</span>
                </p>

                <div id="statusMessage" class="message-box" role="status" aria-live="polite">
                    Click Shuffle Board to start a solvable winter puzzle, or Load Test Board for the 1-move verification check.
                </div>

                <p id="adaptiveNote" class="small-note">
                    Adaptive status: Waiting for 3 completed runs (abandoned or reset boards are not counted).
                </p>
                <p id="themeNote" class="small-note">
                    Active theme rule: Auto selected based on local hour and completed run efficiency.
                </p>

                <div class="board-scroll-wrap" tabindex="0" aria-label="Scrollable puzzle board area">
                    <div id="boardStage" class="board-stage">
                        <div id="puzzleGrid" class="puzzle-grid" role="group" aria-label="Sliding puzzle tiles"></div>
                        <div id="previewOverlay" class="preview-overlay" aria-hidden="true">
                            <img id="previewImage" src="images/snowfall.svg" alt="Completed puzzle preview">
                        </div>
                    </div>
                </div>
            </section>

            <div class="two-col">
                <section class="panel" aria-labelledby="story-heading">
                    <h2 id="story-heading">Christmas Story Mode (4 Chapters)</h2>
                    <p>Finish puzzles while signed in to unlock the workshop story one chapter at a time.</p>
                    <p class="small-note">Unlocked Chapters: <strong id="storyProgressText">0 / 4</strong></p>
                    <ul id="chapterList" class="chapter-list"></ul>
                    <div id="storyReader" class="story-box">
                        Select an unlocked chapter below to read the next part of the workshop story.
                    </div>
                </section>

                <section class="panel" aria-labelledby="gifts-heading">
                    <h2 id="gifts-heading">Workshop Gift Inventory</h2>
                    <p>Earn milestone gifts as you finish puzzles across the three winter scenes.</p>
                    <ul id="giftList" class="gift-list">
                        <li>[Locked] First Solve - Complete your first puzzle while signed in.</li>
                        <li>[Locked] Speed Finisher - Solve a puzzle in 60 seconds or less.</li>
                        <li>[Locked] Three-Mode Explorer - Complete Snowfall, Aurora, and Gift Glow.</li>
                    </ul>
                </section>
            </div>

            <section class="panel" aria-labelledby="leaderboard-heading">
                <h2 id="leaderboard-heading">Leaderboard and Player Stats</h2>
                <div class="row-wrap">
                    <div>
                        <label for="filterSize">Board Size:</label>
                        <select id="filterSize">
                            <option value="3">3x3</option>
                            <option value="4" selected>4x4</option>
                            <option value="6">6x6</option>
                            <option value="8">8x8</option>
                            <option value="10">10x10</option>
                        </select>
                    </div>
                    <div>
                        <label for="filterDiff">Difficulty:</label>
                        <select id="filterDiff">
                            <option value="all" selected>All Difficulties</option>
                            <option value="easy">Easy</option>
                            <option value="normal">Normal</option>
                            <option value="hard">Hard</option>
                        </select>
                    </div>
                    <div>
                        <label for="filterAssisted">Run Type:</label>
                        <select id="filterAssisted">
                            <option value="0" selected>Unassisted Only</option>
                            <option value="1">Assisted Runs</option>
                        </select>
                    </div>
                    <button type="button" id="refreshBoardBtn" class="btn btn-secondary">Refresh Leaderboard</button>
                    <label>
                        <input type="checkbox" id="simulateDbDown">
                        Simulate DB Offline (Visit-Only Fallback Test)
                    </label>
                </div>

                <p id="analyticsSummary" class="status-bar">
                    Loading real MySQL analytics...
                </p>

                <div id="dbStatusBanner" class="message-box" role="status">
                    Connecting to Codd MySQL leaderboard...
                </div>

                <div class="table-scroll" tabindex="0" aria-label="Leaderboard table">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Rank</th>
                                <th>Player</th>
                                <th>Mode</th>
                                <th>Difficulty</th>
                                <th>Moves</th>
                                <th>Time</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody id="leaderboardBody">
                            <tr><td colspan="7">Loading scores...</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>

        <footer class="site-footer">
            <span>Rajan Sharma - CSC 4370 Project 3</span>
            <span>Santa's Workshop 15 Puzzle</span>
        </footer>
    </div>

    <script>
        window.WORKSHOP_USER = {
            loggedIn: <?php echo $loggedIn ? 'true' : 'false'; ?>,
            username: <?php echo json_encode($currentUsername); ?>,
            csrfToken: <?php echo json_encode($csrfToken); ?>
        };
    </script>
    <script src="js/puzzle.js"></script>
</body>
</html>
