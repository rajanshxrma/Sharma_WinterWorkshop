# Development Journal - Santa's Workshop (CSC 4370 Project 3)

Rajan Sharma (002708688)
Solo Project - Version 1: Santa's Workshop (Undergraduate Track)

## Sprint 1 (Nov 16 - Nov 23, 2026) - Proposal, Architecture, and Codd Setup
- Goal: Finalize Version 1 (Santa's Workshop), sketch the 3 screen wireframes, confirm SSH and MySQL CLI access on Codd (`MariaDB 10.3.39` and `PHP 8.5.13` with `mysqli` and `mbstring`), and design the 5-table schema (`users`, `puzzles`, `game_sessions`, `user_gifts`, `analytics_events`).
- Key decision: Chose to store the puzzle board as a 1D JavaScript array (`0` as the blank space) and separate UI rendering (`renderBoard`), game state (`gameState`), and persistence (`api/*.php` -> Codd MySQL).
- Planned architecture anchor: 4x4 board `[1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 0, 15]` so legal move, invalid move, 1-move solve, and MySQL save can all be reproduced cleanly.

## Sprint 2 (Nov 24 - Nov 30, 2026) - Core Puzzle Mechanics and Handwritten SQL Schema
- Goal: Implement the 4x4 puzzle grid, click and keyboard movement, strategic row/column slide shuffling, handwritten `sql/schema.sql`, and login/register pages (`login.php`, `register.php`, `logout.php`).
- Architecture trade-off (Q12 D3):
  - Option A: Fisher-Yates random array shuffle + inversion parity repair.
  - Option B: Strategic row/column slide shuffling walking from the solved board (`strategicRowColShuffle` in `js/puzzle.js`).
  - Evidence & decision: On 8x8 (64 tiles) and 10x10 (100 tiles), counting inversions is O(N^4) in grid width and does not naturally record a guaranteed solution path for `puzzles.solution_path_json`. Walking legal multi-tile row/column shifts from the solved board runs in O(depth * size), preserves solvability mathematically on every board size (verified across 25 random boards in `tests/run_js_tests.js`), and directly satisfies the Santa's Workshop strategic row/column slide requirement.
  - Accepted trade-off: Shallow shuffle depths (such as Easy = 8 steps) can occasionally revisit earlier tiles, so `strategicRowColShuffle` alternates row/column axes and checks `!isBoardSolved(board)` at the end.
- Bug introduced in Sprint 2 (Q12 D2):
  - Initial `canMoveTile(tileIndex, emptyIndex, size)` checked `Math.abs(tileIndex - emptyIndex) === 1 || Math.abs(tileIndex - emptyIndex) === size`.
  - Root cause: On a 1D flattened grid, index `3` (last column of row 0 on a 4x4 board) and index `4` (first column of row 1) have an index difference of `1` even though they are on different rows. Clicking tile at index `3` when the blank was at index `4` wrapped the tile illegally across rows.

## Sprint 3 (Dec 1 - Dec 2, 2026) - Bug Fix, All 5 Sizes, 4 Custom Features, and Codd MySQL Verification
- Bug fix and regression test (Q12 D2):
  - Updated `canMoveTile` in `js/puzzle.js` to compare explicit row and column coordinates (`Math.floor(idx / size)` and `idx % size`) so horizontal moves require `tileRow === emptyRow && Math.abs(tileCol - emptyCol) === 1`.
  - Added failing-before / passing-after regression assertions in `tests/run_js_tests.js` checking `(3, 4, 4)`, `(4, 3, 4)`, `(7, 8, 4)`, and `(2, 3, 3)`. All 5 JS test suites now pass.
- Responsive fix from 390px testing (Q6):
  - Testing at 390px mobile width showed the 4x4 board (`4 * 86px`) and 2-column grid pushed the outer container slightly past 390px.
  - Added responsive tile sizing for narrow screens (`getTilePixelSize` in `js/puzzle.js`), `min-width: 0` on `.two-col > *`, single-column collapse below 600px, and labeled keyboard-scrollable `.board-scroll-wrap` and `.table-scroll` wrappers in `css/style.css`.
- Deployed to Codd and executed `sql/schema.sql` through the Codd MySQL CLI (`mysql -u rsharma30 -p rsharma30 < sql/schema.sql`).
- Verified all 6 PHP endpoints live on Codd:
  - `api/save_session.php`: rejects unauthenticated (`401`), malformed JSON (`400`), negative moves (`422`), duplicate `run_token` (`409`), and commits puzzle + session + token + story + gifts + analytics in a single MySQL transaction (`201`).
  - `api/use_powerup.php`: locks `users` row (`FOR UPDATE`), decrements `magic_tokens`, and rejects `0`-token requests with `409 INSUFFICIENT_TOKENS`.
  - `api/story_access.php`: rejects locked chapter access (`403 CHAPTER_LOCKED`) while leaving `story_chapter` unchanged.
  - `api/get_leaderboard.php`: returns deterministically ranked rows (`moves ASC, duration_sec ASC, created_at ASC`), honest filtered analytics, and clean `503 DB_UNAVAILABLE` visit-only fallback when simulating a DB outage.

## Sprint 4 (Dec 3 - Dec 9, 2026) - Request-Forgery Hardening, Final Verification, and Reflection
- Security improvement from Project 2 review feedback:
  - Added session-backed CSRF protection (`get_csrf_token`, `verify_csrf_token`, and `require_api_csrf` in `includes/db.php`) across `login.php`, `register.php`, `logout.php`, `api/save_session.php`, `api/use_powerup.php`, and `api/update_theme.php`.
  - State-changing JSON `POST` calls now send `X-CSRF-Token` from `window.WORKSHOP_USER.csrfToken`, and forged or missing tokens return HTTP `403 CSRF_INVALID` without modifying MySQL rows.
  - Changed `logout.php` from a `GET` link to a `POST` form with `csrf_token` so cross-site image or link tags cannot force a sign-out.
- Reflection and learning growth:
  - Building a multi-size puzzle connected to PHP and MySQL showed me why state ownership has to stay strict. Early on I tried letting UI helpers adjust difficulty labels directly, which made resets confusing; moving adaptation exclusively behind `finishRun()` and reading recent completed sessions from MySQL kept abandoned runs from skewing difficulty.
  - Testing directly on Codd over SSH and the MySQL CLI also caught practical details local previews hide, including Apache's `Content-Security-Policy` headers (which require local SVGs and styles rather than external CDNs) and transaction row locking (`SELECT ... FOR UPDATE`) when spending magic tokens.
- Assistance attribution and verification:
  - Course Project 3 specification on Codd, PHP Manual (`mysqli`, `begin_transaction`, `password_hash`, `hash_equals`, `random_bytes`), and MDN Web Docs (`CSS Grid`, `fetch`, `AudioContext`, `prefers-reduced-motion`).
  - Used AI coding assistance to brainstorm Web Audio oscillator note frequencies and review MySQL transaction and CSRF edge cases; I wrote, ran, and manually verified all SQL tables, PHP endpoints, and JavaScript test suites (`node tests/run_js_tests.js`) directly on Codd.

## Known Limitations and Fragile Area (Q12 D5)
- Fragile area: `js/puzzle.js` currently combines pure puzzle rules, Web Audio synthesis, DOM rendering, and API `fetch` calls in one file, and `findBestHintTileIndex()` uses a 1-step Manhattan-distance greedy heuristic rather than multi-step search.
- Ordered refactor plan:
  1. Split pure board/adaptive rules into `js/engine.js` so unit tests import the module directly instead of slicing source text.
  2. Move Web Audio scheduling into `js/audio.js` and API requests into `js/api.js`.
  3. Upgrade `findBestHintTileIndex()` on 3x3 and 4x4 boards to track the recorded reverse shuffle path or bounded A* with an explicit node budget cutoff.
  4. Re-run `node tests/run_js_tests.js`, the live Codd API checks, and 390px/1440px visual tests after each split.
- Known limitation: Demo playback audio uses synthesized Web Audio oscillator tones rather than recorded orchestral audio files, and `api/save_session.php` requires signing in so guest runs remain local to the visit.
