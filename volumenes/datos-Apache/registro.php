<?php
require __DIR__ . '/config.php';
require __DIR__ . '/layout.php';

if (usuario_actual()) ir_a('cuenta.php');

$errores = [];
$nombre = $email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) { $errores[] = 'La sesión ha caducado. Vuelve a enviar el formulario.'; }
    $nombre = trim((string)($_POST['nombre'] ?? ''));
    $email  = strtolower(trim((string)($_POST['email'] ?? '')));
    $pass   = (string)($_POST['password'] ?? '');
    $pass2  = (string)($_POST['password2'] ?? '');

    if (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 60) $errores[] = 'El nombre debe tener entre 2 y 60 caracteres.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120) $errores[] = 'Escribe un email válido.';
    if (strlen($pass) < 8) $errores[] = 'La contraseña debe tener al menos 8 caracteres.';
    if ($pass !== $pass2) $errores[] = 'Las contraseñas no coinciden.';

    if (!$errores) {
        try {
            $st = db()->prepare("INSERT INTO usuarios (nombre, email, password_hash) VALUES (?,?,?)");
            $st->execute([$nombre, $email, password_hash($pass, PASSWORD_DEFAULT)]);
            iniciar_sesion((int)db()->lastInsertId());
            ir_a('cuenta.php');
        } catch (PDOException $ex) {
            $errores[] = $ex->getCode() === '23000'
                ? 'Ya existe una cuenta con ese email. Inicia sesión.'
                : 'No se pudo crear la cuenta. Inténtalo de nuevo.';
        }
    }
}

cabecera('Crear cuenta'); ?>
<section class="formulario">
  <h1>Crear cuenta</h1>
  <?php foreach ($errores as $err): ?><p class="error"><?= e($err) ?></p><?php endforeach; ?>
  <form method="post" novalidate>
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <label>Nombre <input name="nombre" value="<?= e($nombre) ?>" autocomplete="name" required></label>
    <label>Email <input type="email" name="email" value="<?= e($email) ?>" autocomplete="email" required></label>
    <label>Contraseña (mínimo 8 caracteres) <input type="password" name="password" autocomplete="new-password" required></label>
    <label>Repite la contraseña <input type="password" name="password2" autocomplete="new-password" required></label>
    <button class="boton" type="submit">Crear cuenta</button>
  </form>
  <p>¿Ya tienes cuenta? <a href="login.php">Inicia sesión</a></p>
</section>
<?php pie();
