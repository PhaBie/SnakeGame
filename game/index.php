<?php
/**
 * Game Entry Point - Player Setup
 * Players choose board size, number of players, and enter names.
 */
session_start();
require_once __DIR__ . '/../helpers.php';

$config     = getConfig();
$maxPlayers = $config['game']['max_players'] ?? 6;
$minPlayers = $config['game']['min_players'] ?? 2;
$defaultSize= getDefaultBoardSize();
$boardSizes = getBoardSizes();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $numPlayers = (int)($_POST['num_players'] ?? 2);
    $boardSize  = (int)($_POST['board_size']  ?? $defaultSize);
    $names      = $_POST['player_names'] ?? [];

    if (!array_key_exists($boardSize, $boardSizes)) $boardSize = $defaultSize;

    if ($numPlayers < $minPlayers || $numPlayers > $maxPlayers) {
        $error = "Please select between $minPlayers and $maxPlayers players.";
    } else {
        $players = [];
        for ($i = 0; $i < $numPlayers; $i++) {
            $name = trim($names[$i] ?? '');
            if (empty($name)) $name = "Player " . ($i + 1);
            $players[] = [
                'name'     => htmlspecialchars($name, ENT_QUOTES),
                'position' => 0,
                'score'    => 0,
                'color'    => ['#e74c3c','#3498db','#2ecc71','#f39c12','#9b59b6','#1abc9c'][$i],
                'emoji'    => ['🔴','🔵','🟢','🟡','🟣','🩵'][$i],
            ];
        }
        $_SESSION['game'] = [
            'players'        => $players,
            'current_player' => 0,
            'turn'           => 1,
            'board_size'     => $boardSize,
            'started_at'     => time(),
            'game_over'      => false,
            'winner'         => null,
        ];
        header('Location: game.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>🐍 Snakes & Ladders Quiz</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Fredoka+One&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/style.css">
<style>
  body { background: var(--bg-gradient); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1rem; }
  .setup-card {
    background: white; border-radius: 24px; padding: 2.2rem;
    max-width: 520px; width: 100%;
    box-shadow: 0 20px 60px rgba(0,0,0,0.18);
  }
  .game-logo { text-align: center; margin-bottom: 1.5rem; }
  .game-logo h1 { font-family: 'Fredoka One', cursive; font-size: 2.2rem; color: var(--primary); margin: 0; line-height: 1; }
  .game-logo p { color: #888; margin-top: 0.3rem; font-size: 0.9rem; }
  .logo-emoji { font-size: 3rem; display: block; margin-bottom: 0.3rem; }
  .section-label { font-weight: 800; color: #555; margin-bottom: 0.65rem; font-size: 0.82rem; text-transform: uppercase; letter-spacing: 0.06em; }

  /* ── Board Size Selector ── */
  .board-size-grid {
    display: grid; grid-template-columns: repeat(4, 1fr);
    gap: 0.55rem; margin-bottom: 1.4rem;
  }
  .size-btn {
    border: 2px solid #e0e0e0; border-radius: 12px; background: #fafafa;
    padding: 0.65rem 0.3rem; cursor: pointer; text-align: center;
    transition: all 0.2s; font-family: 'Nunito', sans-serif;
  }
  .size-btn:hover { border-color: var(--primary); background: #f0eeff; }
  .size-btn.active { border-color: var(--primary); background: #f0eeff; box-shadow: 0 0 0 3px rgba(108,99,255,0.15); }
  .size-btn .sb-emoji { font-size: 1.3rem; display: block; margin-bottom: 0.2rem; }
  .size-btn .sb-label { font-family: 'Fredoka One', cursive; font-size: 1rem; color: var(--primary); display: block; line-height: 1; }
  .size-btn .sb-tiles { font-size: 0.7rem; color: #888; font-weight: 700; display: block; margin-top: 0.1rem; }
  .size-btn .sb-time  { font-size: 0.68rem; color: #aaa; display: block; margin-top: 0.15rem; }

  /* ── Player Count ── */
  .player-count { display: flex; gap: 0.5rem; justify-content: center; flex-wrap: wrap; margin-bottom: 1.4rem; }
  .count-btn {
    width: 46px; height: 46px; border-radius: 50%; border: 2px solid var(--primary);
    background: white; color: var(--primary); font-weight: 800; font-size: 1.05rem;
    cursor: pointer; transition: all 0.2s; font-family: 'Nunito', sans-serif;
  }
  .count-btn.active, .count-btn:hover { background: var(--primary); color: white; }

  /* ── Player Names ── */
  .player-inputs { display: flex; flex-direction: column; gap: 0.55rem; margin-bottom: 1.4rem; }
  .player-input-row { display: flex; align-items: center; gap: 0.6rem; }
  .player-input-row .emoji { font-size: 1.3rem; width: 30px; text-align: center; }
  .player-input-row input {
    flex: 1; padding: 0.6rem 0.85rem; border: 2px solid #e0e0e0; border-radius: 10px;
    font-family: 'Nunito', sans-serif; font-size: 0.95rem; transition: border-color 0.2s;
  }
  .player-input-row input:focus { outline: none; border-color: var(--primary); }

  .btn-start {
    width: 100%; padding: 0.95rem;
    background: linear-gradient(135deg, var(--primary), var(--secondary));
    color: white; border: none; border-radius: 14px;
    font-family: 'Fredoka One', cursive; font-size: 1.25rem;
    cursor: pointer; letter-spacing: 0.05em;
    box-shadow: 0 4px 15px rgba(108,99,255,0.4);
    transition: transform 0.2s, box-shadow 0.2s;
  }
  .btn-start:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(108,99,255,0.5); }
  .error-msg { background: #fee; border: 1px solid #fcc; color: #c00; border-radius: 8px; padding: 0.65rem 0.9rem; margin-bottom: 1rem; font-size: 0.88rem; }
  .admin-link { text-align: center; margin-top: 1.1rem; }
  .admin-link a { color: #aaa; font-size: 0.82rem; text-decoration: none; }
  .admin-link a:hover { color: var(--primary); }

  /* ── Responsive ── */
  @media (max-width: 600px) {
    body { align-items: flex-start; }
    .setup-card { padding: 1.4rem 1.1rem; border-radius: 18px; }
    .game-logo h1 { font-size: 1.8rem; }
    .logo-emoji { font-size: 2.6rem; }
    .board-size-grid { grid-template-columns: repeat(2, 1fr); }
    .size-btn { padding: 0.75rem 0.4rem; }
    .count-btn { width: 42px; height: 42px; font-size: 1rem; }
    .btn-start { font-size: 1.1rem; }
  }
</style>
</head>
<body>
<div class="setup-card">
  <div class="game-logo">
    <span class="logo-emoji">🐍🎲🪜</span>
    <h1>Snakes & Ladders</h1>
    <p>English Learning Quiz Game</p>
  </div>

  <?php if ($error): ?>
    <div class="error-msg">⚠️ <?= e($error) ?></div>
  <?php endif; ?>

  <form method="POST" id="setupForm">
    <!-- Board Size -->
    <div class="section-label">🗺️ Board Size</div>
    <div class="board-size-grid">
      <?php foreach ($boardSizes as $size => $info): ?>
      <button type="button"
        class="size-btn <?= $size === $defaultSize ? 'active' : '' ?>"
        onclick="setSize(<?= $size ?>)"
        id="sizebtn-<?= $size ?>">
        <span class="sb-emoji"><?= $info['emoji'] ?></span>
        <span class="sb-label"><?= $info['label'] ?></span>
        <span class="sb-tiles"><?= $size ?> tiles</span>
        <span class="sb-time"><?= $info['desc'] ?></span>
      </button>
      <?php endforeach; ?>
    </div>
    <input type="hidden" name="board_size" id="boardSizeInput" value="<?= $defaultSize ?>">

    <!-- Number of Players -->
    <div class="section-label">👥 Number of Players</div>
    <div class="player-count">
      <?php for ($i = $minPlayers; $i <= $maxPlayers; $i++): ?>
        <button type="button" class="count-btn <?= $i === 2 ? 'active' : '' ?>"
          onclick="setPlayers(<?= $i ?>)"><?= $i ?></button>
      <?php endfor; ?>
    </div>
    <input type="hidden" name="num_players" id="numPlayersInput" value="2">

    <!-- Player Names -->
    <div class="section-label">✏️ Player Names</div>
    <div class="player-inputs" id="playerInputs">
      <?php
      $emojis = ['🔴','🔵','🟢','🟡','🟣','🩵'];
      for ($i = 0; $i < $maxPlayers; $i++):
      ?>
      <div class="player-input-row" id="row<?= $i ?>" style="<?= $i >= 2 ? 'display:none' : '' ?>">
        <span class="emoji"><?= $emojis[$i] ?></span>
        <input type="text" name="player_names[]" placeholder="Player <?= $i+1 ?>" maxlength="20">
      </div>
      <?php endfor; ?>
    </div>

    <button type="submit" class="btn-start">🎲 START GAME</button>
  </form>

  <div class="admin-link"><a href="../admin/login.php">⚙️ Admin Panel</a></div>
</div>

<script>
function setSize(n) {
  document.getElementById('boardSizeInput').value = n;
  document.querySelectorAll('.size-btn').forEach(b => b.classList.remove('active'));
  document.getElementById('sizebtn-' + n).classList.add('active');
}
function setPlayers(n) {
  document.getElementById('numPlayersInput').value = n;
  document.querySelectorAll('.count-btn').forEach(btn => {
    btn.classList.toggle('active', parseInt(btn.textContent) === n);
  });
  for (let i = 0; i < 6; i++) {
    document.getElementById('row' + i).style.display = i < n ? '' : 'none';
  }
}
</script>
</body>
</html>
