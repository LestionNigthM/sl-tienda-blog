<?php
require_once 'config.php';
require_once 'includes/db.php';
$slug = $_GET['slug'] ?? '';
try {
    $post = $slug ? get_post_by_slug($slug) : null;
} catch (Throwable $e) {
    error_log('post.php: ' . $e->getMessage());
    $post = null;
}
if (!$post) { http_response_code(404); echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Entrada no encontrada · LYS Store</title><link rel="stylesheet" href="assets/style.css"></head><body><main style="padding:4rem 1rem;text-align:center;max-width:560px;margin:0 auto"><h1 style="font-family:var(--font-display);font-size:2rem;margin-bottom:1rem">Entrada no encontrada</h1><p style="color:var(--muted);margin-bottom:2rem">Es posible que se haya movido o que el enlace esté incompleto.</p><a class="btn btn-gold" href="blog.php">← Volver al blog</a></main></body></html>'; exit; }
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_comment') { header('Content-Type: application/json; charset=utf-8'); $author = trim($_POST['author'] ?? ''); $email = trim($_POST['email'] ?? ''); $content = trim($_POST['content'] ?? ''); $hp = $_POST['hp_field'] ?? ''; if ($hp !== '' || $author === '' || $email === '' || $content === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($author, 'UTF-8') > 80 || mb_strlen($email, 'UTF-8') > 120 || mb_strlen($content, 'UTF-8') > 3000) { http_response_code(400); echo json_encode(['ok' => false, 'msg' => 'Datos inválidos.']); exit; } try { $pdo = db(); $ipHash = hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? 'cli') . 'salt-coment-' . date('Y-m-d')); $cnt = $pdo->prepare("SELECT COUNT(*) FROM comments WHERE ip_hash = ? AND created_at > datetime('now', '-1 hour')"); $cnt->execute([$ipHash]); if ((int)$cnt->fetchColumn() >= 3) { http_response_code(429); echo json_encode(['ok' => false, 'msg' => 'Demasiados comentarios. Intenta más tarde.']); exit; } $id = add_comment($post['id'], $author, $email, $content); } catch (Throwable $e) { error_log('post.php: ' . $e->getMessage()); http_response_code(500); echo json_encode(['ok' => false, 'msg' => 'Error guardando el comentario. Inténtalo más tarde.']); exit; } echo json_encode(['ok' => true, 'msg' => 'Comentario enviado. Será visible tras moderación.', 'id' => $id]); exit; }
try {
    $comments = get_approved_comments($post['id']);
} catch (Throwable $e) {
    error_log('post.php: ' . $e->getMessage());
    $comments = [];
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light dark">
    <title><?= h($post['title']) ?> · LYS Store</title>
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

    <main>
        <article class="post-single">
            <nav class="breadcrumb">
                <a href="blog.php">Blog</a>
                <span>›</span>
                <a href="blog.php?cat=<?= urlencode($post['category']) ?>"><?= h($post['category']) ?></a>
                <span>›</span>
                <span><?= h($post['title']) ?></span>
            </nav>
            <header>
                <div class="meta">
                    <span class="chip chip-blog"><?= h($post['category']) ?></span>
                    <time><?= date('d M Y', strtotime($post['created_at'])) ?></time>
                </div>
                <h1><?= h($post['title']) ?></h1>
            </header>
            <?php if ($post['image']): ?>
                <figure class="cover">
                    <img src="<?= h($post['image']) ?>" alt="<?= h($post['title']) ?>">
                </figure>
            <?php endif; ?>
            <div class="content"><?= $post['content'] ?></div>

            <section id="comments" style="margin-top:4rem;padding-top:2rem;border-top:1px solid var(--line-soft)">
                <h2 style="font-family:var(--font-display);font-size:1.5rem;margin-bottom:1.5rem">Comentarios <span style="font-size:1rem;font-weight:400;color:var(--muted)">(<?= count($comments) ?>)</span></h2>
                <ul id="comments-list" style="list-style:none;padding:0;margin:0 0 2rem">
                    <?php if ($comments): foreach ($comments as $c): ?>
                        <li style="background:var(--panel);border:1px solid var(--line-soft);border-radius:var(--radius);padding:1.2rem;margin-bottom:1rem">
                            <div style="display:flex;gap:.8rem;align-items:flex-start">
                                <div style="width:40px;height:40px;border-radius:50%;background:linear-gradient(135deg,var(--gold-bright),var(--gold-deep));display:flex;align-items:center;justify-content:center;font-weight:700;color:#1d1607;font-size:1.1rem;flex-shrink:0"><?= mb_strtoupper(mb_substr($c['author'], 0, 1, 'UTF-8'), 'UTF-8') ?></div>
                                <div style="flex:1">
                                    <div style="display:flex;gap:.8rem;align-items:center;flex-wrap:wrap;margin-bottom:.4rem">
                                        <strong><?= h($c['author']) ?></strong>
                                        <time style="font-size:.8rem;color:var(--muted)"><?= date('d M Y H:i', strtotime($c['created_at'])) ?></time>
                                    </div>
                                    <div style="color:var(--txt);line-height:1.7"><?= nl2br(h($c['content'])) ?></div>
                                </div>
                            </div>
                        </li>
                    <?php endforeach; else: ?>
                        <li style="color:var(--muted);text-align:center;padding:2rem">No hay comentarios aún. ¡Sé el primero!</li>
                    <?php endif; ?>
                </ul>

                <h3 style="font-family:var(--font-display);font-size:1.2rem;margin-bottom:1rem">Deja tu comentario</h3>
                <form id="comment-form" class="form-box" style="max-width:100%;padding:1.5rem">
                    <input type="checkbox" name="hp_field" id="hp_field" tabindex="-1" autocomplete="off" style="display:none">
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1rem;margin-bottom:1rem">
                        <div>
                            <label for="c_author">Nombre *</label>
                            <input type="text" id="c_author" name="author" required maxlength="80" style="width:100%;padding:.7rem 1rem;border-radius:var(--radius-sm);border:1px solid var(--line);background:var(--bg-2);color:var(--txt);font-family:var(--font-body);font-size:.95rem">
                        </div>
                        <div>
                            <label for="c_email">Email * (no se publica)</label>
                            <input type="email" id="c_email" name="email" required maxlength="120" style="width:100%;padding:.7rem 1rem;border-radius:var(--radius-sm);border:1px solid var(--line);background:var(--bg-2);color:var(--txt);font-family:var(--font-body);font-size:.95rem">
                        </div>
                    </div>
                    <div style="margin-bottom:1rem">
                        <label for="c_content">Comentario *</label>
                        <textarea id="c_content" name="content" required rows="5" maxlength="3000" style="width:100%;padding:.7rem 1rem;border-radius:var(--radius-sm);border:1px solid var(--line);background:var(--bg-2);color:var(--txt);font-family:var(--font-body);font-size:.95rem;resize:vertical"></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary" id="c_submit">Enviar para moderación</button>
                    <span id="c_msg" style="margin-left:1rem;font-size:.9rem;color:var(--muted)"></span>
                </form>
            </section>

            <hr style="margin:3rem 0;border-color:var(--line-soft)">
            <a href="blog.php" class="btn btn-ghost">← Volver al blog</a>
        </article>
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

    <script>
document.getElementById('comment-form').addEventListener('submit', async function(e){
  e.preventDefault();
  const form = this;
  const btn = document.getElementById('c_submit');
  const msg = document.getElementById('c_msg');
  btn.disabled = true;
  btn.textContent = 'Enviando…';
  msg.textContent = '';
  const fd = new FormData(form);
  fd.append('action', 'add_comment');
  try {
    const res = await fetch('', {method: 'POST', body: fd});
    const data = await res.json();
    if (data.ok) {
      msg.style.color = 'var(--verde)';
      msg.textContent = data.msg;
      form.reset();
    } else {
      msg.style.color = 'var(--magenta)';
      msg.textContent = data.msg || 'Error desconocido';
    }
  } catch (err) {
    msg.style.color = 'var(--magenta)';
    msg.textContent = 'Error de red: ' + err.message;
  } finally {
    btn.disabled = false;
    btn.textContent = 'Enviar para moderación';
  }
});
</script>
</body>
</html>
