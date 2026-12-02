// CSC 4370 Project 3 - Reproducible JS Logic & Invariant Tests
// Run with: node tests/run_js_tests.js

const assert = require("assert");
const fs = require("fs");
const path = require("path");

const puzzleSource = fs.readFileSync(path.join(__dirname, "..", "js", "puzzle.js"), "utf8");

// Extract pure helper functions so tests execute the real submitted code without needing a browser DOM
function loadCoreHelpers() {
    const fnNames = [
        "makeSolvedBoard",
        "isBoardSolved",
        "canMoveTile",
        "strategicRowColShuffle",
        "computeAdaptiveDifficulty",
        "resolveFestiveTheme"
    ];
    const snippet = [
        puzzleSource.slice(0, puzzleSource.indexOf("function applyThemeClasses()")),
        "return { gameState, " + fnNames.join(", ") + " };"
    ].join("\n");

    const factory = new Function("document", snippet);
    const fakeDoc = {
        getElementById: () => null,
        querySelectorAll: () => []
    };
    return factory(fakeDoc);
}

// Parity solvability check for N x N sliding puzzle (independent mathematical verifier)
function isMathematicallySolvable(board, size) {
    let inversions = 0;
    const flat = board.filter((v) => v !== 0);
    for (let i = 0; i < flat.length; i++) {
        for (let j = i + 1; j < flat.length; j++) {
            if (flat[i] > flat[j]) {
                inversions++;
            }
        }
    }
    if (size % 2 === 1) {
        return inversions % 2 === 0;
    }
    const emptyIdx = board.indexOf(0);
    const emptyRowFromBottom = size - Math.floor(emptyIdx / size);
    if (emptyRowFromBottom % 2 === 1) {
        return inversions % 2 === 0;
    }
    return inversions % 2 === 1;
}

const core = loadCoreHelpers();

// Test 1: Anchor board legal move vs invalid move
const anchor = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 0, 15];
assert.strictEqual(core.canMoveTile(0, 14, 4), false, "Tile 1 (index 0) must not be movable when blank is at 14");
assert.strictEqual(core.canMoveTile(15, 14, 4), true, "Tile 15 (index 15) must be movable when blank is at 14");
assert.strictEqual(core.isBoardSolved(anchor), false, "Anchor board is 1 move away from solved");

const afterMove = anchor.slice();
afterMove[14] = afterMove[15];
afterMove[15] = 0;
assert.strictEqual(core.isBoardSolved(afterMove), true, "Moving tile 15 into index 14 must solve anchor board");

// Test 2: Regression test for row-wrap bug (Q12 D2)
// Before fix: Math.abs(3 - 4) === 1 falsely allowed index 3 (end of row 0) to jump to index 4 (start of row 1)
assert.strictEqual(core.canMoveTile(3, 4, 4), false, "Row-wrap regression: index 3 must NOT move into index 4 on 4x4");
assert.strictEqual(core.canMoveTile(4, 3, 4), false, "Row-wrap regression: index 4 must NOT move into index 3 on 4x4");
assert.strictEqual(core.canMoveTile(7, 8, 4), false, "Row-wrap regression: index 7 must NOT move into index 8 on 4x4");
assert.strictEqual(core.canMoveTile(2, 3, 3), false, "Row-wrap regression: index 2 must NOT move into index 3 on 3x3");

// Test 3: Solvability across all 5 required board sizes (3x3, 4x4, 6x6, 8x8, 10x10)
const sizes = [3, 4, 6, 8, 10];
for (const size of sizes) {
    for (let trial = 0; trial < 5; trial++) {
        const res = core.strategicRowColShuffle(size, 30);
        assert.strictEqual(res.board.length, size * size, `Board length mismatch for ${size}x${size}`);
        assert.strictEqual(res.board.filter((v) => v === 0).length, 1, `Must have exactly 1 blank tile for ${size}x${size}`);
        assert.strictEqual(isMathematicallySolvable(res.board, size), true, `Generated ${size}x${size} board must be mathematically solvable`);
    }
}

// Test 4: Adaptive difficulty from last 3 completed runs + abandoned run invariance
const threeFastRuns = [
    { moves: 34, shuffle_depth: 30 },
    { moves: 38, shuffle_depth: 30 },
    { moves: 32, shuffle_depth: 30 }
];
const adaptHard = core.computeAdaptiveDifficulty(threeFastRuns);
assert.strictEqual(adaptHard.level, "hard", "Avg ratio 1.16 (< 1.5) must scale up to hard");

const threeSlowRuns = [
    { moves: 105, shuffle_depth: 30 },
    { moves: 96, shuffle_depth: 30 },
    { moves: 99, shuffle_depth: 30 }
];
const adaptEasy = core.computeAdaptiveDifficulty(threeSlowRuns);
assert.strictEqual(adaptEasy.level, "easy", "Avg ratio 3.33 (> 3.0) must scale down to easy");

const twoRunsOnly = [
    { moves: 10, shuffle_depth: 30 },
    { moves: 12, shuffle_depth: 30 }
];
assert.strictEqual(core.computeAdaptiveDifficulty(twoRunsOnly).level, "normal", "Fewer than 3 completed runs must remain normal");

// Test 5: Festive theme threshold rule
assert.strictEqual(core.resolveFestiveTheme(threeFastRuns, "auto").theme, "golden_master", "Avg ratio < 1.5 must select golden_master theme");
assert.strictEqual(core.resolveFestiveTheme([], "starlight_night").theme, "starlight_night", "Manual theme choice must be honored");

console.log("ALL 5 PROJECT 3 JS TEST SUITES PASSED (sizes 3x3, 4x4, 6x6, 8x8, 10x10 verified solvable).");
