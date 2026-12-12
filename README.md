# santa's workshop (csc 4370 project 3)

rajan sharma (002708688)
solo project, undergraduate track (csc 4370), version 1: santa's workshop

## live links
- codd url: https://codd.cs.gsu.edu/~rsharma30/Sharma_WinterWorkshop/index.php
- github repo: https://github.com/rajanshxrma/Sharma_WinterWorkshop
- presentation video: https://youtu.be/5vF1-xqFQ44

## what it does
- sliding winter image puzzle with 3 svg modes (`Snowfall`, `Aurora`, `Gift Glow`) and 5 board sizes (`3x3`, `4x4`, `6x6`, `8x8`, `10x10`)
- strategic row and column slide shuffling (`strategicRowColShuffle`) plus adaptive difficulty from the last 3 completed runs (abandoned or reset boards do not count)
- click, Tab + Enter, and arrow key support, day/night themes, reduced-motion support, and user-started Web Audio music
- php (`mysqli`) + codd mysql persistence across 5 tables (`users`, `puzzles`, `game_sessions`, `user_gifts`, `analytics_events`) with session auth, csrf protection, transactions, and a visit-only db outage fallback
- all 4 undergraduate custom features: festive theme rules, milestone gift inventory, magic token power-ups (hint and 3s preview), and sequential 4-chapter christmas story mode

## architecture and data flow
- `index.php` and `css/style.css` render the semantic workshop layout, paired controls, and day/night/festive theme variables.
- `gameState` in `js/puzzle.js` owns active board tiles (`0` = empty slot), move/timer counters, Web Audio state, and `strategicRowColShuffle`, while `renderBoard()` only reads state and updates the DOM.
- `api/*.php` and `includes/db.php` validate session auth, `X-CSRF-Token`, and payload bounds, then run `mysqli` prepared statements and transactions against the 5 Codd MySQL tables (`users`, `puzzles`, `game_sessions`, `user_gifts`, `analytics_events`) before returning ranked JSON to the UI (or a truthful `503` visit-only fallback if MySQL is unreachable).

## screenshots
![Workshop Gameplay on Codd](docs/screenshots/workshop_gameplay.png)
![Codd DevTools MySQL Save Trace](docs/screenshots/workshop_devtools_save.png)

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
| Q1 Puzzle logic | CQ1-U | `js/puzzle.js` (`canMoveTile`, `strategicRowColShuffle`), `tests/run_js_tests.js` | `[06:11]` |
| Q2 Data flow | CQ2-U | `js/puzzle.js` (`finishRun`), `api/save_session.php`, DevTools Network | `[11:52]` |
| Q3 Persistence | CQ3-U | `sql/schema.sql`, `includes/db.php`, Codd MySQL CLI | `[14:50]` |
| Q4 Validation | CQ4-U | `includes/db.php` (`require_api_csrf`), `api/save_session.php`, `tests/api_verification.md` | `[16:27]` |
| Q5 Accessibility | CQ5-U | `index.php`, `css/style.css`, `js/puzzle.js` (`handleArrowKeys`) | `[03:03]` |
| Q6 Responsive | CQ6-U | `css/style.css`, `js/puzzle.js` (`getTilePixelSize`), `docs/journal.md` | `[04:31]` |
| Q7 Planning | CQ7-U | `docs/journal.md` (Sprints 1 to 4) | `[00:33]` |
| Q8 Iteration | CQ8-U | `git log -p`, `tests/run_js_tests.js` | `[17:21]` |
| Q9 Process | CQ9-U | `docs/journal.md`, solo review and Codd test checks | `[01:08]` |
| Q10 Architecture | CQ10-U | `js/puzzle.js` (`computeAdaptiveDifficulty`, `resetCurrentBoard`) | `[02:13]` |
| Q11 Release | CQ11-U | `README.md`, `includes/db_config.example.php`, Codd live URL | `[20:38]` |
| Q12 D1 | Full trace | `index.php` -> `js/puzzle.js` -> `api/save_session.php` -> Codd MySQL | `[11:52]` |
| Q12 D2 | Bug fix | `canMoveTile` row-wrap bug commit vs fix commit + `tests/run_js_tests.js` | `[17:21]` |
| Q12 D3 | Trade-off | `strategicRowColShuffle` vs Fisher-Yates parity check (`docs/journal.md`) | `[18:58]` |
| Q12 D4 | Integrity | `api/save_session.php` (`403`/`422`/`409`), `api/use_powerup.php` (`409`) | `[16:27]` |
| Q12 D5 | Refactor | `js/puzzle.js` split + bounded search hint plan (`docs/journal.md`) | `[19:47]` |

## known limitations
- guest play without signing in keeps runs local to the current visit; signing in is required to write sessions, gifts, tokens, and story chapters to mysql
- background music uses browser Web Audio oscillator tones rather than external audio files
- `findBestHintTileIndex()` uses a 1-step Manhattan-distance greedy check rather than full A* search
