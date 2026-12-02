<?php
require_once 'config.php';
require_once 'includes/db.php';

$latestPosts = [];

try {
    $latestPosts = get_latest_posts(3);
} catch (Throwable $e) {
    // El index se mantiene visible aunque falle la base de datos del blog.
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mi Tienda Second Life · Marketplace #<?= SL_STORE_ID ?></title>
    <meta name="description" content="Vitrina automática vía RSS + Blog propio. Store #<?= SL_STORE_ID ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <header class="top">
        <div class="brand">
            <span class="orb" aria-hidden="true"></span>
            <span>Mi Tienda SL</span>
        </div>
        <nav>
            <a href="#vitrina" class="active">Vitrina</a>
            <a href="blog.php">Blog</a>
            <a href="<?= STORE_URL ?>" target="_blank" rel="noopener">Marketplace ↗</a>
        </nav>
    </header>

    <main>
        <section class="hero" aria-labelledby="store-title">
            <h1 id="store-title">Novedades de la tienda</h1>
            <p>
                Vitrina sincronizada automáticamente desde el
                <strong>RSS del Marketplace</strong> (tienda
                <strong>#<?= SL_STORE_ID ?></strong>). Sin API keys, sin límites.
            </p>
            <div class="cta" style="display:flex;gap:.8rem;flex-wrap:wrap;justify-content:center">
                <a class="btn btn-primary" href="<?= STORE_URL ?>" target="_blank" rel="noopener">
                    Ver tienda completa en Marketplace
                </a>
                <a class="btn btn-ghost" href="#vitrina">Bajar a la vitrina</a>
            </div>
        </section>

        <section id="vitrina" aria-label="Productos de la tienda">
            <div class="sec-head">
                <h2>Catálogo en vivo</h2>
            </div>
            <div class="filter-bar" id="filter-bar" role="group" aria-label="Filtrar por categoría">
                <span class="filter-label">Categorías:</span>
                <button class="chip active" data-cat="*">Todas</button>
            </div>
            <div id="lys-store-grid" class="loading" role="list" aria-busy="true">
                <div class="spinner" aria-hidden="true"></div>
                <p>Cargando productos del RSS…</p>
            </div>
            <p style="text-align:center;margin-top:1rem;color:var(--muted);font-size:.85rem">
                Datos vía
                <a href="<?= RSS_URL ?>" target="_blank" rel="noopener">RSS público</a>
                · Se actualiza cada 5 min.
            </p>
        </section>

        <?php if ($latestPosts): ?>
            <section id="blog-preview" style="margin-top:4rem">
                <div class="sec-head">
                    <h2>Últimas novedades del blog</h2>
                    <a class="btn btn-ghost btn-sm" href="blog.php">Ver todas →</a>
                </div>
                <div class="posts-grid">
                    <?php foreach ($latestPosts as $post): ?>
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
                                    <a href="post.php?slug=<?= h($post['slug']) ?>" class="btn btn-ghost btn-sm">
                                        Leer más
                                    </a>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    </main>

    <footer>
        <p>
            Store #<?= SL_STORE_ID ?> ·
            <a href="<?= STORE_URL ?>" target="_blank" rel="noopener">Marketplace</a> ·
            <a href="blog.php">Blog</a> ·
            © <?= date('Y') ?> Mi Tienda SL
        </p>
    </footer>

    <script>
let allItems = [];
let allCategories = ['*'];

async function loadProducts() {
  const grid = document.getElementById('lys-store-grid');
  const filterBar = document.getElementById('filter-bar');
  
  try {
    const res = await fetch('get-products.php');
    if (!res.ok) throw new Error('HTTP ' + res.status);
    
    const data = await res.json();
    allItems = data.items || [];
    allCategories = ['*', ...(data.categories || [])];

    // Generar chips de categorías automáticamente
    const chipsHtml = allCategories.map(cat => 
      `<button class="chip ${cat === '*' ? 'active' : ''}" data-cat="${cat}">${cat === '*' ? 'Todas' : cat}</button>`
    ).join('');
    
    filterBar.innerHTML = `<span class="filter-label">Categorías:</span>` + chipsHtml;

    // Eventos para los botones de filtro
    filterBar.querySelectorAll('.chip').forEach(btn => {
      btn.addEventListener('click', () => {
        filterBar.querySelectorAll('.chip').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        filterGrid(btn.dataset.cat);
      });
    });

    renderGrid(allItems);
  } catch (err) {
    grid.classList.remove('loading');
    grid.removeAttribute('aria-busy');
    grid.innerHTML = `<div class="error-box">Error cargando productos: ${err.message}<br><a href="https://marketplace.secondlife.com/stores/252016" target="_blank" rel="noopener">Ir al Marketplace</a></div>`;
    console.error(err);
  }
}

// Escapa texto antes de meterlo con innerHTML (evita que un título rompa el HTML)
const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

function renderGrid(items) {
  const grid = document.getElementById('lys-store-grid');
  grid.classList.remove('loading');
  grid.removeAttribute('aria-busy');
  
  if (!items || items.length === 0) {
    grid.innerHTML = '<div class="error-box">No hay productos en esta categoría.</div>';
    return;
  }

  grid.innerHTML = items.map(item => `
    <a href="${esc(item.url)}" target="_blank" rel="noopener" role="listitem"
       style="text-decoration:none;color:inherit;border:1px solid var(--line);border-radius:var(--radius);overflow:hidden;display:flex;flex-direction:column;background:var(--panel);transition:transform .25s,border-color .25s,box-shadow .25s;">
      <img src="${esc(item.image)}" alt="${esc(item.title)}" style="width:100%;aspect-ratio:1/1;object-fit:cover;background:var(--bg);" loading="lazy">
      <div class="card-body" style="padding:12px;display:flex;flex-direction:column;flex:1;">
        <h4 style="margin:0 0 8px;font-size:14px;font-weight:600;line-height:1.3;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">${esc(item.title)}</h4>
        <span class="price" style="font-weight:700;color:var(--ambar);font-size:15px;margin-top:auto;">${item.price ? esc(item.price) : 'L$ ---'}</span>
      </div>
    </a>
  `).join('');
}

function filterGrid(cat) {
  if (cat === '*') {
    renderGrid(allItems);
    return;
  }
  // Filtra los productos cuya categoría coincida
  const filtered = allItems.filter(item => item.categories && item.categories.includes(cat));
  renderGrid(filtered);
}

// Iniciar carga al abrir la página
loadProducts();
</script>
</body>
</html>
