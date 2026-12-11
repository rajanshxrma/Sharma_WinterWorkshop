# santa's workshop (csc 4370 project 3)

rajan sharma (002708688)
solo project, undergraduate track (csc 4370), version 1: santa's workshop

## live links
- codd url: https://codd.cs.gsu.edu/~rsharma30/Sharma_WinterWorkshop/index.php
- github repo: https://github.com/rajanshxrma/Sharma_WinterWorkshop
- presentation video: [add youtube unlisted or google drive viewer link after recording Project3_Sharma_WinterWorkshop_CSC4370]

## what it does
- sliding winter image puzzle with 3 svg modes (`Snowfall`, `Aurora`, `Gift Glow`) and 5 board sizes (`3x3`, `4x4`, `6x6`, `8x8`, `10x10`)
- strategic row and column slide shuffling (`strategicRowColShuffle`) plus adaptive difficulty from the last 3 completed runs (abandoned or reset boards do not count)
- click, Tab + Enter, and arrow key support, day/night themes, reduced-motion support, and user-started Web Audio music
- php (`mysqli`) + codd mysql persistence across 5 tables (`users`, `puzzles`, `game_sessions`, `user_gifts`, `analytics_events`) with session auth, csrf protection, transactions, and a visit-only db outage fallback
- all 4 undergraduate custom features: festive theme rules, milestone gift inventory, magic token power-ups (hint and 3s preview), and sequential 4-chapter christmas story mode

## codd setup and tests
1. upload or clone into `~/public_html/Sharma_WinterWorkshop` on `codd.cs.gsu.edu`
2. create the 5 tables through the codd mysql cli (no phpmyadmin or workbench):
   ```bash
   mysql -u <your_codd_user> -p <your_codd_db> < sql/schema.sql
   ```
3. set `PUZZLE_DB_HOST`, `PUZZLE_DB_PORT`, `PUZZLE_DB_NAME`, `PUZZLE_DB_USER`, `PUZZLE_DB_PASS` on the server or copy `includes/db_config.example.php` to `includes/db_config.local.php` (gitignored and blocked over http by `includes/.htaccess`)
4. run the local logic and solvability tests:
   ```bash
   node tests/run_js_tests.js
   ```
   full api/mysql verification steps and results are in `tests/api_verification.md`, and sprint history is in `docs/journal.md`.

## presentation answer index
speaker: rajan sharma (undergraduate - csc 4370, solo implementation)

| Topic | Question | Source / Evidence | Timestamp |
| --- | --- | --- | --- |
| Q1 Puzzle logic | CQ1-U | `js/puzzle.js` (`canMoveTile`, `strategicRowColShuffle`), `tests/run_js_tests.js` | `[06:23]` |
| Q2 Data flow | CQ2-U | `js/puzzle.js` (`finishRun`), `api/save_session.php`, DevTools Network | `[12:05]` |
| Q3 Persistence | CQ3-U | `sql/schema.sql`, `includes/db.php`, Codd MySQL CLI | `[15:20]` |
| Q4 Validation | CQ4-U | `includes/db.php` (`require_api_csrf`), `api/save_session.php`, `tests/api_verification.md` | `[17:01]` |
| Q5 Accessibility | CQ5-U | `index.php`, `css/style.css`, `js/puzzle.js` (`handleArrowKeys`) | `[03:16]` |
| Q6 Responsive | CQ6-U | `css/style.css`, `js/puzzle.js` (`getTilePixelSize`), `docs/journal.md` | `[04:42]` |
| Q7 Planning | CQ7-U | `docs/journal.md` (Sprints 1 to 4) | `[00:34]` |
| Q8 Iteration | CQ8-U | `git log -p`, `tests/run_js_tests.js` | `[18:11]` |
| Q9 Process | CQ9-U | `docs/journal.md`, solo review and Codd test checks | `[01:12]` |
| Q10 Architecture | CQ10-U | `js/puzzle.js` (`computeAdaptiveDifficulty`, `resetCurrentBoard`) | `[02:19]` |
| Q11 Release | CQ11-U | `README.md`, `includes/db_config.example.php`, Codd live URL | `[21:44]` |
| Q12 D1 | Full trace | `index.php` -> `js/puzzle.js` -> `api/save_session.php` -> Codd MySQL | `[12:05]` |
| Q12 D2 | Bug fix | `canMoveTile` row-wrap bug commit vs fix commit + `tests/run_js_tests.js` | `[18:11]` |
| Q12 D3 | Trade-off | `strategicRowColShuffle` vs Fisher-Yates parity check (`docs/journal.md`) | `[19:56]` |
| Q12 D4 | Integrity | `api/save_session.php` (`403`/`422`/`409`), `api/use_powerup.php` (`409`) | `[17:01]` |
| Q12 D5 | Refactor | `js/puzzle.js` split + bounded search hint plan (`docs/journal.md`) | `[20:47]` |

## known limitations
- guest play without signing in keeps runs local to the current visit; signing in is required to write sessions, gifts, tokens, and story chapters to mysql
- background music uses browser Web Audio oscillator tones rather than external audio files
- `findBestHintTileIndex()` uses a 1-step Manhattan-distance greedy check rather than full A* search
