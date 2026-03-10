<?php
/**
 * Admin — Bulk Question Import
 * Parse a multi-question text block and insert into questions.json
 *
 * Format per question:
 *   Category: Grammar
 *   Question: She ___ to school every day.
 *   A: go
 *   B: goes
 *   C: going
 *   D: gone
 *   Answer: B
 *   Points: 10
 *   (blank line separates questions)
 */
require_once 'auth.php';
require_once __DIR__ . '/../helpers.php';

$success = '';
$error   = '';
$preview = [];

/**
 * Parse bulk question text into structured arrays.
 */
function parseBulkText(string $text): array {
    $blocks   = preg_split('/\n\s*\n/', trim($text));
    $parsed   = [];
    $letterMap = ['A'=>0,'B'=>1,'C'=>2,'D'=>3];

    foreach ($blocks as $block) {
        $block = trim($block);
        if (empty($block)) continue;

        $lines = explode("\n", $block);
        $q = [
            'category' => 'general',
            'question' => '',
            'choices'  => [],
            'correct'  => 0,
            'points'   => 10,
        ];
        $tempChoices = [];

        foreach ($lines as $line) {
            $line = trim($line);
            if (preg_match('/^Category:\s*(.+)/i', $line, $m)) {
                $q['category'] = strtolower(trim($m[1]));
            } elseif (preg_match('/^Question:\s*(.+)/i', $line, $m)) {
                $q['question'] = trim($m[1]);
            } elseif (preg_match('/^([A-D]):\s*(.+)/i', $line, $m)) {
                $tempChoices[strtoupper($m[1])] = trim($m[2]);
            } elseif (preg_match('/^Answer:\s*([A-D])/i', $line, $m)) {
                $q['correct'] = $letterMap[strtoupper($m[1])] ?? 0;
            } elseif (preg_match('/^Points:\s*(\d+)/i', $line, $m)) {
                $q['points'] = (int)$m[1];
            }
        }

        // Build ordered choices A→B→C→D
        foreach (['A','B','C','D'] as $l) {
            if (isset($tempChoices[$l])) $q['choices'][] = $tempChoices[$l];
        }

        if (!empty($q['question']) && count($q['choices']) >= 2) {
            $parsed[] = $q;
        }
    }

    return $parsed;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawText = $_POST['bulk_text'] ?? '';
    $action  = $_POST['action'] ?? 'preview';

    if (empty(trim($rawText))) {
        $error = 'Please paste some question data.';
    } else {
        $parsed = parseBulkText($rawText);
        if (empty($parsed)) {
            $error = 'Could not parse any questions. Check the format.';
        } elseif ($action === 'preview') {
            $preview = $parsed;
        } elseif ($action === 'import') {
            $existing = getQuestions();
            $nextId   = nextQuestionId();
            foreach ($parsed as $pq) {
                $pq['id'] = $nextId++;
                $existing[] = $pq;
            }
            saveQuestions($existing);
            $success = count($parsed) . ' question(s) imported successfully!';
        }
    }
}

$categories = getCategories();
$catMap = array_column($categories, null, 'id');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Bulk Import — Admin</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Fredoka+One&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/style.css">
<link rel="stylesheet" href="admin.css">
</head>
<body class="admin-body">
<?php include 'nav.php'; ?>
<main class="admin-main">
  <div class="page-header">
    <h1>📥 Bulk Import</h1>
    <p>Paste multiple questions at once</p>
  </div>

  <?php if ($success): ?><div class="alert alert-success">✅ <?= e($success) ?></div><?php endif; ?>
  <?php if ($error):   ?><div class="alert alert-error">⚠️ <?= e($error) ?></div><?php endif; ?>

  <div class="two-col">
    <div class="dashboard-card">
      <h2>Paste Questions</h2>
      <div class="format-hint">
        <strong>📋 Format (separate questions with a blank line):</strong>
        <pre>Category: Grammar
Question: She ___ to school every day.
A: go
B: goes
C: going
D: gone
Answer: B
Points: 10

Category: Vocabulary
Question: What does 'enormous' mean?
A: very small
B: very large
C: very fast
D: very slow
Answer: B
Points: 15</pre>
      </div>

      <form method="POST" id="bulkForm">
        <div class="form-group">
          <textarea name="bulk_text" id="bulkText" class="form-control" rows="18"
            placeholder="Paste your questions here..."><?= e($_POST['bulk_text'] ?? '') ?></textarea>
        </div>
        <div class="form-actions">
          <button type="submit" name="action" value="preview" class="btn btn-secondary">👁️ Preview</button>
          <button type="submit" name="action" value="import" class="btn btn-primary"
            onclick="return confirm('Import all parsed questions?')">📥 Import All</button>
          <button type="button" class="btn btn-secondary" onclick="loadExample()">📄 Load Example</button>
        </div>
      </form>
    </div>

    <!-- Preview Panel -->
    <div class="dashboard-card">
      <h2>Preview <span id="previewCount"><?= !empty($preview) ? '(' . count($preview) . ' questions)' : '' ?></span></h2>
      <div id="previewList">
        <?php if (!empty($preview)): ?>
          <?php foreach ($preview as $i => $pq): ?>
            <?php $cat = $catMap[$pq['category']] ?? null; ?>
            <div class="preview-item">
              <div class="question-item-header">
                <span class="cat-tag" style="background:<?= e($cat['color'] ?? '#888') ?>">
                  <?= e(($cat['icon'] ?? '📌') . ' ' . ($cat['name'] ?? $pq['category'])) ?>
                </span>
                <span class="pts-tag">⭐ <?= $pq['points'] ?> pts</span>
                <span class="preview-badge">Q<?= $i+1 ?></span>
              </div>
              <div class="question-text"><?= e($pq['question']) ?></div>
              <div class="question-choices-preview">
                <?php foreach ($pq['choices'] as $ci => $ch): ?>
                  <span class="preview-choice <?= $ci == $pq['correct'] ? 'correct-choice' : '' ?>">
                    <?= ['A','B','C','D'][$ci] ?>: <?= e($ch) ?>
                  </span>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div style="color:#bbb;text-align:center;padding:2rem">
            <div style="font-size:3rem">📋</div>
            <p>Preview will appear here after parsing.</p>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</main>

<script>
function loadExample() {
  document.getElementById('bulkText').value = `Category: Grammar
Question: She ___ to school every day.
A: go
B: goes
C: going
D: gone
Answer: B
Points: 10

Category: Vocabulary
Question: What does 'enormous' mean?
A: very small
B: very large
C: very fast
D: very slow
Answer: B
Points: 15

Category: Spelling
Question: Which word is spelled correctly?
A: recieve
B: receive
C: recive
D: receeve
Answer: B
Points: 10`;
}
</script>
</body>
</html>
