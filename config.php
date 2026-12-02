<?php
define('SL_STORE_ID', 252016);
define('STORE_URL', 'https://marketplace.secondlife.com/stores/' . SL_STORE_ID);
define('RSS_URL', STORE_URL . '/rss');
define('ADMIN_USER', 'admin');
define('ADMIN_PASS', 'cambia-esta-pass');
define('ROOT', __DIR__);
define('CACHE_DIR', ROOT . '/cache');
define('UPLOAD_DIR', ROOT . '/uploads');
define('DATA_DIR', ROOT . '/datos');
define('CACHE_TTL', 300);
define('DB_FILE', DATA_DIR . '/blog.sqlite');
function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function slugify(string $s): string {
    $s = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s);
    $s = preg_replace('/[^a-z0-9]+/i', '-', strtolower(trim($s)));
    return trim($s, '-') ?: 'post-' . time();
}
