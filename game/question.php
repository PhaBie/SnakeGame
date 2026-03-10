<?php
/**
 * question.php — Question fetch and answer processing
 *
 * GET  → returns a random question JSON (used after snake/ladder move)
 * POST → processes an answer submission
 *   - question_id, answer, correct (1|0)
 *   - OR skip=1 to simply advance turn
 */
session_start();
require_once __DIR__ . '/../helpers.php';

header('Content-Type: application/json');

if (empty($_SESSION['game'])) {
    echo json_encode(['error' => 'No active game.']);
    exit;
}

$game = &$_SESSION['game'];
$boardSize = (int)($game['board_size'] ?? 100);
$idx  = $game['current_player'];

// ─── GET: Return a random question ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $q = getRandomQuestion();
    echo json_encode($q);
    exit;
}

// ─── POST: Process answer / skip ──────────────────────────────────────────────
$skip    = !empty($_POST['skip']);
$correct = !$skip && (int)($_POST['correct'] ?? 0) === 1;

$player = &$game['players'][$idx];
$move   = $game['last_move'] ?? [];

if ($skip) {
    // No question answered — just advance the turn
} elseif ($correct) {
    // Award points
    $qid = (int)($_POST['question_id'] ?? 0);
    $q   = getQuestionById($qid);
    $pts = $q ? (int)$q['points'] : 10;
    $player['score'] += $pts;
    // Player stays on current position (already set in dice.php)
} else {
    // Wrong answer: revert to previous position
    if (isset($move['prev_position'])) {
        $player['position'] = $move['prev_position'];
    }
}

// ─── Check win condition (player reaches tile 100) ────────────────────────────
// Win = highest score once any player reaches 100
$gameOver = false;
$winner   = null;

foreach ($game['players'] as $p) {
    if ($p["position"] >= $boardSize) {
        $gameOver = true;
        break;
    }
}

if ($gameOver) {
    // Find player with highest score
    $topScore = -1;
    foreach ($game['players'] as $p) {
        if ($p['score'] > $topScore) {
            $topScore = $p['score'];
            $winner   = $p['name'];
        }
    }
    $game['game_over'] = true;
    $game['winner']    = $winner;

    // ── Save game history ─────────────────────────────────────────────────────
    $historyFile = DATA_DIR . 'history.json';
    $history     = readJson($historyFile, []);

    // Build sorted player results (highest score first)
    $results = $game['players'];
    usort($results, fn($a, $b) => $b['score'] <=> $a['score']);

    $record = [
        'id'         => uniqid('game_', true),
        'date'       => date('Y-m-d H:i:s'),
        'winner'     => $winner,
        'turns'      => $game['turn'],
        'board_size'  => $game['board_size'] ?? 100,
        'players'    => array_map(fn($p) => [
            'name'     => $p['name'],
            'score'    => $p['score'],
            'position' => $p['position'],
            'color'    => $p['color'],
            'emoji'    => $p['emoji'],
        ], $results),
    ];

    array_unshift($history, $record); // newest first
    writeJson($historyFile, $history);
}

// ─── Advance to next player ───────────────────────────────────────────────────
if (!$gameOver) {
    $numPlayers = count($game['players']);
    $game['current_player'] = ($idx + 1) % $numPlayers;
    if ($game['current_player'] === 0) {
        $game['turn']++;
    }
}

echo json_encode([
    'game_over' => $gameOver,
    'winner'    => $winner,
    'players'   => $game['players'],
    'correct'   => $correct,
]);
