<?php
require __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') ir_a('index.php');
$volver = volver_seguro($_POST['volver'] ?? null);
if (!csrf_ok()) { flash('La sesión ha caducado. Inténtalo de nuevo.', 'error'); ir_a($volver); }

$u = exigir_login($volver);
$pdo = db();
$uid = (int)$u['id'];
$accion = $_POST['accion'] ?? '';
$idp = (int)($_POST['id'] ?? 0);

$st = $pdo->prepare("SELECT * FROM productos WHERE id = ?");
$st->execute([$idp]);
$prod = $st->fetch() ?: null;

if ($accion === 'anadir') {
    if (!$prod || (int)$prod['stock'] < 1) { flash('Producto no disponible.', 'error'); ir_a($volver); }
    $st = $pdo->prepare("SELECT cantidad FROM carrito WHERE usuario_id = ? AND producto_id = ?");
    $st->execute([$uid, $idp]);
    $nueva = min((int)$prod['stock'], (int)$st->fetchColumn() + 1);
    $pdo->prepare("REPLACE INTO carrito (usuario_id, producto_id, cantidad) VALUES (?,?,?)")->execute([$uid, $idp, $nueva]);
    flash('«' . $prod['nombre'] . '» añadido al carrito.');
    ir_a($volver);
}

if ($accion === 'cantidad' && $prod) {
    $cant = max(0, min(10, (int)($_POST['cantidad'] ?? 1)));
    if ($cant === 0) {
        $pdo->prepare("DELETE FROM carrito WHERE usuario_id = ? AND producto_id = ?")->execute([$uid, $idp]);
    } else {
        $pdo->prepare("UPDATE carrito SET cantidad = ? WHERE usuario_id = ? AND producto_id = ?")
            ->execute([min($cant, (int)$prod['stock']), $uid, $idp]);
    }
    ir_a('carrito.php');
}

if ($accion === 'quitar') {
    $pdo->prepare("DELETE FROM carrito WHERE usuario_id = ? AND producto_id = ?")->execute([$uid, $idp]);
    flash('Producto eliminado del carrito.');
    ir_a('carrito.php');
}

if ($accion === 'comprar') {
    if (!$u['direccion'] || !$u['ciudad'] || !$u['cp']) {
        flash('Añade tu dirección de envío antes de comprar.', 'error');
        ir_a('cuenta.php');
    }
    $pdo->beginTransaction();
    $st = $pdo->prepare("SELECT p.*, c.cantidad FROM carrito c JOIN productos p ON p.id = c.producto_id WHERE c.usuario_id = ? FOR UPDATE");
    $st->execute([$uid]);
    $items = $st->fetchAll();
    if (!$items) { $pdo->rollBack(); flash('Tu carrito está vacío.', 'error'); ir_a('carrito.php'); }

    $total = 0.0;
    foreach ($items as $it) {
        if ((int)$it['cantidad'] > (int)$it['stock']) {
            $pdo->rollBack();
            flash('No queda stock suficiente de «' . $it['nombre'] . '».', 'error');
            ir_a('carrito.php');
        }
        $total += precio_final($it) * (int)$it['cantidad'];
    }
    $dir = $u['nombre'] . ', ' . $u['direccion'] . ', ' . $u['cp'] . ' ' . $u['ciudad'];
    $pdo->prepare("INSERT INTO pedidos (usuario_id, total, direccion) VALUES (?,?,?)")->execute([$uid, round($total, 2), $dir]);
    $npedido = (int)$pdo->lastInsertId();
    $ins = $pdo->prepare("INSERT INTO pedido_lineas (pedido_id, nombre, precio_unit, cantidad) VALUES (?,?,?,?)");
    $upd = $pdo->prepare("UPDATE productos SET stock = stock - ? WHERE id = ?");
    foreach ($items as $it) {
        $ins->execute([$npedido, $it['nombre'], precio_final($it), (int)$it['cantidad']]);
        $upd->execute([(int)$it['cantidad'], (int)$it['id']]);
    }
    $pdo->prepare("DELETE FROM carrito WHERE usuario_id = ?")->execute([$uid]);
    $pdo->commit();
    flash("¡Pedido #$npedido realizado! (pago simulado)");
    ir_a('pedidos.php');
}

ir_a($volver);
