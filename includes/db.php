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
