<?php
/**
 * Admin Navigation Sidebar
 * Included in all admin pages.
 */
$currentPage = basename($_SERVER['PHP_SELF']);
function navLink(string $href, string $icon, string $label, string $current): string {
    $active = basename($href) === $current ? 'nav-active' : '';
    return "<a href=\"{$href}\" class=\"nav-link {$active}\">{$icon} {$label}</a>";
}
?>
<nav class="admin-nav">
  <div class="nav-logo">
    <span>🐍🪜</span>
    <span>Quiz Admin</span>
  </div>
  <div class="nav-section">Game</div>
  <?= navLink('dashboard.php',     '📊', 'Dashboard',      $currentPage) ?>
  <?= navLink('../game/index.php', '🎮', 'Play Game',      '') ?>

  <div class="nav-section">Content</div>
  <?= navLink('questions.php',   '❓', 'Questions',     $currentPage) ?>
  <?= navLink('bulk_import.php', '📥', 'Bulk Import',   $currentPage) ?>

  <?= navLink('history.php', '📜', 'Game History', $currentPage) ?>

  <div class="nav-section">Config</div>
  <?= navLink('snakes_ladders.php', '🗺️', 'Snakes & Ladders', $currentPage) ?>

  <div class="nav-footer">
    <a href="logout.php" class="nav-link nav-logout">🚪 Logout</a>
    <small>Logged in as <strong><?= e($_SESSION['admin_user'] ?? 'admin') ?></strong></small>
  </div>
</nav>
