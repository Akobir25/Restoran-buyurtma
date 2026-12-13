<?php
// config.php — ulanish, sessiya, xavfsizlik yordamchi funksiyalari
declare(strict_types=1);

const DB_HOST = 'localhost';
const DB_NAME = 'samarqand_darvoza';
const DB_USER = 'root';
const DB_PASS = '';

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

/** PDO ulanishi (prepared statements -> SQL injection'dan himoya).
 *  Birinchi ishga tushirishda baza, jadvallar, taomlar va admin AVTOMATIK yaratiladi. */
function db(): PDO {
    static $pdo = null;
    if ($pdo !== null) return $pdo;
    $opt = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    try {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, $opt);
    } catch (PDOException $e) {
        if ((int)$e->getCode() !== 1049) throw $e;          // 1049 = baza hali yo'q
        $tmp = new PDO('mysql:host=' . DB_HOST . ';charset=utf8mb4', DB_USER, DB_PASS, $opt);
        $tmp->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, $opt);
    }
    if (!$pdo->query("SHOW TABLES LIKE 'users'")->fetchColumn()) {
        auto_setup($pdo);
    }
    return $pdo;
}

/** database.sql dagi jadvallar va taomlarni yaratadi, so'ng admin qo'shadi */
function auto_setup(PDO $pdo): void {
    $sql = file_get_contents(__DIR__ . '/database.sql');
    foreach (preg_split('/;\s*\R/', $sql) as $stmt) {
        $stmt = trim($stmt);
        if ($stmt === '' || preg_match('/^(CREATE DATABASE|USE)\b/i', $stmt)) continue;
        $pdo->exec($stmt);
    }
    $q = $pdo->prepare("INSERT INTO users (full_name, username, email, phone, password_hash, role) VALUES (?,?,?,?,?, 'admin')");
    $q->execute(['Administrator', 'admin', 'admin@darvoza.uz', '+998886105056', password_hash('Admin@123', PASSWORD_DEFAULT)]);
}

/** XSS'dan himoya: chiqishda maxsus belgilarni kodlash */
function e($s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Kirishda: teglarni olib tashlash va bo'sh joylarni qirqish */
function clean($s): string {
    return trim(strip_tags((string)$s));
}

function money(int $n): string {
    return number_format($n, 0, '', ' ') . " so'm";
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_check(): void {
    $t = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf'] ?? '');
    if (!is_string($t) || !hash_equals($_SESSION['csrf'] ?? '', $t)) {
        http_response_code(419);
        if (str_contains($_SERVER['SCRIPT_NAME'] ?? '', 'api.php')) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'error' => 'Xavfsizlik tokeni xato. Sahifani yangilang.']);
        } else {
            echo 'Xavfsizlik tokeni xato. Sahifani yangilab qayta urinib ko\'ring.';
        }
        exit;
    }
}

function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

function is_admin(): bool {
    return (current_user()['role'] ?? '') === 'admin';
}

function json_out(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Validatsiya yordamchilari */
function valid_name(string $s): bool {
    return (bool)preg_match('/^[\p{L}\p{M}\s\'’ʻ‘`.\-]{3,60}$/u', $s);
}
function valid_phone(string $s): bool {
    return (bool)preg_match('/^\+998\d{9}$/', $s);
}
function norm_phone(string $s): string {
    return preg_replace('/[\s\-()]/', '', $s);
}

const CATEGORIES = [
    'milliy'   => ['Milliy', 'warning-subtle text-warning-emphasis'],
    'fastfood' => ['Fast Food', 'danger-subtle text-danger'],
    'salat'    => ['Salat', 'success-subtle text-success'],
    'ichimlik' => ['Ichimlik', 'info-subtle text-info-emphasis'],
    'desert'   => ['Desert', 'primary-subtle text-primary'],
];
const STATUSES = ['yangi', 'tayyorlanmoqda', 'tayyor', 'yetkazildi', 'bekor'];

/** Taom kartochkalarini HTML ko'rinishida chiqarish (index.php va AJAX qidiruv uchun umumiy) */
function render_cards(array $dishes): string {
    if (!$dishes) {
        return '<div class="col-12"><div class="alert alert-warning mb-0">Hech narsa topilmadi.</div></div>';
    }
    $h = '';
    foreach ($dishes as $d) {
        [$label, $cls] = CATEGORIES[$d['category']] ?? ['Boshqa', 'secondary-subtle'];
        $h .= '<div class="col menu-item" data-category="' . e($d['category']) . '">'
            . '<div class="card h-100 shadow-sm border-0 rounded-4 overflow-hidden food-card">'
            . '<img src="' . e($d['image']) . '" class="card-img-top" alt="' . e($d['name']) . '" loading="lazy">'
            . '<div class="card-body d-flex flex-column">'
            . '<span class="badge bg-' . e($cls) . ' align-self-start mb-1">' . e($label) . '</span>'
            . '<h5 class="card-title fs-6 fw-bold mb-1">' . e($d['name']) . '</h5>'
            . '<p class="card-text text-muted small mb-3">' . e($d['weight']) . ' • ' . e($d['description']) . '</p>'
            . '<div class="mt-auto pt-2 border-top d-flex justify-content-between align-items-center">'
            . '<span class="fw-bold">' . e(money((int)$d['price'])) . '</span>'
            . '<button type="button" class="btn btn-outline-success btn-sm fw-semibold add-btn" data-bs-toggle="tooltip" title="Savatchaga qo\'shish"'
            . ' data-id="' . (int)$d['id'] . '" data-name="' . e($d['name']) . '" data-price="' . (int)$d['price'] . '">+ Qo\'shish</button>'
            . '</div></div></div></div>';
    }
    return $h;
}
