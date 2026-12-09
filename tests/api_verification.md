# Repeatable Verification & Test Evidence

Rajan Sharma (002708688) - CSC 4370 Project 3 (Santa's Workshop)
Tested on Codd: `https://codd.cs.gsu.edu/~rsharma30/Sharma_WinterWorkshop/`

## 1. Automated JavaScript & Invariant Tests
Command:
```bash
node tests/run_js_tests.js
```
Checks verified:
1. Anchor board `[1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 0, 15]`:
   - `canMoveTile(0, 14, 4)` returns `false` (board and moves unchanged).
   - `canMoveTile(15, 14, 4)` returns `true`, swapping solves the board (`isBoardSolved === true`).
2. Row-wrap bug regression check (Q12 D2):
   - Before fix (`Math.abs(tileIndex - emptyIndex) === 1`): `canMoveTile(3, 4, 4)` returned `true` (FAIL).
   - After fix (explicit row/column check): `canMoveTile(3, 4, 4)`, `(4, 3, 4)`, `(7, 8, 4)`, and `(2, 3, 3)` all return `false` (PASS).
3. Solvability across all 5 sizes (`3x3`, `4x4`, `6x6`, `8x8`, `10x10`):
   - 25 generated boards checked for exact length `size * size`, exactly one `0` blank tile, and independent inversion + blank-row parity solvability (25/25 PASS).
4. Adaptive difficulty rule:
   - 3 completed runs (`34`, `38`, `32` moves at depth `30`, avg ratio `1.16 < 1.5`) -> `hard` (PASS).
   - 3 completed runs (`105`, `96`, `99` moves at depth `30`, avg ratio `3.33 > 3.0`) -> `easy` (PASS).
   - Fewer than 3 completed runs -> `normal` (PASS).
   - Clicking `Reset` does not push to `completedRuns`, leaving adaptive difficulty unchanged (PASS).
5. Festive theme threshold rule:
   - Avg ratio `1.16 < 1.5` -> `golden_master` (PASS).
   - Manual preference `starlight_night` -> `starlight_night` (PASS).

## 2. Live Codd PHP + MySQL API Verification
Verified against `https://codd.cs.gsu.edu/~rsharma30/Sharma_WinterWorkshop/`:
- Direct config protection: `GET /includes/db_config.local.php` -> HTTP `403 Forbidden`.
- Auth protection: unauthenticated `POST /api/save_session.php` -> HTTP `401 AUTH_REQUIRED`.
- Malformed JSON: `POST /api/save_session.php` with `{broken json` -> HTTP `400 INVALID_JSON`.
- Request-forgery protection: authenticated `POST /api/save_session.php` without `X-CSRF-Token` -> HTTP `403 CSRF_INVALID`, MySQL row count unchanged.
- Invalid score: `POST /api/save_session.php` with valid `X-CSRF-Token` and `"moves": -5` -> HTTP `422 VALIDATION_ERROR`, MySQL row count unchanged.
- Normal MySQL write + transaction: 3 completed runs (`Snowfall` 34 moves / 41s, `Aurora` 38 moves / 49s, `Gift Glow` 32 moves / 37s) -> HTTP `201 Created`; `magic_tokens` incremented from `2` to `5`; `story_chapter` advanced `0 -> 3`; `user_gifts` unlocked `First Solve`, `Speed Finisher`, and `Three-Mode Explorer` with zero duplicates on repeated solves.
- Duplicate run protection: re-sending `run_token: "seed_run_snowfall_1"` -> HTTP `409 DUPLICATE_RUN`, rolled back cleanly, zero duplicate row created.
- Story premature access: `GET /api/story_access.php?chapter=4` while `story_chapter = 3` -> HTTP `403 CHAPTER_LOCKED`, `story_chapter` unchanged in MySQL. `GET /api/story_access.php?chapter=1` -> HTTP `200 OK`.
- Magic power-up spend: `POST /api/use_powerup.php` (`{"type":"hint"}`) -> HTTP `200`, `magic_tokens` decremented `5 -> 4` in MySQL. At `0` tokens, returns HTTP `409 INSUFFICIENT_TOKENS` and leaves row at `0`.
- Theme persistence: `POST /api/update_theme.php` -> HTTP `200`, confirmed via `GET /api/get_profile.php` after reload.
- Leaderboard & honest analytics: `GET /api/get_leaderboard.php?size=4&difficulty=all&assisted=0` -> HTTP `200`, returns 3 rows ordered by `moves ASC, duration_sec ASC` (`32`, `34`, `38`) with `sample_size: 3`, `avg_moves: 34.7`, `avg_seconds: 42.3`, `best_moves: 32`.
- Application-scoped DB outage fallback (without touching Codd MySQL service): `GET /api/get_leaderboard.php?size=4&difficulty=all&assisted=0&simulate_db_down=1` -> HTTP `503 DB_UNAVAILABLE`, UI switches to red warning banner and visit-only in-memory scores that clear on reload.

## 3. Codd MySQL CLI Verification Commands
```bash
mysql -u rsharma30 -p rsharma30 -e "SHOW TABLES;"
mysql -u rsharma30 -p rsharma30 -e "SELECT id, username, theme_mode, festive_theme, magic_tokens, story_chapter FROM users;"
mysql -u rsharma30 -p rsharma30 -e "SELECT id, board_size, mode_name, difficulty, moves, duration_sec, assisted FROM game_sessions ORDER BY moves ASC, duration_sec ASC;"
mysql -u rsharma30 -p rsharma30 -e "SELECT user_id, gift_code, gift_name, earned_at FROM user_gifts;"
```
