// CSC 4370 Project 3: Santa's Workshop - Puzzle Logic, Adaptive Engine, Audio, and API Integration
// Rajan Sharma (002708688)

const MODE_IMAGES = {
    "Snowfall": "images/snowfall.svg",
    "Aurora": "images/aurora.svg",
    "Gift Glow": "images/gift_glow.svg"
};

const DIFFICULTY_RULES = {
    easy: { depth: 8, hints: 3, previews: 2 },
    normal: { depth: 30, hints: 2, previews: 1 },
    hard: { depth: 70, hints: 1, previews: 1 }
};

const ALL_GIFTS = [
    { code: "first_solve", name: "First Solve", desc: "Complete your first puzzle while signed in." },
    { code: "speed_finisher", name: "Speed Finisher", desc: "Solve a puzzle in 60 seconds or less." },
    { code: "three_mode_explorer", name: "Three-Mode Explorer", desc: "Complete Snowfall, Aurora, and Gift Glow." }
];

const STORY_TITLES = [
    "Chapter 1: Snowed-In Workshop",
    "Chapter 2: Lanterns Under the Aurora",
    "Chapter 3: Sorting the Gift Vault",
    "Chapter 4: Midnight Sleigh Launch"
];

const gameState = {
    size: 4,
    mode: "Snowfall",
    difficultySetting: "adaptive",
    effectiveDifficulty: "normal",
    shuffleDepth: 30,
    board: [],
    initialBoard: [],
    solutionPath: [],
    emptyIndex: 15,
    moves: 0,
    seconds: 0,
    started: false,
    solved: false,
    assisted: false,
    runSaved: false,
    runToken: "",
    hintsRemaining: 2,
    previewsRemaining: 1,
    magicTokens: 2,
    storyChapter: 0,
    themeMode: "day",
    festiveThemePref: "auto",
    completedRuns: [],
    unlockedGifts: [],
    visitFallbackScores: []
};

let timerId = null;
let previewTimeoutId = null;
let musicIntervalId = null;
let musicPlaying = false;
let musicStep = 0;
let audioCtx = null;

const puzzleGrid = document.getElementById("puzzleGrid");
const boardStage = document.getElementById("boardStage");
const previewOverlay = document.getElementById("previewOverlay");
const previewImage = document.getElementById("previewImage");
const boardSizeSelect = document.getElementById("boardSize");
const difficultyModeSelect = document.getElementById("difficultyMode");
const shuffleBtn = document.getElementById("shuffleBtn");
const resetBtn = document.getElementById("resetBtn");
const anchorBtn = document.getElementById("anchorBtn");
const hintBtn = document.getElementById("hintBtn");
const previewBtn = document.getElementById("previewBtn");
const musicBtn = document.getElementById("musicBtn");
const themeModeSelect = document.getElementById("themeMode");
const festiveRuleSelect = document.getElementById("festiveRule");
const activeModeText = document.getElementById("activeModeText");
const effectiveDiffText = document.getElementById("effectiveDiffText");
const movesText = document.getElementById("movesText");
const timerText = document.getElementById("timerText");
const tokensText = document.getElementById("tokensText");
const assistsText = document.getElementById("assistsText");
const statusMessage = document.getElementById("statusMessage");
const adaptiveNote = document.getElementById("adaptiveNote");
const themeNote = document.getElementById("themeNote");
const storyProgressText = document.getElementById("storyProgressText");
const chapterList = document.getElementById("chapterList");
const storyReader = document.getElementById("storyReader");
const giftList = document.getElementById("giftList");
const filterSizeSelect = document.getElementById("filterSize");
const filterDiffSelect = document.getElementById("filterDiff");
const filterAssistedSelect = document.getElementById("filterAssisted");
const refreshBoardBtn = document.getElementById("refreshBoardBtn");
const simulateDbDownCheckbox = document.getElementById("simulateDbDown");
const analyticsSummary = document.getElementById("analyticsSummary");
const dbStatusBanner = document.getElementById("dbStatusBanner");
const leaderboardBody = document.getElementById("leaderboardBody");
const modeButtons = document.querySelectorAll(".btn-mode");

function makeSolvedBoard(size) {
    const arr = [];
    const total = size * size;
    for (let i = 1; i < total; i++) {
        arr.push(i);
    }
    arr.push(0);
    return arr;
}

function isBoardSolved(board) {
    const total = board.length;
    for (let i = 0; i < total - 1; i++) {
        if (board[i] !== i + 1) {
            return false;
        }
    }
    return board[total - 1] === 0;
}

function canMoveTile(tileIndex, emptyIndex, size) {
    if (tileIndex < 0 || tileIndex >= size * size || tileIndex === emptyIndex) {
        return false;
    }
    const tileRow = Math.floor(tileIndex / size);
    const tileCol = tileIndex % size;
    const emptyRow = Math.floor(emptyIndex / size);
    const emptyCol = emptyIndex % size;

    const sameRowAdjacent = tileRow === emptyRow && Math.abs(tileCol - emptyCol) === 1;
    const sameColAdjacent = tileCol === emptyCol && Math.abs(tileRow - emptyRow) === 1;
    return sameRowAdjacent || sameColAdjacent;
}

function generateRunToken() {
    return "run_" + Date.now() + "_" + Math.floor(Math.random() * 1000000);
}

// Strategic row/column slide shuffle (Santa's Workshop mechanic):
// Shifts a 1-to-(size-1) tile segment along the empty space's row or column.
// Every multi-tile slide is a chain of legal adjacent swaps, so solvability is always preserved.
function strategicRowColShuffle(size, stepCount) {
    const board = makeSolvedBoard(size);
    let emptyIdx = board.length - 1;
    const reversePath = [];
    let lastAxis = "";

    for (let s = 0; s < stepCount; s++) {
        const emptyRow = Math.floor(emptyIdx / size);
        const emptyCol = emptyIdx % size;
        const chooseRow = lastAxis === "row" ? false : (lastAxis === "col" ? true : Math.random() < 0.5);
        lastAxis = chooseRow ? "row" : "col";

        const targets = [];
        if (chooseRow) {
            for (let c = 0; c < size; c++) {
                if (c !== emptyCol) {
                    targets.push(emptyRow * size + c);
                }
            }
        } else {
            for (let r = 0; r < size; r++) {
                if (r !== emptyRow) {
                    targets.push(r * size + emptyCol);
                }
            }
        }

        const pick = targets[Math.floor(Math.random() * targets.length)];
        const pickRow = Math.floor(pick / size);
        const pickCol = pick % size;

        if (pickRow === emptyRow) {
            const stepDir = pickCol > emptyCol ? 1 : -1;
            let cur = emptyIdx;
            while (cur !== pick) {
                const next = cur + stepDir;
                const movedTile = board[next];
                board[cur] = movedTile;
                board[next] = 0;
                reversePath.push(movedTile);
                cur = next;
            }
            emptyIdx = pick;
        } else {
            const stepDir = pickRow > emptyRow ? size : -size;
            let cur = emptyIdx;
            while (cur !== pick) {
                const next = cur + stepDir;
                const movedTile = board[next];
                board[cur] = movedTile;
                board[next] = 0;
                reversePath.push(movedTile);
                cur = next;
            }
            emptyIdx = pick;
        }
    }

    if (isBoardSolved(board)) {
        const swapIdx = emptyIdx > 0 ? emptyIdx - 1 : 1;
        const moved = board[swapIdx];
        board[emptyIdx] = moved;
        board[swapIdx] = 0;
        reversePath.push(moved);
        emptyIdx = swapIdx;
    }

    return {
        board: board,
        emptyIndex: emptyIdx,
        solutionPath: reversePath.slice().reverse()
    };
}

function computeAdaptiveDifficulty(runs) {
    if (gameState.difficultySetting !== "adaptive") {
        return {
            level: gameState.difficultySetting,
            note: "Manual difficulty selected (" + gameState.difficultySetting + ")."
        };
    }

    const recent = runs.slice(-3);
    if (recent.length < 3) {
        return {
            level: "normal",
            note: "Adaptive status: " + recent.length + "/3 completed runs recorded. Using normal until 3 runs finish (abandoned runs do not count)."
        };
    }

    let ratioSum = 0;
    for (let i = 0; i < recent.length; i++) {
        const depth = Math.max(1, Number(recent[i].shuffle_depth || recent[i].shuffleDepth || 30));
        const moves = Number(recent[i].moves || 0);
        ratioSum += moves / depth;
    }
    const avgRatio = ratioSum / recent.length;
    const rounded = avgRatio.toFixed(2);

    if (avgRatio < 1.5) {
        return {
            level: "hard",
            note: "Adaptive rule: Last 3 completed runs averaged " + rounded + " moves/depth (< 1.5) -> scaled up to hard."
        };
    }
    if (avgRatio > 3.0) {
        return {
            level: "easy",
            note: "Adaptive rule: Last 3 completed runs averaged " + rounded + " moves/depth (> 3.0) -> scaled down to easy."
        };
    }
    return {
        level: "normal",
        note: "Adaptive rule: Last 3 completed runs averaged " + rounded + " moves/depth (1.5 to 3.0) -> staying on normal."
    };
}

function resolveFestiveTheme(runs, pref) {
    if (pref && pref !== "auto") {
        return {
            theme: pref,
            reason: "User selected festive theme: " + pref.replace("_", " ") + "."
        };
    }
    const recent = runs.slice(-3);
    if (recent.length >= 3) {
        let sum = 0;
        for (let i = 0; i < recent.length; i++) {
            const depth = Math.max(1, Number(recent[i].shuffle_depth || recent[i].shuffleDepth || 30));
            sum += Number(recent[i].moves || 0) / depth;
        }
        const avg = sum / recent.length;
        if (avg < 1.5) {
            return {
                theme: "golden_master",
                reason: "Auto theme rule: Avg ratio " + avg.toFixed(2) + " (< 1.5 threshold) selected Golden Master."
            };
        }
    }
    const hour = new Date().getHours();
    if (hour >= 6 && hour < 18) {
        return {
            theme: "frost_morning",
            reason: "Auto theme rule: Local hour " + hour + ":00 (daytime 06:00-17:59) selected Frost Morning."
        };
    }
    return {
        theme: "starlight_night",
        reason: "Auto theme rule: Local hour " + hour + ":00 (evening 18:00-05:59) selected Starlight Night."
    };
}

function applyThemeClasses() {
    const resolved = resolveFestiveTheme(gameState.completedRuns, gameState.festiveThemePref);
    document.body.className = "theme-" + gameState.themeMode + " festive-" + resolved.theme;
    themeModeSelect.value = gameState.themeMode;
    festiveRuleSelect.value = gameState.festiveThemePref;
    themeNote.textContent = resolved.reason;
}

function setStatus(text, tone) {
    statusMessage.textContent = text;
    statusMessage.className = "message-box" + (tone ? " " + tone : "");
}

function setDbBanner(text, tone) {
    dbStatusBanner.textContent = text;
    dbStatusBanner.className = "message-box" + (tone ? " " + tone : "");
}

function playTone(freq, sec, waveType) {
    const AudioCtx = window.AudioContext || window.webkitAudioContext;
    if (!AudioCtx) {
        return;
    }
    try {
        if (!audioCtx) {
            audioCtx = new AudioCtx();
        }
        const osc = audioCtx.createOscillator();
        const gain = audioCtx.createGain();
        osc.type = waveType || "sine";
        osc.frequency.value = freq;
        gain.gain.value = 0.06;
        osc.connect(gain);
        gain.connect(audioCtx.destination);
        osc.start();
        osc.stop(audioCtx.currentTime + sec);
    } catch (err) {
        // ignore audio context errors
    }
}

function scheduleNextMusicBeat() {
    if (!musicPlaying) {
        return;
    }
    const melody = [523, 659, 784, 659, 698, 587, 523, 392];
    const note = melody[musicStep % melody.length];
    musicStep += 1;
    playTone(note, 0.14, "triangle");

    // Music intensifies gradually as moves and elapsed seconds grow
    const baseDelay = 520;
    const speedUp = Math.min(240, gameState.moves * 4 + Math.floor(gameState.seconds / 2) * 3);
    const delay = Math.max(260, baseDelay - speedUp);
    musicIntervalId = setTimeout(scheduleNextMusicBeat, delay);
}

function startMusic() {
    if (musicPlaying) {
        return;
    }
    musicPlaying = true;
    musicBtn.textContent = "Stop Music";
    scheduleNextMusicBeat();
}

function stopMusic() {
    musicPlaying = false;
    if (musicIntervalId !== null) {
        clearTimeout(musicIntervalId);
        musicIntervalId = null;
    }
    musicBtn.textContent = "Start Music";
}

function playVictoryChime() {
    const notes = [523, 659, 784, 1046];
    for (let i = 0; i < notes.length; i++) {
        setTimeout(function () {
            playTone(notes[i], 0.16, "triangle");
        }, i * 110);
    }
}

function stopTimer() {
    if (timerId !== null) {
        clearInterval(timerId);
        timerId = null;
    }
}

function startTimerIfNeeded() {
    if (timerId !== null || gameState.solved) {
        return;
    }
    timerId = setInterval(function () {
        gameState.seconds += 1;
        timerText.textContent = gameState.seconds + "s";
    }, 1000);
}

function updateHud() {
    activeModeText.textContent = gameState.mode;
    effectiveDiffText.textContent = gameState.effectiveDifficulty;
    movesText.textContent = String(gameState.moves);
    timerText.textContent = gameState.seconds + "s";
    tokensText.textContent = String(gameState.magicTokens);
    const hintWord = gameState.hintsRemaining === 1 ? "hint" : "hints";
    const prevWord = gameState.previewsRemaining === 1 ? "preview" : "previews";
    assistsText.textContent = gameState.hintsRemaining + " " + hintWord + " / " + gameState.previewsRemaining + " " + prevWord;
}

function getTilePixelSize(size) {
    const isNarrow = typeof window !== "undefined" && window.innerWidth <= 540;
    if (isNarrow) {
        if (size === 3) return 88;
        if (size === 4) return 68;
        if (size === 6) return 46;
        if (size === 8) return 38;
        return 34;
    }
    if (size === 3) return 108;
    if (size === 4) return 86;
    if (size === 6) return 60;
    if (size === 8) return 48;
    return 40;
}

function renderBoard(hintedIndex) {
    const size = gameState.size;
    const tilePx = getTilePixelSize(size);
    const imgUrl = MODE_IMAGES[gameState.mode] || MODE_IMAGES["Snowfall"];

    previewImage.src = imgUrl;
    puzzleGrid.innerHTML = "";
    puzzleGrid.style.gridTemplateColumns = "repeat(" + size + ", " + tilePx + "px)";
    puzzleGrid.style.gridTemplateRows = "repeat(" + size + ", " + tilePx + "px)";

    for (let idx = 0; idx < gameState.board.length; idx++) {
        const val = gameState.board[idx];
        const btn = document.createElement("button");
        btn.type = "button";
        btn.setAttribute("data-index", String(idx));

        if (val === 0) {
            btn.className = "tile-btn empty-tile";
            btn.disabled = true;
            btn.setAttribute("aria-label", "Empty space");
        } else {
            const movable = !gameState.solved && canMoveTile(idx, gameState.emptyIndex, size);
            let cls = "tile-btn";
            if (movable) {
                cls += " movable";
            }
            if (hintedIndex === idx) {
                cls += " hinted";
            }
            btn.className = cls;

            const homeIdx = val - 1;
            const homeRow = Math.floor(homeIdx / size);
            const homeCol = homeIdx % size;
            const denom = Math.max(1, size - 1);
            const posX = (homeCol / denom) * 100;
            const posY = (homeRow / denom) * 100;

            btn.style.backgroundImage = "url('" + imgUrl + "')";
            btn.style.backgroundSize = (size * 100) + "% " + (size * 100) + "%";
            btn.style.backgroundPosition = posX + "% " + posY + "%";
            btn.setAttribute("aria-label", "Tile " + val + (movable ? ", movable" : ", locked"));

            const numSpan = document.createElement("span");
            numSpan.className = "tile-label";
            numSpan.textContent = String(val);
            btn.appendChild(numSpan);

            btn.addEventListener("click", function () {
                tryMoveTile(idx);
            });
        }
        puzzleGrid.appendChild(btn);
    }
}

function setupNewBoard(customBoard, customDepth, customNote) {
    stopTimer();
    boardStage.classList.remove("victory");
    previewOverlay.classList.remove("visible");

    const adaptive = computeAdaptiveDifficulty(gameState.completedRuns);
    gameState.effectiveDifficulty = adaptive.level;
    adaptiveNote.textContent = adaptive.note;

    const rules = DIFFICULTY_RULES[gameState.effectiveDifficulty] || DIFFICULTY_RULES.normal;
    gameState.hintsRemaining = rules.hints;
    gameState.previewsRemaining = rules.previews;
    gameState.moves = 0;
    gameState.seconds = 0;
    gameState.started = false;
    gameState.solved = false;
    gameState.assisted = false;
    gameState.runSaved = false;
    gameState.runToken = generateRunToken();

    if (customBoard) {
        gameState.board = customBoard.slice();
        gameState.initialBoard = customBoard.slice();
        gameState.emptyIndex = gameState.board.indexOf(0);
        gameState.shuffleDepth = customDepth || 1;
        gameState.solutionPath = [15];
        setStatus(customNote || "Loaded reproducible test board.", "warn");
    } else {
        const depth = rules.depth;
        const shuffled = strategicRowColShuffle(gameState.size, depth);
        gameState.board = shuffled.board;
        gameState.initialBoard = shuffled.board.slice();
        gameState.emptyIndex = shuffled.emptyIndex;
        gameState.shuffleDepth = depth;
        gameState.solutionPath = shuffled.solutionPath;
        setStatus("Board shuffled (" + gameState.size + "x" + gameState.size + ", " + gameState.effectiveDifficulty + "). Click or press Enter on any highlighted tile.", null);
    }

    updateHud();
    applyThemeClasses();
    renderBoard(-1);
}

function resetCurrentBoard() {
    // Abandoned or reset runs never enter completedRuns and never change adaptive difficulty.
    stopTimer();
    boardStage.classList.remove("victory");
    previewOverlay.classList.remove("visible");

    const rules = DIFFICULTY_RULES[gameState.effectiveDifficulty] || DIFFICULTY_RULES.normal;
    gameState.board = gameState.initialBoard.length === gameState.size * gameState.size
        ? gameState.initialBoard.slice()
        : makeSolvedBoard(gameState.size);
    gameState.emptyIndex = gameState.board.indexOf(0);
    gameState.moves = 0;
    gameState.seconds = 0;
    gameState.started = false;
    gameState.solved = false;
    gameState.assisted = false;
    gameState.runSaved = false;
    gameState.runToken = generateRunToken();
    gameState.hintsRemaining = rules.hints;
    gameState.previewsRemaining = rules.previews;

    updateHud();
    renderBoard(-1);
    setStatus("Board reset to starting layout. Timer and moves returned to 0 without changing adaptive difficulty.", "warn");
}

function tryMoveTile(tileIndex) {
    if (gameState.solved) {
        setStatus("Puzzle is already solved. Click Shuffle Board to start a new run.", "warn");
        return false;
    }

    if (!canMoveTile(tileIndex, gameState.emptyIndex, gameState.size)) {
        const val = gameState.board[tileIndex];
        setStatus("Tile " + val + " is not adjacent to the empty space. Board and move count unchanged.", "warn");
        playTone(220, 0.08, "square");
        return false;
    }

    if (!gameState.started) {
        gameState.started = true;
        startTimerIfNeeded();
    }

    const movedVal = gameState.board[tileIndex];
    gameState.board[gameState.emptyIndex] = movedVal;
    gameState.board[tileIndex] = 0;
    gameState.emptyIndex = tileIndex;
    gameState.moves += 1;

    playTone(460, 0.06, "sine");
    updateHud();
    renderBoard(-1);

    if (isBoardSolved(gameState.board)) {
        finishRun();
    } else {
        setStatus("Moved tile " + movedVal + ". Moves: " + gameState.moves + ".", null);
    }
    return true;
}

function getApiQuerySuffix() {
    return simulateDbDownCheckbox && simulateDbDownCheckbox.checked ? "?simulate_db_down=1" : "";
}

function getJsonPostHeaders() {
    const token = (window.WORKSHOP_USER && window.WORKSHOP_USER.csrfToken) ? window.WORKSHOP_USER.csrfToken : "";
    return {
        "Content-Type": "application/json",
        "X-CSRF-Token": token
    };
}

async function finishRun() {
    if (gameState.runSaved) {
        return;
    }
    gameState.solved = true;
    gameState.runSaved = true;
    stopTimer();
    boardStage.classList.add("victory");
    playVictoryChime();

    const completedEntry = {
        moves: gameState.moves,
        duration_sec: gameState.seconds,
        shuffle_depth: gameState.shuffleDepth,
        board_size: gameState.size,
        mode_name: gameState.mode,
        difficulty: gameState.effectiveDifficulty,
        assisted: gameState.assisted ? 1 : 0
    };
    gameState.completedRuns.push(completedEntry);

    const nextAdaptive = computeAdaptiveDifficulty(gameState.completedRuns);
    adaptiveNote.textContent = nextAdaptive.note;
    applyThemeClasses();

    if (!window.WORKSHOP_USER || !window.WORKSHOP_USER.loggedIn) {
        setStatus(
            "Solved in " + gameState.moves + " moves (" + gameState.seconds + "s)! Sign in to save runs, gifts, tokens, and story chapters to Codd MySQL.",
            "success"
        );
        return;
    }

    setStatus("Solved in " + gameState.moves + " moves (" + gameState.seconds + "s)! Saving to Codd MySQL...", "success");

    try {
        const resp = await fetch("api/save_session.php" + getApiQuerySuffix(), {
            method: "POST",
            headers: getJsonPostHeaders(),
            body: JSON.stringify({
                run_token: gameState.runToken,
                board_size: gameState.size,
                mode_name: gameState.mode,
                difficulty: gameState.effectiveDifficulty,
                shuffle_depth: gameState.shuffleDepth,
                moves: gameState.moves,
                duration_sec: gameState.seconds,
                assisted: gameState.assisted ? 1 : 0,
                initial_board: gameState.initialBoard,
                solution_path: gameState.solutionPath.slice(0, 100)
            })
        });
        const data = await resp.json();

        if (resp.ok && data.ok) {
            gameState.magicTokens = Number(data.magic_tokens);
            gameState.storyChapter = Number(data.story_chapter);
            if (Array.isArray(data.gifts)) {
                gameState.unlockedGifts = data.gifts;
            }
            updateHud();
            renderGifts();
            renderChapters();
            loadLeaderboard();

            let extra = "";
            if (Array.isArray(data.new_gifts) && data.new_gifts.length > 0) {
                extra = " New gift unlocked: " + data.new_gifts.join(", ") + "!";
            }
            setStatus("Solved and saved to Codd MySQL! +1 Magic Token." + extra, "success");
            setDbBanner("Last save confirmed in Codd MySQL (session #" + data.session_id + ").", "success");
        } else if (resp.status === 503) {
            recordVisitOnlyFallback(completedEntry);
            setStatus("Solved in " + gameState.moves + " moves, but database is offline. Kept in memory for this visit only.", "warn");
            setDbBanner(data.message || "Database unavailable. Showing visit-only scores (not saved to MySQL).", "error");
        } else {
            setStatus("Save rejected by server (" + resp.status + "): " + (data.message || "Invalid request."), "error");
        }
    } catch (err) {
        recordVisitOnlyFallback(completedEntry);
        setStatus("Network/database error while saving. Score kept for this visit only.", "warn");
        setDbBanner("Could not reach PHP/MySQL API. Visit-only fallback active (lost on reload).", "error");
    }
}

function recordVisitOnlyFallback(entry) {
    gameState.visitFallbackScores.push({
        username: (window.WORKSHOP_USER && window.WORKSHOP_USER.username) ? window.WORKSHOP_USER.username + " (visit-only)" : "Guest (visit-only)",
        mode_name: entry.mode_name,
        difficulty: entry.difficulty,
        moves: entry.moves,
        duration_sec: entry.duration_sec,
        created_at: "Unsaved (this visit)"
    });
    renderLeaderboardRows(gameState.visitFallbackScores, true);
}

function findBestHintTileIndex() {
    const size = gameState.size;
    const emptyIdx = gameState.emptyIndex;
    let bestIdx = -1;
    let bestDist = Infinity;

    for (let idx = 0; idx < gameState.board.length; idx++) {
        if (!canMoveTile(idx, emptyIdx, size)) {
            continue;
        }
        const testBoard = gameState.board.slice();
        testBoard[emptyIdx] = testBoard[idx];
        testBoard[idx] = 0;

        let dist = 0;
        for (let k = 0; k < testBoard.length; k++) {
            const tileVal = testBoard[k];
            if (tileVal === 0) continue;
            const goal = tileVal - 1;
            dist += Math.abs(Math.floor(k / size) - Math.floor(goal / size)) + Math.abs((k % size) - (goal % size));
        }
        if (dist < bestDist) {
            bestDist = dist;
            bestIdx = idx;
        }
    }
    return bestIdx;
}

async function requestPowerup(powerupType) {
    if (gameState.solved) {
        setStatus("Puzzle is already solved. Shuffle a new board first.", "warn");
        return;
    }

    if (powerupType === "hint" && gameState.hintsRemaining <= 0) {
        setStatus("No Magic Hints remain for this difficulty round.", "warn");
        return;
    }
    if (powerupType === "preview" && gameState.previewsRemaining <= 0) {
        setStatus("No Board Previews remain for this difficulty round.", "warn");
        return;
    }

    if (window.WORKSHOP_USER && window.WORKSHOP_USER.loggedIn) {
        try {
            const resp = await fetch("api/use_powerup.php" + getApiQuerySuffix(), {
                method: "POST",
                headers: getJsonPostHeaders(),
                body: JSON.stringify({
                    type: powerupType,
                    board_size: gameState.size,
                    mode_name: gameState.mode
                })
            });
            const data = await resp.json();
            if (!resp.ok || !data.ok) {
                setStatus(data.message || "Power-up blocked by server.", "error");
                return;
            }
            gameState.magicTokens = Number(data.magic_tokens);
        } catch (err) {
            setStatus("Unable to reach server to spend a magic token.", "error");
            return;
        }
    } else {
        if (gameState.magicTokens <= 0) {
            setStatus("Out of Magic Tokens (0 left). Finish a puzzle to earn more.", "error");
            return;
        }
        gameState.magicTokens -= 1;
    }

    gameState.assisted = true;
    if (powerupType === "hint") {
        gameState.hintsRemaining -= 1;
        const bestIdx = findBestHintTileIndex();
        updateHud();
        renderBoard(bestIdx);
        if (bestIdx !== -1) {
            setStatus("Magic Hint: Try sliding Tile " + gameState.board[bestIdx] + " (highlighted in green). Run marked as assisted.", "success");
        }
    } else {
        gameState.previewsRemaining -= 1;
        updateHud();
        previewOverlay.classList.add("visible");
        setStatus("3-second Board Preview active! Run marked as assisted.", "success");
        if (previewTimeoutId !== null) {
            clearTimeout(previewTimeoutId);
        }
        previewTimeoutId = setTimeout(function () {
            previewOverlay.classList.remove("visible");
            previewTimeoutId = null;
        }, 3000);
    }
}

function renderGifts() {
    giftList.innerHTML = "";
    const ownedMap = {};
    for (let i = 0; i < gameState.unlockedGifts.length; i++) {
        ownedMap[gameState.unlockedGifts[i].gift_code] = gameState.unlockedGifts[i].earned_at || "Earned";
    }
    for (let i = 0; i < ALL_GIFTS.length; i++) {
        const g = ALL_GIFTS[i];
        const li = document.createElement("li");
        if (ownedMap[g.code]) {
            li.className = "unlocked";
            li.textContent = "[Unlocked] " + g.name + " - " + g.desc + " (" + ownedMap[g.code] + ")";
        } else {
            li.textContent = "[Locked] " + g.name + " - " + g.desc;
        }
        giftList.appendChild(li);
    }
}

function renderChapters() {
    storyProgressText.textContent = gameState.storyChapter + " / " + STORY_TITLES.length;
    chapterList.innerHTML = "";
    for (let i = 0; i < STORY_TITLES.length; i++) {
        const chapterNum = i + 1;
        const unlocked = chapterNum <= gameState.storyChapter;
        const li = document.createElement("li");
        const btn = document.createElement("button");
        btn.type = "button";
        btn.className = unlocked ? "btn" : "btn btn-secondary";
        btn.textContent = (unlocked ? "Read " : "Locked - ") + STORY_TITLES[i];
        btn.addEventListener("click", function () {
            openStoryChapter(chapterNum);
        });
        li.appendChild(btn);
        chapterList.appendChild(li);
    }
}

async function openStoryChapter(chapterNum) {
    if (!window.WORKSHOP_USER || !window.WORKSHOP_USER.loggedIn) {
        storyReader.textContent = "Sign in and complete puzzles to unlock and read Christmas Story chapters.";
        return;
    }
    try {
        const resp = await fetch("api/story_access.php?chapter=" + chapterNum + (simulateDbDownCheckbox.checked ? "&simulate_db_down=1" : ""));
        const data = await resp.json();
        if (resp.ok && data.ok) {
            storyReader.textContent = data.title + ": " + data.body;
        } else {
            storyReader.textContent = "Access denied (" + resp.status + "): " + (data.message || "Chapter is locked.") + " Current unlocked chapter stays " + gameState.storyChapter + ".";
        }
    } catch (err) {
        storyReader.textContent = "Could not load chapter from server.";
    }
}

async function saveThemePreference() {
    gameState.themeMode = themeModeSelect.value;
    gameState.festiveThemePref = festiveRuleSelect.value;
    applyThemeClasses();

    if (!window.WORKSHOP_USER || !window.WORKSHOP_USER.loggedIn) {
        return;
    }
    try {
        const resp = await fetch("api/update_theme.php" + getApiQuerySuffix(), {
            method: "POST",
            headers: getJsonPostHeaders(),
            body: JSON.stringify({
                theme_mode: gameState.themeMode,
                festive_theme: gameState.festiveThemePref
            })
        });
        const data = await resp.json();
        if (resp.ok && data.ok) {
            setStatus("Theme preference saved to your MySQL profile (" + data.theme_mode + " / " + data.festive_theme + ").", "success");
        }
    } catch (err) {
        // leave local theme applied
    }
}

function renderLeaderboardRows(rows, isFallback) {
    leaderboardBody.innerHTML = "";
    if (!rows || rows.length === 0) {
        const tr = document.createElement("tr");
        const td = document.createElement("td");
        td.colSpan = 7;
        td.textContent = isFallback
            ? "Database offline and no visit-only scores yet."
            : "No matching records in Codd MySQL for this filter yet.";
        tr.appendChild(td);
        leaderboardBody.appendChild(tr);
        return;
    }
    for (let i = 0; i < rows.length; i++) {
        const r = rows[i];
        const tr = document.createElement("tr");
        const values = [
            String(i + 1),
            r.username,
            r.mode_name,
            r.difficulty,
            String(r.moves),
            r.duration_sec + "s",
            r.created_at
        ];
        for (let c = 0; c < values.length; c++) {
            const td = document.createElement("td");
            td.textContent = values[c];
            tr.appendChild(td);
        }
        leaderboardBody.appendChild(tr);
    }
}

async function loadLeaderboard() {
    const size = filterSizeSelect.value;
    const diff = filterDiffSelect.value;
    const assisted = filterAssistedSelect.value;
    const sim = simulateDbDownCheckbox && simulateDbDownCheckbox.checked ? "&simulate_db_down=1" : "";

    try {
        const resp = await fetch("api/get_leaderboard.php?size=" + encodeURIComponent(size) + "&difficulty=" + encodeURIComponent(diff) + "&assisted=" + encodeURIComponent(assisted) + sim);
        const data = await resp.json();
        if (resp.ok && data.ok) {
            const a = data.analytics;
            const assistedLabel = assisted === "1" ? "assisted" : "unassisted";
            analyticsSummary.textContent =
                "MySQL Analytics (" + size + "x" + size + ", " + diff + ", " + assistedLabel + "): " +
                "n=" + a.sample_size + " runs | Avg Moves: " + a.avg_moves +
                " | Avg Time: " + a.avg_seconds + "s | Best Moves: " + a.best_moves;
            setDbBanner("Connected to Codd MySQL. Showing deterministic top scores (fewest moves, then fastest time).", "success");
            renderLeaderboardRows(data.scores, false);
        } else {
            analyticsSummary.textContent = "Analytics unavailable while database is offline.";
            setDbBanner(data.message || "Database unavailable. Showing visit-only memory results.", "error");
            renderLeaderboardRows(gameState.visitFallbackScores, true);
        }
    } catch (err) {
        analyticsSummary.textContent = "Analytics unavailable due to network error.";
        setDbBanner("Could not reach Codd MySQL API. Visit-only fallback active.", "error");
        renderLeaderboardRows(gameState.visitFallbackScores, true);
    }
}

async function loadPlayerProfile() {
    renderGifts();
    renderChapters();
    if (!window.WORKSHOP_USER || !window.WORKSHOP_USER.loggedIn) {
        return;
    }
    try {
        const resp = await fetch("api/get_profile.php" + getApiQuerySuffix());
        const data = await resp.json();
        if (resp.ok && data.ok) {
            gameState.magicTokens = Number(data.profile.magic_tokens);
            gameState.storyChapter = Number(data.profile.story_chapter);
            gameState.themeMode = data.profile.theme_mode || "day";
            gameState.festiveThemePref = data.profile.festive_theme || "auto";
            gameState.unlockedGifts = Array.isArray(data.gifts) ? data.gifts : [];
            gameState.completedRuns = Array.isArray(data.recent_runs) ? data.recent_runs : [];

            const adaptive = computeAdaptiveDifficulty(gameState.completedRuns);
            gameState.effectiveDifficulty = adaptive.level;
            adaptiveNote.textContent = adaptive.note;

            updateHud();
            applyThemeClasses();
            renderGifts();
            renderChapters();
        }
    } catch (err) {
        // leave default guest values
    }
}

function handleArrowKeys(e) {
    const tag = document.activeElement ? document.activeElement.tagName.toLowerCase() : "";
    if (tag === "input" || tag === "select" || tag === "textarea") {
        return;
    }
    const size = gameState.size;
    const emptyRow = Math.floor(gameState.emptyIndex / size);
    const emptyCol = gameState.emptyIndex % size;
    let targetIdx = -1;

    if (e.key === "ArrowUp" && emptyRow < size - 1) {
        targetIdx = gameState.emptyIndex + size;
    } else if (e.key === "ArrowDown" && emptyRow > 0) {
        targetIdx = gameState.emptyIndex - size;
    } else if (e.key === "ArrowLeft" && emptyCol < size - 1) {
        targetIdx = gameState.emptyIndex + 1;
    } else if (e.key === "ArrowRight" && emptyCol > 0) {
        targetIdx = gameState.emptyIndex - 1;
    }

    if (targetIdx !== -1) {
        e.preventDefault();
        tryMoveTile(targetIdx);
    }
}

for (let i = 0; i < modeButtons.length; i++) {
    modeButtons[i].addEventListener("click", function () {
        const selected = this.getAttribute("data-mode");
        gameState.mode = selected;
        for (let k = 0; k < modeButtons.length; k++) {
            const isMatch = modeButtons[k] === this;
            modeButtons[k].className = isMatch ? "btn btn-mode active" : "btn btn-secondary btn-mode";
        }
        updateHud();
        renderBoard(-1);
        setStatus("Switched visual mode to " + selected + ".", null);
    });
}

boardSizeSelect.addEventListener("change", function () {
    gameState.size = Number(boardSizeSelect.value) || 4;
    filterSizeSelect.value = String(gameState.size);
    setupNewBoard(null, null, null);
    loadLeaderboard();
});

difficultyModeSelect.addEventListener("change", function () {
    gameState.difficultySetting = difficultyModeSelect.value;
    setupNewBoard(null, null, null);
});

shuffleBtn.addEventListener("click", function () {
    setupNewBoard(null, null, null);
});

resetBtn.addEventListener("click", resetCurrentBoard);

anchorBtn.addEventListener("click", function () {
    gameState.size = 4;
    boardSizeSelect.value = "4";
    filterSizeSelect.value = "4";
    const anchorBoard = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 0, 15];
    setupNewBoard(
        anchorBoard,
        30,
        "Loaded 4x4 anchor test board [1..14, 0, 15]. Click Tile 1 to verify invalid move rejection, or Tile 15 to solve in 1 move."
    );
});

hintBtn.addEventListener("click", function () {
    requestPowerup("hint");
});

previewBtn.addEventListener("click", function () {
    requestPowerup("preview");
});

musicBtn.addEventListener("click", function () {
    if (musicPlaying) {
        stopMusic();
    } else {
        startMusic();
    }
});

themeModeSelect.addEventListener("change", saveThemePreference);
festiveRuleSelect.addEventListener("change", saveThemePreference);
filterSizeSelect.addEventListener("change", loadLeaderboard);
filterDiffSelect.addEventListener("change", loadLeaderboard);
filterAssistedSelect.addEventListener("change", loadLeaderboard);
refreshBoardBtn.addEventListener("click", loadLeaderboard);
simulateDbDownCheckbox.addEventListener("change", loadLeaderboard);
document.addEventListener("keydown", handleArrowKeys);
window.addEventListener("resize", function () {
    if (gameState.board.length > 0) {
        renderBoard(-1);
    }
});

// Initial load
loadPlayerProfile().then(function () {
    const params = new URLSearchParams(window.location.search);
    if (params.get("anchor") === "1") {
        anchorBtn.click();
    } else {
        setupNewBoard(null, null, null);
    }
    loadLeaderboard();
});
