<?php
require __DIR__ . '/config.php';
require __DIR__ . '/layout.php';

$u = exigir_login('pedidos.php');
$pdo = db();
$st = $pdo->prepare("SELECT * FROM pedidos WHERE usuario_id = ? ORDER BY id DESC");
$st->execute([$u['id']]);
$pedidos = $st->fetchAll();
$lin = $pdo->prepare("SELECT * FROM pedido_lineas WHERE pedido_id = ?");

cabecera('Mis pedidos'); ?>
<h1>Mis pedidos</h1>
<?php if (!$pedidos): ?><p>Todavía no has hecho ningún pedido. <a href="catalogo.php">Ver instrumentos</a></p><?php endif; ?>
<?php foreach ($pedidos as $p): $lin->execute([$p['id']]); ?>
  <section class="pedido">
    <h2>Pedido #<?= (int)$p['id'] ?> <small><?= e($p['creado']) ?> · <?= e($p['estado']) ?></small></h2>
    <ul>
      <?php foreach ($lin->fetchAll() as $l): ?>
        <li><?= (int)$l['cantidad'] ?> × <?= e($l['nombre']) ?> — <?= eur((float)$l['precio_unit'] * (int)$l['cantidad']) ?></li>
      <?php endforeach; ?>
    </ul>
    <p>Total: <strong><?= eur($p['total']) ?></strong> · Envío: <?= e($p['direccion']) ?></p>
  </section>
<?php endforeach; ?>
<?php pie();
