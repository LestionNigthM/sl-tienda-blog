<?php
define('SL_STORE_ID', 252016);
define('STORE_URL', 'https://marketplace.secondlife.com/stores/' . SL_STORE_ID);
define('RSS_URL', STORE_URL . '/rss');
define('ADMIN_USER', 'admin');
// La contraseña del admin solo se guarda como hash bcrypt (nunca en texto plano).
// Para cambiarla: php -r "echo password_hash('tu-nueva-clave', PASSWORD_DEFAULT), PHP_EOL;"
define('ADMIN_PASS_HASH', '$2y$10$b3M.I2xu8uFPIBS2qlu40up1aztXLs1q4xvidtm7npPm/eEsWQNIm');
define('ROOT', __DIR__);
define('CACHE_DIR', ROOT . '/cache');
define('UPLOAD_DIR', ROOT . '/uploads');
define('DATA_DIR', ROOT . '/datos');
define('CACHE_TTL', 300);
define('DB_FILE', DATA_DIR . '/blog.sqlite');

// Cabeceras de seguridad: config.php se carga antes de cualquier salida en todas las páginas
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: no-referrer-when-downgrade');
}
// La cookie de sesión nunca es accesible desde JavaScript (estos ajustes se aplican
// antes de session_start() en las páginas que inician sesión)
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
// NOTA: no se fija session.cookie_secure porque el sitio puede servirse por HTTP;
// activarlo solo si el sitio usa siempre HTTPS.

function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

// Token CSRF: se genera al entrar al panel (admin/login.php) y se valida en cada POST del admin
function csrf_token(): string { return $_SESSION['csrf'] ?? ''; }
function csrf_check(): void {
    if (!isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        http_response_code(403);
        exit('Token de seguridad inválido. Vuelve atrás y reintenta.');
    }
}
function slugify(string $s): string {
    $s = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s);
    $s = preg_replace('/[^a-z0-9]+/i', '-', strtolower(trim($s)));
    return trim($s, '-') ?: 'post-' . time();
}
