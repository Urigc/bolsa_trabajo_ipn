<?php
declare(strict_types=1);

$host = 'localhost';
$usuario = 'equipoweb07';
$password = '6RpUqxWnhFTq';
$bd = 'db_equipoweb07';
$puerto = 3306;

mysqli_report(MYSQLI_REPORT_OFF);

$conexion = @new mysqli($host, $usuario, $password, $bd, $puerto);

if ($conexion->connect_errno) {
    http_response_code(500);
    echo '<h2>Error de conexión a MariaDB</h2>';
    echo '<p><strong>Código:</strong> ' . htmlspecialchars((string) $conexion->connect_errno, ENT_QUOTES, 'UTF-8') . '</p>';
    echo '<p><strong>Detalle:</strong> ' . htmlspecialchars($conexion->connect_error, ENT_QUOTES, 'UTF-8') . '</p>';
    exit;
}

if (!$conexion->set_charset('utf8mb4')) {
    echo '<p>Conectado a <strong>' . htmlspecialchars($bd, ENT_QUOTES, 'UTF-8') . '</strong>, pero no se pudo fijar utf8mb4: ' . htmlspecialchars($conexion->error, ENT_QUOTES, 'UTF-8') . '</p>';
} else {
    echo '<h2>Conexión exitosa a MariaDB</h2>';
    echo '<p>Base de datos activa: <strong>' . htmlspecialchars($bd, ENT_QUOTES, 'UTF-8') . '</strong> en <code>' . htmlspecialchars($host . ':' . $puerto, ENT_QUOTES, 'UTF-8') . '</code></p>';
}

$resultado = $conexion->query('SELECT DATABASE() AS bd_actual, VERSION() AS version_bd, CURRENT_USER() AS usuario_actual');
if ($resultado && $fila = $resultado->fetch_assoc()) {
    echo '<p>BD seleccionada: <strong>' . htmlspecialchars((string) $fila['bd_actual'], ENT_QUOTES, 'UTF-8') . '</strong></p>';
    echo '<p>Versión del motor: <strong>' . htmlspecialchars((string) $fila['version_bd'], ENT_QUOTES, 'UTF-8') . '</strong></p>';
    echo '<p>Usuario autenticado: <strong>' . htmlspecialchars((string) $fila['usuario_actual'], ENT_QUOTES, 'UTF-8') . '</strong></p>';
    $resultado->free();
}

$conexion->close();