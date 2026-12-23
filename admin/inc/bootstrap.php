<?php
declare(strict_types=1);

const GA_STATUSES = ['in_care' => 'In care', 'adopted' => 'Adopted', 'transferred' => 'Transferred', 'passed' => 'Passed away'];
const GA_SEXES = ['female' => 'Female', 'male' => 'Male', 'unknown' => 'Unknown'];
const GA_MAX_PHOTO = 8 * 1024 * 1024;
const GA_PHOTO_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

$configFile = dirname(__DIR__) . '/config.php';
if (!is_file($configFile)) {
    http_response_code(503);
    echo '<!doctype html><meta charset="utf-8"><title>Admin not set up</title><p>The admin area is not set up yet. Copy <code>admin/config.sample.php</code> to <code>admin/config.php</code> and fill in the database details.</p>';
    exit;
}
$GA_CONFIG = require $configFile;

function cfg(string $key, $default = null) {
    global $GA_CONFIG;
    return $GA_CONFIG[$key] ?? $default;
}

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $c = cfg('db');
    $pdo = new PDO($c['dsn'], $c['user'] ?? null, $c['pass'] ?? null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    if (db_driver($pdo) === 'sqlite') $pdo->exec('PRAGMA foreign_keys = ON');
    return $pdo;
}

function db_driver(?PDO $pdo = null): string {
    return ($pdo ?? db())->getAttribute(PDO::ATTR_DRIVER_NAME);
}

function q(string $sql, array $args = []): PDOStatement {
    $st = db()->prepare($sql);
    $st->execute($args);
    return $st;
}

function now(): string { return gmdate('Y-m-d H:i:s'); }

function h($v): string { return htmlspecialchars((string) ($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function uploads_dir(): string {
    $dir = cfg('uploads', dirname(__DIR__) . '/uploads');
    if (!is_dir($dir)) @mkdir($dir, 0750, true);
    if (is_dir($dir) && !is_file($dir . '/.htaccess')) @file_put_contents($dir . '/.htaccess', "Require all denied\n");
    return $dir;
}

function tables_exist(): bool {
    try { q('SELECT 1 FROM users LIMIT 1'); return true; } catch (PDOException $e) { return false; }
}

function start_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name('GAADMIN');
    session_set_cookie_params(['lifetime' => 0, 'path' => dirname($_SERVER['SCRIPT_NAME']) . '/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Strict']);
    ini_set('session.use_strict_mode', '1');
    session_start();
    $limit = (int) cfg('session_minutes', 120) * 60;
    if (isset($_SESSION['uid'], $_SESSION['seen']) && time() - $_SESSION['seen'] > $limit) {
        $_SESSION = [];
        session_regenerate_id(true);
        $_SESSION['flash'] = ['You were signed out after a period of inactivity.', 'info'];
    }
    $_SESSION['seen'] = time();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">'; }

function check_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
    if (!hash_equals($_SESSION['csrf'] ?? '', (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Your session expired. Go back, reload the page and try again.');
    }
}

function current_user(): ?array {
    static $u = false;
    if ($u !== false) return $u;
    $u = null;
    if (!empty($_SESSION['uid'])) {
        $u = q('SELECT id, name, email, role, active FROM users WHERE id = ?', [$_SESSION['uid']])->fetch() ?: null;
        if ($u && !$u['active']) $u = null;
    }
    return $u;
}

function require_login(): array {
    start_session();
    if (!tables_exist()) { header('Location: setup.php'); exit; }
    $u = current_user();
    if (!$u) { header('Location: login.php'); exit; }
    check_csrf();
    return $u;
}

function require_admin(array $u): void {
    if ($u['role'] !== 'admin') { http_response_code(403); page_head('Not allowed', $u); echo '<p>Only administrators can open this page.</p>'; page_foot(); exit; }
}

function flash(string $msg, string $kind = 'ok'): void { $_SESSION['flash'] = [$msg, $kind]; }

function redirect(string $to): void { header('Location: ' . $to); exit; }

function post(string $k, int $max = 2000): string {
    $v = trim((string) ($_POST[$k] ?? ''));
    return mb_substr($v, 0, $max);
}

function post_date(string $k): ?string {
    $v = trim((string) ($_POST[$k] ?? ''));
    if ($v === '') return null;
    $d = DateTime::createFromFormat('Y-m-d', $v);
    return ($d && $d->format('Y-m-d') === $v) ? $v : null;
}

function post_money(string $k): ?string {
    $v = str_replace([',', '$', ' '], '', (string) ($_POST[$k] ?? ''));
    if ($v === '') return null;
    return is_numeric($v) && (float) $v >= 0 ? number_format((float) $v, 2, '.', '') : null;
}

function fmt_date(?string $d): string {
    if (!$d) return '';
    $t = strtotime($d);
    return $t ? date('M j, Y', $t) : '';
}

function age_text(?string $birth): string {
    if (!$birth) return '';
    $b = new DateTime($birth); $n = new DateTime('today');
    if ($b > $n) return '';
    $diff = $b->diff($n);
    if ($diff->y > 0) return $diff->y . ' yr' . ($diff->y > 1 ? 's' : '') . ($diff->m ? ' ' . $diff->m . ' mo' : '');
    if ($diff->m > 0) return $diff->m . ' mo';
    return max(1, intdiv($diff->days, 7)) . ' wk';
}

function main_photo_id(int $catId): ?int {
    $id = q('SELECT id FROM photos WHERE cat_id = ? ORDER BY is_main DESC, id ASC LIMIT 1', [$catId])->fetchColumn();
    return $id ? (int) $id : null;
}

function page_head(string $title, ?array $u = null, string $active = ''): void {
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow">';
    echo '<title>' . h($title) . ' | Garras Astrales Admin</title>';
    echo '<link rel="icon" href="../assets/favicon.png" type="image/png">';
    echo '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>';
    echo '<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Nunito+Sans:wght@400;700;800&display=swap" rel="stylesheet">';
    echo '<link rel="stylesheet" href="admin.css"></head><body>';
    echo '<a class="skip-link" href="#main">Skip to content</a>';
    echo '<header class="a-header"><div class="a-wrap a-header-in"><a class="a-brand" href="index.php"><img src="../assets/logo-mark.png" alt="" width="40" height="40"><span>Garras Astrales <em>Admin</em></span></a>';
    if ($u) {
        $links = ['index.php' => 'Dashboard', 'cats.php' => 'Cats', 'adopters.php' => 'Adopters'];
        if ($u['role'] === 'admin') $links['users.php'] = 'Team';
        echo '<nav class="a-nav" aria-label="Admin"><ul>';
        foreach ($links as $href => $label) {
            $cur = $active === $href ? ' aria-current="page"' : '';
            echo '<li><a href="' . $href . '"' . $cur . '>' . $label . '</a></li>';
        }
        echo '</ul></nav><div class="a-user"><a href="account.php"' . ($active === 'account.php' ? ' aria-current="page"' : '') . '>' . h($u['name']) . '</a>';
        echo '<form method="post" action="logout.php">' . csrf_field() . '<button class="a-link-btn" type="submit">Sign out</button></form></div>';
    }
    echo '</div></header><main id="main" class="a-wrap a-main">';
    if ($flash) echo '<p class="a-flash a-flash--' . h($flash[1]) . '" role="status">' . h($flash[0]) . '</p>';
}

function page_foot(): void {
    echo '</main><footer class="a-foot a-wrap"><p>Private area for Garras Astrales Collective volunteers. Adopter information is confidential.</p></footer></body></html>';
}

function field(string $label, string $name, $value = '', string $type = 'text', array $opt = []): string {
    $id = 'f-' . $name;
    $req = !empty($opt['required']);
    $attrs = $req ? ' required' : '';
    foreach (['maxlength', 'min', 'max', 'step', 'autocomplete', 'inputmode', 'placeholder'] as $a) if (isset($opt[$a])) $attrs .= ' ' . $a . '="' . h($opt[$a]) . '"';
    $hint = isset($opt['hint']) ? '<span class="a-hint" id="' . $id . '-hint">' . h($opt['hint']) . '</span>' : '';
    if ($hint) $attrs .= ' aria-describedby="' . $id . '-hint"';
    $lab = '<label for="' . $id . '">' . h($label) . ($req ? ' <span class="a-req">(required)</span>' : '') . '</label>';
    if ($type === 'textarea') return '<div class="a-field a-field--wide">' . $lab . $hint . '<textarea id="' . $id . '" name="' . $name . '" rows="' . ($opt['rows'] ?? 4) . '"' . $attrs . '>' . h($value) . '</textarea></div>';
    if ($type === 'select') {
        $o = '';
        foreach ($opt['options'] as $k => $l) $o .= '<option value="' . h($k) . '"' . ((string) $k === (string) $value ? ' selected' : '') . '>' . h($l) . '</option>';
        return '<div class="a-field">' . $lab . $hint . '<select id="' . $id . '" name="' . $name . '"' . $attrs . '>' . $o . '</select></div>';
    }
    if ($type === 'checkbox') return '<div class="a-field a-field--check"><input type="checkbox" id="' . $id . '" name="' . $name . '" value="1"' . ($value ? ' checked' : '') . '><label for="' . $id . '">' . h($label) . '</label></div>';
    return '<div class="a-field">' . $lab . $hint . '<input id="' . $id . '" name="' . $name . '" type="' . $type . '" value="' . h($value) . '"' . $attrs . '></div>';
}

function schema_sql(string $driver): array {
    $pk = $driver === 'sqlite' ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY';
    $fk = $driver === 'sqlite' ? 'INTEGER' : 'INT UNSIGNED';
    $tail = $driver === 'sqlite' ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    return [
        "CREATE TABLE IF NOT EXISTS users (id $pk, name VARCHAR(100) NOT NULL, email VARCHAR(190) NOT NULL UNIQUE, pass_hash VARCHAR(255) NOT NULL, role VARCHAR(20) NOT NULL DEFAULT 'volunteer', active TINYINT NOT NULL DEFAULT 1, created_at DATETIME NOT NULL, last_login DATETIME NULL)$tail",
        "CREATE TABLE IF NOT EXISTS login_attempts (id $pk, ip_hash VARCHAR(64) NOT NULL, email VARCHAR(190) NOT NULL, at DATETIME NOT NULL)$tail",
        "CREATE TABLE IF NOT EXISTS cats (id $pk, name VARCHAR(100) NOT NULL, status VARCHAR(20) NOT NULL DEFAULT 'in_care', sex VARCHAR(10) NOT NULL DEFAULT 'unknown', birth_date DATE NULL, color VARCHAR(100) NULL, breed VARCHAR(100) NULL, microchip VARCHAR(50) NULL, intake_date DATE NULL, intake_source VARCHAR(255) NULL, spayed_neutered TINYINT NOT NULL DEFAULT 0, fixed_date DATE NULL, vaccines TEXT NULL, fiv_felv VARCHAR(100) NULL, medical_notes TEXT NULL, personality TEXT NULL, notes TEXT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, updated_by $fk NULL)$tail",
        "CREATE TABLE IF NOT EXISTS adopters (id $pk, first_name VARCHAR(100) NOT NULL, last_name VARCHAR(100) NOT NULL, email VARCHAR(190) NULL, phone VARCHAR(50) NULL, address VARCHAR(255) NULL, city VARCHAR(100) NULL, state VARCHAR(50) NULL, zip VARCHAR(20) NULL, notes TEXT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, updated_by $fk NULL)$tail",
        "CREATE TABLE IF NOT EXISTS adoptions (id $pk, cat_id $fk NOT NULL, adopter_id $fk NOT NULL, adoption_date DATE NOT NULL, fee DECIMAL(8,2) NULL, contract_signed TINYINT NOT NULL DEFAULT 0, followup_date DATE NULL, notes TEXT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, updated_by $fk NULL, FOREIGN KEY (cat_id) REFERENCES cats(id) ON DELETE CASCADE, FOREIGN KEY (adopter_id) REFERENCES adopters(id) ON DELETE RESTRICT)$tail",
        "CREATE TABLE IF NOT EXISTS photos (id $pk, cat_id $fk NOT NULL, file VARCHAR(100) NOT NULL, mime VARCHAR(30) NOT NULL, caption VARCHAR(255) NULL, is_main TINYINT NOT NULL DEFAULT 0, created_at DATETIME NOT NULL, FOREIGN KEY (cat_id) REFERENCES cats(id) ON DELETE CASCADE)$tail",
    ];
}
