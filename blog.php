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
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light dark">
    <title>Blog · LYS Store</title>
    <meta name="description" content="Lanzamientos, eventos, descuentos y detrás de cámaras de LYS Store.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,500;0,700;0,900;1,500&family=Jost:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <header class="top">
        <div class="brand">
            <span class="orb" aria-hidden="true"></span>
            <span>LYS STORE</span>
        </div>
        <nav>
            <a href="index.php">Tienda</a>
            <a href="index.php#advento">Advento</a>
            <a href="blog.php" class="active">Blog</a>
            <a href="<?= STORE_URL ?>" target="_blank" rel="noopener">Marketplace ↗</a>
        </nav>
    </header>

    <section class="hero hero-slim" aria-labelledby="blog-title">
        <div class="hero-inner">
            <p class="hero-kicker">Blog · LYS Store</p>
            <h1 class="hero-title" id="blog-title">Blog de la <em>tienda</em></h1>
            <p class="hero-sub">Lanzamientos, eventos, descuentos y detrás de cámaras.</p>
        </div>
    </section>

    <main class="wrap">
        <section style="padding-top:2.5rem">
            <div class="filter-bar" role="group" aria-label="Filtrar entradas por categoría">
                <span class="filter-label">Categorías:</span>
                <a class="chip chip-blog<?= $catFilter === '' ? ' active' : '' ?>" href="blog.php">Todas</a>
                <?php foreach ($categories as $c): ?>
                    <a class="chip chip-blog<?= $catFilter === $c ? ' active' : '' ?>" href="blog.php?cat=<?= urlencode($c) ?>"><?= h($c) ?></a>
                <?php endforeach; ?>
            </div>

            <?php if ($posts): ?>
                <div class="posts-grid">
                    <?php foreach ($posts as $post): ?>
                        <article class="post-card">
                            <?php if ($post['image']): ?>
                                <a href="post.php?slug=<?= h($post['slug']) ?>">
                                    <img src="<?= h($post['image']) ?>" alt="" loading="lazy">
                                </a>
                            <?php endif; ?>
                            <div class="post-body">
                                <div class="meta">
                                    <span class="chip chip-blog"><?= h($post['category']) ?></span>
                                    <time><?= date('d M Y', strtotime($post['created_at'])) ?></time>
                                </div>
                                <h3>
                                    <a href="post.php?slug=<?= h($post['slug']) ?>">
                                        <?= h($post['title']) ?>
                                    </a>
                                </h3>
                                <p class="excerpt">
                                    <?= h($post['excerpt'] ?: mb_substr(strip_tags($post['content']), 0, 120, 'UTF-8') . '…') ?>
                                </p>
                                <div class="footer">
                                    <a href="post.php?slug=<?= h($post['slug']) ?>" class="btn btn-ghost btn-sm">Leer más</a>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>

                <?php if ($totalPages > 1): ?>
                    <nav class="pagination" aria-label="Paginación">
                        <?php if ($page > 1): ?>
                            <a class="btn btn-ghost btn-sm" href="blog.php?p=<?= $page - 1 ?>&cat=<?= urlencode($catFilter) ?>">← Anterior</a>
                        <?php endif; ?>
                        <span class="page-info">Página <?= $page ?> de <?= $totalPages ?></span>
                        <?php if ($page < $totalPages): ?>
                            <a class="btn btn-ghost btn-sm" href="blog.php?p=<?= $page + 1 ?>&cat=<?= urlencode($catFilter) ?>">Siguiente →</a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            <?php else: ?>
                <div class="error-box">
                    No hay entradas<?= $catFilter ? ' en «' . h($catFilter) . '»' : '' ?>.
                    <br>
                    <?php if (is_admin()): ?>
                        <a class="btn btn-primary btn-sm" href="admin/nuevo.php">Crear la primera</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <footer>
        <div class="wrap">
            <p class="fname">LYS STORE</p>
            <p class="ftag">Boutique Selecta</p>
            <nav>
                <a href="<?= STORE_URL ?>" target="_blank" rel="noopener">Tienda en Marketplace</a>
                <a href="http://maps.secondlife.com/secondlife/Zurich%20Hillside/232/117/1502" target="_blank" rel="noopener">Tienda en el mundo</a>
                <a href="index.php#vitrina">Catálogo en vivo</a>
                <a href="blog.php">Blog</a>
            </nav>
            <p class="fmeta">LYS Store by MerryNM · Blog actualizado el 1 de diciembre de 2026 · Second Life y L$ son marcas de Linden Lab.</p>
        </div>
    </footer>
</body>
</html>
