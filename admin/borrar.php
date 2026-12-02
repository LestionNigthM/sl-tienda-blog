<?php
require_once '../config.php';
require_once '../includes/db.php';
session_start();
if (!is_admin()) { header('Location: login.php'); exit; }
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
if ($id > 0) { delete_post($id); header('Location: index.php?msg=' . urlencode('Entrada eliminada')); exit; }
header('Location: index.php');
exit;
