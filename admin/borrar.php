<?php
require_once '../config.php';
require_once '../includes/db.php';
session_start();
if (!is_admin()) { header('Location: login.php'); exit; }
// Borrar SOLO por POST con token CSRF (nunca por GET)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php'); exit; }
csrf_check();
$id = (int)($_POST['id'] ?? 0);
if ($id > 0) { delete_post($id); header('Location: index.php?msg=' . urlencode('Entrada eliminada')); exit; }
header('Location: index.php');
exit;
