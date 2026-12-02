<?php
require_once 'config.php';
require_once 'includes/db.php';
session_start();
$page = max(1, (int)($_GET['p'] ?? 1));
$catFilter = $_GET['cat'] ?? '';
$perPage = 9;
// Contar primero para limitar la página ANTES de consultar (como admin/index.php)
$whereCount = "WHERE published = 1";
$paramsCount = [];
if ($catFilter !== '') { $whereCount .= " AND category = :cat"; $paramsCount[':cat'] = $catFilter; }
$stc = db()->prepare("SELECT COUNT(*) FROM posts $whereCount");
$stc->execute($paramsCount);
$total = (int)$stc->fetchColumn();
$totalPages = max(1, (int)ceil($total / $perPage));
$page = min($page, $totalPages);
[$posts, $total, $categories] = get_posts_paginated($page, $perPage, $catFilter);
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Blog · Mi Tienda SL</title><link rel="stylesheet" href="assets/style.css"></head><body><header class="top"><div class="brand"><span class="orb"></span><span>Mi Tienda SL</span></div><nav><a href="index.php#vitrina">Vitrina</a><a href="blog.php" class="active">Blog</a><a href="<?= STORE_URL ?>" target="_blank" rel="noopener">Marketplace ↗</a></nav></header><main><section class="hero" style="padding:2rem 1rem"><h1>Blog de la tienda</h1><p>Lanzamientos, eventos, descuentos y detrás de cámaras.</p></section><section><div class="filter-bar" role="group" aria-label="Filtrar entradas por categoría"><span class="filter-label">Categorías:</span><a class="chip chip-blog<?= $catFilter===''?' active':'' ?>" href="blog.php">Todas</a><?php foreach ($categories as $c): ?><a class="chip chip-blog<?= $catFilter===$c?' active':'' ?>" href="blog.php?cat=<?= urlencode($c) ?>"><?= h($c) ?></a><?php endforeach; ?></div><?php if ($posts): ?><div class="posts-grid"><?php foreach ($posts as $post): ?><article class="post-card"><?php if ($post['image']): ?><a href="post.php?slug=<?= h($post['slug']) ?>"><img src="<?= h($post['image']) ?>" alt="" loading="lazy"></a><?php endif; ?><div class="post-body"><div class="meta"><span class="chip chip-blog"><?= h($post['category']) ?></span><time><?= date('d M Y', strtotime($post['created_at'])) ?></time></div><h3><a href="post.php?slug=<?= h($post['slug']) ?>"><?= h($post['title']) ?></a></h3><p class="excerpt"><?= h($post['excerpt'] ?: mb_substr(strip_tags($post['content']), 0, 120, 'UTF-8') . '…') ?></p><div class="footer"><a href="post.php?slug=<?= h($post['slug']) ?>" class="btn btn-ghost btn-sm">Leer más</a></div></div></article><?php endforeach; ?></div><?php if ($totalPages > 1): ?><nav class="pagination" aria-label="Paginación"><?php if ($page > 1): ?><a class="btn btn-ghost btn-sm" href="blog.php?p=<?= $page-1 ?>&cat=<?= urlencode($catFilter) ?>">← Anterior</a><?php endif; ?><span class="page-info">Página <?= $page ?> de <?= $totalPages ?></span><?php if ($page < $totalPages): ?><a class="btn btn-ghost btn-sm" href="blog.php?p=<?= $page+1 ?>&cat=<?= urlencode($catFilter) ?>">Siguiente →</a><?php endif; ?></nav><?php endif; ?><?php else: ?><div class="error-box">No hay entradas<?= $catFilter ? ' en «' . h($catFilter) . '»' : '' ?>.<br><?php if (is_admin()): ?><a class="btn btn-primary btn-sm" href="admin/nuevo.php">Crear la primera</a><?php endif; ?></div><?php endif; ?></section></main><footer><p><a href="index.php#vitrina">Vitrina</a> · <a href="blog.php">Blog</a> · © <?= date('Y') ?> Mi Tienda SL</p></footer></body></html>
