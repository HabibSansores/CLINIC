<?php
session_start();

// Seguridad: Solo permite la entrada si el rol es 'admin'
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Mensaje solicitado
echo "Panel de administrador - Asignacion de operadores y personal de atencion";
?>

<br><br>
<a href="logout.php">Cerrar Sesión</a>