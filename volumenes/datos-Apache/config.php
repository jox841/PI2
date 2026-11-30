<?php
declare(strict_types=1);

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

function e($t): string { return htmlspecialchars((string)$t, ENT_QUOTES, 'UTF-8'); }
function eur($n): string { return number_format((float)$n, 2, ',', '.') . ' €'; }
function ir_a(string $url): never { header("Location: $url"); exit; }
function volver_seguro(?string $u, string $def = 'index.php'): string {
    return ($u && preg_match('/^[a-z_]+\.php(\?[\w=&%.+-]*)?$/i', $u)) ? $u : $def;
}
function flash(?string $msg = null, string $tipo = 'ok') {
    if ($msg !== null) { $_SESSION['flash'] = [$msg, $tipo]; return null; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4',
        getenv('DB_HOST') ?: 'contenedor-mariadb', getenv('DB_NAME') ?: 'mi_web_db');
    try {
        $pdo = new PDO($dsn, getenv('DB_USER') ?: 'root', getenv('DB_PASS') ?: '', [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $ex) {
        http_response_code(503);
        exit('<p style="font-family:sans-serif">La base de datos está arrancando. Recarga la página en unos segundos.</p>');
    }
    migrar($pdo);
    return $pdo;
}

// Crea o actualiza las tablas una sola vez (versión 2). Sirve también para bases ya existentes.
function migrar(PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS meta (clave VARCHAR(40) PRIMARY KEY, valor VARCHAR(40) NOT NULL)");
    $v = (int)$pdo->query("SELECT valor FROM meta WHERE clave = 'version'")->fetchColumn();
    if ($v >= 2) return;

    $pdo->exec("CREATE TABLE IF NOT EXISTS usuarios (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(60) NOT NULL,
        email VARCHAR(120) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        telefono VARCHAR(30) NULL, direccion VARCHAR(160) NULL, ciudad VARCHAR(80) NULL, cp VARCHAR(12) NULL,
        creado TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) CHARACTER SET utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS productos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(120) NOT NULL,
        categoria VARCHAR(40) NOT NULL,
        descripcion TEXT NOT NULL,
        precio DECIMAL(8,2) NOT NULL,
        precio_oferta DECIMAL(8,2) NULL,
        stock INT NOT NULL DEFAULT 0,
        novedad TINYINT(1) NOT NULL DEFAULT 0,
        creado TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) CHARACTER SET utf8mb4");

    // Bases creadas con la versión anterior de la tienda
    foreach ([
        "ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS telefono VARCHAR(30) NULL",
        "ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS direccion VARCHAR(160) NULL",
        "ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS ciudad VARCHAR(80) NULL",
        "ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS cp VARCHAR(12) NULL",
        "ALTER TABLE productos ADD COLUMN IF NOT EXISTS precio_oferta DECIMAL(8,2) NULL",
        "ALTER TABLE productos ADD COLUMN IF NOT EXISTS novedad TINYINT(1) NOT NULL DEFAULT 0",
        "ALTER TABLE productos ADD COLUMN IF NOT EXISTS creado TIMESTAMP DEFAULT CURRENT_TIMESTAMP",
    ] as $sql) $pdo->exec($sql);

    $pdo->exec("CREATE TABLE IF NOT EXISTS carrito (
        usuario_id INT NOT NULL, producto_id INT NOT NULL, cantidad INT NOT NULL,
        PRIMARY KEY (usuario_id, producto_id),
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
        FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE CASCADE
    ) CHARACTER SET utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS pedidos (
        id INT AUTO_INCREMENT PRIMARY KEY, usuario_id INT NOT NULL,
        total DECIMAL(10,2) NOT NULL, estado VARCHAR(30) NOT NULL DEFAULT 'Confirmado',
        direccion VARCHAR(300) NOT NULL, creado TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
    ) CHARACTER SET utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS pedido_lineas (
        id INT AUTO_INCREMENT PRIMARY KEY, pedido_id INT NOT NULL,
        nombre VARCHAR(120) NOT NULL, precio_unit DECIMAL(8,2) NOT NULL, cantidad INT NOT NULL,
        FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE
    ) CHARACTER SET utf8mb4");

    if ((int)$pdo->query("SELECT COUNT(*) FROM productos")->fetchColumn() === 0) {
        $datos = [
            ['Guitarra clásica 4/4', 'Cuerda', 'Tapa de abeto y mástil de caoba. Cuerdas de nailon y funda incluida.', 129.00, 12],
            ['Guitarra eléctrica tipo Stratocaster', 'Cuerda', 'Tres pastillas single coil, puente con tremolo y cuerpo de aliso.', 289.00, 7],
            ['Ukelele soprano', 'Cuerda', 'Caoba, afinación estándar y funda acolchada.', 59.00, 20],
            ['Violín 4/4 de estudio', 'Cuerda', 'Con arco, resina y estuche. Afinado en el taller.', 179.00, 6],
            ['Teclado digital 61 teclas', 'Teclado', 'Teclas sensibles, 200 sonidos y salida para auriculares.', 199.00, 9],
            ['Piano digital 88 teclas', 'Teclado', 'Mecánica de martillos, pedal incluido y altavoces integrados.', 649.00, 4],
            ['Batería electrónica compacta', 'Percusión', 'Cinco pads, bombo y charles con pedal. Salida a auriculares.', 459.00, 3],
            ['Cajón flamenco', 'Percusión', 'Madera de abedul con bordones ajustables.', 85.00, 10],
            ['Flauta travesera de estudio', 'Viento', 'Plateada, llaves cerradas y estuche rígido.', 390.00, 5],
            ['Saxofón alto de estudio', 'Viento', 'Lacado dorado, con boquilla y correa.', 720.00, 2],
            ['Trompeta en Sib de estudio', 'Viento', 'Pistones de acero inoxidable, boquilla y estuche.', 310.00, 4],
        ];
        $st = $pdo->prepare("INSERT INTO productos (nombre, categoria, descripcion, precio, stock) VALUES (?,?,?,?,?)");
        foreach ($datos as $d) $st->execute($d);
    }

    // Ofertas y novedades de ejemplo
    $pdo->exec("UPDATE productos SET precio_oferta = ROUND(precio * 0.8, 2) WHERE precio_oferta IS NULL
        AND nombre IN ('Ukelele soprano','Cajón flamenco','Teclado digital 61 teclas','Violín 4/4 de estudio','Trompeta en Sib de estudio')");
    $pdo->exec("UPDATE productos SET novedad = 1
        WHERE nombre IN ('Piano digital 88 teclas','Guitarra eléctrica tipo Stratocaster','Batería electrónica compacta','Saxofón alto de estudio')");

    $pdo->exec("REPLACE INTO meta (clave, valor) VALUES ('version', '2')");
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_campo(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_ok(): bool {
    return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string)$_POST['csrf']);
}

function usuario_actual(bool $recargar = false): ?array {
    static $u = false;
    if ($u === false || $recargar) {
        $u = null;
        if (!empty($_SESSION['uid'])) {
            $st = db()->prepare("SELECT id, nombre, email, telefono, direccion, ciudad, cp, creado FROM usuarios WHERE id = ?");
            $st->execute([$_SESSION['uid']]);
            $u = $st->fetch() ?: null;
        }
    }
    return $u;
}
function exigir_login(?string $volver = null): array {
    $u = usuario_actual();
    if (!$u) {
        flash('Inicia sesión para continuar.', 'error');
        ir_a('login.php?volver=' . urlencode($volver ?? basename($_SERVER['SCRIPT_NAME'])));
    }
    return $u;
}
function iniciar_sesion(int $id): void { session_regenerate_id(true); $_SESSION['uid'] = $id; }

function precio_final(array $p): float {
    return $p['precio_oferta'] !== null ? (float)$p['precio_oferta'] : (float)$p['precio'];
}
function carrito_items(int $uid): array {
    $st = db()->prepare("SELECT p.*, c.cantidad FROM carrito c JOIN productos p ON p.id = c.producto_id WHERE c.usuario_id = ? ORDER BY p.nombre");
    $st->execute([$uid]);
    return $st->fetchAll();
}
function carrito_cuenta(int $uid): int {
    $st = db()->prepare("SELECT COALESCE(SUM(cantidad), 0) FROM carrito WHERE usuario_id = ?");
    $st->execute([$uid]);
    return (int)$st->fetchColumn();
}
