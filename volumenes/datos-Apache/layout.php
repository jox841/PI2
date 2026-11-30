<?php
function cabecera(string $titulo): void {
    $u = usuario_actual();
    $n = $u ? carrito_cuenta((int)$u['id']) : 0;
    $cats = db()->query("SELECT DISTINCT categoria FROM productos ORDER BY categoria")->fetchAll(PDO::FETCH_COLUMN);
    $f = flash(); ?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titulo) ?> · Compás y Cuerda</title>
<link rel="stylesheet" href="estilo.css">
</head>
<body>
<header>
  <div class="ancho barra">
    <a class="marca" href="index.php">Compás y Cuerda</a>
    <form class="buscador" action="catalogo.php" method="get" role="search">
      <input type="search" name="q" placeholder="Buscar instrumentos" aria-label="Buscar" value="<?= e($_GET['q'] ?? '') ?>">
      <button class="boton" type="submit">Buscar</button>
    </form>
    <nav>
      <a href="carrito.php">Carrito (<?= $n ?>)</a>
      <?php if ($u): ?>
        <a href="pedidos.php">Pedidos</a>
        <a href="cuenta.php">Hola, <?= e($u['nombre']) ?></a>
      <?php else: ?>
        <a href="login.php">Entrar</a>
        <a class="boton" href="registro.php">Crear cuenta</a>
      <?php endif; ?>
    </nav>
  </div>
  <div class="barra2"><div class="ancho">
    <a href="catalogo.php">Todo</a>
    <a href="catalogo.php?seccion=novedades">Novedades</a>
    <a href="catalogo.php?seccion=ofertas">Ofertas</a>
    <?php foreach ($cats as $c): ?><a href="catalogo.php?categoria=<?= urlencode($c) ?>"><?= e($c) ?></a><?php endforeach; ?>
  </div></div>
</header>
<main class="ancho">
<?php if ($f): ?><p class="aviso <?= e($f[1]) ?>" role="status"><?= e($f[0]) ?></p><?php endif; ?>
<?php }

function pie(): void { ?>
</main>
<footer><div class="ancho">Compás y Cuerda · Instrumentos musicales · Calle del Compás 8, Valencia</div></footer>
</body>
</html>
<?php }

function tarjeta(array $p): void {
    $of = $p['precio_oferta'] !== null;
    $volver = ltrim($_SERVER['REQUEST_URI'] ?? 'index.php', '/'); ?>
<article class="tarjeta">
  <div class="etiquetas">
    <?php if ($of): ?><span class="etq oferta">-<?= (int)round(100 - 100 * (float)$p['precio_oferta'] / (float)$p['precio']) ?>%</span><?php endif; ?>
    <?php if ((int)$p['novedad'] === 1): ?><span class="etq nuevo">Novedad</span><?php endif; ?>
  </div>
  <p class="categoria"><?= e($p['categoria']) ?></p>
  <h3><?= e($p['nombre']) ?></h3>
  <p class="desc"><?= e($p['descripcion']) ?></p>
  <div class="precios">
    <?php if ($of): ?><s><?= eur($p['precio']) ?></s> <strong><?= eur($p['precio_oferta']) ?></strong>
    <?php else: ?><strong><?= eur($p['precio']) ?></strong><?php endif; ?>
  </div>
  <?php if ((int)$p['stock'] > 0): ?>
    <form method="post" action="accion.php">
      <?= csrf_campo() ?>
      <input type="hidden" name="accion" value="anadir">
      <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
      <input type="hidden" name="volver" value="<?= e($volver) ?>">
      <button class="boton" type="submit">Añadir al carrito</button>
    </form>
  <?php else: ?><p class="agotado">Agotado</p><?php endif; ?>
</article>
<?php }
