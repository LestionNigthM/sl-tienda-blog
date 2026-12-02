<?php
require_once '../config.php';
require_once '../includes/db.php';
session_start();
if (is_admin()) { header('Location: index.php'); exit; }
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') { if (hash_equals(ADMIN_USER, $_POST['user'] ?? '') && hash_equals(ADMIN_PASS, $_POST['pass'] ?? '')) { session_regenerate_id(true); $_SESSION['admin_ok'] = true; header('Location: index.php'); exit; } $err = 'Credenciales incorrectas.'; }
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Admin Login</title><link rel="stylesheet" href="../assets/style.css"></head><body><div class="login-box"><h1>Panel de Administración</h1><?php if ($err): ?><div class="error-box"><?= h($err) ?></div><?php endif; ?><form method="post"><label>Usuario</label><input type="text" name="user" required autofocus><label>Contraseña</label><input type="password" name="pass" required><div class="form-actions"><button class="btn btn-primary" type="submit" style="width:100%">Entrar</button></div></form><p style="margin-top:1rem;text-align:center;font-size:.8rem;color:var(--muted)"><a href="../index.php#vitrina">← Volver a la tienda</a></p></div></body></html>
