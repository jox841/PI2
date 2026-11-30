<?php
require __DIR__ . '/config.php';
require __DIR__ . '/layout.php';

if (usuario_actual()) ir_a('cuenta.php');

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $pass  = (string)($_POST['password'] ?? '');

    if (!csrf_ok()) {
        $error = 'La sesión ha caducado. Vuelve a enviar el formulario.';
    } else {
        $st = db()->prepare("SELECT id, password_hash FROM usuarios WHERE email = ?");
        $st->execute([$email]);
        $u = $st->fetch();
        if ($u && password_verify($pass, $u['password_hash'])) {
            iniciar_sesion((int)$u['id']);
            ir_a(volver_seguro($_POST['volver'] ?? null, 'cuenta.php'));
        }
        $error = 'Email o contraseña incorrectos.';
    }
}

cabecera('Iniciar sesión'); ?>
<section class="formulario">
  <h1>Iniciar sesión</h1>
  <?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
  <form method="post">
    <?= csrf_campo() ?>
    <input type="hidden" name="volver" value="<?= e($_GET['volver'] ?? $_POST['volver'] ?? '') ?>">
    <label>Email <input type="email" name="email" value="<?= e($email) ?>" autocomplete="email" required></label>
    <label>Contraseña <input type="password" name="password" autocomplete="current-password" required></label>
    <button class="boton" type="submit">Iniciar sesión</button>
  </form>
  <p>¿No tienes cuenta? <a href="registro.php">Crea una</a></p>
</section>
<?php pie();
