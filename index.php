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
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light dark">
    <title>LYS Store · Boutique Selecta — Second Life</title>
    <meta name="description" content="El escaparate de la tienda fuera del mundo: cada novedad que sale en el Marketplace — vestidos de gala, conjuntos para fiesta y fatpacks con HUD de colores, en malla 100% para tu avatar.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,500;0,700;0,900;1,500&family=Jost:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
    <style>
    /* ========== GRUPO LYS ========== */
    .grupo{margin-top:44px;background:var(--black);color:#f2e9d5;border:1px solid #6d5c33;border-radius:18px;padding:38px 30px 32px;position:relative;box-shadow:var(--shadow)}
    .grupo::before{content:"";position:absolute;inset:10px;border:1px solid #4a3f24;border-radius:12px;pointer-events:none}
    .grupo-head{text-align:center;position:relative}
    .grupo-kicker{letter-spacing:.3em;text-transform:uppercase;font-size:.76rem;color:var(--gold-bright);font-weight:500}
    .grupo h2{font-size:clamp(1.8rem,4.5vw,2.4rem);font-weight:900;color:#fdf8ec;margin-top:8px}
    .grupo h2 em{font-style:italic;font-weight:500;color:var(--gold-bright)}
    .grupo-intro{margin:14px auto 0;max-width:640px;color:#cfc3a6;font-weight:300;font-size:1rem}
    .grupo-benefits{margin:22px auto 0;max-width:560px;text-align:left;display:grid;gap:10px;position:relative}
    .grupo-benefits li{list-style:none;color:#f2e9d5;font-weight:300}
    .grupo-benefits li strong{color:var(--gold-bright);font-weight:600}
    .grupo-benefits li::before{content:"◆";color:var(--gold);margin-right:10px;font-size:.65rem}
    .grupo-ctas{margin-top:26px;display:flex;flex-wrap:wrap;gap:12px;justify-content:center;position:relative}
    .grupo-note{margin-top:16px;font-size:.88rem;color:#a99a76;font-weight:300;text-align:center;position:relative}
    @media (max-width:560px){.grupo{padding:30px 16px 26px}}
    /* ========== PREGUNTAS FRECUENTES ========== */
    .faq{margin-top:56px}
    .faq-head{text-align:center}
    .faq-head h2{font-size:clamp(1.7rem,4vw,2.3rem);font-weight:700}
    .faq-head .rule{width:72px;height:2px;background:var(--gold);margin:14px auto 0;border-radius:2px}
    .faq-head p{margin-top:12px;color:var(--ink-soft);font-weight:300}
    .faq-list{margin-top:28px;display:grid;gap:12px}
    .faq-item{background:var(--card);border:1px solid var(--line);border-radius:var(--radius);overflow:hidden}
    .faq-item summary{cursor:pointer;list-style:none;padding:18px 22px;font-family:var(--font-display);font-size:1.1rem;font-weight:700;color:var(--ink);display:flex;justify-content:space-between;align-items:center;gap:16px}
    .faq-item summary::-webkit-details-marker{display:none}
    .faq-item summary::after{content:"+";color:var(--gold);font-size:1.4rem;font-weight:700;flex-shrink:0;line-height:1}
    .faq-item[open ] summary::after{content:"–"}
    .faq-item summary:hover{color:var(--gold-deep)}
    .faq-item p{padding:0 22px 20px;color:var(--ink-soft);font-weight:300}
    .faq-item p a{color:var(--gold-deep)}
    </style>
</head>
<body>
    <header class="top">
        <div class="brand">
            <span class="orb" aria-hidden="true"></span>
            <span>LYS STORE</span>
        </div>
        <nav>
            <a href="index.php" class="active">Tienda</a>
            <a href="#advento">Advento</a>
            <a href="blog.php">Blog</a>
            <a href="<?= STORE_URL ?>" target="_blank" rel="noopener">Marketplace ↗</a>
        </nav>
    </header>

    <section class="hero" aria-labelledby="store-title">
        <img class="hero-banner" src="assets/banner.jpg" alt="Banner de LYS Store — Boutique Selecta, con el logo del lirio dorado" width="1200" height="300">
        <div class="hero-inner">
            <p class="hero-kicker">Blog oficial · Second Life</p>
            <h1 class="hero-title" id="store-title">Novedades de <em>LYS Store</em></h1>
            <p class="hero-sub">El escaparate de la tienda fuera del mundo: aquí publicamos cada novedad que sale en el Marketplace — vestidos de gala, conjuntos para fiesta y fatpacks con HUD de colores, en malla 100% para tu avatar.</p>
            <div class="hero-meta">
                <span>100% Mesh</span>
                <span>Fatpacks</span>
                <span>HUD incluido</span>
            </div>
            <div class="hero-ctas">
                <a class="btn btn-gold" href="<?= STORE_URL ?>" target="_blank" rel="noopener">Ver la tienda en Marketplace</a>
                <a class="btn btn-ghost" href="http://maps.secondlife.com/secondlife/Zurich%20Hillside/232/117/1502" target="_blank" rel="noopener">Visitar la tienda en el mundo</a>
            </div>
        </div>
    </section>

    <main class="wrap">
        <section class="advent" id="advento" aria-label="LYS 12 Days of Christmas — Calendario de Adviento">
            <div class="advent-head">
                <p class="advent-kicker">Calendario de Adviento · 13 al 24 de diciembre de 2026</p>
                <h2>LYS <em>12 Days of Christmas</em></h2>
                <p class="advent-intro">Un regalo gratis cada día en el árbol de Adviento de la tienda: busca la esfera de tu día, tócala y llévatelo. Solo en la tienda en el mundo, en Zurich Hillside.</p>
                <div class="advent-rules">
                    <span>Gratis</span>
                    <span>Solo en su día</span>
                    <span>Uno por avatar</span>
                    <span>Solo en el mundo</span>
                </div>
            </div>

            <div class="advent-grid" id="adventGrid">
                <article class="adv-card">
                    <div class="adv-media">
                        <img src="assets/advent-13.jpg" alt="Avatar con los LYS Christmas Kitty Headphones verdes puestos: audífonos con orejas de gato en color verde" loading="lazy">
                        <button type="button" data-zoom-src="assets/advent-13.jpg" data-zoom-alt="Avatar con los LYS Christmas Kitty Headphones verdes puestos: audífonos con orejas de gato en color verde" data-zoom-cap="Día 13 · 13 de diciembre — LYS Christmas Kitty Headphones · Gratis en la tienda en el mundo" aria-label="Ampliar la foto del regalo del día 13"></button>
                        <span class="adv-day">Día 13</span>
                    </div>
                    <div class="adv-body">
                        <p class="adv-date">13 de diciembre</p>
                        <h3 class="adv-name">LYS Christmas Kitty Headphones</h3>
                        <p class="adv-detail">Verde</p>
                    </div>
                </article>

                <article class="adv-card">
                    <div class="adv-media">
                        <img src="assets/advent-14.jpg" alt="LYS Christmas Rose Choker: gargantilla roja con moño, rosas a los lados, cascabel dorado y cadenas doradas" loading="lazy">
                        <button type="button" data-zoom-src="assets/advent-14.jpg" data-zoom-alt="LYS Christmas Rose Choker: gargantilla roja con moño, rosas a los lados, cascabel dorado y cadenas doradas" data-zoom-cap="Día 14 · 14 de diciembre — LYS Christmas Rose Choker · Gratis en la tienda en el mundo" aria-label="Ampliar la foto del regalo del día 14"></button>
                        <span class="adv-day">Día 14</span>
                    </div>
                    <div class="adv-body">
                        <p class="adv-date">14 de diciembre</p>
                        <h3 class="adv-name">LYS Christmas Rose Choker</h3>
                        <p class="adv-detail">Rojo y dorado</p>
                    </div>
                </article>

                <article class="adv-card">
                    <div class="adv-media">
                        <img src="assets/lys0007.jpg" alt="Foto de la diadema de reno LYS0007 en el mundo: cuernos, orejas de venado con manchas y orejeras" loading="lazy">
                        <button type="button" data-zoom-src="assets/lys0007.jpg" data-zoom-alt="Foto de la diadema de reno LYS0007 en el mundo: cuernos, orejas de venado con manchas y orejeras" data-zoom-cap="Día 15 · 15 de diciembre — Diadema de reno LYS0007, color Rosa del HUD · Gratis en la tienda en el mundo" aria-label="Ampliar la foto del regalo del día 15"></button>
                        <span class="adv-day">Día 15</span>
                    </div>
                    <div class="adv-body">
                        <p class="adv-date">15 de diciembre</p>
                        <h3 class="adv-name">Diadema de reno LYS0007</h3>
                        <p class="adv-detail">Rosa</p>
                    </div>
                </article>

                <article class="adv-card">
                    <div class="adv-media">
                        <img src="assets/advent-16.jpg" alt="LYS Holiday Tartan Platform Boots: botas de plataforma de tartán rojo y negro con cadenas y detalles dorados" loading="lazy">
                        <button type="button" data-zoom-src="assets/advent-16.jpg" data-zoom-alt="LYS Holiday Tartan Platform Boots: botas de plataforma de tartán rojo y negro con cadenas y detalles dorados" data-zoom-cap="Día 16 · 16 de diciembre — LYS Holiday Tartan Platform Boots · Gratis en la tienda en el mundo" aria-label="Ampliar la foto del regalo del día 16"></button>
                        <span class="adv-day">Día 16</span>
                    </div>
                    <div class="adv-body">
                        <p class="adv-date">16 de diciembre</p>
                        <h3 class="adv-name">LYS Holiday Tartan Platform Boots</h3>
                        <p class="adv-detail">Tartán rojo/negro y dorado</p>
                    </div>
                </article>

                <article class="adv-card">
                    <div class="adv-media">
                        <img src="assets/lys0006.jpg" alt="Anuncio del conjunto LYS0006 a cuadros; el regalo del día 17 es la falda en color Rojo" loading="lazy">
                        <button type="button" data-zoom-src="assets/lys0006.jpg" data-zoom-alt="Anuncio del conjunto LYS0006 a cuadros; el regalo del día 17 es la falda en color Rojo" data-zoom-cap="Día 17 · 17 de diciembre — Falda LYS0006, Rojo · Gratis en la tienda en el mundo" aria-label="Ampliar la foto del regalo del día 17"></button>
                        <span class="adv-day">Día 17</span>
                    </div>
                    <div class="adv-body">
                        <p class="adv-date">17 de diciembre</p>
                        <h3 class="adv-name">Falda LYS0006</h3>
                        <p class="adv-detail">Rojo</p>
                    </div>
                </article>

                <article class="adv-card">
                    <div class="adv-media">
                        <img src="assets/advent-18.jpg" alt="Avatar con el LYS Crimson Heart Bodysuit puesto: bodysuit negro con cadena dorada y corazón rojo" loading="lazy">
                        <button type="button" data-zoom-src="assets/advent-18.jpg" data-zoom-alt="Avatar con el LYS Crimson Heart Bodysuit puesto: bodysuit negro con cadena dorada y corazón rojo" data-zoom-cap="Día 18 · 18 de diciembre — LYS Crimson Heart Bodysuit · Gratis en la tienda en el mundo" aria-label="Ampliar la foto del regalo del día 18"></button>
                        <span class="adv-day">Día 18</span>
                    </div>
                    <div class="adv-body">
                        <p class="adv-date">18 de diciembre</p>
                        <h3 class="adv-name">LYS Crimson Heart Bodysuit</h3>
                        <p class="adv-detail">Negro con corazón rojo y dorado</p>
                    </div>
                </article>

                <article class="adv-card">
                    <div class="adv-media">
                        <img src="assets/lys0006.jpg" alt="Anuncio del conjunto LYS0006 a cuadros; el regalo del día 19 es el top en color Negro" loading="lazy">
                        <button type="button" data-zoom-src="assets/lys0006.jpg" data-zoom-alt="Anuncio del conjunto LYS0006 a cuadros; el regalo del día 19 es el top en color Negro" data-zoom-cap="Día 19 · 19 de diciembre — Top LYS0006, Negro · Gratis en la tienda en el mundo" aria-label="Ampliar la foto del regalo del día 19"></button>
                        <span class="adv-day">Día 19</span>
                    </div>
                    <div class="adv-body">
                        <p class="adv-date">19 de diciembre</p>
                        <h3 class="adv-name">Top LYS0006</h3>
                        <p class="adv-detail">Negro</p>
                    </div>
                </article>

                <article class="adv-card">
                    <div class="adv-media">
                        <img src="assets/advent-20.jpg" alt="LYS Starlight Bat Plushie: peluche de murciélago morado con pentagrama dorado en la frente y un corazón rojo" loading="lazy">
                        <button type="button" data-zoom-src="assets/advent-20.jpg" data-zoom-alt="LYS Starlight Bat Plushie: peluche de murciélago morado con pentagrama dorado en la frente y un corazón rojo" data-zoom-cap="Día 20 · 20 de diciembre — LYS Starlight Bat Plushie · Gratis en la tienda en el mundo" aria-label="Ampliar la foto del regalo del día 20"></button>
                        <span class="adv-day">Día 20</span>
                    </div>
                    <div class="adv-body">
                        <p class="adv-date">20 de diciembre</p>
                        <h3 class="adv-name">LYS Starlight Bat Plushie</h3>
                        <p class="adv-detail">Morado con pentagrama dorado y corazón rojo</p>
                    </div>
                </article>

                <article class="adv-card">
                    <div class="adv-media">
                        <img src="assets/advent-21.jpg" alt="Avatar con el vestido LYS0004 en Rosa floral: fondo blanco con flores rosas y hojas verdes" loading="lazy">
                        <button type="button" data-zoom-src="assets/advent-21.jpg" data-zoom-alt="Avatar con el vestido LYS0004 en Rosa floral: fondo blanco con flores rosas y hojas verdes" data-zoom-cap="Día 21 · 21 de diciembre — Vestido LYS0004, Rosa floral · Gratis en la tienda en el mundo" aria-label="Ampliar la foto del regalo del día 21"></button>
                        <span class="adv-day">Día 21</span>
                    </div>
                    <div class="adv-body">
                        <p class="adv-date">21 de diciembre</p>
                        <h3 class="adv-name">Vestido LYS0004</h3>
                        <p class="adv-detail">Rosa floral</p>
                    </div>
                </article>

                <article class="adv-card">
                    <div class="adv-media">
                        <img src="assets/advent-22.jpg" alt="LYS Crimson Grim Reaper Plushie: peluche de la Parca con túnica roja, calaveras blancas, estrellas doradas y corazones rojos" loading="lazy">
                        <button type="button" data-zoom-src="assets/advent-22.jpg" data-zoom-alt="LYS Crimson Grim Reaper Plushie: peluche de la Parca con túnica roja, calaveras blancas, estrellas doradas y corazones rojos" data-zoom-cap="Día 22 · 22 de diciembre — LYS Crimson Grim Reaper Plushie · Gratis en la tienda en el mundo" aria-label="Ampliar la foto del regalo del día 22"></button>
                        <span class="adv-day">Día 22</span>
                    </div>
                    <div class="adv-body">
                        <p class="adv-date">22 de diciembre</p>
                        <h3 class="adv-name">LYS Crimson Grim Reaper Plushie</h3>
                        <p class="adv-detail">Rojo</p>
                    </div>
                </article>

                <article class="adv-card">
                    <div class="adv-media">
                        <img src="assets/lys0005.jpg" alt="Anuncio del vestido LYS0005 Jardín de Medianoche; el regalo del día 23 es la falda en color Negro" loading="lazy">
                        <button type="button" data-zoom-src="assets/lys0005.jpg" data-zoom-alt="Anuncio del vestido LYS0005 Jardín de Medianoche; el regalo del día 23 es la falda en color Negro" data-zoom-cap="Día 23 · 23 de diciembre — Falda LYS0005, Negro · Gratis en la tienda en el mundo" aria-label="Ampliar la foto del regalo del día 23"></button>
                        <span class="adv-day">Día 23</span>
                    </div>
                    <div class="adv-body">
                        <p class="adv-date">23 de diciembre</p>
                        <h3 class="adv-name">Falda LYS0005</h3>
                        <p class="adv-detail">Negro</p>
                    </div>
                </article>

                <article class="adv-card">
                    <div class="adv-media">
                        <img src="assets/advent-24.jpg" alt="Anuncio de LYS-0002 Chain Skirt Outfit: el conjunto completo en negro, aguamarina y rosa" loading="lazy">
                        <button type="button" data-zoom-src="assets/advent-24.jpg" data-zoom-alt="Anuncio de LYS-0002 Chain Skirt Outfit: el conjunto completo en negro, aguamarina y rosa" data-zoom-cap="Día 24 · 24 de diciembre — LYS-0002 completo · Gratis en la tienda en el mundo" aria-label="Ampliar la foto del regalo del día 24"></button>
                        <span class="adv-day">Día 24</span>
                    </div>
                    <div class="adv-body">
                        <p class="adv-date">24 de diciembre</p>
                        <h3 class="adv-name">LYS-0002 completo</h3>
                        <p class="adv-detail">El conjunto completo, de regalo de Nochebuena</p>
                    </div>
                </article>
            </div>

            <div class="advent-foot">
                <p>¿Se te pasó un día? Los regalos que no recogiste estarán a la venta después en la tienda por L$25 cada uno.</p>
                <a class="btn btn-gold" href="http://maps.secondlife.com/secondlife/Zurich%20Hillside/232/117/1502" target="_blank" rel="noopener">Ir a la tienda en Zurich Hillside</a>
            </div>
        </section>

        <div class="feed-head" id="vitrina">
            <h2>Catálogo en vivo</h2>
            <div class="rule"></div>
            <p>Lo más nuevo de la tienda, en el mismo orden en que salió en el Marketplace.</p>
        </div>

        <section aria-label="Productos de la tienda">
            <div class="filters" role="group" aria-label="Filtrar por categoría">
                <div class="filters-inner">
                    <span class="filters-label">Categorías:</span>
                    <span id="filterBtns" style="display:contents"></span>
                    <span class="filters-count" id="filterCount" aria-live="polite"></span>
                </div>
            </div>
            <div class="filters" role="group" aria-label="Filtrar por cuerpo" id="bodyFilters" hidden>
                <div class="filters-inner">
                    <span class="filters-label">Cuerpos:</span>
                    <span id="bodyFilterBtns" style="display:contents"></span>
                </div>
            </div>
            <div id="lys-store-grid" class="loading" role="list" aria-busy="true">
                <div class="spinner" aria-hidden="true"></div>
                <p>Cargando productos del Marketplace…</p>
            </div>
            <p style="text-align:center;margin-top:1rem;color:var(--muted);font-size:.85rem">
                Datos vía
                <a href="<?= RSS_URL ?>" target="_blank" rel="noopener">RSS público</a>
                · Se actualiza cada 6 horas.
            </p>
        </section>

        <section class="grupo" id="grupo" aria-labelledby="grupo-title">
            <div class="grupo-head">
                <p class="grupo-kicker">Grupo oficial · Second Life</p>
                <h2 id="grupo-title">Únete al grupo <em>LYS</em></h2>
                <p class="grupo-intro">Los miembros del grupo LYS compran en la tienda del mundo con 50% de descuento. El descuento solo aplica en el mundo: en Marketplace el precio es completo para todos.</p>
            </div>
            <ul class="grupo-benefits">
                <li><strong>LYS0006 Christmas Plaid Set:</strong> de L$150 a L$75 para miembros del grupo</li>
                <li><strong>LYS Christmas Hug Plushie:</strong> de L$200 a L$100 para miembros del grupo</li>
                <li><strong>Regalos exclusivos</strong> solo para el grupo</li>
                <li><strong>Avisos del Advent y novedades</strong> de la tienda</li>
            </ul>
            <div class="grupo-ctas">
                <a class="btn btn-gold" href="secondlife:///app/group/93e483df-4057-6535-104a-8268345540cf/about">Unirse al grupo LYS</a>
                <a class="btn btn-ghost" href="http://maps.secondlife.com/secondlife/Zurich%20Hillside/232/117/1502" target="_blank" rel="noopener">Visitar la tienda en el mundo</a>
            </div>
            <p class="grupo-note">El botón de unirse se abre dentro de Second Life.</p>
        </section>

        <section class="faq" id="preguntas" aria-labelledby="faq-title">
            <div class="faq-head">
                <h2 id="faq-title">Preguntas frecuentes</h2>
                <div class="rule"></div>
                <p>Lo que más nos preguntan las compradoras, en corto.</p>
            </div>
            <div class="faq-list">
                <details class="faq-item">
                    <summary>¿Cómo compro?</summary>
                    <p>Puedes comprar en la <a href="<?= STORE_URL ?>" target="_blank" rel="noopener">tienda del Marketplace</a> o en la <a href="http://maps.secondlife.com/secondlife/Zurich%20Hillside/232/117/1502" target="_blank" rel="noopener">tienda del mundo, en Zurich Hillside</a>. En los dos casos se paga en L$ (lindens).</p>
                </details>
                <details class="faq-item">
                    <summary>¿Cómo funciona el descuento del grupo?</summary>
                    <p>El 50% de descuento es solo para miembros del grupo LYS y solo en la tienda del mundo. En Marketplace el precio es completo para todos.</p>
                </details>
                <details class="faq-item">
                    <summary>¿Para qué cuerpos es cada prenda?</summary>
                    <p>Cada tarjeta del catálogo muestra los cuerpos para los que sirve la prenda, y arriba del catálogo tienes el filtro por cuerpo para ver solo lo que te queda.</p>
                </details>
                <details class="faq-item">
                    <summary>¿Cómo uso el HUD de colores?</summary>
                    <p>Ponte la prenda y el HUD, y toca el botón del color que quieres. Algunos productos traen un HUD por partes, con botones separados para el top, la falda y las demás piezas.</p>
                </details>
                <details class="faq-item">
                    <summary>¿Perdí mi compra, cómo la recupero?</summary>
                    <p>Las compras del Marketplace tienen reentrega automática desde tu historial de compras. Si algo falla, escríbele a MerryNM dentro de Second Life.</p>
                </details>
                <details class="faq-item">
                    <summary>¿Cómo funcionan los regalos del Advent?</summary>
                    <p>Del 13 al 24 de diciembre hay un regalo gratis cada día en el árbol de Adviento de la tienda del mundo: un regalo por avatar y solo ese día. Los regalos que se pierdan se venden después en la tienda a L$25 cada uno.</p>
                </details>
            </div>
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

        <section class="about">
            <div class="about-grid">
                <img class="about-logo" src="assets/logo-square.jpg" alt="Logo de LYS Store: un lirio multicolor dentro de un marco dorado con gemas" width="500" height="500">
                <div>
                    <h2>Sobre LYS Store</h2>
                    <p>LYS es moda femenina para Second Life: vestidos de noche elegantes y conjuntos alegres para fiesta, hechos en malla 100% con HUD de texturas para cambiar de color con un clic. Diseñamos para Maitreya, Legacy, Reborn, Perky, Waifu y NHumana.</p>
                    <p>La tienda en el mundo está en Zurich Hillside — pasa a ver la colección completa y probarte los estilos en persona.</p>
                    <div class="links">
                        <a class="btn btn-dark" href="<?= STORE_URL ?>" target="_blank" rel="noopener">Marketplace</a>
                        <a class="btn btn-ghost" href="http://maps.secondlife.com/secondlife/Zurich%20Hillside/232/117/1502" target="_blank" rel="noopener">Tienda en Zurich Hillside</a>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer>
        <div class="wrap">
            <p class="fname">LYS STORE</p>
            <p class="ftag">Boutique Selecta</p>
            <nav>
                <a href="<?= STORE_URL ?>" target="_blank" rel="noopener">Tienda en Marketplace</a>
                <a href="http://maps.secondlife.com/secondlife/Zurich%20Hillside/232/117/1502" target="_blank" rel="noopener">Tienda en el mundo</a>
                <a href="#vitrina">Catálogo en vivo</a>
                <a href="blog.php">Blog</a>
            </nav>
            <p class="fmeta">LYS Store by MerryNM · Blog actualizado el 1 de diciembre de 2026 · Second Life y L$ son marcas de Linden Lab.</p>
        </div>
    </footer>

    <div class="lightbox" id="lightbox" role="dialog" aria-modal="true" aria-label="Foto ampliada">
        <button class="lb-close" id="lbClose" aria-label="Cerrar">✕</button>
        <figure>
            <img id="lbImg" alt="">
            <figcaption id="lbCap"></figcaption>
        </figure>
    </div>

    <script>
let allItems = [];
let allCategories = ['*'];
let currentCat = '*';
let currentBody = '*';
const BODY_ORDER = ['Maitreya', 'LaraX', 'Legacy', 'Reborn', 'Kupra', 'Waifu', 'NHumana'];

async function loadProducts() {
  const grid = document.getElementById('lys-store-grid');
  const btnsEl = document.getElementById('filterBtns');
  const countEl = document.getElementById('filterCount');

  try {
    const res = await fetch('get-products.php');
    if (!res.ok) throw new Error('HTTP ' + res.status);

    const data = await res.json();
    allItems = data.items || [];
    allCategories = ['*', ...(data.categories || [])];

    // Generar chips de categorías automáticamente
    btnsEl.innerHTML = allCategories.map(cat =>
      `<button type="button" class="chip-btn" data-cat="${cat}" aria-pressed="${cat === '*' ? 'true' : 'false'}">${cat === '*' ? 'Todas' : cat}</button>`
    ).join('');

    // Eventos para los botones de filtro
    btnsEl.querySelectorAll('.chip-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        btnsEl.querySelectorAll('.chip-btn').forEach(b => b.setAttribute('aria-pressed', 'false'));
        btn.setAttribute('aria-pressed', 'true');
        filterGrid(btn.dataset.cat);
      });
    });

    // Generar chips de cuerpos automáticamente: solo los cuerpos que
    // tiene al menos un producto (los universales no crean chip).
    const bodyBtnsEl = document.getElementById('bodyFilterBtns');
    const families = BODY_ORDER.filter(f =>
      allItems.some(it => !it.universal && (it.bodies || []).includes(f))
    );
    if (families.length) {
      document.getElementById('bodyFilters').hidden = false;
      bodyBtnsEl.innerHTML = ['*', ...families].map(b =>
        `<button type="button" class="chip-btn" data-body="${b}" aria-pressed="${b === '*' ? 'true' : 'false'}">${b === '*' ? 'Todos' : b}</button>`
      ).join('');
      bodyBtnsEl.querySelectorAll('.chip-btn').forEach(btn => {
        btn.addEventListener('click', () => {
          bodyBtnsEl.querySelectorAll('.chip-btn').forEach(x => x.setAttribute('aria-pressed', 'false'));
          btn.setAttribute('aria-pressed', 'true');
          filterBody(btn.dataset.body);
        });
      });
    }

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

function updateCount(n) {
  document.getElementById('filterCount').textContent = n + (n === 1 ? ' producto' : ' productos');
}

function renderGrid(items) {
  const grid = document.getElementById('lys-store-grid');
  grid.classList.remove('loading');
  grid.removeAttribute('aria-busy');

  if (!items || items.length === 0) {
    grid.innerHTML = '<p class="empty-msg">No hay productos con estos filtros.</p>';
    updateCount(0);
    return;
  }

  grid.innerHTML = items.map(item => {
    const tags = (item.categories || []).map(c => `<span class="body-tag">${esc(c)}</span>`);
    (item.bodies || []).forEach(b => tags.push(`<span class="body-tag body-tag--body">${esc(b)}</span>`));
    if (item.universal) tags.push(`<span class="body-tag body-tag--body">Todos los cuerpos</span>`);
    const cats = tags.join('');
    const media = item.image
      ? `<img src="${esc(item.image)}" alt="${esc(item.title)}" loading="lazy">`
        + `<button type="button" data-zoom-src="${esc(item.image)}" data-zoom-alt="${esc(item.title)}" data-zoom-cap="${esc(item.title)} · ${esc(item.price || '')}" aria-label="Ampliar la foto de ${esc(item.title)}"></button>`
      : `<div class="post-media-empty"><span class="pm-code">LYS</span><span class="pm-name">${esc(item.title)}</span><span class="pm-note">Mira las fotos del producto en su página del Marketplace.</span></div>`;
    return `<article class="post" role="listitem">
      <div class="post-media">${media}</div>
      <div class="post-body">
        <p class="post-code">${esc((item.categories && item.categories[0]) || 'LYS Store')}</p>
        <h3 class="post-title">${esc(item.title)}</h3>
        ${cats ? `<div class="post-bodies">${cats}</div>` : ''}
        <div class="post-foot">
          <p class="price"><small>Precio</small>${item.price ? esc(item.price) : 'L$ ---'}</p>
          <a class="btn btn-dark" href="${esc(item.url)}" target="_blank" rel="noopener">Comprar en Marketplace</a>
        </div>
      </div>
    </article>`;
  }).join('');
  updateCount(items.length);
}

// Los dos filtros se combinan: categoría Y cuerpo a la vez.
function itemMatchesBody(item, body) {
  if (body === '*') return true;
  if (item.universal) return true; // diademas, peluches: sirven para todo
  return (item.bodies || []).includes(body);
}

function applyFilters() {
  const filtered = allItems.filter(item =>
    (currentCat === '*' || (item.categories || []).includes(currentCat)) &&
    itemMatchesBody(item, currentBody)
  );
  renderGrid(filtered);
}

function filterGrid(cat) {
  currentCat = cat;
  applyFilters();
}

function filterBody(body) {
  currentBody = body;
  applyFilters();
}

// Lightbox (fotos de la vitrina y del Advent)
const lb = document.getElementById('lightbox');
const lbImg = document.getElementById('lbImg');
const lbCap = document.getElementById('lbCap');
let lastFocus = null;

function openLb(src, alt, cap) {
  lastFocus = document.activeElement;
  lbImg.src = src;
  lbImg.alt = alt || '';
  lbCap.textContent = cap || '';
  lb.classList.add('open');
  document.getElementById('lbClose').focus();
}
function closeLb() {
  lb.classList.remove('open');
  lbImg.removeAttribute('src');
  if (lastFocus) lastFocus.focus();
}
document.addEventListener('click', function (e) {
  const b = e.target.closest('[data-zoom-src]');
  if (b) openLb(b.getAttribute('data-zoom-src'), b.getAttribute('data-zoom-alt'), b.getAttribute('data-zoom-cap'));
});
document.getElementById('lbClose').addEventListener('click', closeLb);
lb.addEventListener('click', function (e) { if (e.target === lb) closeLb(); });
document.addEventListener('keydown', function (e) {
  if (e.key === 'Escape' && lb.classList.contains('open')) closeLb();
});

// Iniciar carga al abrir la página
loadProducts();
</script>
</body>
</html>
