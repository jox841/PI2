<?php
require __DIR__ . '/config.php';
require __DIR__ . '/layout.php';

$u = exigir_login('cuenta.php');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) { flash('La sesión ha caducado. Inténtalo de nuevo.', 'error'); ir_a('cuenta.php'); }
    $form = $_POST['form'] ?? '';
    $t = fn(string $k, int $max) => mb_substr(trim((string)($_POST[$k] ?? '')), 0, $max);

    if ($form === 'perfil') {
        $nombre = $t('nombre', 60); $email = strtolower($t('email', 120)); $tel = $t('telefono', 30);
        if (mb_strlen($nombre) < 2) flash('El nombre es demasiado corto.', 'error');
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) flash('Escribe un email válido.', 'error');
        else {
            try {
                $pdo->prepare("UPDATE usuarios SET nombre = ?, email = ?, telefono = ? WHERE id = ?")
                    ->execute([$nombre, $email, $tel ?: null, $u['id']]);
                flash('Datos actualizados.');
            } catch (PDOException $ex) { flash('Ese email ya está en uso.', 'error'); }
        }
    } elseif ($form === 'direccion') {
        $pdo->prepare("UPDATE usuarios SET direccion = ?, ciudad = ?, cp = ? WHERE id = ?")
            ->execute([$t('direccion', 160) ?: null, $t('ciudad', 80) ?: null, $t('cp', 12) ?: null, $u['id']]);
        flash('Dirección guardada.');
    } elseif ($form === 'password') {
        $st = $pdo->prepare("SELECT password_hash FROM usuarios WHERE id = ?"); $st->execute([$u['id']]);
        $hash = (string)$st->fetchColumn();
        $nueva = (string)($_POST['nueva'] ?? '');
        if (!password_verify((string)($_POST['actual'] ?? ''), $hash)) flash('La contraseña actual no es correcta.', 'error');
        elseif (strlen($nueva) < 8) flash('La nueva contraseña debe tener al menos 8 caracteres.', 'error');
        elseif ($nueva !== (string)($_POST['nueva2'] ?? '')) flash('Las contraseñas nuevas no coinciden.', 'error');
        else {
            $pdo->prepare("UPDATE usuarios SET password_hash = ? WHERE id = ?")->execute([password_hash($nueva, PASSWORD_DEFAULT), $u['id']]);
            flash('Contraseña cambiada.');
        }
    } elseif ($form === 'borrar') {
        $st = $pdo->prepare("SELECT password_hash FROM usuarios WHERE id = ?"); $st->execute([$u['id']]);
        if (password_verify((string)($_POST['actual'] ?? ''), (string)$st->fetchColumn())) {
            $pdo->prepare("DELETE FROM usuarios WHERE id = ?")->execute([$u['id']]);
            $_SESSION = []; session_destroy();
            session_start(); flash('Tu cuenta se ha eliminado.');
            ir_a('index.php');
        }
        flash('Contraseña incorrecta: la cuenta no se ha eliminado.', 'error');
    }
    ir_a('cuenta.php');
}

$u = usuario_actual(true);
cabecera('Mi cuenta'); ?>
<h1>Mi cuenta</h1>
<p>Cliente desde <?= e($u['creado']) ?> · <a href="pedidos.php">Ver mis pedidos</a> · <a href="carrito.php">Ir al carrito</a></p>

<div class="ajustes">
  <section>
    <h2>Datos personales</h2>
    <form method="post">
      <?= csrf_campo() ?><input type="hidden" name="form" value="perfil">
      <label>Nombre <input name="nombre" value="<?= e($u['nombre']) ?>" required></label>
      <label>Email <input type="email" name="email" value="<?= e($u['email']) ?>" required></label>
      <label>Teléfono <input name="telefono" value="<?= e($u['telefono']) ?>"></label>
      <button class="boton" type="submit">Guardar</button>
    </form>
  </section>

  <section>
    <h2>Dirección de envío</h2>
    <form method="post">
      <?= csrf_campo() ?><input type="hidden" name="form" value="direccion">
      <label>Dirección <input name="direccion" value="<?= e($u['direccion']) ?>"></label>
      <label>Código postal <input name="cp" value="<?= e($u['cp']) ?>"></label>
      <label>Ciudad <input name="ciudad" value="<?= e($u['ciudad']) ?>"></label>
      <button class="boton" type="submit">Guardar</button>
    </form>
  </section>

  <section>
    <h2>Cambiar contraseña</h2>
    <form method="post">
      <?= csrf_campo() ?><input type="hidden" name="form" value="password">
      <label>Contraseña actual <input type="password" name="actual" autocomplete="current-password" required></label>
      <label>Nueva contraseña <input type="password" name="nueva" autocomplete="new-password" required></label>
      <label>Repite la nueva <input type="password" name="nueva2" autocomplete="new-password" required></label>
      <button class="boton" type="submit">Cambiar</button>
    </form>
  </section>

  <section>
    <h2>Sesión y cuenta</h2>
    <form method="post" action="logout.php">
      <?= csrf_campo() ?>
      <button class="boton claro" type="submit">Cerrar sesión</button>
    </form>
    <form method="post" onsubmit="return confirm('¿Seguro? Se borrarán tu cuenta, carrito y pedidos.')">
      <?= csrf_campo() ?><input type="hidden" name="form" value="borrar">
      <label>Para eliminar tu cuenta, escribe tu contraseña <input type="password" name="actual" required></label>
      <button class="boton peligro" type="submit">Eliminar cuenta</button>
    </form>
  </section>
</div>
<?php pie();
