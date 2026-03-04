<?php
include 'db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include 'auth_ventanilla.php'; 

$hoy = date('Y-m-d');

// Consulta de todos los finalizados del día para tu servicio
$sql = "SELECT * FROM turnos 
        WHERE estado IN ('Finalizado', 'Completado') 
        AND servicio = '$mi_servicio' 
        AND DATE(fecha_creacion) = '$hoy' 
        ORDER BY fecha_llamado DESC";
$resultado = $conexion->query($sql);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>SmartQueue – Reporte Diario</title>
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet">
    <style>
        :root { --navy: #1a2235; --blue: #3b82f6; --bg: #f4f7fa; --border: #e2e8f0; }
        body { font-family: 'Sora', sans-serif; background: var(--bg); margin: 0; padding: 40px; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 30px; border-radius: 12px; border: 1px solid var(--border); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; border-bottom: 2px solid var(--bg); padding-bottom: 20px; }
        .btn-back { display: flex; align-items: center; gap: 8px; color: var(--blue); text-decoration: none; font-weight: 600; font-size: 14px; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { text-align: left; padding: 12px; color: #64748b; font-size: 12px; text-transform: uppercase; letter-spacing: 1px; border-bottom: 2px solid var(--bg); }
        td { padding: 15px 12px; border-bottom: 1px solid var(--bg); color: var(--navy); font-size: 14px; }
        tr:hover { background: #f8fafc; }
        
        .badge-turno { background: var(--navy); color: white; padding: 4px 10px; border-radius: 4px; font-weight: 700; font-family: monospace; font-size: 15px; }
        .time { color: #94a3b8; font-size: 12px; }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <div>
            <a href="indicadores.php" class="btn-back">
                <span class="material-symbols-outlined">arrow_back</span> Volver a Indicadores
            </a>
            <h1 style="margin: 10px 0 0 0; color: var(--navy);">Turnos Atendidos Hoy</h1>
            <p style="margin: 5px 0 0 0; color: #64748b; font-size: 13px;">Servicio: <b><?php echo $mi_servicio; ?></b> | Fecha: <?php echo date('d/m/Y'); ?></p>
        </div>
        <div style="text-align: right;">
            <span style="font-size: 12px; color: #94a3b8;">TOTAL ATENDIDOS</span>
            <div style="font-size: 32px; font-weight: 800; color: var(--blue);"><?php echo $resultado->num_rows; ?></div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Turno</th>
                <th>Ventanilla</th>
                <th>Hora de Llamado</th>
                <th>Estado</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($resultado->num_rows > 0): ?>
                <?php while($row = $resultado->fetch_assoc()): ?>
                <tr>
                    <td><span class="badge-turno"><?php echo $row['codigo_turno']; ?></span></td>
                    <td>Ventanilla <?php echo $row['ventanilla'] ?? $mi_ventanilla; ?></td>
                    <td class="time"><?php echo date("h:i A", strtotime($row['fecha_llamado'])); ?></td>
                    <td>
                        <span style="color: #22c55e; display: flex; align-items: center; gap: 5px; font-weight: 600; font-size: 12px;">
                            <span class="material-symbols-outlined" style="font-size: 16px;">check_circle</span> Finalizado
                        </span>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="4" style="text-align: center; padding: 40px; color: #94a3b8;">No se han finalizado turnos en lo que va del día.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

</body>
</html>