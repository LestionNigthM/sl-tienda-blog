<?php
require_once '../config.php';
require_once '../includes/db.php';
session_start();
if (is_admin()) { header('Location: index.php'); exit; }

// Límite de intentos: 5 fallos por IP en 15 minutos (guardado en cache/login-attempts.json)
define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_BLOCK_SECONDS', 900);
$attFile = CACHE_DIR . '/login-attempts.json';
$ipKey = hash('sha256', $_SERVER['REMOTE_ADDR'] ?? 'cli');
$attempts = [];
if (is_file($attFile)) { $attempts = json_decode((string)file_get_contents($attFile), true) ?? []; }
$now = time();
$att = $attempts[$ipKey] ?? ['count' => 0, 'first' => $now];
if ($now - (int)$att['first'] > LOGIN_BLOCK_SECONDS) { $att = ['count' => 0, 'first' => $now]; }
function save_attempts(string $file, array $attempts): void {
    if (!is_dir(CACHE_DIR)) @mkdir(CACHE_DIR, 0775, true);
    @file_put_contents($file, json_encode($attempts), LOCK_EX);
}

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ((int)$att['count'] >= LOGIN_MAX_ATTEMPTS) {
        $err = 'Demasiados intentos fallidos. Espera 15 minutos e inténtalo de nuevo.';
    } elseif (hash_equals(ADMIN_USER, $_POST['user'] ?? '') && password_verify($_POST['pass'] ?? '', ADMIN_PASS_HASH)) {
        unset($attempts[$ipKey]);
        save_attempts($attFile, $attempts);
        session_regenerate_id(true);
        $_SESSION['admin_ok'] = true;
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        header('Location: index.php');
        exit;
    } else {
        $att['count']++;
        $attempts[$ipKey] = $att;
        save_attempts($attFile, $attempts);
        $err = 'Credenciales incorrectas.';
    }
}
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Admin Login</title><link rel="stylesheet" href="../assets/style.css"></head><body><div class="login-box"><p class="login-brand">LYS STORE · Boutique Selecta</p><h1>Panel de Administración</h1><?php if ($err): ?><div class="error-box"><?= h($err) ?></div><?php endif; ?><form method="post"><label>Usuario</label><input type="text" name="user" required autofocus><label>Contraseña</label><input type="password" name="pass" required><div class="form-actions"><button class="btn btn-primary" type="submit" style="width:100%">Entrar</button></div></form><p style="margin-top:1rem;text-align:center;font-size:.8rem;color:var(--muted)"><a href="../index.php#vitrina">← Volver a la tienda</a></p></div></body></html>
