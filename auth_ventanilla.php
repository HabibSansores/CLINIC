<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include 'db.php';

/**
 * 1. Identificamos en qué ventanilla estamos.
 * Por ahora lo dejamos manual como '03', pero esto hace que 
 * todo el sistema sepa quién es el dueño de esta sesión.
 */
$mi_ventanilla = "03"; 

/**
 * 2. Consultamos en TU TABLA 'configuracion_servicios' 
 * qué servicio tiene asignado el número '03'.
 */
$sql_conf = "SELECT nombre_servicio FROM configuracion_servicios WHERE ventanilla_asignada = '$mi_ventanilla'";
$res_conf = $conexion->query($sql_conf);

if ($res_conf && $res_conf->num_rows > 0) {
    $conf = $res_conf->fetch_assoc();
    // Aquí guardamos el nombre (Ej: "Consulta General") para usarlo en los filtros
    $mi_servicio = $conf['nombre_servicio']; 
} else {
    // Si por algo no hay conexión, usamos uno por defecto para que no explote
    $mi_servicio = "Consulta General"; 
}
?>