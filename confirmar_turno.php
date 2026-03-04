<?php
require_once 'db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['usuario_id']) || !isset($_POST['nombre_servicio'])) {
    header("Location: servicios.php");
    exit();
}

$usuario_id = $_SESSION['usuario_id'];
$servicio = $_POST['nombre_servicio'];

$prefijos = [
    'Consulta General' => 'CG',
    'Urgencias' => 'UR',
    'Farmacia' => 'FA',
    'Laboratorio' => 'LA',
    'Atención al Paciente' => 'AP'
];
$tiempos = [
    'Consulta General' => 20,
    'Urgencias' => 5,
    'Farmacia' => 10,
    'Laboratorio' => 35,
    'Atención al Paciente' => 12
];

$prefijo = $prefijos[$servicio] ?? 'TK';
$espera = $tiempos[$servicio] ?? 15;

// MEJORA: Aseguramos que el conteo sea sobre TODOS los turnos de ese servicio
// para que el número siempre crezca y no se repita el 0001
$query_count = "SELECT COUNT(*) as total FROM turnos WHERE servicio = ?";
$stmt_count = $conexion->prepare($query_count);
$stmt_count->bind_param("s", $servicio);
$stmt_count->execute();
$res_count = $stmt_count->get_result()->fetch_assoc();
$nuevo_numero = $res_count['total'] + 1;

$codigo_turno = $prefijo . "-" . str_pad($nuevo_numero, 4, "0", STR_PAD_LEFT);

// Agregamos NOW() para que la fecha_creacion sea exacta en la BD
$query_insert = "INSERT INTO turnos (usuario_id, servicio, codigo_turno, tiempo_espera, estado, fecha_creacion) VALUES (?, ?, ?, ?, 'Pendiente', NOW())";
$stmt_insert = $conexion->prepare($query_insert);
$stmt_insert->bind_param("issi", $usuario_id, $servicio, $codigo_turno, $espera);

if ($stmt_insert->execute()) {
    $id_turno = $conexion->insert_id;
    header("Location: ver_turno.php?id=" . $id_turno);
} else {
    echo "Error al generar el turno: " . $conexion->error;
}
?>