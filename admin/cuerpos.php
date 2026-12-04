<?php
require_once '../config.php';
require_once '../includes/db.php';
session_start();
if (!is_admin()) { header('Location: login.php'); exit; }

// Editor de cuerpos.json desde el panel: Javier marca con casillas para qué
// cuerpos sirve cada prenda, sin tocar el JSON a mano. Al guardar, el filtro
// por cuerpo se actualiza solo (get-products.php invalida el caché por el hash
// del archivo). Si el JSON quedara roto, el filtro ignora el archivo y usa el
// scraper, así que un error aquí nunca tumba el blog.
$CUERPOS = ['Maitreya', 'LaraX', 'Legacy', 'Reborn', 'Kupra', 'Waifu', 'NHumana'];
$VARIANTES = ['Petite', 'Perky', 'Juicy'];
$NOTA = "Claves = ID numérico del producto en el Marketplace (el mismo que usa precios.json). Si un producto está aquí, estos datos mandan sobre lo que extrae el scraper. 'universal' = sirve para todos los cuerpos (accesorios, peluches). 'variants' son variantes (Petite, Perky) y no crean filtro propio.";
$path = ROOT . '/cuerpos.json';

function cuerpos_leer(string $path): array {
    $raw = is_file($path) ? (string)file_get_contents($path) : '';
    $d = json_decode($raw, true);
    return is_array($d) ? $d : [];
}

// Valida lo enviado y devuelve [productos, error]. $productos lleva la misma
// forma que cuerpos.json (sin _nota): id => bodies/nombre/universal/variants.
function cuerpos_parsear(array $entrada, array $borrar, array $nuevo, array $CUERPOS, array $VARIANTES): array {
    $salida = [];
    foreach ($entrada as $id => $p) {
        $id = (string)$id;
        if (!ctype_digit($id)) return [[], "ID inválido: $id."];
        if (in_array($id, $borrar, true)) continue;
        if (!is_array($p)) return [[], "Datos inválidos para el producto $id."];
        $nombre = trim((string)($p['nombre'] ?? ''));
        if ($nombre === '' || mb_strlen($nombre, 'UTF-8') > 120) return [[], "El nombre del producto $id no puede estar vacío (máx. 120 caracteres)."];
        $universal = !empty($p['universal']);
        $salida[$id] = [
            'bodies' => $universal ? [] : array_values(array_intersect((array)($p['bodies'] ?? []), $CUERPOS)),
            'nombre' => $nombre,
            'universal' => $universal,
            'variants' => array_values(array_intersect((array)($p['variants'] ?? []), $VARIANTES)),
        ];
    }
    $nid = trim((string)($nuevo['id'] ?? ''));
    $nnombre = trim((string)($nuevo['nombre'] ?? ''));
    if ($nid !== '' || $nnombre !== '' || !empty($nuevo['bodies']) || !empty($nuevo['variants']) || !empty($nuevo['universal'])) {
        if (!ctype_digit($nid)) return [[], 'El ID del producto nuevo debe ser solo números (el de la ficha del Marketplace).'];
        if (isset($salida[$nid])) return [[], "El ID $nid ya existe en la lista."];
        if ($nnombre === '') return [[], 'El producto nuevo necesita nombre.'];
        $universal = !empty($nuevo['universal']);
        $salida[$nid] = [
            'bodies' => $universal ? [] : array_values(array_intersect((array)($nuevo['bodies'] ?? []), $CUERPOS)),
            'nombre' => $nnombre,
            'universal' => $universal,
            'variants' => array_values(array_intersect((array)($nuevo['variants'] ?? []), $VARIANTES)),
        ];
    }
    return [$salida, ''];
}

$err = '';
$datos = cuerpos_leer($path);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    [$productos, $err] = cuerpos_parsear($_POST['prod'] ?? [], $_POST['borrar'] ?? [], $_POST['nuevo'] ?? [], $CUERPOS, $VARIANTES);
    if ($err === '') {
        uksort($productos, fn($a, $b) => (int)$a <=> (int)$b);
        $final = ['_nota' => $datos['_nota'] ?? $NOTA] + $productos;
        $json = json_encode($final, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            $err = 'No se pudo generar el archivo.';
        } else {
            $tmp = $path . '.tmp';
            if (@file_put_contents($tmp, $json . "\n") === false || !@rename($tmp, $path)) {
                $err = 'No se pudo guardar cuerpos.json (revisa los permisos del archivo).';
                @unlink($tmp);
            } else {
                header('Location: cuerpos.php?msg=' . urlencode('Cuerpos guardados. El filtro se actualiza solo.'));
                exit;
            }
        }
    }
    // Si hubo error, el formulario se vuelve a mostrar con lo enviado.
    $datos = ['_nota' => $datos['_nota'] ?? $NOTA] + $productos;
}
$productos = $datos;
unset($productos['_nota']);
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Admin · Cuerpos</title><link rel="stylesheet" href="../assets/style.css"></head><body><header class="top"><div class="brand"><span class="orb"></span><span>LYS STORE</span></div><nav><a href="index.php">Entradas</a><a href="nuevo.php">Nueva</a><a href="comentarios.php">Comentarios</a><a href="cuerpos.php" class="active">Cuerpos</a><a href="precios.php">Precios</a><a href="../index.php#vitrina" target="_blank">Ver sitio</a><a href="logout.php">Salir</a></nav></header><main><div class="admin-wrap"><div class="admin-head"><h1 style="font-family:var(--font-display);font-size:1.5rem">Cuerpos por producto</h1><a class="btn btn-ghost btn-sm" href="../index.php#vitrina" target="_blank">Ver filtro en el sitio</a></div><p style="color:var(--muted);margin-bottom:1.5rem">Marca con casillas para qué cuerpos sirve cada prenda. El <strong>ID</strong> es el número de la ficha del Marketplace (el que sale en la dirección del producto). Al guardar, el filtro por cuerpo se actualiza solo. Si una prenda sirve para todos los cuerpos (accesorios, peluches), marca <strong>Universal</strong> y no hace falta marcar cuerpos.</p><?php if (isset($_GET['msg'])): ?><div class="error-box" style="background:rgba(94,232,164,.1);border-color:var(--verde);color:var(--verde);margin-bottom:1rem"><?= h($_GET['msg']) ?></div><?php endif; ?><?php if ($err): ?><div class="error-box" style="margin-bottom:1rem"><?= h($err) ?></div><?php endif; ?><form method="post" id="form-cuerpos"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><?php foreach ($productos as $id => $p): ?><fieldset style="border:1px solid var(--line);border-radius:var(--radius);padding:1rem 1.2rem;margin-bottom:1.2rem"><legend style="font-weight:700;padding:0 .4rem"><?= h($p['nombre'] ?? '') ?> <span style="color:var(--muted);font-weight:400">· ID <?= h((string)$id) ?></span></legend><label>Nombre</label><input type="text" name="prod[<?= h((string)$id) ?>][nombre]" value="<?= h($p['nombre'] ?? '') ?>" maxlength="120" style="width:100%"><label class="check"><input type="checkbox" name="prod[<?= h((string)$id) ?>][universal]" value="1" data-universal <?= !empty($p['universal']) ? 'checked' : '' ?>> Universal (sirve para todos los cuerpos)</label><label>Cuerpos</label><div style="display:flex;flex-wrap:wrap;gap:.4rem .9rem"><?php foreach ($CUERPOS as $c): ?><label class="check" style="margin-top:0"><input type="checkbox" name="prod[<?= h((string)$id) ?>][bodies][]" value="<?= h($c) ?>" data-body <?= in_array($c, (array)($p['bodies'] ?? []), true) ? 'checked' : '' ?>> <?= h($c) ?></label><?php endforeach; ?></div><label>Variantes</label><div style="display:flex;flex-wrap:wrap;gap:.4rem .9rem"><?php foreach ($VARIANTES as $v): ?><label class="check" style="margin-top:0"><input type="checkbox" name="prod[<?= h((string)$id) ?>][variants][]" value="<?= h($v) ?>" <?= in_array($v, (array)($p['variants'] ?? []), true) ? 'checked' : '' ?>> <?= h($v) ?></label><?php endforeach; ?></div><label class="check" style="color:var(--magenta)"><input type="checkbox" name="borrar[]" value="<?= h((string)$id) ?>" class="del"> Eliminar este producto del filtro</label></fieldset><?php endforeach; ?><?php if (!$productos): ?><p style="color:var(--muted);text-align:center;padding:1rem">Aún no hay productos en el filtro.</p><?php endif; ?><fieldset style="border:1px dashed var(--gold);border-radius:var(--radius);padding:1rem 1.2rem;margin-bottom:1.2rem"><legend style="font-weight:700;padding:0 .4rem">+ Agregar producto</legend><label>ID de Marketplace *</label><input type="text" name="nuevo[id]" inputmode="numeric" pattern="[0-9]*" placeholder="Ej. 28906614" style="width:100%"><label>Nombre *</label><input type="text" name="nuevo[nombre]" maxlength="120" placeholder="Ej. LYS0010 Nombre del producto" style="width:100%"><label class="check"><input type="checkbox" name="nuevo[universal]" value="1" data-universal> Universal (sirve para todos los cuerpos)</label><label>Cuerpos</label><div style="display:flex;flex-wrap:wrap;gap:.4rem .9rem"><?php foreach ($CUERPOS as $c): ?><label class="check" style="margin-top:0"><input type="checkbox" name="nuevo[bodies][]" value="<?= h($c) ?>" data-body> <?= h($c) ?></label><?php endforeach; ?></div><label>Variantes</label><div style="display:flex;flex-wrap:wrap;gap:.4rem .9rem"><?php foreach ($VARIANTES as $v): ?><label class="check" style="margin-top:0"><input type="checkbox" name="nuevo[variants][]" value="<?= h($v) ?>"> <?= h($v) ?></label><?php endforeach; ?></div></fieldset><div class="form-actions"><button class="btn btn-primary" type="submit">Guardar cuerpos</button><a class="btn btn-ghost" href="index.php">Cancelar</a></div></form></div></main><script>
document.querySelectorAll('[data-universal]').forEach(function(u){
  var box = u.closest('fieldset');
  var bodies = box.querySelectorAll('[data-body]');
  function sync(){ bodies.forEach(function(b){ b.disabled = u.checked; }); }
  u.addEventListener('change', sync); sync();
});
document.getElementById('form-cuerpos').addEventListener('submit', function(e){
  if (document.querySelector('.del:checked') && !confirm('¿Borrar los productos marcados? No se puede deshacer.')) e.preventDefault();
});
</script></body></html>
