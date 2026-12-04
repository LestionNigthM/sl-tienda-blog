<?php
require_once '../config.php';
require_once '../includes/db.php';
session_start();
if (!is_admin()) { header('Location: login.php'); exit; }

// Editor de precios.json desde el panel: Javier pone el precio en L$ por
// producto, sin tocar el JSON a mano. El precio que pongas aquí es el que
// muestra la vitrina; si un producto no está en la lista, el sitio muestra
// "L$ ---". Al guardar, el cambio se ve en el sitio sin tocar nada más.
$path = ROOT . '/precios.json';
$cuerposPath = ROOT . '/cuerpos.json';

function precios_leer(string $path): array {
    $raw = is_file($path) ? (string)file_get_contents($path) : '';
    $d = json_decode($raw, true);
    return is_array($d) ? $d : [];
}

function cuerpos_nombres(string $path): array {
    $raw = is_file($path) ? (string)file_get_contents($path) : '';
    $d = json_decode($raw, true);
    if (!is_array($d)) return [];
    $nombres = [];
    foreach ($d as $id => $p) {
        if ($id === '_nota' || !is_array($p)) continue;
        $nombres[(string)$id] = (string)($p['nombre'] ?? '');
    }
    return $nombres;
}

// Normaliza lo escrito como precio a "L$ NNN" o devuelve '' si no es válido.
// Acepta "150", "L$ 150" o "L$150".
function precio_normalizar(string $s): string {
    $n = preg_replace('/[^0-9]/', '', $s);
    if ($n === '' || $n === null) return '';
    $n = ltrim($n, '0');
    if ($n === '') $n = '0';
    if (strlen($n) > 6) return '';
    return 'L$ ' . $n;
}

function precio_numero(string $s): string {
    return preg_replace('/[^0-9]/', '', $s) ?? '';
}

// Valida lo enviado y devuelve [precios, error]. $precios: id => "L$ NNN".
function precios_parsear(array $entrada, array $borrar, array $nuevo): array {
    $salida = [];
    foreach ($entrada as $id => $p) {
        $id = (string)$id;
        if (!ctype_digit($id)) return [[], "ID inválido: $id."];
        if (in_array($id, $borrar, true)) continue;
        if (!is_array($p)) return [[], "Datos inválidos para el producto $id."];
        $precio = precio_normalizar((string)($p['precio'] ?? ''));
        if ($precio === '') return [[], "El precio del producto $id debe ser un número en L$ (ej. 150)."];
        $salida[$id] = $precio;
    }
    $nid = trim((string)($nuevo['id'] ?? ''));
    $nprecio = (string)($nuevo['precio'] ?? '');
    if ($nid !== '' || $nprecio !== '') {
        if (!ctype_digit($nid)) return [[], 'El ID del producto nuevo debe ser solo números (el de la ficha del Marketplace).'];
        if (isset($salida[$nid])) return [[], "El ID $nid ya tiene precio en la lista."];
        $precio = precio_normalizar($nprecio);
        if ($precio === '') return [[], 'El precio del producto nuevo debe ser un número en L$ (ej. 150).'];
        $salida[$nid] = $precio;
    }
    return [$salida, ''];
}

$err = '';
$precios = precios_leer($path);
$nombres = cuerpos_nombres($cuerposPath);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    [$productos, $err] = precios_parsear($_POST['prod'] ?? [], $_POST['borrar'] ?? [], $_POST['nuevo'] ?? []);
    if ($err === '') {
        uksort($productos, fn($a, $b) => (int)$a <=> (int)$b);
        $json = json_encode($productos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            $err = 'No se pudo generar el archivo.';
        } else {
            $tmp = $path . '.tmp';
            if (@file_put_contents($tmp, $json . "\n") === false || !@rename($tmp, $path)) {
                $err = 'No se pudo guardar precios.json (revisa los permisos del archivo).';
                @unlink($tmp);
            } else {
                header('Location: precios.php?msg=' . urlencode('Precios guardados.'));
                exit;
            }
        }
    }
    // Si hubo error, el formulario se vuelve a mostrar con lo enviado.
    $precios = $productos;
}
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Admin · Precios</title><link rel="stylesheet" href="../assets/style.css"></head><body><header class="top"><div class="brand"><span class="orb"></span><span>LYS STORE</span></div><nav><a href="index.php">Entradas</a><a href="nuevo.php">Nueva</a><a href="comentarios.php">Comentarios</a><a href="cuerpos.php">Cuerpos</a><a href="precios.php" class="active">Precios</a><a href="../index.php#vitrina" target="_blank">Ver sitio</a><a href="logout.php">Salir</a></nav></header><main><div class="admin-wrap"><div class="admin-head"><h1 style="font-family:var(--font-display);font-size:1.5rem">Precios (L$)</h1><a class="btn btn-ghost btn-sm" href="../index.php#vitrina" target="_blank">Ver vitrina en el sitio</a></div><p style="color:var(--muted);margin-bottom:1.5rem">El precio que pongas aquí es el que muestra la vitrina. El <strong>ID</strong> es el número de la ficha del Marketplace (el que sale en la dirección del producto). Si un producto no está en la lista, el sitio muestra <strong>L$ ---</strong>.</p><?php if (isset($_GET['msg'])): ?><div class="error-box" style="background:rgba(94,232,164,.1);border-color:var(--verde);color:var(--verde);margin-bottom:1rem"><?= h($_GET['msg']) ?></div><?php endif; ?><?php if ($err): ?><div class="error-box" style="margin-bottom:1rem"><?= h($err) ?></div><?php endif; ?><form method="post" id="form-precios"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><table class="admin-table"><thead><tr><th>Producto</th><th>ID</th><th>Precio (L$)</th><th>Eliminar</th></tr></thead><tbody><?php foreach ($precios as $id => $precio): ?><tr><td><strong><?= h($nombres[(string)$id] ?? '') !== '' ? $nombres[(string)$id] : 'Sin nombre' ?></strong><?php if (!isset($nombres[(string)$id])): ?><br><small style="color:var(--ambar)">No está en cuerpos.json</small><?php endif; ?></td><td><code><?= h((string)$id) ?></code></td><td><input type="text" name="prod[<?= h((string)$id) ?>][precio]" value="<?= h(precio_numero((string)$precio)) ?>" inputmode="numeric" pattern="[0-9]*" maxlength="6" style="width:6.5rem" aria-label="Precio en L$ para <?= h((string)$id) ?>"> L$</td><td><label class="check" style="margin-top:0"><input type="checkbox" name="borrar[]" value="<?= h((string)$id) ?>" class="del"> Borrar</label></td></tr><?php endforeach; ?><?php if (!$precios): ?><tr><td colspan="4" style="text-align:center;color:var(--muted);padding:2rem">Aún no hay precios.</td></tr><?php endif; ?></tbody></table><fieldset style="border:1px dashed var(--gold);border-radius:var(--radius);padding:1rem 1.2rem;margin:1.2rem 0"><legend style="font-weight:700;padding:0 .4rem">+ Agregar precio</legend><label>ID de Marketplace *</label><input type="text" name="nuevo[id]" inputmode="numeric" pattern="[0-9]*" placeholder="Ej. 28906614" style="width:100%"><label>Precio (L$) *</label><input type="text" name="nuevo[precio]" inputmode="numeric" pattern="[0-9]*" maxlength="6" placeholder="Ej. 150" style="width:100%"></fieldset><div class="form-actions"><button class="btn btn-primary" type="submit">Guardar precios</button><a class="btn btn-ghost" href="index.php">Cancelar</a></div></form></div></main><script>
document.getElementById('form-precios').addEventListener('submit', function(e){
  if (document.querySelector('.del:checked') && !confirm('¿Borrar los precios marcados? No se puede deshacer.')) e.preventDefault();
});
</script></body></html>
