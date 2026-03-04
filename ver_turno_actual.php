<?php
include 'db.php';
session_start(); // Asegúrate de tener el session_start

if (!isset($_SESSION['usuario_id'])) { 
    header("Location: login.php"); 
    exit(); 
}

$usuario_id = $_SESSION['usuario_id'];

// Buscamos el turno en CUALQUIER estado que no sea finalizado o cancelado
$sql = "SELECT id FROM turnos 
        WHERE usuario_id = '$usuario_id' 
        AND estado IN ('Pendiente', 'Prioritario', 'Llamado a ventanilla', 'En atención') 
        ORDER BY fecha_creacion DESC LIMIT 1";

$res = mysqli_query($conexion, $sql);

if ($row = mysqli_fetch_assoc($res)) {
    // Si el turno existe y está en proceso, lo mandamos a ver su ticket
    header("Location: ver_turno.php");
} else {
    // Solo si NO tiene nada activo, lo mandamos a sacar turno
    header("Location: servicios.php");
}
exit();