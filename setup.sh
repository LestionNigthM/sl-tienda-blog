#!/usr/bin/env bash
# ============================================================
#  SL Tienda + Blog + Comentarios — Generador automático
#  Compatible Bash 100% (sin heredocs anidados en funciones)
# ============================================================
set -euo pipefail

ROOT="$(pwd)"
echo "📦 Creando proyecto en: $ROOT"

# Protección: no sobrescribir un proyecto que ya existe (hay archivos nuevos
# —tema claro, get-products.php, precios.json— que este generador no conoce).
# Para regenerar a propósito, corre: ./setup.sh --force
FORCE=0
if [ "${1:-}" = "--force" ]; then FORCE=1; fi
if [ "$FORCE" -eq 0 ] && { [ -e "$ROOT/config.php" ] || [ -e "$ROOT/index.php" ] || [ -e "$ROOT/admin/login.php" ]; }; then
  echo "⚠️  Ya hay archivos del proyecto en: $ROOT"
  echo "   No se sobrescribió nada. Si de verdad quieres regenerarlo, corre: $0 --force"
  exit 1
fi

mkdir -p includes assets admin cache uploads datos
echo "✅ Carpetas creadas."

# ═══════════════════════════════════════════════════════════
# 1. config.php
# ═══════════════════════════════════════════════════════════
cat > "$ROOT/config.php" <<'EOF'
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
EOF

# ═══════════════════════════════════════════════════════════
# 2. includes/db.php
# ═══════════════════════════════════════════════════════════
cat > "$ROOT/includes/db.php" <<'EOF'
<?php
require_once __DIR__ . '/../config.php';
function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    if (!is_dir(DATA_DIR)) @mkdir(DATA_DIR, 0775, true);
    $pdo = new PDO('sqlite:' . DB_FILE);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec("CREATE TABLE IF NOT EXISTS posts (id INTEGER PRIMARY KEY AUTOINCREMENT, slug TEXT NOT NULL UNIQUE, title TEXT NOT NULL, excerpt TEXT DEFAULT '', content TEXT NOT NULL, image TEXT DEFAULT '', category TEXT NOT NULL DEFAULT 'General', published INTEGER NOT NULL DEFAULT 1, created_at TEXT NOT NULL DEFAULT (datetime('now')), updated_at TEXT NOT NULL DEFAULT (datetime('now')));");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_posts_pub_cat ON posts(published, category, created_at DESC);");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_posts_slug ON posts(slug);");
    $pdo->exec("CREATE TABLE IF NOT EXISTS comments (id INTEGER PRIMARY KEY AUTOINCREMENT, post_id INTEGER NOT NULL, author TEXT NOT NULL, email TEXT NOT NULL, content TEXT NOT NULL, is_approved INTEGER NOT NULL DEFAULT 0, created_at TEXT NOT NULL DEFAULT (datetime('now')), ip_hash TEXT NOT NULL, FOREIGN KEY(post_id) REFERENCES posts(id) ON DELETE CASCADE);");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_comments_post_approved ON comments(post_id, is_approved, created_at);");
    return $pdo;
}
function is_admin(): bool { return isset($_SESSION['admin_ok']) && $_SESSION['admin_ok'] === true; }
function get_latest_posts(int $limit = 3): array { $st = db()->prepare("SELECT * FROM posts WHERE published = 1 ORDER BY created_at DESC LIMIT ?"); $st->execute([$limit]); return $st->fetchAll(); }
function get_posts_paginated(int $page, int $perPage, string $cat = ''): array {
    $pdo = db(); $where = "WHERE published = 1"; $params = [];
    if ($cat !== '') { $where .= " AND category = :cat"; $params[':cat'] = $cat; }
    $stc = $pdo->prepare("SELECT COUNT(*) FROM posts $where"); $stc->execute($params); $total = (int)$stc->fetchColumn();
    $offset = ($page - 1) * $perPage;
    $st = $pdo->prepare("SELECT * FROM posts $where ORDER BY created_at DESC LIMIT :lim OFFSET :off");
    $st->bindValue(':lim', $perPage, PDO::PARAM_INT); $st->bindValue(':off', $offset, PDO::PARAM_INT);
    foreach ($params as $k => $v) $st->bindValue($k, $v); $st->execute(); $posts = $st->fetchAll();
    $cats = $pdo->query("SELECT DISTINCT category FROM posts WHERE published = 1 ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);
    return [$posts, $total, $cats];
}
function get_post_by_slug(string $slug): ?array { $st = db()->prepare("SELECT * FROM posts WHERE slug = ? AND published = 1"); $st->execute([$slug]); return $st->fetch() ?: null; }
function get_post_by_id(int $id): ?array { $st = db()->prepare("SELECT * FROM posts WHERE id = ?"); $st->execute([$id]); return $st->fetch() ?: null; }
function save_post(array $data): int {
    $pdo = db(); $now = date('c');
    if (!empty($data['id'])) { $st = $pdo->prepare("UPDATE posts SET title=?, excerpt=?, content=?, image=?, category=?, published=?, updated_at=?, slug=? WHERE id=?"); $st->execute([$data['title'], $data['excerpt'], $data['content'], $data['image'], $data['category'], $data['published'] ?: 0, $now, $data['slug'], $data['id']]); return (int)$data['id']; }
    else { $st = $pdo->prepare("INSERT INTO posts (slug, title, excerpt, content, image, category, published, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?)"); $st->execute([$data['slug'], $data['title'], $data['excerpt'], $data['content'], $data['image'], $data['category'], $data['published'] ?: 0, $now, $now]); return (int)$pdo->lastInsertId(); }
}
function delete_post(int $id): void { $pdo = db(); $post = get_post_by_id($id); if ($post && $post['image'] && is_file(UPLOAD_DIR . '/' . basename($post['image']))) @unlink(UPLOAD_DIR . '/' . basename($post['image'])); $pdo->prepare("DELETE FROM posts WHERE id = ?")->execute([$id]); }
function add_comment(int $postId, string $author, string $email, string $content): int { $pdo = db(); $ipHash = hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? 'cli') . 'salt-coment-' . date('Y-m-d')); $st = $pdo->prepare("INSERT INTO comments (post_id, author, email, content, ip_hash) VALUES (?,?,?,?,?)"); $st->execute([$postId, $author, $email, $content, $ipHash]); return (int)$pdo->lastInsertId(); }
function get_approved_comments(int $postId): array { $st = db()->prepare("SELECT * FROM comments WHERE post_id = ? AND is_approved = 1 ORDER BY created_at ASC"); $st->execute([$postId]); return $st->fetchAll(); }
function count_pending_comments(): int { return (int)db()->query("SELECT COUNT(*) FROM comments WHERE is_approved = 0")->fetchColumn(); }
function moderate_comment(int $id, int $status): void { db()->prepare("UPDATE comments SET is_approved = ? WHERE id = ?")->execute([$status, $id]); }
function delete_comment(int $id): void { db()->prepare("DELETE FROM comments WHERE id = ?")->execute([$id]); }
EOF

# ═══════════════════════════════════════════════════════════
# 3. sl-products.php
# ═══════════════════════════════════════════════════════════
cat > "$ROOT/sl-products.php" <<'EOF'
<?php
require_once 'config.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=300, stale-while-revalidate=600');
$cacheFile = CACHE_DIR . '/rss-products.json';
if (is_file($cacheFile) && (time() - filemtime($cacheFile) < CACHE_TTL)) { readfile($cacheFile); exit; }
$xml = @simplexml_load_file(RSS_URL);
if ($xml === false) { if (is_file($cacheFile)) { readfile($cacheFile); exit; } http_response_code(503); echo json_encode(['error' => 'RSS inaccesible y sin caché']); exit; }
$items = []; $allCats = [];
foreach ($xml->channel->item as $entry) {
    $title = (string)$entry->title; $url = (string)$entry->link; $desc = (string)$entry->description; $pubDate = isset($entry->pubDate) ? (string)$entry->pubDate : '';
    $image = ''; if (preg_match('/<img[^>]+src=["\']([^"\']+)["\']/', $desc, $m)) $image = $m[1];
    $price = 'L$ 0'; if (preg_match('/L\$\s*([\d,.]+)/', $desc, $m)) $price = 'L$ ' . $m[1];
    $cats = []; if (isset($entry->category)) { foreach ($entry->category as $c) { $catName = trim((string)$c); if ($catName) { $cats[] = $catName; $allCats[$catName] = true; } } }
    if (!$cats) { $titleLower = mb_strtolower($title, 'UTF-8'); $map = ['Ropa' => ['dress', 'shirt', 'pants', 'skirt', 'outfit', 'clothing', 'ropa', 'vestido', 'camisa'], 'Cabello' => ['hair', 'cabello', 'peluca'], 'Piel/Cuerpo' => ['skin', 'body', 'head', 'piel', 'cuerpo', 'cabeza'], 'Accesorios' => ['necklace', 'ring', 'bracelet', 'earring', 'accesorio', 'gafas', 'glasses'], 'Animaciones/Poses' => ['pose', 'animation', 'anim', 'bento', 'pose'], 'Decoración/Hogar' => ['furniture', 'decor', 'home', 'lamp', 'chair', 'table', 'mueble', 'decoracion'], 'Scripts/Herramientas' => ['script', 'hud', 'tool', 'system', 'herramienta']]; foreach ($map as $cat => $keywords) { foreach ($keywords as $kw) { if (str_contains($titleLower, $kw)) { $cats[] = $cat; $allCats[$cat] = true; break 2; } } } }
    if (!$cats) { $cats[] = 'General'; $allCats['General'] = true; }
    $items[] = ['title' => h($title), 'url' => $url, 'image' => $image ?: 'data:image/svg+xml;charset=utf-8,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="220" height="220"><rect fill="#1a1f3a" width="100%" height="100%"/><text x="50%" y="50%" fill="#444" font-family="sans-serif" font-size="14" text-anchor="middle">Sin imagen</text></svg>'), 'price' => $price, 'date' => $pubDate, 'categories' => $cats];
}
$payload = ['items' => $items, 'categories' => array_keys($allCats)];
if (!is_dir(CACHE_DIR)) @mkdir(CACHE_DIR, 0775, true);
file_put_contents($cacheFile, json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
EOF

# ═══════════════════════════════════════════════════════════
# 4. assets/style.css
# ═══════════════════════════════════════════════════════════
cat > "$ROOT/assets/style.css" <<'EOF'
/* ========== RESET & TOKENS ========== */*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}:root{--bg:#0b0e1c;--bg-2:#0f1329;--panel:#141936;--line:#272f5c;--line-soft:#1e2547;--txt:#eceef9;--muted:#98a0c8;--cian:#49e0ff;--magenta:#ff5fa8;--ambar:#ffc45e;--lila:#8d7dff;--verde:#5ee8a4;--radius:14px;--radius-sm:8px;--shadow:0 18px 40px -18px rgba(3,6,20,.9);--font-display:'Unbounded',system-ui,sans-serif;--font-body:'Sora',system-ui,sans-serif;}@import url('https://fonts.googleapis.com/css2?family=Unbounded:wght@500;700;900&family=Sora:wght@300;400;600;700&display=swap');html{scroll-behavior:smooth}body{font-family:var(--font-body);background:var(--bg);color:var(--txt);line-height:1.6;font-weight:300;min-height:100vh}img{max-width:100%;display:block}a{color:inherit;text-decoration:none}::selection{background:var(--magenta);color:#fff}.top{position:sticky;top:0;z-index:50;display:flex;justify-content:space-between;align-items:center;gap:1rem;padding:1rem clamp(1rem,4vw,3rem);background:rgba(11,14,28,.9);backdrop-filter:blur(12px);border-bottom:1px solid var(--line-soft)}.brand{display:flex;align-items:center;gap:.7rem;font-weight:700;font-size:1.1rem}.brand .orb{width:36px;height:36px;border-radius:10px;background:conic-gradient(from 200deg,var(--cian),var(--lila),var(--magenta),var(--ambar),var(--cian));animation:spin 8s linear infinite}@keyframes spin{to{transform:rotate(360deg)}}nav{display:flex;gap:.5rem}nav a{padding:.5rem 1rem;border-radius:999px;font-size:.85rem;color:var(--muted);border:1px solid transparent;transition:.2s}nav a:hover{color:var(--txt);background:rgba(141,125,255,.12);border-color:var(--line)}nav a.active{color:var(--txt);background:linear-gradient(135deg,rgba(73,224,255,.16),rgba(255,95,168,.16));border-color:var(--line)}main{max-width:1200px;margin:0 auto;padding:2rem clamp(1rem,4vw,2rem)}.btn{display:inline-flex;align-items:center;gap:.5rem;padding:.7rem 1.2rem;border-radius:999px;font-weight:600;font-size:.9rem;border:1px solid transparent;cursor:pointer;transition:.2s;font-family:var(--font-body)}.btn-primary{background:linear-gradient(120deg,var(--cian),var(--lila));color:#071024;box-shadow:0 8px 24px -8px rgba(73,224,255,.5)}.btn-primary:hover{transform:translateY(-2px);box-shadow:0 12px 28px -8px rgba(141,125,255,.6)}.btn-ghost{border-color:var(--line);background:transparent;color:var(--txt)}.btn-ghost:hover{border-color:var(--cian);color:var(--cian)}.btn-danger{background:linear-gradient(120deg,var(--magenta),#ff8d5e);color:#2b0a1a}.btn-sm{padding:.4rem .8rem;font-size:.8rem}.chip{display:inline-block;font-size:.65rem;letter-spacing:.08em;text-transform:uppercase;color:var(--cian);border:1px solid rgba(73,224,255,.4);padding:.2rem .6rem;border-radius:999px;background:rgba(73,224,255,.08);cursor:pointer;transition:.2s;white-space:nowrap}.chip:hover{background:rgba(73,224,255,.2);transform:translateY(-1px)}.chip.active{background:linear-gradient(120deg,rgba(73,224,255,.3),rgba(255,95,168,.3));border-color:var(--cian);color:#fff}.chip-blog{color:var(--magenta);border-color:rgba(255,95,168,.4);background:rgba(255,95,168,.08)}.chip-blog.active{background:linear-gradient(120deg,rgba(255,95,168,.3),rgba(141,125,255,.3));border-color:var(--magenta)}.hero{text-align:center;padding:3rem 1rem 2rem}.hero h1{font-family:var(--font-display);font-size:clamp(1.8rem,4vw,3rem);font-weight:900;margin-bottom:.5rem;background:linear-gradient(90deg,var(--cian),var(--magenta));-webkit-background-clip:text;background-clip:text;color:transparent}.hero p{color:var(--muted);max-width:60ch;margin:0 auto 1.5rem}.sec-head{display:flex;justify-content:space-between;align-items:flex-end;gap:1rem;margin-bottom:1.5rem;flex-wrap:wrap}.sec-head h2{font-family:var(--font-display);font-size:clamp(1.3rem,2.5vw,1.8rem);font-weight:700}#lys-store-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:16px}#lys-store-grid > a{border:1px solid var(--line);border-radius:var(--radius);overflow:hidden;background:var(--panel);transition:transform .25s,border-color .25s,box-shadow .25s;display:flex;flex-direction:column}#lys-store-grid > a:hover{transform:translateY(-6px);border-color:var(--cian);box-shadow:0 20px 40px -18px rgba(73,224,255,.3)}#lys-store-grid img{width:100%;aspect-ratio:1/1;object-fit:cover;background:var(--bg)}.card-body{padding:12px;display:flex;flex-direction:column;flex:1}.card-body h4{margin:0 0 8px;font-size:14px;font-weight:600;line-height:1.3;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}.card-body .price{font-weight:700;color:var(--ambar);font-size:15px;margin-top:auto}.filter-bar{display:flex;gap:.5rem;flex-wrap:wrap;margin-bottom:1.5rem;align-items:center}.filter-label{font-size:.8rem;color:var(--muted);text-transform:uppercase;letter-spacing:.1em}.posts-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:1.5rem}.post-card{background:var(--panel);border:1px solid var(--line-soft);border-radius:var(--radius);overflow:hidden;display:flex;flex-direction:column;transition:transform .3s,border-color .3s,box-shadow .3s}.post-card:hover{transform:translateY(-6px);border-color:var(--magenta);box-shadow:0 20px 40px -18px rgba(255,95,168,.3)}.post-card img{aspect-ratio:16/9;object-fit:cover;background:var(--bg-2);width:100%}.post-body{padding:1.2rem;display:flex;flex-direction:column;flex:1}.post-body .meta{display:flex;gap:.5rem;flex-wrap:wrap;margin-bottom:.5rem;font-size:.75rem}.post-body h3{font-family:var(--font-display);font-size:1.1rem;font-weight:700;line-height:1.3;margin-bottom:.5rem}.post-body h3 a:hover{color:var(--magenta)}.post-body .excerpt{color:var(--muted);font-size:.9rem;line-height:1.6;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden;margin-bottom:auto}.post-body .footer{display:flex;justify-content:space-between;align-items:center;margin-top:1rem;padding-top:1rem;border-top:1px solid var(--line-soft);font-size:.75rem;color:var(--muted)}.post-single{max-width:800px;margin:0 auto}.post-single header{margin-bottom:2rem}.post-single .meta{display:flex;gap:.5rem;flex-wrap:wrap;margin-bottom:1rem;font-size:.8rem}.post-single h1{font-family:var(--font-display);font-size:clamp(1.8rem,3.5vw,2.8rem);font-weight:900;line-height:1.2;margin-bottom:1rem}.post-single .cover{margin:0 0 2rem;border-radius:var(--radius);overflow:hidden;border:1px solid var(--line-soft)}.post-single .content{font-size:1.05rem;line-height:1.85;color:#cfd4ee}.post-single .content p{margin-bottom:1.2rem}.post-single .content h2{font-family:var(--font-display);font-size:1.4rem;margin:2rem 0 1rem;color:var(--cian)}.post-single .content img{max-width:100%;height:auto;border-radius:var(--radius-sm);margin:1rem 0}.admin-wrap{max-width:900px;margin:0 auto;padding:2rem 1rem}.admin-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:2rem;flex-wrap:wrap;gap:1rem}.admin-table{width:100%;border-collapse:collapse;background:var(--panel);border:1px solid var(--line-soft);border-radius:var(--radius);overflow:hidden}.admin-table th,.admin-table td{padding:.8rem 1rem;text-align:left;font-size:.9rem;border-bottom:1px solid var(--line-soft)}.admin-table th{font-size:.7rem;text-transform:uppercase;letter-spacing:.1em;color:var(--muted)}.admin-table tr:last-child td{border:none}.admin-table .thumb{width:60px;height:40px;object-fit:cover;border-radius:var(--radius-sm);background:var(--bg-2)}.form-box{background:var(--panel);border:1px solid var(--line-soft);border-radius:var(--radius);padding:2rem;max-width:720px}.form-box label{display:block;font-size:.7rem;text-transform:uppercase;letter-spacing:.1em;color:var(--muted);margin:1.2rem 0 .4rem}.form-box input[type=text],.form-box textarea,.form-box select,.form-box input[type=file]{width:100%;padding:.7rem 1rem;border-radius:var(--radius-sm);border:1px solid var(--line);background:var(--bg-2);color:var(--txt);font-family:var(--font-body);font-size:.95rem;outline:none;transition:.2s}.form-box textarea{min-height:250px;resize:vertical}.form-box input:focus,.form-box textarea:focus{border-color:var(--cian);box-shadow:0 0 0 3px rgba(73,224,255,.15)}.form-box .check{display:flex;align-items:center;gap:.6rem;margin-top:1rem;font-size:.9rem;color:var(--txt);text-transform:none;letter-spacing:0}.form-actions{display:flex;gap:.8rem;margin-top:1.5rem;flex-wrap:wrap}.login-box{max-width:380px;margin:15vh auto;background:var(--panel);border:1px solid var(--line);border-radius:var(--radius);padding:2rem;box-shadow:var(--shadow)}.login-box h1{font-family:var(--font-display);font-size:1.2rem;margin-bottom:.5rem}.login-box p{color:var(--muted);margin-bottom:1.5rem;font-size:.9rem}.login-box .btn{width:100%;justify-content:center}footer{margin-top:4rem;padding:2rem;border-top:1px solid var(--line-soft);text-align:center;color:var(--muted);font-size:.85rem}footer a{color:var(--cian)}.loading{text-align:center;color:var(--muted);padding:3rem}.spinner{width:40px;height:40px;border:4px solid var(--line);border-top-color:var(--cian);border-radius:50%;animation:spin 1s linear infinite;margin:0 auto 1rem}.error-box{background:rgba(255,95,168,.1);border:1px dashed var(--magenta);border-radius:var(--radius);padding:1.5rem;text-align:center;color:var(--magenta)}.pagination{display:flex;justify-content:center;align-items:center;gap:.8rem;margin-top:2rem;flex-wrap:wrap}.pagination .page-info{color:var(--muted);font-size:.85rem}.breadcrumb{font-size:.85rem;color:var(--muted);margin-bottom:1.5rem;display:flex;gap:.5rem;flex-wrap:wrap}.breadcrumb a:hover{color:var(--cian)}.breadcrumb span{color:var(--line)}#comments-list li{animation:fadeInUp .4s ease backwards}@keyframes fadeInUp{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:none}}.pill{display:inline-block;font-size:.65rem;font-weight:700;letter-spacing:.05em;text-transform:uppercase;padding:.2rem .55rem;border-radius:999px;border:1px solid transparent;white-space:nowrap}#comment-form .check{display:none}#comment-form input,#comment-form textarea{transition:border-color .2s,box-shadow .2s}#comment-form input:focus,#comment-form textarea:focus{border-color:var(--cian);box-shadow:0 0 0 3px rgba(73,224,255,.15);outline:none}#comment-form button:disabled{opacity:.6;cursor:not-allowed}@media(max-width:600px){.top{padding:1rem}.brand span{display:none}.sec-head{flex-direction:column;align-items:flex-start}.filter-bar{justify-content:center}.admin-table th:nth-child(2),.admin-table td:nth-child(2){display:none}.admin-table th:nth-child(5),.admin-table td:nth-child(5){display:none}}@media(prefers-reduced-motion:reduce){*, *::before, *::after{animation:none!important;transition:none!important}html{scroll-behavior:auto}}
EOF

# ═══════════════════════════════════════════════════════════
# 5. index.php
# ═══════════════════════════════════════════════════════════
cat > "$ROOT/index.php" <<'EOF'
<?php
require_once 'config.php';
require_once 'includes/db.php';
$latestPosts = []; try { $latestPosts = get_latest_posts(3); } catch (Throwable $e) {}
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Mi Tienda Second Life · Marketplace #<?= SL_STORE_ID ?></title><meta name="description" content="Vitrina automática vía RSS + Blog propio. Store #<?= SL_STORE_ID ?>"><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="stylesheet" href="assets/style.css"></head><body><header class="top"><div class="brand"><span class="orb" aria-hidden="true"></span><span>Mi Tienda SL</span></div><nav><a href="#vitrina" class="active">Vitrina</a><a href="blog.php">Blog</a><a href="<?= STORE_URL ?>" target="_blank" rel="noopener">Marketplace ↗</a></nav></header><main><section class="hero" aria-labelledby="store-title"><h1 id="store-title">Novedades de la tienda</h1><p>Vitrina sincronizada automáticamente desde el <strong>RSS del Marketplace</strong> (tienda <strong>#<?= SL_STORE_ID ?></strong>). Sin API keys, sin límites.</p><div class="cta" style="display:flex;gap:.8rem;flex-wrap:wrap;justify-content:center"><a class="btn btn-primary" href="<?= STORE_URL ?>" target="_blank" rel="noopener">Ver tienda completa en Marketplace</a><a class="btn btn-ghost" href="#vitrina">Bajar a la vitrina</a></div></section><section id="vitrina" aria-label="Productos de la tienda"><div class="sec-head"><h2>Catálogo en vivo</h2></div><div class="filter-bar" id="filter-bar" role="group" aria-label="Filtrar por categoría"><span class="filter-label">Categorías:</span><button class="chip active" data-cat="*">Todas</button></div><div id="lys-store-grid" class="loading" role="list" aria-busy="true"><div class="spinner" aria-hidden="true"></div><p>Cargando productos del RSS…</p></div><p style="text-align:center;margin-top:1rem;color:var(--muted);font-size:.85rem">Datos vía <a href="<?= RSS_URL ?>" target="_blank" rel="noopener">RSS público</a> · Se actualiza cada 5 min.</p></section><?php if ($latestPosts): ?><section id="blog-preview" style="margin-top:4rem"><div class="sec-head"><h2>Últimas novedades del blog</h2><a class="btn btn-ghost btn-sm" href="blog.php">Ver todas →</a></div><div class="posts-grid"><?php foreach ($latestPosts as $post): ?><article class="post-card"><?php if ($post['image']): ?><a href="post.php?slug=<?= h($post['slug']) ?>"><img src="<?= h($post['image']) ?>" alt="" loading="lazy"></a><?php endif; ?><div class="post-body"><div class="meta"><span class="chip chip-blog"><?= h($post['category']) ?></span><time><?= date('d M Y', strtotime($post['created_at'])) ?></time></div><h3><a href="post.php?slug=<?= h($post['slug']) ?>"><?= h($post['title']) ?></a></h3><p class="excerpt"><?= h($post['excerpt'] ?: mb_substr(strip_tags($post['content']), 0, 120, 'UTF-8') . '…') ?></p><div class="footer"><a href="post.php?slug=<?= h($post['slug']) ?>" class="btn btn-ghost btn-sm">Leer más</a></div></div></article><?php endforeach; ?></div></section><?php endif; ?></main><footer><p>Store #<?= SL_STORE_ID ?> · <a href="<?= STORE_URL ?>" target="_blank" rel="noopener">Marketplace</a> · <a href="blog.php">Blog</a> · © <?= date('Y') ?> Mi Tienda SL</p></footer><script>let allItems=[];let allCategories=['*'];async function loadProducts(){const grid=document.getElementById('lys-store-grid');const filterBar=document.getElementById('filter-bar');try{const res=await fetch('sl-products.php');if(!res.ok)throw new Error('HTTP '+res.status);const data=await res.json();allItems=data.items||[];allCategories=['*',...(data.categories||[])];const chipsHtml=allCategories.map(cat=>`<button class="chip${cat==='*?' active':''}" data-cat="${cat}">${cat}</button>`).join('');filterBar.innerHTML=`<span class="filter-label">Categorías:</span>`+chipsHtml;filterBar.querySelectorAll('.chip').forEach(btn=>{btn.addEventListener('click',()=>{filterBar.querySelectorAll('.chip').forEach(b=>b.classList.remove('active'));btn.classList.add('active');filterGrid(btn.dataset.cat);});});renderGrid(allItems);}catch(err){grid.classList.remove('loading');grid.removeAttribute('aria-busy');grid.innerHTML=`<div class="error-box">Error cargando RSS: ${err.message}<br><a href="${'<?= STORE_URL ?>'}" target="_blank" rel="noopener">Ir al Marketplace</a></div>`;console.error(err);}}function renderGrid(items){const grid=document.getElementById('lys-store-grid');grid.classList.remove('loading');grid.removeAttribute('aria-busy');if(!items.length){grid.innerHTML='<div class="error-box">No hay productos en el RSS.</div>';return;}grid.innerHTML=items.map(item=>`<a href="${item.url}" target="_blank" rel="noopener" role="listitem" data-cats="${item.categories.join(',')}" style="text-decoration:none;color:inherit;border:1px solid var(--line);border-radius:var(--radius);overflow:hidden;display:flex;flex-direction:column;background:var(--panel);transition:transform .25s,border-color .25s,box-shadow .25s;"><img src="${item.image}" alt="${item.title.replace(/"/g,'&quot;')}" style="width:100%;aspect-ratio:1/1;object-fit:cover;background:var(--bg);" loading="lazy"><div class="card-body" style="padding:12px;display:flex;flex-direction:column;flex:1;"><h4 style="margin:0 0 8px;font-size:14px;font-weight:600;line-height:1.3;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">${item.title}</h4><span class="price" style="font-weight:700;color:var(--ambar);font-size:15px;margin-top:auto;">${item.price}</span></div></a>`).join('');}function filterGrid(cat){if(cat==='*'){renderGrid(allItems);return;}const filtered=allItems.filter(item=>item.categories.includes(cat));renderGrid(filtered);}loadProducts();</script></body></html>
EOF

# ═══════════════════════════════════════════════════════════
# 6. blog.php
# ═══════════════════════════════════════════════════════════
cat > "$ROOT/blog.php" <<'EOF'
<?php
require_once 'config.php';
require_once 'includes/db.php';
$page = max(1, (int)($_GET['p'] ?? 1));
$catFilter = $_GET['cat'] ?? '';
$perPage = 9;
[$posts, $total, $categories] = get_posts_paginated($page, $perPage, $catFilter);
$totalPages = max(1, (int)ceil($total / $perPage));
$page = min($page, $totalPages);
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Blog · Mi Tienda SL</title><link rel="stylesheet" href="assets/style.css"></head><body><header class="top"><div class="brand"><span class="orb"></span><span>Mi Tienda SL</span></div><nav><a href="index.php#vitrina">Vitrina</a><a href="blog.php" class="active">Blog</a><a href="<?= STORE_URL ?>" target="_blank" rel="noopener">Marketplace ↗</a></nav></header><main><section class="hero" style="padding:2rem 1rem"><h1>Blog de la tienda</h1><p>Lanzamientos, eventos, descuentos y detrás de cámaras.</p></section><section><div class="filter-bar" role="group" aria-label="Filtrar entradas por categoría"><span class="filter-label">Categorías:</span><a class="chip chip-blog<?= $catFilter===''?' active':'' ?>" href="blog.php">Todas</a><?php foreach ($categories as $c): ?><a class="chip chip-blog<?= $catFilter===$c?' active':'' ?>" href="blog.php?cat=<?= urlencode($c) ?>"><?= h($c) ?></a><?php endforeach; ?></div><?php if ($posts): ?><div class="posts-grid"><?php foreach ($posts as $post): ?><article class="post-card"><?php if ($post['image']): ?><a href="post.php?slug=<?= h($post['slug']) ?>"><img src="<?= h($post['image']) ?>" alt="" loading="lazy"></a><?php endif; ?><div class="post-body"><div class="meta"><span class="chip chip-blog"><?= h($post['category']) ?></span><time><?= date('d M Y', strtotime($post['created_at'])) ?></time></div><h3><a href="post.php?slug=<?= h($post['slug']) ?>"><?= h($post['title']) ?></a></h3><p class="excerpt"><?= h($post['excerpt'] ?: mb_substr(strip_tags($post['content']), 0, 120, 'UTF-8') . '…') ?></p><div class="footer"><a href="post.php?slug=<?= h($post['slug']) ?>" class="btn btn-ghost btn-sm">Leer más</a></div></div></article><?php endforeach; ?></div><?php if ($totalPages > 1): ?><nav class="pagination" aria-label="Paginación"><?php if ($page > 1): ?><a class="btn btn-ghost btn-sm" href="blog.php?p=<?= $page-1 ?>&cat=<?= urlencode($catFilter) ?>">← Anterior</a><?php endif; ?><span class="page-info">Página <?= $page ?> de <?= $totalPages ?></span><?php if ($page < $totalPages): ?><a class="btn btn-ghost btn-sm" href="blog.php?p=<?= $page+1 ?>&cat=<?= urlencode($catFilter) ?>">Siguiente →</a><?php endif; ?></nav><?php endif; ?><?php else: ?><div class="error-box">No hay entradas<?= $catFilter ? ' en «' . h($catFilter) . '»' : '' ?>.<br><?php if (is_admin()): ?><a class="btn btn-primary btn-sm" href="admin/nuevo.php">Crear la primera</a><?php endif; ?></div><?php endif; ?></section></main><footer><p><a href="index.php#vitrina">Vitrina</a> · <a href="blog.php">Blog</a> · © <?= date('Y') ?> Mi Tienda SL</p></footer></body></html>
EOF

# ═══════════════════════════════════════════════════════════
# 7. post.php
# ═══════════════════════════════════════════════════════════
cat > "$ROOT/post.php" <<'EOF'
<?php
require_once 'config.php';
require_once 'includes/db.php';
$slug = $_GET['slug'] ?? '';
$post = $slug ? get_post_by_slug($slug) : null;
if (!$post) { http_response_code(404); echo '<!doctype html><meta charset="utf-8"><title>404</title><link rel="stylesheet" href="assets/style.css"><body style="padding:4rem;text-align:center"><h1>Entrada no encontrada</h1><a class="btn btn-primary" href="blog.php">← Volver al blog</a></body>'; exit; }
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_comment') { header('Content-Type: application/json; charset=utf-8'); $author = trim($_POST['author'] ?? ''); $email = trim($_POST['email'] ?? ''); $content = trim($_POST['content'] ?? ''); $hp = $_POST['hp_field'] ?? ''; if ($hp !== '' || $author === '' || $email === '' || $content === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) { http_response_code(400); echo json_encode(['ok' => false, 'msg' => 'Datos inválidos.']); exit; } $pdo = db(); $ipHash = hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? 'cli') . 'salt-coment-' . date('Y-m-d')); $cnt = $pdo->prepare("SELECT COUNT(*) FROM comments WHERE ip_hash = ? AND created_at > datetime('now', '-1 hour')"); $cnt->execute([$ipHash]); if ((int)$cnt->fetchColumn() >= 3) { http_response_code(429); echo json_encode(['ok' => false, 'msg' => 'Demasiados comentarios. Intenta más tarde.']); exit; } $id = add_comment($post['id'], $author, $email, $content); echo json_encode(['ok' => true, 'msg' => 'Comentario enviado. Será visible tras moderación.', 'id' => $id]); exit; }
$comments = get_approved_comments($post['id']);
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= h($post['title']) ?> · Blog</title><link rel="stylesheet" href="assets/style.css"></head><body><header class="top"><div class="brand"><span class="orb"></span><span>Mi Tienda SL</span></div><nav><a href="index.php#vitrina">Vitrina</a><a href="blog.php" class="active">Blog</a><a href="<?= STORE_URL ?>" target="_blank" rel="noopener">Marketplace ↗</a></nav></header><main><article class="post-single"><nav class="breadcrumb"><a href="blog.php">Blog</a><span>›</span><a href="blog.php?cat=<?= urlencode($post['category']) ?>"><?= h($post['category']) ?></a><span>›</span><span><?= h($post['title']) ?></span></nav><header><div class="meta"><span class="chip chip-blog"><?= h($post['category']) ?></span><time><?= date('d M Y', strtotime($post['created_at'])) ?></time></div><h1><?= h($post['title']) ?></h1></header><?php if ($post['image']): ?><figure class="cover"><img src="<?= h($post['image']) ?>" alt="<?= h($post['title']) ?>"></figure><?php endif; ?><div class="content"><?= $post['content'] ?></div><section id="comments" style="margin-top:4rem;padding-top:2rem;border-top:1px solid var(--line-soft)"><h2 style="font-family:var(--font-display);font-size:1.5rem;margin-bottom:1.5rem">Comentarios <span style="font-size:1rem;font-weight:400;color:var(--muted)">(<?= count($comments) ?>)</span></h2><ul id="comments-list" style="list-style:none;padding:0;margin:0 0 2rem"><?php if ($comments): foreach ($comments as $c): ?><li style="background:var(--panel);border:1px solid var(--line-soft);border-radius:var(--radius);padding:1.2rem;margin-bottom:1rem"><div style="display:flex;gap:.8rem;align-items:flex-start"><div style="width:40px;height:40px;border-radius:50%;background:linear-gradient(135deg,var(--cian),var(--magenta));display:flex;align-items:center;justify-content:center;font-weight:700;color:#071024;font-size:1.1rem;flex-shrink:0"><?= mb_strtoupper(mb_substr($c['author'], 0, 1, 'UTF-8'), 'UTF-8') ?></div><div style="flex:1"><div style="display:flex;gap:.8rem;align-items:center;flex-wrap:wrap;margin-bottom:.4rem"><strong><?= h($c['author']) ?></strong><time style="font-size:.8rem;color:var(--muted)"><?= date('d M Y H:i', strtotime($c['created_at'])) ?></time></div><div style="color:#cfd4ee;line-height:1.7"><?= nl2br(h($c['content'])) ?></div></div></div></li><?php endforeach; else: ?><li style="color:var(--muted);text-align:center;padding:2rem">No hay comentarios aún. ¡Sé el primero!</li><?php endif; ?></ul><h3 style="font-family:var(--font-display);font-size:1.2rem;margin-bottom:1rem">Deja tu comentario</h3><form id="comment-form" class="form-box" style="max-width:100%;padding:1.5rem"><input type="checkbox" name="hp_field" id="hp_field" tabindex="-1" autocomplete="off" style="display:none"><div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1rem;margin-bottom:1rem"><div><label for="c_author">Nombre *</label><input type="text" id="c_author" name="author" required maxlength="80" style="width:100%;padding:.7rem 1rem;border-radius:var(--radius-sm);border:1px solid var(--line);background:var(--bg-2);color:var(--txt);font-family:var(--font-body);font-size:.95rem"></div><div><label for="c_email">Email * (no se publica)</label><input type="email" id="c_email" name="email" required maxlength="120" style="width:100%;padding:.7rem 1rem;border-radius:var(--radius-sm);border:1px solid var(--line);background:var(--bg-2);color:var(--txt);font-family:var(--font-body);font-size:.95rem"></div></div><div style="margin-bottom:1rem"><label for="c_content">Comentario *</label><textarea id="c_content" name="content" required rows="5" maxlength="3000" style="width:100%;padding:.7rem 1rem;border-radius:var(--radius-sm);border:1px solid var(--line);background:var(--bg-2);color:var(--txt);font-family:var(--font-body);font-size:.95rem;resize:vertical"></textarea></div><button type="submit" class="btn btn-primary" id="c_submit">Enviar para moderación</button><span id="c_msg" style="margin-left:1rem;font-size:.9rem;color:var(--muted)"></span></form></section><hr style="margin:3rem 0;border-color:var(--line-soft)"><a href="blog.php" class="btn btn-ghost">← Volver al blog</a></article></main><footer><p><a href="index.php#vitrina">Vitrina</a> · <a href="blog.php">Blog</a> · © <?= date('Y') ?> Mi Tienda SL</p></footer><script>document.getElementById('comment-form').addEventListener('submit', async function(e){e.preventDefault();const form=this;const btn=document.getElementById('c_submit');const msg=document.getElementById('c_msg');btn.disabled=true;btn.textContent='Enviando…';msg.textContent='';const fd=new FormData(form);fd.append('action','add_comment');try{const res=await fetch('',{method:'POST',body:fd});const data=await res.json();if(data.ok){msg.style.color='var(--verde)';msg.textContent=data.msg;form.reset();}else{msg.style.color='var(--magenta)';msg.textContent=data.msg||'Error desconocido';}}catch(err){msg.style.color='var(--magenta)';msg.textContent='Error de red: '+err.message;}finally{btn.disabled=false;btn.textContent='Enviar para moderación';}});</script></body></html>
EOF

# ═══════════════════════════════════════════════════════════
# 8. admin/login.php
# ═══════════════════════════════════════════════════════════
cat > "$ROOT/admin/login.php" <<'EOF'
<?php
require_once '../config.php';
require_once '../includes/db.php';
session_start();
if (is_admin()) { header('Location: index.php'); exit; }
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') { if (hash_equals(ADMIN_USER, $_POST['user'] ?? '') && hash_equals(ADMIN_PASS, $_POST['pass'] ?? '')) { session_regenerate_id(true); $_SESSION['admin_ok'] = true; header('Location: index.php'); exit; } $err = 'Credenciales incorrectas.'; }
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Admin Login</title><link rel="stylesheet" href="../assets/style.css"></head><body><div class="login-box"><h1>Panel de Administración</h1><?php if ($err): ?><div class="error-box"><?= h($err) ?></div><?php endif; ?><form method="post"><label>Usuario</label><input type="text" name="user" required autofocus><label>Contraseña</label><input type="password" name="pass" required><div class="form-actions"><button class="btn btn-primary" type="submit" style="width:100%">Entrar</button></div></form><p style="margin-top:1rem;text-align:center;font-size:.8rem;color:var(--muted)"><a href="../index.php#vitrina">← Volver a la tienda</a></p></div></body></html>
EOF

# ═══════════════════════════════════════════════════════════
# 9. admin/logout.php
# ═══════════════════════════════════════════════════════════
cat > "$ROOT/admin/logout.php" <<'EOF'
<?php
session_start();
$_SESSION = [];
session_destroy();
header('Location: login.php');
exit;
EOF

# ═══════════════════════════════════════════════════════════
# 10. admin/index.php
# ═══════════════════════════════════════════════════════════
cat > "$ROOT/admin/index.php" <<'EOF'
<?php
require_once '../config.php';
require_once '../includes/db.php';
session_start();
if (!is_admin()) { header('Location: login.php'); exit; }
$page = max(1, (int)($_GET['p'] ?? 1));
$perPage = 20;
$pdo = db();
$stc = $pdo->query("SELECT COUNT(*) FROM posts");
$total = (int)$stc->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;
$st = $pdo->prepare("SELECT * FROM posts ORDER BY created_at DESC LIMIT ? OFFSET ?");
$st->execute([$perPage, $offset]);
$posts = $st->fetchAll();
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Admin · Entradas</title><link rel="stylesheet" href="../assets/style.css"></head><body><header class="top"><div class="brand"><span class="orb"></span><span>Admin</span></div><nav><a href="index.php" class="active">Entradas</a><a href="nuevo.php">Nueva</a><a href="comentarios.php">Comentarios</a><a href="../index.php#vitrina" target="_blank">Ver sitio</a><a href="logout.php">Salir</a></nav></header><main><div class="admin-wrap"><div class="admin-head"><h1 style="font-family:var(--font-display);font-size:1.5rem">Entradas del blog</h1><div style="display:flex;gap:.8rem;align-items:center;flex-wrap:wrap"><a class="btn btn-ghost btn-sm" href="comentarios.php" style="position:relative">💬 Comentarios<?php $pend = count_pending_comments(); if ($pend): ?><span style="position:absolute;top:-6px;right:-6px;background:var(--magenta);color:#fff;font-size:.65rem;font-weight:700;padding:.1rem .4rem;border-radius:999px;min-width:1.2rem;text-align:center"><?= $pend > 9 ? '9+' : $pend ?></span><?php endif; ?></a><a class="btn btn-primary" href="nuevo.php">+ Nueva entrada</a></div></div><?php if (isset($_GET['msg'])): ?><div class="error-box" style="background:rgba(94,232,164,.1);border-color:var(--verde);color:var(--verde);margin-bottom:1rem"><?= h($_GET['msg']) ?></div><?php endif; ?><table class="admin-table"><thead><tr><th>Img</th><th>Título</th><th>Categoría</th><th>Estado</th><th>Fecha</th><th>Acciones</th></tr></thead><tbody><?php foreach ($posts as $p): ?><tr><td><?= $p['image'] ? '<img class="thumb" src="../' . h($p['image']) . '">' : '—' ?></td><td><strong><?= h($p['title']) ?></strong></td><td><?= h($p['category']) ?></td><td><span class="pill" style="background:<?= $p['published']?'rgba(94,232,164,.15)':'rgba(255,196,94,.15)' ?>;border-color:<?= $p['published']?'var(--verde)':'var(--ambar)' ?>;color:<?= $p['published']?'var(--verde)':'var(--ambar)' ?>"><?= $p['published'] ? 'Publicado' : 'Borrador' ?></span></td><td><?= date('d/m/Y H:i', strtotime($p['created_at'])) ?></td><td><a class="btn btn-ghost btn-sm" href="../post.php?slug=<?= h($p['slug']) ?>" target="_blank">Ver</a><a class="btn btn-ghost btn-sm" href="nuevo.php?id=<?= $p['id'] ?>">Editar</a><a class="btn btn-danger btn-sm" href="borrar.php?id=<?= $p['id'] ?>" onclick="return confirm('¿Borrar definitivamente?')">Borrar</a></td></tr><?php endforeach; ?><?php if (!$posts): ?><tr><td colspan="6" style="text-align:center;color:var(--muted);padding:2rem">No hay entradas aún.</td></tr><?php endif; ?></tbody></table><?php if ($pages > 1): ?><nav class="pagination"><?php if ($page > 1): ?><a class="btn btn-ghost btn-sm" href="index.php?p=<?= $page-1 ?>">← Ant</a><?php endif; ?><span class="page-info">Página <?= $page ?> / <?= $pages ?> (<?= $total ?> total)</span><?php if ($page < $pages): ?><a class="btn btn-ghost btn-sm" href="index.php?p=<?= $page+1 ?>">Sig →</a><?php endif; ?></nav><?php endif; ?></div></main></body></html>
EOF

# ═══════════════════════════════════════════════════════════
# 11. admin/nuevo.php
# ═══════════════════════════════════════════════════════════
cat > "$ROOT/admin/nuevo.php" <<'EOF'
<?php
require_once '../config.php';
require_once '../includes/db.php';
session_start();
if (!is_admin()) { header('Location: login.php'); exit; }
$id = (int)($_GET['id'] ?? 0);
$editing = $id > 0;
$post = $editing ? get_post_by_id($id) : null;
if ($editing && !$post) { header('Location: index.php'); exit; }
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') { $title = trim($_POST['title'] ?? ''); $slug = trim($_POST['slug'] ?? ''); if ($slug === '') $slug = slugify($title); $chk = db()->prepare("SELECT id FROM posts WHERE slug = ? AND id != ?"); $chk->execute([$slug, $id]); if ($chk->fetch()) { $slug .= '-' . time(); } $data = ['id' => $id, 'slug' => $slug, 'title' => $title, 'excerpt' => trim($_POST['excerpt'] ?? ''), 'content' => trim($_POST['content'] ?? ''), 'category' => trim($_POST['category'] ?? 'General'), 'published' => isset($_POST['published']) ? 1 : 0, 'image' => $post['image'] ?? '']; if ($title === '' || $data['content'] === '') { $err = 'Título y contenido son obligatorios.'; } else { if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) { $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION)); $allowed = ['jpg','jpeg','png','webp','gif']; if (in_array($ext, $allowed) && $_FILES['image']['size'] <= 3 * 1024 * 1024) { if (!is_dir(UPLOAD_DIR)) @mkdir(UPLOAD_DIR, 0775, true); $name = 'post-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.' . $ext; if (move_uploaded_file($_FILES['image']['tmp_name'], UPLOAD_DIR . '/' . $name)) { if ($data['image'] && is_file(UPLOAD_DIR . '/' . basename($data['image']))) @unlink(UPLOAD_DIR . '/' . basename($data['image'])); $data['image'] = 'uploads/' . $name; } else { $err = 'Error guardando imagen.'; } } else { $err = 'Imagen inválida (max 3MB, jpg/png/webp/gif).'; } } if (!$err) { save_post($data); header('Location: index.php?msg=' . urlencode($editing ? 'Entrada actualizada' : 'Entrada creada')); exit; } } }
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Admin · <?= $editing ? 'Editar' : 'Nueva' ?> entrada</title><link rel="stylesheet" href="../assets/style.css"></head><body><header class="top"><div class="brand"><span class="orb"></span><span>Admin</span></div><nav><a href="index.php">Entradas</a><a href="nuevo.php" class="active">Nueva</a><a href="../index.php#vitrina" target="_blank">Ver sitio</a><a href="logout.php">Salir</a></nav></header><main><div class="admin-wrap"><div class="form-box"><h1 style="font-family:var(--font-display);margin-bottom:1rem"><?= $editing ? 'Editar entrada' : 'Nueva entrada' ?></h1><?php if ($err): ?><div class="error-box"><?= h($err) ?></div><?php endif; ?><form method="post" enctype="multipart/form-data"><label>Título *</label><input type="text" name="title" required value="<?= h($post['title'] ?? '') ?>"><label>Slug (URL amigable) *</label><input type="text" name="slug" required value="<?= h($post['slug'] ?? '') ?>" pattern="[a-z0-9-]+" title="Solo minúsculas, números y guiones"><label>Categoría</label><input type="text" name="category" list="cats" value="<?= h($post['category'] ?? 'General') ?>" placeholder="General"><datalist id="cats"><?php foreach (db()->query("SELECT DISTINCT category FROM posts ORDER BY category")->fetchAll(PDO::FETCH_COLUMN) as $c): ?><option value="<?= h($c) ?>"><?= h($c) ?></option><?php endforeach; ?></datalist><label>Extracto (para tarjetas)</label><input type="text" name="excerpt" value="<?= h($post['excerpt'] ?? '') ?>" placeholder="Resumen corto opcional"><label>Contenido (HTML) *</label><textarea name="content" required><?= h($post['content'] ?? '') ?></textarea><small style="color:var(--muted)">Puedes usar HTML: &lt;p&gt;, &lt;h2&gt;, &lt;img&gt;, &lt;ul&gt;&lt;li&gt;, &lt;strong&gt;, &lt;a href=\"...\"&gt;...</a></small><label>Imagen de portada</label><input type="file" name="image" accept="image/*"><?php if (!empty($post['image'])): ?><p style="margin:.5rem 0"><img src="../<?= h($post['image']) ?>" style="max-width:150px;border-radius:var(--radius-sm);border:1px solid var(--line)"><br><small>Actual. Sube otra para reemplazar.</small></p><?php endif; ?><label class="check"><input type="checkbox" name="published" <?= ($post['published'] ?? 1) ? 'checked' : '' ?>> Publicar ahora (desmarcar = borrador)</label><div class="form-actions"><button class="btn btn-primary" type="submit">Guardar</button><a class="btn btn-ghost" href="index.php">Cancelar</a></div></form></div></div></main></body></html>
EOF

# ═══════════════════════════════════════════════════════════
# 12. admin/borrar.php
# ═══════════════════════════════════════════════════════════
cat > "$ROOT/admin/borrar.php" <<'EOF'
<?php
require_once '../config.php';
require_once '../includes/db.php';
session_start();
if (!is_admin()) { header('Location: login.php'); exit; }
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
if ($id > 0) { delete_post($id); header('Location: index.php?msg=' . urlencode('Entrada eliminada')); exit; }
header('Location: index.php');
exit;
EOF

# ═══════════════════════════════════════════════════════════
# 13. admin/comentarios.php
# ═══════════════════════════════════════════════════════════
cat > "$ROOT/admin/comentarios.php" <<'EOF'
<?php
require_once '../config.php';
require_once '../includes/db.php';
session_start();
if (!is_admin()) { header('Location: login.php'); exit; }
if ($_SERVER['REQUEST_METHOD'] === 'POST') { $id = (int)($_POST['id'] ?? 0); $action = $_POST['action'] ?? ''; if ($id > 0) { if ($action === 'approve') moderate_comment($id, 1); elseif ($action === 'spam') moderate_comment($id, 2); elseif ($action === 'delete') delete_comment($id); header('Location: comentarios.php?msg=' . urlencode('Acción realizada')); exit; } }
$page = max(1, (int)($_GET['p'] ?? 1));
$filter = $_GET['f'] ?? 'all';
$perPage = 30;
$where = "1=1";
$params = [];
if ($filter === 'pending') $where .= " AND c.is_approved = 0";
elseif ($filter === 'approved') $where .= " AND c.is_approved = 1";
elseif ($filter === 'spam') $where .= " AND c.is_approved = 2";
$stc = db()->prepare("SELECT COUNT(*) FROM comments c WHERE $where");
$stc->execute($params);
$total = (int)$stc->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;
$st = db()->prepare("SELECT c.*, p.title as post_title, p.slug as post_slug FROM comments c JOIN posts p ON p.id = c.post_id WHERE $where ORDER BY c.created_at DESC LIMIT ? OFFSET ?");
$st->bindValue(1, $perPage, PDO::PARAM_INT);
$st->bindValue(2, $offset, PDO::PARAM_INT);
foreach ($params as $k => $v) $st->bindValue($k, $v);
$st->execute();
$comments = $st->fetchAll();
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Admin · Comentarios</title><link rel="stylesheet" href="../assets/style.css"></head><body><header class="top"><div class="brand"><span class="orb"></span><span>Admin</span></div><nav><a href="index.php">Entradas</a><a href="comentarios.php" class="active">Comentarios</a><a href="../index.php#vitrina" target="_blank">Ver sitio</a><a href="logout.php">Salir</a></nav></header><main><div class="admin-wrap"><div class="admin-head"><h1 style="font-family:var(--font-display);font-size:1.5rem">Moderar comentarios</h1><div style="display:flex;gap:.5rem;flex-wrap:wrap"><a class="chip<?= $filter==='all'?' active':'' ?>" href="comentarios.php">Todos</a><a class="chip<?= $filter==='pending'?' active':'' ?>" href="comentarios.php?f=pending">Pendientes <span style="background:var(--magenta);color:#fff;padding:.1rem .4rem;border-radius:999px;font-size:.65rem;margin-left:.3rem"><?= count_pending_comments() ?></span></a><a class="chip<?= $filter==='approved'?' active':'' ?>" href="comentarios.php?f=approved">Aprobados</a><a class="chip<?= $filter==='spam'?' active':'' ?>" href="comentarios.php?f=spam">Spam / Borrados</a></div></div><?php if (isset($_GET['msg'])): ?><div class="error-box" style="background:rgba(94,232,164,.1);border-color:var(--verde);color:var(--verde);margin-bottom:1rem"><?= h($_GET['msg']) ?></div><?php endif; ?><?php if ($comments): ?><table class="admin-table"><thead><tr><th>Autor</th><th>Comentario</th><th>Entrada</th><th>Estado</th><th>IP Hash</th><th>Fecha</th><th>Acciones</th></tr></thead><tbody><?php foreach ($comments as $c): ?><tr><td><strong><?= h($c['author']) ?></strong><br><small style="color:var(--muted)"><?= h($c['email']) ?></small></td><td style="max-width:300px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= h(mb_substr($c['content'], 0, 120, 'UTF-8')) ?><?= mb_strlen($c['content'], 'UTF-8') > 120 ? '…' : '' ?></td><td><a href="../post.php?slug=<?= h($c['post_slug']) ?>" target="_blank" style="color:var(--cian)"><?= h($c['post_title']) ?></a></td><td><span class="pill" style="background:<?= $c['is_approved']===1?'rgba(94,232,164,.15)':($c['is_approved']===2?'rgba(255,95,168,.15)':'rgba(255,196,94,.15)') ?>;border-color:<?= $c['is_approved']===1?'var(--verde)':($c['is_approved']===2?'var(--magenta)':'var(--ambar)') ?>;color:<?= $c['is_approved']===1?'var(--verde)':($c['is_approved']===2?'var(--magenta)':'var(--ambar)') ?>"><?= $c['is_approved']===1?'Aprobado':($c['is_approved']===2?'Spam':'Pendiente') ?></span></td><td><code style="font-size:.7rem;color:var(--muted)"><?= h(substr($c['ip_hash'], 0, 12)) ?>…</code></td><td><?= date('d/m/Y H:i', strtotime($c['created_at'])) ?></td><td><form method="post" style="display:inline" onsubmit="return confirm('¿Seguro?')"><input type="hidden" name="id" value="<?= $c['id'] ?>"><?php if ($c['is_approved'] === 0): ?><button class="btn btn-primary btn-sm" name="action" value="approve" type="submit">✓ Aprobar</button><button class="btn btn-danger btn-sm" name="action" value="spam" type="submit">✗ Spam</button><?php elseif ($c['is_approved'] === 1): ?><button class="btn btn-ghost btn-sm" name="action" value="spam" type="submit">Marcar Spam</button><button class="btn btn-danger btn-sm" name="action" value="delete" type="submit">Borrar</button><?php else: ?><button class="btn btn-primary btn-sm" name="action" value="approve" type="submit">Restaurar</button><button class="btn btn-danger btn-sm" name="action" value="delete" type="submit">Borrar def.</button><?php endif; ?></form></td></tr><?php endforeach; ?></tbody></table><?php if ($pages > 1): ?><nav class="pagination"><?php $qs = '?f=' . urlencode($filter) . '&p='; ?><?php if ($page > 1): ?><a class="btn btn-ghost btn-sm" href="comentarios.php<?= $qs . ($page-1) ?>">← Ant</a><?php endif; ?><span class="page-info">Página <?= $page ?> / <?= $pages ?> (<?= $total ?> total)</span><?php if ($page < $pages): ?><a class="btn btn-ghost btn-sm" href="comentarios.php<?= $qs . ($page+1) ?>">Sig →</a><?php endif; ?></nav><?php endif; ?><?php else: ?><div class="error-box" style="text-align:center;padding:3rem">No hay comentarios<?= $filter!=='all'?' con ese filtro':'' ?>.</div><?php endif; ?></div></main></body></html>
EOF

# ─── Permisos finales ───
chmod 775 "$ROOT/cache" "$ROOT/uploads" "$ROOT/datos" 2>/dev/null || true

echo ""
echo "🎉 ¡PROYECTO CREADO CON ÉXITO! (Versión FINAL sin errores de heredoc)"
echo "=================================="
echo "  1. Edita config.php → cambia ADMIN_PASS ('cambia-esta-pass')"
echo "  2. php -S 127.0.0.1:8000"
echo "  3. Abre http://127.0.0.1:8000"
echo ""
