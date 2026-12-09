<?php
// CRUD de inventario de equipos - P14 Portainer (Alejandro Ramos, 2º ASIR)
// Conexión con los datos que el stack pasa por variables de entorno
$dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', getenv('DB_HOST'), getenv('DB_NAME'));
try {
    $pdo = new PDO($dsn, getenv('DB_USER'), getenv('DB_PASS'), [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    exit('No se puede conectar con la base de datos.');
}

// La primera vez crea la tabla y mete unos datos de ejemplo
$pdo->exec("CREATE TABLE IF NOT EXISTS equipos (
    id      INT AUTO_INCREMENT PRIMARY KEY,
    nombre  VARCHAR(50) NOT NULL,
    ip      VARCHAR(45) NOT NULL,
    sistema VARCHAR(50) NOT NULL,
    creado  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
if ((int) $pdo->query('SELECT COUNT(*) FROM equipos')->fetchColumn() === 0) {
    $ins = $pdo->prepare('INSERT INTO equipos (nombre, ip, sistema) VALUES (?, ?, ?)');
    foreach ([['leia', '192.168.58.159', 'Debian 13'],
              ['chewbacca', '192.168.58.200', 'Debian 13'],
              ['R2D2', '192.168.58.150', 'Rocky Linux 10']] as $fila) {
        $ins->execute($fila);
    }
}

function h($t) { return htmlspecialchars((string) $t, ENT_QUOTES, 'UTF-8'); }

$error = '';
// Create, Update y Delete llegan por POST; después se redirige (patrón PRG)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion  = $_POST['accion'] ?? '';
    $id      = (int) ($_POST['id'] ?? 0);
    $nombre  = trim($_POST['nombre'] ?? '');
    $ip      = trim($_POST['ip'] ?? '');
    $sistema = trim($_POST['sistema'] ?? '');

    if ($accion === 'borrar' && $id > 0) {
        $pdo->prepare('DELETE FROM equipos WHERE id = ?')->execute([$id]);
        header('Location: ./'); exit;
    }
    if ($nombre === '' || $sistema === '' || !filter_var($ip, FILTER_VALIDATE_IP)) {
        $error = 'Rellena todos los campos y escribe una IP válida.';
    } elseif ($accion === 'crear') {
        $pdo->prepare('INSERT INTO equipos (nombre, ip, sistema) VALUES (?, ?, ?)')
            ->execute([$nombre, $ip, $sistema]);
        header('Location: ./'); exit;
    } elseif ($accion === 'actualizar' && $id > 0) {
        $pdo->prepare('UPDATE equipos SET nombre = ?, ip = ?, sistema = ? WHERE id = ?')
            ->execute([$nombre, $ip, $sistema, $id]);
        header('Location: ./'); exit;
    }
}

// Read: equipo a editar (si lo hay) y listado completo
$editar = null;
if (isset($_GET['editar'])) {
    $st = $pdo->prepare('SELECT * FROM equipos WHERE id = ?');
    $st->execute([(int) $_GET['editar']]);
    $editar = $st->fetch() ?: null;
}
$equipos = $pdo->query('SELECT * FROM equipos ORDER BY id')->fetchAll();
$version = $pdo->query('SELECT VERSION()')->fetchColumn();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Inventario de equipos - P14</title>
<style>
  body { font-family: sans-serif; max-width: 820px; margin: 30px auto; color: #222; }
  h1 { margin-bottom: 4px; }
  .info { color: #666; font-size: 14px; margin-bottom: 20px; }
  table { border-collapse: collapse; width: 100%; margin-bottom: 24px; }
  th, td { border: 1px solid #ccc; padding: 6px 8px; text-align: left; }
  th { background: #eee; }
  form.fila { display: inline; }
  fieldset { border: 1px solid #ccc; padding: 12px; }
  input { padding: 4px; margin-right: 6px; }
  .error { color: #b00; }
</style>
</head>
<body>
<h1>Inventario de equipos</h1>
<div class="info">
  PHP <?= h(PHP_VERSION) ?> en el contenedor <strong><?= h(gethostname()) ?></strong>
  · Base de datos MariaDB <?= h($version) ?> en el servicio <strong><?= h(getenv('DB_HOST')) ?></strong>
</div>

<table>
  <tr><th>ID</th><th>Nombre</th><th>IP</th><th>Sistema</th><th>Alta</th><th>Acciones</th></tr>
  <?php foreach ($equipos as $e): ?>
  <tr>
    <td><?= h($e['id']) ?></td>
    <td><?= h($e['nombre']) ?></td>
    <td><?= h($e['ip']) ?></td>
    <td><?= h($e['sistema']) ?></td>
    <td><?= h($e['creado']) ?></td>
    <td>
      <a href="?editar=<?= h($e['id']) ?>">Editar</a>
      <form class="fila" method="post" onsubmit="return confirm('¿Borrar este equipo?')">
        <input type="hidden" name="accion" value="borrar">
        <input type="hidden" name="id" value="<?= h($e['id']) ?>">
        <button type="submit">Borrar</button>
      </form>
    </td>
  </tr>
  <?php endforeach; ?>
</table>

<form method="post">
  <fieldset>
    <legend><?= $editar ? 'Editar equipo ' . h($editar['id']) : 'Nuevo equipo' ?></legend>
    <?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
    <input type="hidden" name="accion" value="<?= $editar ? 'actualizar' : 'crear' ?>">
    <input type="hidden" name="id" value="<?= h($editar['id'] ?? '') ?>">
    <input name="nombre" placeholder="Nombre" value="<?= h($editar['nombre'] ?? '') ?>">
    <input name="ip" placeholder="IP" value="<?= h($editar['ip'] ?? '') ?>">
    <input name="sistema" placeholder="Sistema" value="<?= h($editar['sistema'] ?? '') ?>">
    <button type="submit"><?= $editar ? 'Guardar cambios' : 'Añadir' ?></button>
    <?php if ($editar): ?><a href="./">Cancelar</a><?php endif; ?>
  </fieldset>
</form>
</body>
</html>
