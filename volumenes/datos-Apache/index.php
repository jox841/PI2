<?php
require __DIR__ . '/config.php';
require __DIR__ . '/layout.php';
$pdo = db();

$novedades = $pdo->query("SELECT * FROM productos WHERE novedad = 1 ORDER BY creado DESC, id DESC LIMIT 4")->fetchAll();
$ofertas   = $pdo->query("SELECT * FROM productos WHERE precio_oferta IS NOT NULL ORDER BY (precio - precio_oferta) / precio DESC LIMIT 4")->fetchAll();
$cats      = $pdo->query("SELECT categoria, COUNT(*) AS n FROM productos GROUP BY categoria ORDER BY categoria")->fetchAll();

cabecera('Inicio'); ?>
<section class="portada">
  <h1>Instrumentos para tocar hoy mismo</h1>
  <p>Cuerda, teclado, percusión y viento. Crea tu cuenta, llena tu carrito y sigue tus pedidos.</p>
</section>

<h2>Categorías</h2>
<div class="categorias">
  <?php foreach ($cats as $c): ?>
    <a href="catalogo.php?categoria=<?= urlencode($c['categoria']) ?>"><strong><?= e($c['categoria']) ?></strong><span><?= (int)$c['n'] ?> productos</span></a>
  <?php endforeach; ?>
</div>

<div class="titulo-seccion"><h2>Novedades</h2><a href="catalogo.php?seccion=novedades">Ver todas</a></div>
<div class="rejilla"><?php foreach ($novedades as $p) tarjeta($p); ?></div>

<div class="titulo-seccion"><h2>Ofertas</h2><a href="catalogo.php?seccion=ofertas">Ver todas</a></div>
<div class="rejilla"><?php foreach ($ofertas as $p) tarjeta($p); ?></div>
<?php pie();
