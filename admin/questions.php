<?php
/**
 * Admin — Questions Manager
 * Add, edit, delete individual questions.
 */
require_once 'auth.php';
require_once __DIR__ . '/../helpers.php';

$categories = getCategories();
$catIds     = array_column($categories, 'id');

$success = '';
$error   = '';

// ─── Handle POST actions ───────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'edit') {
        $id       = (int)($_POST['id'] ?? 0);
        $category = trim($_POST['category'] ?? '');
        $question = trim($_POST['question'] ?? '');
        $choices  = array_map('trim', $_POST['choices'] ?? []);
        $correct  = (int)($_POST['correct'] ?? 0);
        $points   = max(1, (int)($_POST['points'] ?? 10));

        // Validate
        if (empty($question) || count(array_filter($choices)) < 2) {
            $error = 'Question and at least 2 choices are required.';
        } elseif ($correct < 0 || $correct >= count($choices)) {
            $error = 'Correct answer index is invalid.';
        } else {
            $questions = getQuestions();
            $newQ = [
                'id'       => $action === 'edit' ? $id : nextQuestionId(),
                'category' => $category ?: 'general',
                'question' => $question,
                'choices'  => array_values(array_filter($choices)),
                'correct'  => $correct,
                'points'   => $points,
            ];
            if ($action === 'edit') {
                foreach ($questions as &$q) {
                    if ((int)$q['id'] === $id) { $q = $newQ; break; }
                }
                unset($q);
                $success = 'Question updated.';
            } else {
                $questions[] = $newQ;
                $success = 'Question added.';
            }
            saveQuestions($questions);
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $questions = array_filter(getQuestions(), fn($q) => (int)$q['id'] !== $id);
        saveQuestions(array_values($questions));
        $success = 'Question deleted.';
    }

    // Redirect to prevent form resubmit
    $qs = $success ? '?ok=' . urlencode($success) : '?err=' . urlencode($error);
    header("Location: questions.php$qs");
    exit;
}

$success = htmlspecialchars($_GET['ok']  ?? '', ENT_QUOTES);
$error   = htmlspecialchars($_GET['err'] ?? '', ENT_QUOTES);

$questions = getQuestions();
$editId    = (int)($_GET['edit'] ?? 0);
$editQ     = $editId ? getQuestionById($editId) : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Questions — Admin</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Fredoka+One&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/style.css">
<link rel="stylesheet" href="admin.css">
</head>
<body class="admin-body">
<?php include 'nav.php'; ?>
<main class="admin-main">
  <div class="page-header">
    <h1>❓ Questions</h1>
    <p><?= count($questions) ?> questions in the database</p>
  </div>

  <?php if ($success): ?><div class="alert alert-success">✅ <?= $success ?></div><?php endif; ?>
  <?php if ($error):   ?><div class="alert alert-error">⚠️ <?= $error ?></div><?php endif; ?>

  <div class="two-col">
    <!-- Add/Edit Form -->
    <div class="dashboard-card">
      <h2><?= $editQ ? '✏️ Edit Question' : '➕ Add Question' ?></h2>
      <form method="POST" id="questionForm">
        <input type="hidden" name="action" value="<?= $editQ ? 'edit' : 'add' ?>">
        <?php if ($editQ): ?>
          <input type="hidden" name="id" value="<?= $editQ['id'] ?>">
        <?php endif; ?>

        <div class="form-group">
          <label>Category</label>
          <select name="category" class="form-control">
            <?php foreach ($categories as $cat): ?>
              <option value="<?= e($cat['id']) ?>" <?= ($editQ['category'] ?? '') === $cat['id'] ? 'selected' : '' ?>>
                <?= e($cat['icon'] . ' ' . $cat['name']) ?>
              </option>
            <?php endforeach; ?>
            <option value="general" <?= ($editQ['category'] ?? '') === 'general' ? 'selected' : '' ?>>📌 General</option>
          </select>
        </div>

        <div class="form-group">
          <label>Question</label>
          <textarea name="question" class="form-control" rows="3" required placeholder="Type the question here..."><?= e($editQ['question'] ?? '') ?></textarea>
        </div>

        <div class="form-group">
          <label>Answer Choices <small>(enter 2–4 choices)</small></label>
          <?php $letters = ['A','B','C','D']; ?>
          <?php for ($i = 0; $i < 4; $i++): ?>
          <div class="choice-input-row">
            <span class="choice-prefix"><?= $letters[$i] ?></span>
            <input type="text" name="choices[]" class="form-control" placeholder="Choice <?= $letters[$i] ?>"
              value="<?= e($editQ['choices'][$i] ?? '') ?>">
            <label class="radio-correct">
              <input type="radio" name="correct" value="<?= $i ?>" <?= ($editQ['correct'] ?? 0) == $i ? 'checked' : '' ?>>
              ✓
            </label>
          </div>
          <?php endfor; ?>
          <small class="hint-text">Click ✓ to mark the correct answer</small>
        </div>

        <div class="form-group">
          <label>Points</label>
          <input type="number" name="points" class="form-control" value="<?= $editQ['points'] ?? 10 ?>" min="1" max="100">
        </div>

        <div class="form-actions">
          <button type="submit" class="btn btn-primary"><?= $editQ ? '💾 Save Changes' : '➕ Add Question' ?></button>
          <?php if ($editQ): ?>
            <a href="questions.php" class="btn btn-secondary">Cancel</a>
          <?php endif; ?>
        </div>
      </form>
    </div>

    <!-- Questions List -->
    <div class="dashboard-card">
      <h2>All Questions</h2>
      <div class="question-filter">
        <input type="text" id="searchInput" placeholder="🔍 Search questions..." class="form-control" oninput="filterQuestions()">
      </div>
      <div class="question-list" id="questionList">
        <?php if (empty($questions)): ?>
          <p style="color:#999;text-align:center">No questions yet. Add one!</p>
        <?php endif; ?>
        <?php foreach (array_reverse($questions) as $q): ?>
          <?php
          $cat = null;
          foreach ($categories as $c) { if ($c['id'] === $q['category']) { $cat = $c; break; } }
          $catColor = $cat['color'] ?? '#888';
          $catIcon  = $cat['icon']  ?? '📌';
          ?>
          <div class="question-item" data-search="<?= e(strtolower($q['question'])) ?>">
            <div class="question-item-header">
              <span class="cat-tag" style="background:<?= e($catColor) ?>"><?= e($catIcon . ' ' . ($cat['name'] ?? $q['category'])) ?></span>
              <span class="pts-tag">⭐ <?= $q['points'] ?> pts</span>
            </div>
            <div class="question-text"><?= e($q['question']) ?></div>
            <div class="question-choices-preview">
              <?php foreach ($q['choices'] as $ci => $ch): ?>
                <span class="preview-choice <?= $ci == $q['correct'] ? 'correct-choice' : '' ?>">
                  <?= ['A','B','C','D'][$ci] ?>: <?= e($ch) ?>
                </span>
              <?php endforeach; ?>
            </div>
            <div class="question-actions">
              <a href="?edit=<?= $q['id'] ?>" class="btn btn-sm btn-secondary">✏️ Edit</a>
              <form method="POST" style="display:inline" onsubmit="return confirm('Delete this question?')">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= $q['id'] ?>">
                <button type="submit" class="btn btn-sm btn-danger">🗑️ Delete</button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</main>
<script>
function filterQuestions() {
  const term = document.getElementById('searchInput').value.toLowerCase();
  document.querySelectorAll('.question-item').forEach(item => {
    item.style.display = item.dataset.search.includes(term) ? '' : 'none';
  });
}
</script>
</body>
</html>
