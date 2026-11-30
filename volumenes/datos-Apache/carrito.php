<?php
require __DIR__ . '/config.php';
require __DIR__ . '/layout.php';

$u = exigir_login('carrito.php');
$items = carrito_items((int)$u['id']);
$total = 0.0;

cabecera('Mi carrito'); ?>
<h1>Mi carrito</h1>
<?php if (!$items): ?>
  <p>Tu carrito está vacío. <a href="catalogo.php">Ver instrumentos</a></p>
<?php else: ?>
  <div class="tabla-ancha"><table>
    <thead><tr><th>Producto</th><th>Precio</th><th>Cantidad</th><th>Subtotal</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($items as $it):
        $sub = precio_final($it) * (int)$it['cantidad']; $total += $sub; ?>
      <tr>
        <td><?= e($it['nombre']) ?></td>
        <td><?= eur(precio_final($it)) ?></td>
        <td>
          <form method="post" action="accion.php" class="en-linea">
            <?= csrf_campo() ?>
            <input type="hidden" name="accion" value="cantidad">
            <input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
            <input type="number" name="cantidad" min="0" max="<?= min(10, (int)$it['stock']) ?>" value="<?= (int)$it['cantidad'] ?>" aria-label="Cantidad">
            <button class="boton claro" type="submit">Actualizar</button>
          </form>
        </td>
        <td><?= eur($sub) ?></td>
        <td>
          <form method="post" action="accion.php">
            <?= csrf_campo() ?>
            <input type="hidden" name="accion" value="quitar">
            <input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
            <button class="boton claro" type="submit">Quitar</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>

  <div class="resumen">
    <p class="total">Total: <strong><?= eur($total) ?></strong></p>
    <?php if ($u['direccion'] && $u['ciudad'] && $u['cp']): ?>
      <p>Enviar a: <?= e($u['direccion']) ?>, <?= e($u['cp']) ?> <?= e($u['ciudad']) ?> · <a href="cuenta.php">Cambiar</a></p>
      <form method="post" action="accion.php">
        <?= csrf_campo() ?>
        <input type="hidden" name="accion" value="comprar">
        <button class="boton" type="submit">Finalizar compra (pago simulado)</button>
      </form>
    <?php else: ?>
      <p>Antes de comprar necesitas añadir tu <a href="cuenta.php">dirección de envío</a>.</p>
    <?php endif; ?>
  </div>
<?php endif; ?>
<?php pie();
