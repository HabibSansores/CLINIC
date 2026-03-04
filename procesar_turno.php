<?php
date_default_timezone_set('America/Merida'); 
include 'db.php';

if (session_status() === PHP_SESSION_NONE) { 
    session_start(); 
}

// --- INTEGRACIÓN DE VENTANILLA ESCALABLE ---
include 'auth_ventanilla.php'; 

/* ==========================================================
   SISTEMA DE AUTO-EXPIRACIÓN (15 MINUTOS)
   ========================================================== */
$conexion->query("
    UPDATE turnos 
    SET estado = 'No se presentó' 
    WHERE estado = 'Llamado a ventanilla' 
    AND fecha_llamado < DATE_SUB(NOW(), INTERVAL 15 MINUTE)
");

if (!isset($_GET['accion'])) {
    header("Location: operador_panel.php");
    exit();
}

$accion = $_GET['accion'];
$turno_id = isset($_GET['id']) ? intval($_GET['id']) : null;

switch ($accion) {

    case 'marcar_prioridad': // Ajustado para coincidir con el panel
        if ($turno_id) {
            $conexion->query("UPDATE turnos SET estado = 'Prioritario' WHERE id = $turno_id");
        }
    break;

    case 'llamar_siguiente':
        $sql = "SELECT id FROM turnos 
                WHERE estado IN ('Prioritario','Pendiente') 
                AND servicio = '$mi_servicio'
                ORDER BY FIELD(estado,'Prioritario','Pendiente'), fecha_creacion ASC 
                LIMIT 1";
        $res = $conexion->query($sql);

        if ($row = $res->fetch_assoc()) {
            $id = $row['id'];
            $conexion->query("UPDATE turnos SET estado = 'Llamado a ventanilla', fecha_llamado = NOW() WHERE id = $id");
        }
    break;

    /* =====================================
       CORRECCIÓN AQUÍ: CAMBIO DE 'pasar_atencion' a 'atender'
       ===================================== */
    case 'atender': 
        if ($turno_id) {
            $conexion->query("UPDATE turnos SET estado = 'En atención' WHERE id = $turno_id");
        }
    break;

    case 'finalizar':
        if ($turno_id) {
            $conexion->query("UPDATE turnos SET estado = 'Completado' WHERE id = $turno_id");
        }
    break;

    case 'no_asistio':
        if ($turno_id) {
            $conexion->query("UPDATE turnos SET estado = 'No se presentó' WHERE id = $turno_id");
        }
    break;
}

// REDIRECCIÓN IMPORTANTE: Cambiado a operador_panel.php para que veas el cambio inmediato
header("Location: operador_panel.php");
exit();
?>