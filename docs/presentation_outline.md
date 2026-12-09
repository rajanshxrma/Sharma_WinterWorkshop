# Presentation & Defense Walkthrough Guide (20-25 Minutes, 1080p)

Video Title: `Project3_Sharma_WinterWorkshop_CSC4370`
Target Duration: 21-23 minutes (must stay strictly inside 1200-1500 seconds)
Presenter: Rajan Sharma (Undergraduate - CSC 4370)
Live App: https://codd.cs.gsu.edu/~rsharma30/Sharma_WinterWorkshop/index.php
Account Flow: Sign in with your demo account on `login.php` (or register a fresh account on `register.php`)

Record yourself on camera with screen share (Zoom or OBS at 1080p) switching between the live Codd app in Chrome, DevTools Network tab, VS Code source files, and Codd SSH MySQL CLI. After recording, copy the real `[MM:SS]` timestamps into the Answer Index table in `README.md`.

## Part 1: Problem, Plan & Process (00:00 - 03:30)
- Introduce yourself, Version 1 (Santa's Workshop - Adaptive Play), and the Undergraduate track (all 4 custom features).
- **Q7 (Planning)**: Show `docs/journal.md` Sprint 1-3 history. Explain why the 4x4 board + handwritten Codd MySQL schema came first, and what changed after testing (390px responsive tile sizing and row-wrap fix).
- **Q9 (Solo Practice & Process)**: Explain how solo milestones, issue checks, and `tests/run_js_tests.js` kept each sprint reviewable and how testing feedback fixed real defects before release.

## Part 2: UI, Themes, Accessibility & Audio Demo (03:30 - 07:00)
- **Q5 (Accessibility - A3)**: Show semantic landmarks in `index.php` (`<header>`, `<nav>`, `<main>`, `<section>`, `role="status"`). Use Tab + Enter and Arrow keys on the live board to move a tile without the mouse. Show `@media (prefers-reduced-motion: reduce)` in `css/style.css`.
- **Q6 (Responsive & Themes - A1/A2/A4)**: Switch between all 3 winter image modes (`Snowfall`, `Aurora`, `Gift Glow`). Switch board sizes `3x3`, `4x4`, `6x6`, `8x8`, `10x10`. Toggle Chrome DevTools between `1440px` and `390px` showing zero page-wide overflow and the 390px CSS/JS fix from `docs/journal.md`. Click `Start Music` and `Stop Music` (note it never autoplays after reload). Toggle Day/Night and Festive Theme and reload to show MySQL readback.

## Part 3: Live Mechanics, Adaptive Play & All 4 Undergraduate Custom Features (07:00 - 12:30)
- **Q1 (Puzzle Logic - B1/B2/B5)**: Click `Load Test Board` (`[1..14, 0, 15]`). Click Tile 1 -> rejected, moves stay `0`. Click Tile 15 -> solves in 1 move! Walk through `canMoveTile` and `strategicRowColShuffle` in `js/puzzle.js`.
- **Q10 (Architecture & Santa Scenario - C1/C2)**: Explain `gameState` vs `renderBoard` vs `api/*.php`. Show the 3 completed runs (`34`, `38`, `32` moves at depth `30`, avg ratio `1.16 < 1.5`) scaling adaptive difficulty to `hard`. Make 3 moves and click `Reset` to prove an abandoned run does NOT enter `completedRuns` or change difficulty.
- **Custom Feature 1 (Festive Theme)**: Show `resolveFestiveTheme()` auto-selecting `Golden Master` below the `1.5` ratio threshold and saving preference via `api/update_theme.php`.
- **Custom Feature 2 (Gifts)**: Show `Workshop Gift Inventory` (`First Solve`, `Speed Finisher`, `Three-Mode Explorer`) and point out `UNIQUE(user_id, gift_code)` in `sql/schema.sql` preventing duplicates.
- **Custom Feature 3 (Holiday Magic Power-Ups)**: Click `Magic Hint` and `3s Preview`, show `api/use_powerup.php` decrementing `magic_tokens` in MySQL and rejecting at `0` tokens (`409`).
- **Custom Feature 4 (Christmas Story Mode)**: Click Chapter 1 (opens text) and Chapter 4 (locked -> server returns `403 CHAPTER_LOCKED`, progress stays `3 / 4`).

## Part 4: Full-Stack Data Flow, Persistence & Validation (12:30 - 16:30)
- **Q2 & Q12 D1 (Full Feature Trace)**: Open DevTools Network tab, solve the anchor board, and trace the live request step by step: click event (`js/puzzle.js`) -> `POST api/save_session.php` JSON payload -> PHP validation & transaction -> MySQL `puzzles` + `game_sessions` + `users` + `user_gifts` + `analytics_events` -> `201 Created` JSON -> `GET api/get_leaderboard.php` -> rendered table.
- **Q3 (Codd MySQL Persistence - E1-E4)**: Show handwritten `sql/schema.sql` in VS Code and run `SHOW TABLES;` and `SELECT ... FROM game_sessions;` in the Codd MySQL CLI via SSH. Reload browser to prove persistence. Toggle `Simulate DB Offline` checkbox to show `503` visit-only fallback and reload to show fallback disappears (not real persistence).
- **Q4 & Q12 D4 (Validation & Data Integrity)**: Show `api/save_session.php` and `includes/db.php` (`require_api_csrf`) server-side validation vs client checks. Replay a rejected request (missing CSRF -> `403`, negative `moves: -5` -> `422`, and duplicate `run_token` -> `409`) and prove the MySQL row count did not change.

## Part 5: Bug Defense, Trade-Off, Refactor Plan & Release (16:30 - 22:00)
- **Q8 & Q12 D2 (Bug Discovery & Fix)**: Open `git log -p` in VS Code showing the Sprint 2 `canMoveTile` row-wrap bug commit vs the Sprint 3 fix commit. Run `node tests/run_js_tests.js` live to show the regression checks passing.
- **Q12 D3 (Architecture Trade-Off)**: Compare Fisher-Yates random shuffle + parity checking vs `strategicRowColShuffle` (speed on 10x10, guaranteed solvability, recorded solution path, and the accepted depth trade-off).
- **Q12 D5 (Fragile Area & Refactor Plan)**: Point to `js/puzzle.js` handling engine + audio + API together and greedy 1-step hint heuristic. Present the 4-step refactor plan from `docs/journal.md` (`engine.js`, `audio.js`, `api.js`, bounded search) and regression checks.
- **Q11 (Release & Reproducibility)**: Show `README.md`, `includes/db_config.example.php` (no real secrets in Git), `tests/api_verification.md`, and the 3 submission links (`Codd URL`, `GitHub URL`, `Video URL`). Wrap up cleanly between 21:00 and 24:00.
