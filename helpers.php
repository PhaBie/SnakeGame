<?php
/**
 * Snakes & Ladders Quiz Game - Shared Helper Functions
 * Used across game and admin modules
 */

define('DATA_DIR', __DIR__ . '/data/');
define('QUESTIONS_FILE', DATA_DIR . 'questions.json');
define('SL_FILE',        DATA_DIR . 'snakes_ladders.json');
define('CATEGORIES_FILE',DATA_DIR . 'categories.json');
define('CONFIG_FILE',    DATA_DIR . 'config.json');

// ─── JSON Read/Write ──────────────────────────────────────────────────────────

function readJson(string $path, $default = []) {
    if (!file_exists($path)) return $default;
    $raw = file_get_contents($path);
    if ($raw === false) return $default;
    $data = json_decode($raw, true);
    return ($data !== null) ? $data : $default;
}

function writeJson(string $path, $data): bool {
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if ($json === false) return false;
    $fp = fopen($path, 'w');
    if (!$fp) return false;
    if (flock($fp, LOCK_EX)) { fwrite($fp, $json); flock($fp, LOCK_UN); }
    fclose($fp);
    return true;
}

// ─── Question Helpers ─────────────────────────────────────────────────────────

function getQuestions(): array { return readJson(QUESTIONS_FILE, []); }

function getQuestionById(int $id): ?array {
    foreach (getQuestions() as $q) {
        if ((int)$q['id'] === $id) return $q;
    }
    return null;
}

function getQuestionsByCategory(string $cat): array {
    return array_values(array_filter(getQuestions(), fn($q) => $q['category'] === $cat));
}

function getRandomQuestion(?string $category = null): ?array {
    $questions = $category ? getQuestionsByCategory($category) : getQuestions();
    if (empty($questions)) return null;
    return $questions[array_rand($questions)];
}

function saveQuestions(array $questions): bool {
    return writeJson(QUESTIONS_FILE, array_values($questions));
}

function nextQuestionId(): int {
    $questions = getQuestions();
    if (empty($questions)) return 1;
    return max(array_column($questions, 'id')) + 1;
}

// ─── Category Helpers ─────────────────────────────────────────────────────────

function getCategories(): array {
    $data = readJson(CATEGORIES_FILE, ['categories' => []]);
    return $data['categories'] ?? [];
}

function saveCategories(array $categories): bool {
    return writeJson(CATEGORIES_FILE, ['categories' => $categories]);
}

// ─── Board Size Helpers ───────────────────────────────────────────────────────

/**
 * All supported board sizes with metadata.
 */
function getBoardSizes(): array {
    return [
        25  => ['grid' => 5,  'label' => '5×5',   'desc' => '~15 min', 'emoji' => '⚡'],
        36  => ['grid' => 6,  'label' => '6×6',   'desc' => '~20 min', 'emoji' => '🎯'],
        64  => ['grid' => 8,  'label' => '8×8',   'desc' => '~30 min', 'emoji' => '🎲'],
        100 => ['grid' => 10, 'label' => '10×10', 'desc' => '~45 min', 'emoji' => '🏆'],
    ];
}

function getDefaultBoardSize(): int {
    $config = getConfig();
    return (int)($config['game']['default_board_size'] ?? 36);
}

// ─── Snakes & Ladders Helpers ─────────────────────────────────────────────────

/**
 * Get snakes & ladders for a specific board size.
 * Supports both new per-size format and legacy flat format.
 */
function getSnakesLadders(int $boardSize = 100): array {
    $all = readJson(SL_FILE, []);
    // New format: top-level keys are board sizes
    if (isset($all[$boardSize])) return $all[$boardSize];
    // Legacy flat format (ladders/snakes at top level) — belongs to size 100
    if (isset($all['ladders'])) return $boardSize === 100 ? $all : ['ladders' => [], 'snakes' => []];
    return ['ladders' => [], 'snakes' => []];
}

function getAllSnakesLadders(): array {
    return readJson(SL_FILE, []);
}

function saveSnakesLaddersForSize(int $boardSize, array $data): bool {
    $all = getAllSnakesLadders();
    // Migrate legacy flat format → keyed format
    if (isset($all['ladders'])) {
        $all = [100 => ['ladders' => $all['ladders'], 'snakes' => $all['snakes']]];
    }
    $all[$boardSize] = $data;
    return writeJson(SL_FILE, $all);
}

// ─── Config Helpers ───────────────────────────────────────────────────────────

function getConfig(): array {
    return readJson(CONFIG_FILE, []);
}

function saveConfig(array $config): bool {
    return writeJson(CONFIG_FILE, $config);
}

// ─── Security ─────────────────────────────────────────────────────────────────

function e(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        die('CSRF token mismatch.');
    }
}
