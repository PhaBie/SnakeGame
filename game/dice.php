<?php
/**
 * dice.php — Dice roll + player movement
 * Uses board_size from session to determine win tile and check snakes/ladders.
 */
session_start();
require_once __DIR__ . '/../helpers.php';

header('Content-Type: application/json');

if (empty($_SESSION['game'])) {
    echo json_encode(['error' => 'No active game.']);
    exit;
}

$roll      = max(1, min(6, (int)($_GET['roll'] ?? 1)));
$game      = &$_SESSION['game'];
$boardSize = (int)($game['board_size'] ?? 100);
$idx       = $game['current_player'];
$player    = &$game['players'][$idx];

// Save previous position
$player['prev_position'] = $player['position'];

// Move forward
$newPos = $player['position'] + $roll;

// Bounce back if overshooting the final tile
if ($newPos > $boardSize) {
    $newPos = $boardSize - ($newPos - $boardSize);
}
$player['position'] = $newPos;

$landedOn = $newPos;
$movedTo  = $newPos;
$isSnake  = false;
$isLadder = false;

// Check snakes and ladders for this board size
$sl = getSnakesLadders($boardSize);
foreach ($sl['ladders'] as $l) {
    if ($l['start'] === $newPos) {
        $player['position'] = $l['end'];
        $movedTo  = $l['end'];
        $isLadder = true;
        break;
    }
}
if (!$isLadder) {
    foreach ($sl['snakes'] as $s) {
        if ($s['start'] === $newPos) {
            $player['position'] = $s['end'];
            $movedTo  = $s['end'];
            $isSnake  = true;
            break;
        }
    }
}

$game['last_move'] = [
    'player_idx'    => $idx,
    'roll'          => $roll,
    'prev_position' => $player['prev_position'],
    'landed_on'     => $landedOn,
    'moved_to'      => $movedTo,
    'is_snake'      => $isSnake,
    'is_ladder'     => $isLadder,
];

$question = null;
if (!$isSnake && !$isLadder) {
    $question = getRandomQuestion();
}

echo json_encode([
    'roll'      => $roll,
    'landed_on' => $landedOn,
    'moved_to'  => $movedTo,
    'snake'     => $isSnake,
    'ladder'    => $isLadder,
    'question'  => $question,
]);
