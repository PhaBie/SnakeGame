<?php
/**
 * end_game.php — End game early
 * Called via AJAX POST when admin clicks "End Game" button.
 * Saves the game to history and marks session as over.
 * Returns JSON with final player standings.
 */
session_start();
require_once __DIR__ . '/../helpers.php';

header('Content-Type: application/json');

if (empty($_SESSION['game'])) {
    echo json_encode(['error' => 'No active game.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'POST required.']);
    exit;
}

$game = &$_SESSION['game'];

// Find winner by highest score
$topScore = -1;
$winner   = null;
foreach ($game['players'] as $p) {
    if ($p['score'] > $topScore) {
        $topScore = $p['score'];
        $winner   = $p['name'];
    }
}

// Mark game over in session
$game['game_over']  = true;
$game['winner']     = $winner;
$game['ended_early'] = true;

// ── Save to history ───────────────────────────────────────────────────────────
$historyFile = DATA_DIR . 'history.json';
$history     = readJson($historyFile, []);

// Sort players by score descending
$results = $game['players'];
usort($results, fn($a, $b) => $b['score'] <=> $a['score']);

$record = [
    'id'          => uniqid('game_', true),
    'date'        => date('Y-m-d H:i:s'),
    'winner'      => $winner ?? 'No winner',
    'turns'       => $game['turn'],
    'board_size'  => $game['board_size'] ?? 100,
    'ended_early' => true,
    'players'     => array_map(fn($p) => [
        'name'     => $p['name'],
        'score'    => $p['score'],
        'position' => $p['position'],
        'color'    => $p['color'],
        'emoji'    => $p['emoji'],
    ], $results),
];

array_unshift($history, $record);
writeJson($historyFile, $history);

echo json_encode([
    'success' => true,
    'winner'  => $winner,
    'players' => $game['players'],
]);
