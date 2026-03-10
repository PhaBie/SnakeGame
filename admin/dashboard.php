<?php
/**
 * Admin Dashboard — Overview & Quick Stats
 */
require_once 'auth.php';
require_once __DIR__ . '/../helpers.php';

$questions  = getQuestions();
$categories = getCategories();
$sl         = getSnakesLadders();

$totalQ     = count($questions);
$totalCats  = count($categories);
$totalLadders = count($sl['ladders']);
$totalSnakes  = count($sl['snakes']);

// Question count by category
$byCat = [];
foreach ($questions as $q) {
    $byCat[$q['category']] = ($byCat[$q['category']] ?? 0) + 1;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard — Snakes & Ladders</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Fredoka+One&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/style.css">
<link rel="stylesheet" href="admin.css">
</head>
<body class="admin-body">

<?php include 'nav.php'; ?>

<main class="admin-main">
  <div class="page-header">
    <h1>📊 Dashboard</h1>
    <p>Manage your Snakes &amp; Ladders Quiz Game</p>
  </div>

  <!-- Stats Grid -->
  <div class="stats-grid">
    <div class="stat-card stat-blue">
      <div class="stat-icon">❓</div>
      <div class="stat-num"><?= $totalQ ?></div>
      <div class="stat-label">Total Questions</div>
    </div>
    <div class="stat-card stat-green">
      <div class="stat-icon">🏷️</div>
      <div class="stat-num"><?= $totalCats ?></div>
      <div class="stat-label">Categories</div>
    </div>
    <div class="stat-card stat-purple">
      <div class="stat-icon">🪜</div>
      <div class="stat-num"><?= $totalLadders ?></div>
      <div class="stat-label">Ladders</div>
    </div>
    <div class="stat-card stat-red">
      <div class="stat-icon">🐍</div>
      <div class="stat-num"><?= $totalSnakes ?></div>
      <div class="stat-label">Snakes</div>
    </div>
  </div>

  <!-- Quick Actions -->
  <div class="quick-actions">
    <h2>Quick Actions</h2>
    <div class="action-grid">
      <a href="questions.php" class="action-card">
        <span>➕</span>
        <strong>Add Question</strong>
        <small>Create a new quiz question</small>
      </a>
      <a href="bulk_import.php" class="action-card">
        <span>📥</span>
        <strong>Bulk Import</strong>
        <small>Paste multiple questions</small>
      </a>
      <a href="snakes_ladders.php" class="action-card">
        <span>🗺️</span>
        <strong>Configure Board</strong>
        <small>Edit snakes &amp; ladders</small>
      </a>
      <a href="../game/index.php" class="action-card action-play">
        <span>🎮</span>
        <strong>Play Game</strong>
        <small>Go to the game</small>
      </a>
    </div>
  </div>

  <!-- Category Breakdown -->
  <div class="dashboard-card">
    <h2>Questions by Category</h2>
    <?php foreach ($categories as $cat): ?>
    <?php $count = $byCat[$cat['id']] ?? 0; $pct = $totalQ ? round($count/$totalQ*100) : 0; ?>
    <div class="cat-bar-row">
      <span class="cat-label" style="color:<?= e($cat['color']) ?>"><?= e($cat['icon'] . ' ' . $cat['name']) ?></span>
      <div class="cat-bar-wrap">
        <div class="cat-bar" style="width:<?= $pct ?>%;background:<?= e($cat['color']) ?>"></div>
      </div>
      <span class="cat-count"><?= $count ?> Qs</span>
    </div>
    <?php endforeach; ?>
    <?php if (empty($categories)): ?>
      <p style="color:#999">No categories yet.</p>
    <?php endif; ?>
  </div>

</main>
</body>
</html>
