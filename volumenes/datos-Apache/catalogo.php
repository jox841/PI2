<?php
require __DIR__ . '/config.php';
require __DIR__ . '/layout.php';
$pdo = db();

$seccion = in_array($_GET['seccion'] ?? '', ['ofertas', 'novedades'], true) ? $_GET['seccion'] : '';
$cats = $pdo->query("SELECT DISTINCT categoria FROM productos")->fetchAll(PDO::FETCH_COLUMN);
$cat = in_array($_GET['categoria'] ?? '', $cats, true) ? $_GET['categoria'] : '';
$q = trim((string)($_GET['q'] ?? ''));
$ordenes = [
    'nombre'      => 'nombre ASC',
    'precio_asc'  => 'COALESCE(precio_oferta, precio) ASC',
    'precio_desc' => 'COALESCE(precio_oferta, precio) DESC',
    'nuevos'      => 'creado DESC, id DESC',
];
$orden = array_key_exists($_GET['orden'] ?? '', $ordenes) ? $_GET['orden'] : 'nombre';

$where = []; $par = [];
if ($seccion === 'ofertas')   $where[] = 'precio_oferta IS NOT NULL';
if ($seccion === 'novedades') $where[] = 'novedad = 1';
if ($cat !== '') { $where[] = 'categoria = ?'; $par[] = $cat; }
if ($q !== '')   { $where[] = '(nombre LIKE ? OR descripcion LIKE ?)'; $par[] = "%$q%"; $par[] = "%$q%"; }

$sql = 'SELECT * FROM productos' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY ' . $ordenes[$orden];
$st = $pdo->prepare($sql); $st->execute($par);
$productos = $st->fetchAll();

$titulo = $q !== '' ? "Resultados para «$q»" : ($seccion === 'ofertas' ? 'Ofertas' : ($seccion === 'novedades' ? 'Novedades' : ($cat !== '' ? $cat : 'Todos los instrumentos')));

cabecera($titulo); ?>
<div class="titulo-seccion">
  <h1><?= e($titulo) ?> <small>(<?= count($productos) ?>)</small></h1>
  <form method="get" class="orden">
    <?php foreach (['seccion' => $seccion, 'categoria' => $cat, 'q' => $q] as $k => $v): if ($v !== ''): ?>
      <input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>">
    <?php endif; endforeach; ?>
    <label>Ordenar
      <select name="orden" onchange="this.form.submit()">
        <option value="nombre" <?= $orden === 'nombre' ? 'selected' : '' ?>>Nombre</option>
        <option value="precio_asc" <?= $orden === 'precio_asc' ? 'selected' : '' ?>>Precio: menor a mayor</option>
        <option value="precio_desc" <?= $orden === 'precio_desc' ? 'selected' : '' ?>>Precio: mayor a menor</option>
        <option value="nuevos" <?= $orden === 'nuevos' ? 'selected' : '' ?>>Más nuevos</option>
      </select>
    </label>
    <noscript><button class="boton" type="submit">Aplicar</button></noscript>
  </form>
</div>
<?php if (!$productos): ?><p>No hay productos que coincidan.</p><?php endif; ?>
<div class="rejilla"><?php foreach ($productos as $p) tarjeta($p); ?></div>
<?php pie();
