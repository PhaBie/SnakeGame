<?php
/**
 * Game Board - Dynamic size (5x5 / 6x6 / 8x8 / 10x10)
 */
session_start();
require_once __DIR__ . '/../helpers.php';

if (empty($_SESSION['game'])) {
    header('Location: index.php');
    exit;
}

$game      = &$_SESSION['game'];
$boardSize = (int)($game['board_size'] ?? 100);
$boardSizes= getBoardSizes();
$gridCols  = $boardSizes[$boardSize]['grid'] ?? 10;
$sl        = getSnakesLadders($boardSize);
$cats      = getCategories();

// Build lookup maps
$ladderMap = [];
foreach ($sl['ladders'] as $l) $ladderMap[$l['start']] = $l['end'];
$snakeMap  = [];
foreach ($sl['snakes']  as $s) $snakeMap[$s['start']]  = $s['end'];

$tileInfo = [];
foreach ($ladderMap as $s => $e) $tileInfo[$s] = ['type'=>'ladder','end'=>$e];
foreach ($snakeMap  as $s => $e) $tileInfo[$s] = ['type'=>'snake','end'=>$e];

$currentIdx    = $game['current_player'];
$currentPlayer = $game['players'][$currentIdx];
$sizeLabel     = $boardSizes[$boardSize]['label'] ?? "{$gridCols}×{$gridCols}";
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>🎲 Playing - Snakes & Ladders Quiz</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Fredoka+One&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/style.css">
<style>
  /* Dynamic grid column count */
  .board { grid-template-columns: repeat(<?= $gridCols ?>, 1fr) !important; }
</style>
</head>
<body class="game-body">

<!-- ── TOP BAR ──────────────────────────────────────────── -->
<header class="game-header">
  <div class="game-title">🐍 Snakes &amp; Ladders
    <span style="font-size:.75rem;opacity:.7;font-family:'Nunito',sans-serif;font-weight:700"><?= $sizeLabel ?></span>
  </div>
  <div class="turn-indicator">
    Turn <?= $game['turn'] ?> &nbsp;|&nbsp;
    <span style="color:<?= $currentPlayer['color'] ?>"><?= e($currentPlayer['emoji'] . ' ' . $currentPlayer['name']) ?>'s turn</span>
  </div>
  <div style="display:flex;gap:0.5rem;align-items:center">
    <button class="btn-new-game btn-end-game" onclick="confirmEndGame()">🏁 End Game</button>
    <a href="index.php" class="btn-new-game" onclick="return confirm('Abandon this game and start fresh?')">🔄 New Game</a>
  </div>
</header>

<div class="game-layout">

  <!-- ── BOARD ────────────────────────────────────────────── -->
  <div class="board-wrapper">
    <div class="board" id="board">
      <?php
      $totalRows = $gridCols;
      $totalCols = $gridCols;
      for ($row = 0; $row < $totalRows; $row++):
        $isEvenRow = ($row % 2 === 0);
        for ($col = 0; $col < $totalCols; $col++):
          $baseRow = ($totalRows - 1) - $row;
          $tileNum = $baseRow * $totalCols + ($isEvenRow ? ($totalCols - $col) : ($col + 1));

          $info      = $tileInfo[$tileNum] ?? null;
          $tileClass = 'tile';
          $icon      = '';
          if ($info) {
            if ($info['type'] === 'ladder') { $tileClass .= ' tile-ladder'; $icon = '🪜'; }
            else                            { $tileClass .= ' tile-snake';  $icon = '🐍'; }
          }
          if (($row + $col) % 2 === 0) $tileClass .= ' tile-dark';

          $playersHere = [];
          foreach ($game['players'] as $p) {
            if ($p['position'] === $tileNum) $playersHere[] = $p;
          }
      ?>
      <div class="<?= $tileClass ?>" data-tile="<?= $tileNum ?>" id="tile-<?= $tileNum ?>">
        <span class="tile-num"><?= $tileNum ?></span>
        <?php if ($icon): ?><span class="tile-icon"><?= $icon ?></span><?php endif; ?>
        <?php if ($info): ?><span class="tile-target">→<?= $info['end'] ?></span><?php endif; ?>
        <div class="token-container">
          <?php foreach ($playersHere as $p): ?>
            <span class="token" style="background:<?= $p['color'] ?>" title="<?= e($p['name']) ?>"><?= $p['emoji'] ?></span>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endfor; endfor; ?>
    </div>
  </div>

  </div>

  <!-- ── RIGHT PANEL ──────────────────────────────────────── -->
  <aside class="side-panel">

    <!-- Scoreboard -->
    <div class="panel-card scoreboard">
      <h3>🏆 Scoreboard</h3>
      <?php
      $ranked = $game['players'];
      usort($ranked, fn($a,$b) => $b['score'] <=> $a['score']);
      ?>
      <?php foreach ($ranked as $rank => $p): ?>
      <div class="score-row <?= $p['name'] === $currentPlayer['name'] ? 'current' : '' ?>">
        <span class="rank-badge"><?= ['🥇','🥈','🥉','4️⃣','5️⃣','6️⃣'][$rank] ?></span>
        <span class="player-token-dot" style="background:<?= $p['color'] ?>"></span>
        <span class="player-name-score"><?= e($p['name']) ?></span>
        <span class="score-value"><?= $p['score'] ?>pt</span>
        <span class="pos-badge">Tile <?= $p['position'] ?: 'Start' ?></span>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Dice + Roll button -->
    <div class="panel-card dice-section">
      <div class="dice-display" id="diceDisplay">🎲</div>
      <div class="dice-result" id="diceResult">Roll to play!</div>
      <button class="btn-roll" id="rollBtn" onclick="rollDice()">🎲 ROLL DICE</button>
      <div class="current-player-info" style="border-left:4px solid <?= $currentPlayer['color'] ?>">
        <?= $currentPlayer['emoji'] ?> <strong><?= e($currentPlayer['name']) ?></strong><br>
        <small>Position: Tile <?= $currentPlayer['position'] ?: 'Start' ?> &nbsp;|&nbsp; Score: <?= $currentPlayer['score'] ?>pt</small>
      </div>
    </div>

    <!-- Legend -->
    <div class="panel-card legend">
      <h4>Legend</h4>
      <div class="legend-item"><span>🪜</span> Ladder — move forward</div>
      <div class="legend-item"><span>🐍</span> Snake — move backward</div>
    </div>

  </aside>
</div>

<!-- ── QUESTION MODAL ──────────────────────────────────── -->
<div class="modal-overlay" id="questionModal" style="display:none">
  <div class="modal-card" id="modalCard">
    <div class="modal-category" id="modalCategory">Grammar</div>
    <div class="modal-question" id="modalQuestion">Loading question...</div>
    <div class="modal-choices" id="modalChoices"></div>
    <div class="modal-feedback" id="modalFeedback"></div>
  </div>
</div>

<!-- ── MOVEMENT MODAL ─────────────────────────────────── -->
<div class="modal-overlay" id="moveModal" style="display:none">
  <div class="modal-card modal-move" id="moveCard">
    <div class="move-emoji" id="moveEmoji">🎲</div>
    <div class="move-text" id="moveText"></div>
    <button class="btn-continue" onclick="closeMoveModal()">Continue ▶</button>
  </div>
</div>

<!-- ── GAME OVER MODAL ────────────────────────────────── -->
<div class="modal-overlay" id="gameOverModal" style="display:none">
  <div class="modal-card modal-gameover">
    <div id="gameOverEmoji" style="font-size:3rem">🏆</div>
    <h2 id="gameOverTitle">Game Over!</h2>
    <p id="gameOverSubtitle" style="color:#888;font-size:0.9rem;margin-bottom:0.8rem"></p>
    <div id="finalScores"></div>
    <a href="index.php" class="btn-start-new">🎮 Play Again</a>
  </div>
</div>

<!-- ── CONFIRM END GAME MODAL ──────────────────────────── -->
<div class="modal-overlay" id="confirmEndModal" style="display:none">
  <div class="modal-card" style="text-align:center;max-width:380px">
    <div style="font-size:3rem;margin-bottom:0.5rem">🏁</div>
    <h2 style="font-family:'Fredoka One',cursive;color:#e74c3c;margin-bottom:0.5rem">End Game Early?</h2>
    <p style="color:#666;font-size:0.95rem;margin-bottom:1.4rem">
      The game will end now and scores will be saved to history.<br>
      <strong>Winner = highest score so far.</strong>
    </p>
    <div style="display:flex;gap:0.7rem;justify-content:center">
      <button class="btn-continue" style="background:#e74c3c" onclick="doEndGame()">🏁 Yes, End Game</button>
      <button class="btn-continue" style="background:#aaa" onclick="document.getElementById('confirmEndModal').style.display='none'">Cancel</button>
    </div>
  </div>
</div>

<script>
// ─── Game State ────────────────────────────────────────────────────────────────
const BOARD_SIZE = <?= $boardSize ?>;
const PLAYERS  = <?= json_encode($game['players']) ?>;
const SL_DATA  = <?= json_encode($sl) ?>;
const CATS     = <?= json_encode(array_column($cats, null, 'id')) ?>;
let   gameOver = <?= $game['game_over'] ? 'true' : 'false' ?>;
let   currentPlayerIdx = <?= $currentIdx ?>;

// Build quick lookup maps in JS
const ladderMap = {};
SL_DATA.ladders.forEach(l => ladderMap[l.start] = l.end);
const snakeMap = {};
SL_DATA.snakes.forEach(s => snakeMap[s.start] = s.end);

// ─── Dice Roll ────────────────────────────────────────────────────────────────
const DICE_FACES = ['⚀','⚁','⚂','⚃','⚄','⚅'];
let rolling = false;

function rollDice() {
  if (rolling || gameOver) return;
  rolling = true;
  document.getElementById('rollBtn').disabled = true;

  const result = Math.floor(Math.random() * 6) + 1;
  let count = 0;
  const interval = setInterval(() => {
    document.getElementById('diceDisplay').textContent = DICE_FACES[Math.floor(Math.random()*6)];
    count++;
    if (count >= 12) {
      clearInterval(interval);
      document.getElementById('diceDisplay').textContent = DICE_FACES[result - 1];
      document.getElementById('diceResult').textContent  = `Rolled a ${result}!`;
      setTimeout(() => processRoll(result), 400);
    }
  }, 80);
}

// ─── Process Roll ─────────────────────────────────────────────────────────────
function processRoll(roll) {
  fetch(`dice.php?roll=${roll}`, { method: 'POST' })
    .then(r => r.json())
    .then(data => {
      if (data.landed_on) highlightTile(data.landed_on);
      if (data.snake || data.ladder) {
        showMoveModal(data);
      } else {
        showQuestion(data);
      }
    })
    .catch(err => { console.error(err); rolling = false; });
}

// ─── Highlight Tile ───────────────────────────────────────────────────────────
function highlightTile(tileNum) {
  document.querySelectorAll('.tile').forEach(t => t.classList.remove('highlight'));
  const tile = document.getElementById('tile-' + tileNum);
  if (tile) tile.classList.add('highlight');
}

// ─── Show Move Modal (snake/ladder) ──────────────────────────────────────────
function showMoveModal(data) {
  document.getElementById('moveEmoji').textContent = data.snake ? '🐍' : '🪜';
  document.getElementById('moveText').innerHTML = data.snake
    ? `<strong>Oh no! A snake!</strong><br>Moved from tile <b>${data.landed_on}</b> to tile <b>${data.moved_to}</b>`
    : `<strong>Great! A ladder!</strong><br>Climbed from tile <b>${data.landed_on}</b> to tile <b>${data.moved_to}</b>`;
  document.getElementById('moveModal').style.display = 'flex';
}

function closeMoveModal() {
  document.getElementById('moveModal').style.display = 'none';
  // After snake/ladder, fetch the question for final position
  fetch('question.php', { method: 'GET' })
    .then(r => r.json())
    .then(q => { if (q) displayQuestion(q); else endTurn(); })
    .catch(() => endTurn());
}

// ─── Show Question ────────────────────────────────────────────────────────────
function showQuestion(data) {
  if (data.question) {
    displayQuestion(data.question);
  } else {
    endTurn();
  }
}

function displayQuestion(q) {
  const cat  = CATS[q.category] || { name: q.category, color: '#6c63ff' };
  const modal = document.getElementById('questionModal');
  document.getElementById('modalCategory').textContent = (cat.icon || '') + ' ' + cat.name;
  document.getElementById('modalCategory').style.background = cat.color || '#6c63ff';
  document.getElementById('modalQuestion').textContent = q.question;
  document.getElementById('modalFeedback').textContent = '';
  document.getElementById('modalFeedback').className = 'modal-feedback';

  const choicesEl = document.getElementById('modalChoices');
  choicesEl.innerHTML = '';
  const letters = ['A','B','C','D'];
  q.choices.forEach((choice, idx) => {
    const btn = document.createElement('button');
    btn.className = 'choice-btn';
    btn.innerHTML = `<span class="choice-letter">${letters[idx]}</span>${choice}`;
    btn.dataset.idx = idx;
    btn.dataset.qid = q.id;
    btn.onclick = () => answerQuestion(btn, idx, q);
    choicesEl.appendChild(btn);
  });

  modal.style.display = 'flex';
  // Animate in
  setTimeout(() => document.getElementById('modalCard').classList.add('modal-in'), 10);
}

// ─── Answer Question ──────────────────────────────────────────────────────────
function answerQuestion(btn, chosenIdx, q) {
  // Disable all choice buttons
  document.querySelectorAll('.choice-btn').forEach(b => b.disabled = true);

  const correct = (chosenIdx === parseInt(q.correct));
  document.querySelectorAll('.choice-btn').forEach((b, i) => {
    if (i === parseInt(q.correct)) b.classList.add('correct');
    else if (i === chosenIdx && !correct) b.classList.add('wrong');
  });

  const feedback = document.getElementById('modalFeedback');
  if (correct) {
    feedback.textContent = `✅ Correct! +${q.points} points`;
    feedback.className   = 'modal-feedback feedback-correct';
  } else {
    feedback.textContent = `❌ Wrong! You move back to your previous tile.`;
    feedback.className   = 'modal-feedback feedback-wrong';
  }

  // Submit answer to server
  fetch('question.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: `question_id=${q.id}&answer=${chosenIdx}&correct=${correct ? 1 : 0}`
  })
  .then(r => r.json())
  .then(result => {
    setTimeout(() => {
      document.getElementById('questionModal').style.display = 'none';
      document.getElementById('modalCard').classList.remove('modal-in');
      if (result.game_over) {
        showGameOver(result.players);
      } else {
        // Reload to update board state
        window.location.reload();
      }
    }, 2000);
  });
}

// ─── End Turn (no question) ────────────────────────────────────────────────────
function endTurn() {
  fetch('question.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: 'skip=1'
  }).then(() => window.location.reload());
}

// ─── Game Over ─────────────────────────────────────────────────────────────────
function showGameOver(players, earlyEnd = false) {
  const sorted = [...players].sort((a,b) => b.score - a.score);
  let html = '<div class="final-scores">';
  const medals = ['🥇','🥈','🥉','4️⃣','5️⃣','6️⃣'];
  sorted.forEach((p, i) => {
    html += `<div class="final-score-row">
      <span>${medals[i]}</span>
      <span class="final-token" style="background:${p.color}">${p.emoji}</span>
      <span>${p.name}</span>
      <span class="final-pts">${p.score} pts</span>
      <span style="font-size:0.8rem;color:#888">Tile ${p.position}</span>
    </div>`;
  });
  html += '</div>';
  document.getElementById('finalScores').innerHTML = html;

  if (earlyEnd) {
    document.getElementById('gameOverEmoji').textContent = '🏁';
    document.getElementById('gameOverTitle').textContent = 'Game Ended!';
    document.getElementById('gameOverSubtitle').textContent = 'Game was ended early. Final scores saved!';
  } else {
    document.getElementById('gameOverEmoji').textContent = '🏆';
    document.getElementById('gameOverTitle').textContent = 'Game Over!';
    document.getElementById('gameOverSubtitle').textContent = sorted[0]?.name + ' wins with ' + sorted[0]?.score + ' points!';
  }

  document.getElementById('gameOverModal').style.display = 'flex';
}

// ─── End Game Early ────────────────────────────────────────────────────────────
function confirmEndGame() {
  if (gameOver) return;
  document.getElementById('confirmEndModal').style.display = 'flex';
}

function doEndGame() {
  document.getElementById('confirmEndModal').style.display = 'none';
  gameOver = true;
  document.getElementById('rollBtn').disabled = true;

  // Close any open modals
  document.getElementById('questionModal').style.display = 'none';
  document.getElementById('moveModal').style.display = 'none';

  // Tell server to end the game and save history
  fetch('end_game.php', { method: 'POST' })
    .then(r => r.json())
    .then(result => {
      showGameOver(result.players, true);
    })
    .catch(() => {
      // Fallback: show with current player data
      showGameOver(PLAYERS, true);
    });
}

// ─── Check game over on load ───────────────────────────────────────────────────
if (gameOver) {
  showGameOver(PLAYERS);
}
</script>
</body>
</html>
