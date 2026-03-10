<?php
/**
 * Admin — Snakes & Ladders Configuration (per board size)
 */
require_once 'auth.php';
require_once __DIR__ . '/../helpers.php';

$success = '';
$error   = '';
$boardSizes = getBoardSizes();

// Active board size tab
$activeSize = (int)($_GET['size'] ?? getDefaultBoardSize());
if (!array_key_exists($activeSize, $boardSizes)) $activeSize = 36;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action    = $_POST['action'] ?? '';
    $boardSize = (int)($_POST['board_size'] ?? $activeSize);

    if ($action === 'save_json') {
        $data = json_decode($_POST['sl_json'] ?? '', true);
        if (!$data || !isset($data['ladders'], $data['snakes'])) {
            $error = 'Invalid JSON format.';
        } else {
            saveSnakesLaddersForSize($boardSize, $data);
            $success = "Saved config for {$boardSizes[$boardSize]['label']} board.";
        }
    } elseif ($action === 'add_ladder') {
        $start = (int)$_POST['ladder_start'];
        $end   = (int)$_POST['ladder_end'];
        if ($start < 1 || $end < 1 || $start > $boardSize || $end > $boardSize) {
            $error = "Tile numbers must be 1–{$boardSize}.";
        } elseif ($start >= $end) {
            $error = 'Ladder end must be higher than start.';
        } else {
            $sl = getSnakesLadders($boardSize);
            $sl['ladders'][] = ['start' => $start, 'end' => $end];
            saveSnakesLaddersForSize($boardSize, $sl);
            $success = "Ladder added: {$start} → {$end}";
        }
    } elseif ($action === 'add_snake') {
        $start = (int)$_POST['snake_start'];
        $end   = (int)$_POST['snake_end'];
        if ($start < 1 || $end < 1 || $start > $boardSize || $end > $boardSize) {
            $error = "Tile numbers must be 1–{$boardSize}.";
        } elseif ($start <= $end) {
            $error = 'Snake end must be lower than start.';
        } else {
            $sl = getSnakesLadders($boardSize);
            $sl['snakes'][] = ['start' => $start, 'end' => $end];
            saveSnakesLaddersForSize($boardSize, $sl);
            $success = "Snake added: {$start} → {$end}";
        }
    } elseif ($action === 'delete_ladder') {
        $idx = (int)$_POST['idx'];
        $sl  = getSnakesLadders($boardSize);
        array_splice($sl['ladders'], $idx, 1);
        saveSnakesLaddersForSize($boardSize, $sl);
        $success = 'Ladder removed.';
    } elseif ($action === 'delete_snake') {
        $idx = (int)$_POST['idx'];
        $sl  = getSnakesLadders($boardSize);
        array_splice($sl['snakes'], $idx, 1);
        saveSnakesLaddersForSize($boardSize, $sl);
        $success = 'Snake removed.';
    } elseif ($action === 'save_default') {
        $size   = (int)$_POST['default_size'];
        $config = getConfig();
        $config['game']['default_board_size'] = $size;
        saveConfig($config);
        $success = "Default board size set to {$boardSizes[$size]['label']}.";
    }

    $qs = ($success ? '?ok=' . urlencode($success) : '?err=' . urlencode($error));
    header("Location: snakes_ladders.php?size={$boardSize}{$qs}");
    exit;
}

$success = htmlspecialchars($_GET['ok']  ?? '', ENT_QUOTES);
$error   = htmlspecialchars($_GET['err'] ?? '', ENT_QUOTES);
$sl      = getSnakesLadders($activeSize);
$slJson  = json_encode($sl, JSON_PRETTY_PRINT);
$defaultSize = getDefaultBoardSize();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Board Config — Admin</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Fredoka+One&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/style.css">
<link rel="stylesheet" href="admin.css">
<style>
.size-tabs { display:flex; gap:.5rem; flex-wrap:wrap; margin-bottom:1.2rem; }
.size-tab {
  display:flex; align-items:center; gap:.4rem;
  padding:.5rem 1rem; border-radius:10px; border:2px solid #e0e0e0;
  background:#fafafa; text-decoration:none; color:#555;
  font-weight:800; font-size:.88rem; transition:all .2s;
}
.size-tab:hover { border-color:var(--primary); color:var(--primary); }
.size-tab.active { border-color:var(--primary); background:#f0eeff; color:var(--primary); }
.size-tab .default-badge { font-size:.65rem; background:var(--secondary); color:#fff; border-radius:8px; padding:.1rem .4rem; margin-left:.2rem; }
.default-picker { display:flex; flex-wrap:wrap; gap:.5rem; align-items:center; }
.def-btn {
  padding:.4rem .9rem; border-radius:8px; border:2px solid #e0e0e0;
  background:#fafafa; font-family:'Nunito',sans-serif; font-weight:800;
  font-size:.85rem; cursor:pointer; transition:all .2s; color:#555;
}
.def-btn.selected, .def-btn:hover { border-color:var(--secondary); background:rgba(67,184,156,.1); color:#2a8a70; }
</style>
</head>
<body class="admin-body">
<?php include 'nav.php'; ?>
<main class="admin-main">
  <div class="page-header">
    <h1>🗺️ Board Configuration</h1>
    <p>Configure snakes &amp; ladders for each board size, and set the default</p>
  </div>

  <?php if ($success): ?><div class="alert alert-success">✅ <?= $success ?></div><?php endif; ?>
  <?php if ($error):   ?><div class="alert alert-error">⚠️ <?= $error ?></div><?php endif; ?>

  <!-- Default size picker -->
  <div class="dashboard-card" style="margin-bottom:1.2rem">
    <h2>⭐ Default Board Size</h2>
    <p style="font-size:.85rem;color:#888;margin-bottom:.8rem">This is what players see pre-selected on the game setup screen.</p>
    <form method="POST" style="display:flex;align-items:center;gap:1rem;flex-wrap:wrap">
      <input type="hidden" name="action" value="save_default">
      <div class="default-picker">
        <?php foreach ($boardSizes as $size => $info): ?>
        <button type="submit" name="default_size" value="<?= $size ?>"
          class="def-btn <?= $size === $defaultSize ? 'selected' : '' ?>">
          <?= $info['emoji'] ?> <?= $info['label'] ?> (<?= $size ?> tiles)
          <?= $size === $defaultSize ? ' ✓' : '' ?>
        </button>
        <?php endforeach; ?>
      </div>
    </form>
  </div>

  <!-- Size tabs -->
  <div class="size-tabs">
    <?php foreach ($boardSizes as $size => $info): ?>
    <a href="?size=<?= $size ?>" class="size-tab <?= $size === $activeSize ? 'active' : '' ?>">
      <?= $info['emoji'] ?> <?= $info['label'] ?>
      <?php if ($size === $defaultSize): ?><span class="default-badge">DEFAULT</span><?php endif; ?>
    </a>
    <?php endforeach; ?>
  </div>

  <div class="two-col">
    <div>
      <!-- Ladders -->
      <div class="dashboard-card">
        <h2>🪜 Ladders <span class="badge-count"><?= count($sl['ladders']) ?></span></h2>
        <p style="font-size:.82rem;color:#888;margin-bottom:.7rem">
          Tiles must be between 1 and <?= $activeSize ?>. End &gt; Start.
        </p>
        <form method="POST" class="inline-form">
          <input type="hidden" name="action" value="add_ladder">
          <input type="hidden" name="board_size" value="<?= $activeSize ?>">
          <div class="form-row">
            <div class="form-group">
              <label>Start Tile</label>
              <input type="number" name="ladder_start" class="form-control" min="1" max="<?= $activeSize-1 ?>" placeholder="e.g. 4" required>
            </div>
            <div class="form-group">
              <label>End Tile</label>
              <input type="number" name="ladder_end" class="form-control" min="2" max="<?= $activeSize ?>" placeholder="e.g. 14" required>
            </div>
            <div class="form-group form-btn-group">
              <label>&nbsp;</label>
              <button type="submit" class="btn btn-primary">➕ Add</button>
            </div>
          </div>
        </form>
        <table class="data-table">
          <thead><tr><th>Start</th><th>End</th><th>Jump</th><th></th></tr></thead>
          <tbody>
            <?php if (empty($sl['ladders'])): ?>
              <tr><td colspan="4" style="text-align:center;color:#bbb">No ladders for this size</td></tr>
            <?php endif; ?>
            <?php foreach ($sl['ladders'] as $i => $l): ?>
            <tr>
              <td><strong><?= $l['start'] ?></strong></td>
              <td><strong><?= $l['end'] ?></strong></td>
              <td><span style="color:#2ecc71">+<?= $l['end']-$l['start'] ?> tiles</span></td>
              <td>
                <form method="POST" style="display:inline" onsubmit="return confirm('Remove?')">
                  <input type="hidden" name="action" value="delete_ladder">
                  <input type="hidden" name="board_size" value="<?= $activeSize ?>">
                  <input type="hidden" name="idx" value="<?= $i ?>">
                  <button type="submit" class="btn btn-sm btn-danger">🗑️</button>
                </form>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <!-- Snakes -->
      <div class="dashboard-card" style="margin-top:1.2rem">
        <h2>🐍 Snakes <span class="badge-count"><?= count($sl['snakes']) ?></span></h2>
        <p style="font-size:.82rem;color:#888;margin-bottom:.7rem">
          Tiles must be between 1 and <?= $activeSize ?>. End &lt; Start.
        </p>
        <form method="POST" class="inline-form">
          <input type="hidden" name="action" value="add_snake">
          <input type="hidden" name="board_size" value="<?= $activeSize ?>">
          <div class="form-row">
            <div class="form-group">
              <label>Head (Start)</label>
              <input type="number" name="snake_start" class="form-control" min="2" max="<?= $activeSize ?>" placeholder="e.g. 24" required>
            </div>
            <div class="form-group">
              <label>Tail (End)</label>
              <input type="number" name="snake_end" class="form-control" min="1" max="<?= $activeSize-1 ?>" placeholder="e.g. 16" required>
            </div>
            <div class="form-group form-btn-group">
              <label>&nbsp;</label>
              <button type="submit" class="btn btn-danger">➕ Add</button>
            </div>
          </div>
        </form>
        <table class="data-table">
          <thead><tr><th>Head</th><th>Tail</th><th>Drop</th><th></th></tr></thead>
          <tbody>
            <?php if (empty($sl['snakes'])): ?>
              <tr><td colspan="4" style="text-align:center;color:#bbb">No snakes for this size</td></tr>
            <?php endif; ?>
            <?php foreach ($sl['snakes'] as $i => $s): ?>
            <tr>
              <td><strong><?= $s['start'] ?></strong></td>
              <td><strong><?= $s['end'] ?></strong></td>
              <td><span style="color:#e74c3c"><?= $s['end']-$s['start'] ?> tiles</span></td>
              <td>
                <form method="POST" style="display:inline" onsubmit="return confirm('Remove?')">
                  <input type="hidden" name="action" value="delete_snake">
                  <input type="hidden" name="board_size" value="<?= $activeSize ?>">
                  <input type="hidden" name="idx" value="<?= $i ?>">
                  <button type="submit" class="btn btn-sm btn-danger">🗑️</button>
                </form>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- JSON Editor + Mini Board -->
    <div class="dashboard-card">
      <h2>📄 JSON Editor — <?= $boardSizes[$activeSize]['label'] ?></h2>
      <form method="POST">
        <input type="hidden" name="action" value="save_json">
        <input type="hidden" name="board_size" value="<?= $activeSize ?>">
        <div class="form-group">
          <textarea name="sl_json" class="form-control json-editor" rows="18" spellcheck="false"><?= e($slJson) ?></textarea>
        </div>
        <div class="form-actions">
          <button type="submit" class="btn btn-primary">💾 Save JSON</button>
          <button type="button" class="btn btn-secondary" onclick="formatJson()">✨ Format</button>
        </div>
      </form>

      <!-- Mini Board Preview -->
      <h3 style="margin-top:1.5rem">Board Preview — <?= $boardSizes[$activeSize]['label'] ?></h3>
      <div class="mini-board" id="miniBoard"
        style="grid-template-columns:repeat(<?= $boardSizes[$activeSize]['grid'] ?>,1fr)"></div>
    </div>
  </div>
</main>

<script>
const SL_DATA   = <?= json_encode($sl) ?>;
const GRID_COLS = <?= $boardSizes[$activeSize]['grid'] ?>;
const BOARD_SIZE= <?= $activeSize ?>;

const ladderMap = {};
SL_DATA.ladders.forEach(l => ladderMap[l.start] = l.end);
const snakeMap = {};
SL_DATA.snakes.forEach(s => snakeMap[s.start] = s.end);

function buildMiniBoard() {
  const board = document.getElementById('miniBoard');
  board.innerHTML = '';
  for (let row = 0; row < GRID_COLS; row++) {
    const isEven = row % 2 === 0;
    for (let col = 0; col < GRID_COLS; col++) {
      const baseRow = (GRID_COLS - 1) - row;
      const num = baseRow * GRID_COLS + (isEven ? (GRID_COLS - col) : (col + 1));
      const div = document.createElement('div');
      div.className = 'mini-tile';
      if (ladderMap[num]) { div.classList.add('mini-ladder'); div.title = `Ladder: ${num}→${ladderMap[num]}`; }
      else if (snakeMap[num]) { div.classList.add('mini-snake'); div.title = `Snake: ${num}→${snakeMap[num]}`; }
      div.textContent = ladderMap[num] ? '🪜' : snakeMap[num] ? '🐍' : num === BOARD_SIZE ? '🏆' : num === 1 ? '▶' : num;
      board.appendChild(div);
    }
  }
}
buildMiniBoard();

function formatJson() {
  const ta = document.querySelector('textarea[name="sl_json"]');
  try { ta.value = JSON.stringify(JSON.parse(ta.value), null, 2); }
  catch(e) { alert('Invalid JSON: ' + e.message); }
}
</script>
</body>
</html>
