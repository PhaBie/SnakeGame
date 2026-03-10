<?php
/**
 * Admin — Game History
 * View all past games, see scores, delete individual or all records.
 */
require_once 'auth.php';
require_once __DIR__ . '/../helpers.php';

define('HISTORY_FILE', DATA_DIR . 'history.json');

$success = '';
$error   = '';

// ─── Handle POST actions ──────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete_one') {
        $id      = $_POST['game_id'] ?? '';
        $history = readJson(HISTORY_FILE, []);
        $history = array_values(array_filter($history, fn($g) => $g['id'] !== $id));
        writeJson(HISTORY_FILE, $history);
        $success = 'Game record deleted.';

    } elseif ($action === 'delete_all') {
        writeJson(HISTORY_FILE, []);
        $success = 'All history cleared.';
    }

    $qs = $success ? '?ok=' . urlencode($success) : '?err=' . urlencode($error);
    header("Location: history.php$qs");
    exit;
}

$success = htmlspecialchars($_GET['ok']  ?? '', ENT_QUOTES);
$error   = htmlspecialchars($_GET['err'] ?? '', ENT_QUOTES);
$history = readJson(HISTORY_FILE, []);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Game History — Admin</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Fredoka+One&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/style.css">
<link rel="stylesheet" href="admin.css">
<style>
.history-card {
  background: white;
  border-radius: 14px;
  padding: 1.2rem 1.4rem;
  margin-bottom: 1rem;
  box-shadow: 0 2px 12px rgba(0,0,0,0.06);
  border-left: 5px solid var(--primary);
  display: flex;
  flex-direction: column;
  gap: 0.7rem;
}
.history-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 0.5rem;
}
.history-meta {
  display: flex;
  align-items: center;
  gap: 1rem;
  flex-wrap: wrap;
  font-size: 0.85rem;
  color: #888;
}
.history-winner {
  font-family: 'Fredoka One', cursive;
  font-size: 1.1rem;
  color: var(--primary);
}
.history-winner span { font-size: 1.3rem; }
.players-row {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
}
.player-chip {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  background: #f5f5ff;
  border-radius: 20px;
  padding: 0.3rem 0.8rem;
  font-size: 0.85rem;
  font-weight: 700;
}
.player-chip .chip-dot {
  width: 10px; height: 10px;
  border-radius: 50%;
  flex-shrink: 0;
}
.player-chip .chip-score {
  color: var(--primary);
  font-weight: 800;
}
.player-chip.rank-1 { background: #fffbea; border: 1px solid #f4d03f; }
.empty-history {
  text-align: center;
  padding: 4rem 2rem;
  color: #bbb;
  background: white;
  border-radius: 14px;
}
.empty-history div { font-size: 3.5rem; margin-bottom: 0.5rem; }
.clear-all-bar {
  display: flex;
  justify-content: flex-end;
  margin-bottom: 1rem;
}
.stats-summary {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 1rem;
  margin-bottom: 1.5rem;
}

/* ── Responsive ── */
@media (max-width: 768px) {
  .stats-summary { grid-template-columns: repeat(3, 1fr); gap: 0.6rem; }
  .history-card { padding: 0.9rem 1rem; }
  .history-winner { font-size: 1rem; }
  .history-meta { gap: 0.6rem; font-size: 0.8rem; }
  .players-row { gap: 0.35rem; }
  .player-chip { padding: 0.25rem 0.6rem; font-size: 0.8rem; }
}
@media (max-width: 500px) {
  .stats-summary { grid-template-columns: 1fr 1fr; }
  .stats-summary .stat-card:last-child { grid-column: span 2; }
  .history-header { flex-direction: column; align-items: flex-start; gap: 0.6rem; }
  .history-header > form { align-self: flex-end; }
  .history-meta { flex-direction: column; gap: 0.2rem; }
  .player-chip .chip-dot { width: 8px; height: 8px; }
  .clear-all-bar { justify-content: stretch; }
  .clear-all-bar form { width: 100%; }
  .clear-all-bar .btn { width: 100%; justify-content: center; }
}
</style>
</head>
<body class="admin-body">
<?php include 'nav.php'; ?>
<main class="admin-main">
  <div class="page-header">
    <h1>📜 Game History</h1>
    <p><?= count($history) ?> game<?= count($history) !== 1 ? 's' : '' ?> recorded</p>
  </div>

  <?php if ($success): ?><div class="alert alert-success">✅ <?= $success ?></div><?php endif; ?>
  <?php if ($error):   ?><div class="alert alert-error">⚠️ <?= $error ?></div><?php endif; ?>

  <?php if (!empty($history)):
    // Compute quick stats
    $totalGames   = count($history);
    $allScores    = [];
    $winnerCounts = [];
    foreach ($history as $g) {
      foreach ($g['players'] as $p) $allScores[] = $p['score'];
      $winnerCounts[$g['winner']] = ($winnerCounts[$g['winner']] ?? 0) + 1;
    }
    arsort($winnerCounts);
    $topPlayer  = array_key_first($winnerCounts);
    $avgScore   = $allScores ? round(array_sum($allScores) / count($allScores)) : 0;
  ?>

  <!-- Summary Stats -->
  <div class="stats-summary">
    <div class="stat-card stat-blue">
      <div class="stat-icon">🎮</div>
      <div class="stat-num"><?= $totalGames ?></div>
      <div class="stat-label">Games Played</div>
    </div>
    <div class="stat-card stat-purple">
      <div class="stat-icon">🏆</div>
      <div class="stat-num" style="font-size:1.2rem"><?= e($topPlayer) ?></div>
      <div class="stat-label">Most Wins (<?= $winnerCounts[$topPlayer] ?>x)</div>
    </div>
    <div class="stat-card stat-green">
      <div class="stat-icon">⭐</div>
      <div class="stat-num"><?= $avgScore ?></div>
      <div class="stat-label">Avg Score / Player</div>
    </div>
  </div>

  <!-- Clear All button -->
  <div class="clear-all-bar">
    <form method="POST" onsubmit="return confirm('Delete ALL game history? This cannot be undone.')">
      <input type="hidden" name="action" value="delete_all">
      <button type="submit" class="btn btn-danger">🗑️ Clear All History</button>
    </form>
  </div>

  <!-- History list -->
  <?php foreach ($history as $i => $game): ?>
  <div class="history-card">
    <div class="history-header">
      <div>
        <div class="history-winner">
          <span><?= !empty($game['ended_early']) ? '🏁' : '🏆' ?></span> <?= e($game['winner']) ?> wins!
          <?php if (!empty($game['ended_early'])): ?>
            <span style="font-size:0.7rem;background:#fff3cd;color:#856404;padding:0.2rem 0.5rem;border-radius:20px;font-family:'Nunito',sans-serif;font-weight:700;margin-left:0.3rem">Ended Early</span>
          <?php endif; ?>
        </div>
        <div class="history-meta">
          <span>📅 <?= e($game['date']) ?></span>
          <span>🔄 <?= $game['turns'] ?> turn<?= $game['turns'] != 1 ? 's' : '' ?></span>
          <span>👥 <?= count($game['players']) ?> players</span>
        </div>
      </div>
      <form method="POST" onsubmit="return confirm('Delete this game record?')">
        <input type="hidden" name="action" value="delete_one">
        <input type="hidden" name="game_id" value="<?= e($game['id']) ?>">
        <button type="submit" class="btn btn-sm btn-danger">🗑️ Delete</button>
      </form>
    </div>

    <!-- Player scores (sorted, rank 1 = winner) -->
    <div class="players-row">
      <?php foreach ($game['players'] as $rank => $p): ?>
      <div class="player-chip <?= $rank === 0 ? 'rank-1' : '' ?>">
        <?php if ($rank === 0): ?><span>🥇</span>
        <?php elseif ($rank === 1): ?><span>🥈</span>
        <?php elseif ($rank === 2): ?><span>🥉</span>
        <?php else: ?><span style="font-size:0.9rem"><?= $rank+1 ?>.</span><?php endif; ?>
        <div class="chip-dot" style="background:<?= e($p['color']) ?>"></div>
        <?= e($p['emoji'] . ' ' . $p['name']) ?>
        <span class="chip-score"><?= $p['score'] ?>pt</span>
        <span style="color:#bbb;font-size:0.75rem">tile <?= $p['position'] ?></span>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endforeach; ?>

  <?php else: ?>
  <div class="empty-history">
    <div>📭</div>
    <strong>No game history yet</strong>
    <p style="margin-top:0.5rem;font-size:0.9rem">History will appear here after games are completed.</p>
    <a href="../game/index.php" class="btn btn-primary" style="margin-top:1rem;display:inline-flex">🎮 Play a Game</a>
  </div>
  <?php endif; ?>

</main>
</body>
</html>
