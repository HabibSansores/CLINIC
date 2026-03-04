<?php
include 'db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include 'auth_ventanilla.php';

$hoy = date('Y-m-d');

// --- CONTADORES ---
$t_espera   = $conexion->query("SELECT COUNT(*) as t FROM turnos WHERE estado IN ('Pendiente','Prioritario') AND servicio='$mi_servicio' AND DATE(fecha_creacion)='$hoy'")->fetch_assoc()['t'];
$t_atencion = $conexion->query("SELECT COUNT(*) as t FROM turnos WHERE estado IN ('Llamado a ventanilla','En atención') AND servicio='$mi_servicio' AND DATE(fecha_creacion)='$hoy'")->fetch_assoc()['t'];
$t_atendidos = $conexion->query("SELECT COUNT(*) as t FROM turnos WHERE estado IN ('Finalizado','Completado') AND servicio='$mi_servicio' AND DATE(fecha_creacion)='$hoy'")->fetch_assoc()['t'];

$carga_texto = "Carga baja";
$carga_color = "var(--green)";
if ($t_espera > 5)  { $carga_texto = "Carga moderada"; $carga_color = "var(--orange)"; }
if ($t_espera > 10) { $carga_texto = "Carga alta";     $carga_color = "#ef4444"; }

// =============================================
// CÁLCULO CORRECTO DE TIEMPOS ESTIMADOS
// =============================================

// PASO 1: tiempo_espera configurado para este servicio
$res_te = $conexion->query("SELECT tiempo_espera FROM turnos WHERE servicio='$mi_servicio' AND tiempo_espera > 0 ORDER BY id DESC LIMIT 1")->fetch_assoc();
$min_por_turno = max(1, (int)($res_te['tiempo_espera'] ?? 10));

// PASO 2: Turno activo ahora — usar NOW() de MySQL para evitar desfases de zona horaria
$res_activo = $conexion->query("
    SELECT *,
           GREATEST(0, TIMESTAMPDIFF(MINUTE, fecha_llamado, NOW())) as min_transcurrido,
           GREATEST(0, tiempo_espera - TIMESTAMPDIFF(MINUTE, fecha_llamado, NOW())) as min_restante
    FROM turnos
    WHERE servicio = '$mi_servicio'
      AND estado IN ('Llamado a ventanilla', 'En atención')
      AND fecha_llamado IS NOT NULL
    ORDER BY fecha_llamado DESC
    LIMIT 1
");
$turno_activo = $res_activo->fetch_assoc();

// PASO 3: Tiempo restante del turno activo
$tiempo_restante_activo = 0;
if ($turno_activo) {
    if ($turno_activo['estado'] === 'Llamado a ventanilla') {
        // Recién llamado — tiempo completo disponible, aún no llegó a ventanilla
        $tiempo_restante_activo = max(1, (int)($turno_activo['tiempo_espera'] ?? $min_por_turno));
    } else {
        // En atención — usar el restante calculado por MySQL
        // Si ya pasó el tiempo estimado, asumir mínimo 1 min (sigue en atención)
        $tiempo_restante_activo = max(1, (int)$turno_activo['min_restante']);
    }
}

// PASO 4: Obtener pendientes ordenados (igual que la fila real)
$res_pendientes = $conexion->query("
    SELECT id, codigo_turno, estado, tiempo_espera, fecha_creacion
    FROM turnos
    WHERE estado IN ('Pendiente','Prioritario')
      AND servicio = '$mi_servicio'
      AND DATE(fecha_creacion) = '$hoy'
    ORDER BY CASE WHEN estado='Prioritario' THEN 1 ELSE 2 END, fecha_creacion ASC
");

// PASO 5: Calcular espera acumulada por posición
$pendientes_data = [];
$acumulado = $tiempo_restante_activo;
while ($row = $res_pendientes->fetch_assoc()) {
    $te = max(1, (int)($row['tiempo_espera'] ?? $min_por_turno));
    $row['espera_estimada'] = $acumulado; // cuánto espera antes de ser llamado
    $acumulado += $te;
    $pendientes_data[] = $row;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>SmartQueue – Indicadores</title>
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet">
    <style>
        :root { --navy: #1a2235; --blue: #3b82f6; --bg: #f4f7fa; --border: #e2e8f0; --orange: #f59e0b; --green: #22c55e; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Sora', sans-serif; background: var(--bg); display: flex; height: 100vh; }

        .sidebar { width: 260px; background: var(--navy); color: white; display: flex; flex-direction: column; flex-shrink: 0; }
        .sidebar-brand { padding: 25px; font-weight: 800; font-size: 15px; }
        .nav-item { padding: 15px 25px; display: flex; align-items: center; gap: 15px; color: rgba(255,255,255,0.6); text-decoration: none; font-size: 13px; transition: 0.2s; }
        .nav-item:hover { background: rgba(255,255,255,0.05); color: white; }
        .nav-item.active { background: rgba(255,255,255,0.05); color: white; border-left: 3px solid var(--blue); }
        .sidebar-footer { margin-top: auto; padding: 25px; background: #111827; font-size: 12px; }

        main { flex-grow: 1; overflow-y: auto; }
        .top-bar { background: var(--navy); color: white; padding: 12px 30px; font-size: 12px; opacity: 0.8; }
        .content { padding: 30px; max-width: 1200px; margin: 0 auto; }

        h2 { color: var(--navy); margin-bottom: 20px; }

        .summary-banner { background: white; border-radius: 8px; border: 1px solid var(--border); padding: 25px; display: flex; align-items: center; justify-content: space-between; margin-bottom: 30px; }
        .stats-group { display: flex; gap: 40px; text-align: right; }
        .stat-item b { display: block; font-size: 28px; color: var(--navy); line-height: 1; }
        .stat-item span { font-size: 11px; color: #94a3b8; font-weight: 700; text-transform: uppercase; }

        .status-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 25px; }
        .column-header { font-weight: 700; font-size: 14px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }

        .turno-card { background: white; border: 1px solid var(--border); border-radius: 8px; padding: 15px; margin-bottom: 12px; display: flex; justify-content: space-between; align-items: center; border-left: 4px solid var(--orange); }
        .turno-info b    { font-size: 16px; color: var(--navy); display: block; }
        .turno-info small { color: #94a3b8; font-size: 11px; }

        .badge { padding: 4px 8px; border-radius: 4px; font-size: 10px; font-weight: 700; text-transform: uppercase; }
        .st-espera    { background: #dbeafe; color: #1e40af; }
        .st-atencion  { background: #dcfce7; color: #166534; }
        .st-prioridad { background: #fee2e2; color: #991b1b; }

        .empty-state { text-align: center; padding: 20px; color: #94a3b8; font-size: 12px; border: 1px dashed #ccc; border-radius: 8px; }

        /* Badge de tiempo con color según urgencia */
        .badge-tiempo { padding: 4px 10px; border-radius: 4px; font-size: 10px; font-weight: 800; }
        .badge-tiempo.inmediato { background: #dcfce7; color: #166534; }  /* < 5 min  */
        .badge-tiempo.pronto    { background: #dbeafe; color: #1e40af; }  /* 5-20 min */
        .badge-tiempo.espera    { background: #fef3c7; color: #92400e; }  /* > 20 min */
    </style>
</head>
<body>

<aside class="sidebar">
    <div class="sidebar-brand">SmartQueue</div>
    <nav>
        <a href="operador_panel.php" class="nav-item"><span class="material-symbols-outlined">dashboard</span> Panel principal</a>
        <a href="fila_turnos.php"    class="nav-item"><span class="material-symbols-outlined">list_alt</span> Fila de turnos</a>
        <a href="llamar_finalizar.php" class="nav-item"><span class="material-symbols-outlined">record_voice_over</span> Llamar turno</a>
        <a href="#" class="nav-item active"><span class="material-symbols-outlined">analytics</span> Indicadores</a>
        <a href="logout.php" class="nav-item" style="color:#ff6b6b; margin-top:5px;"><span class="material-symbols-outlined">logout</span> Cerrar Sesión</a>
    </nav>
    <div class="sidebar-footer">
        VENTANILLA <b><?php echo $mi_ventanilla; ?></b><br>
        <small style="color:var(--blue)"><?php echo $mi_servicio; ?></small>
    </div>
</aside>

<main>
    <div class="top-bar">SmartQueue • Panel de Control • Indicadores</div>
    <div class="content">

        <h2>Estado de Fila: <?php echo htmlspecialchars($mi_servicio); ?></h2>

        <!-- Banner de resumen -->
        <div class="summary-banner">
            <div>
                <b style="color:<?php echo $carga_color; ?>; font-size:18px;"><?php echo $carga_texto; ?></b>
                <p style="color:#64748b; font-size:13px; margin:5px 0 0;">Análisis en tiempo real del servicio.</p>
                <?php if ($turno_activo): ?>
                <p style="color:#94a3b8; font-size:11px; margin-top:6px;">
                    <?php if ($turno_activo['estado'] === 'Llamado a ventanilla'): ?>
                        Turno llamado · tiempo completo: ~<?php echo (int)($turno_activo['tiempo_espera'] ?? $min_por_turno); ?> min disponibles
                    <?php else: ?>
                        Turno activo: ~<?php echo $tiempo_restante_activo; ?> min restantes
                        · <?php echo (int)$turno_activo['min_transcurrido']; ?> min transcurridos
                    <?php endif; ?>
                    · ~<?php echo $min_por_turno; ?> min/turno
                </p>
                <?php endif; ?>
            </div>
            <div class="stats-group">
                <div class="stat-item"><b><?php echo $t_espera; ?></b><span>Pendientes</span></div>
                <div class="stat-item"><b><?php echo $t_atencion; ?></b><span>En atención</span></div>
                <div class="stat-item"><b><?php echo $t_atendidos; ?></b><span>Finalizados</span></div>
            </div>
        </div>

        <div class="status-grid">

            <!-- COLUMNA 1: Próximos en espera con tiempos reales -->
            <section>
                <div class="column-header" style="color:var(--orange);">
                    <span class="material-symbols-outlined">timer</span> Próximos en espera
                </div>
                <?php if (!empty($pendientes_data)): ?>
                    <?php foreach ($pendientes_data as $row):
                        $espera = $row['espera_estimada'];
                        $badge_clase = $espera < 5 ? 'inmediato' : ($espera <= 20 ? 'pronto' : 'espera');
                        $borde_color = ($row['estado'] === 'Prioritario') ? '#ef4444' : 'var(--orange)';
                    ?>
                    <div class="turno-card" style="border-left-color:<?php echo $borde_color; ?>">
                        <div class="turno-info">
                            <b><?php echo htmlspecialchars($row['codigo_turno']); ?></b>
                            <small><?php echo date("h:i A", strtotime($row['fecha_creacion'])); ?></small>
                        </div>
                        <?php if ($row['estado'] === 'Prioritario'): ?>
                            <span class="badge st-prioridad">Prioridad</span>
                        <?php else: ?>
                            <span class="badge-tiempo <?php echo $badge_clase; ?>">
                                ~<?php echo $espera; ?> min
                            </span>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">No hay turnos pendientes.</div>
                <?php endif; ?>
            </section>

            <!-- COLUMNA 2: En atención / Llamados -->
            <section>
                <div class="column-header" style="color:var(--green);">
                    <span class="material-symbols-outlined">person_play</span> En atención / Llamados
                </div>
                <?php
                $res_at = $conexion->query("
                    SELECT *,
                           GREATEST(0, TIMESTAMPDIFF(MINUTE, fecha_llamado, NOW())) as min_transcurridos,
                           GREATEST(0, tiempo_espera - TIMESTAMPDIFF(MINUTE, fecha_llamado, NOW())) as min_restante
                    FROM turnos
                    WHERE estado IN ('Llamado a ventanilla','En atención')
                      AND servicio = '$mi_servicio'
                      AND DATE(fecha_creacion) = '$hoy'
                    ORDER BY fecha_llamado DESC
                ");
                if ($res_at && $res_at->num_rows > 0):
                    while ($row = $res_at->fetch_assoc()):
                        $min_trans = (int)$row['min_transcurridos'];
                        $restante  = (int)$row['min_restante'];
                        // Si ya pasó el tiempo estimado, sigue activo con mínimo 1 min
                        $restante  = max(1, $restante);
                ?>
                    <div class="turno-card" style="border-left-color:var(--green);">
                        <div class="turno-info">
                            <b><?php echo htmlspecialchars($row['codigo_turno']); ?></b>
                            <small>
                                <?php echo htmlspecialchars($row['estado']); ?> ·
                                <?php echo $min_trans; ?> min transcurridos
                                <?php if ($row['estado'] === 'En atención'): ?>
                                    · ~<?php echo $restante; ?> min restantes
                                <?php endif; ?>
                            </small>
                        </div>
                        <span class="badge st-atencion">Activo</span>
                    </div>
                <?php endwhile;
                else: ?>
                    <div class="empty-state">Nadie en ventanilla ahora.</div>
                <?php endif; ?>
            </section>

            <!-- COLUMNA 3: Atendidos -->
            <section>
                <div class="column-header"
                     style="color:var(--blue); cursor:pointer;"
                     onclick="window.location.href='reporte_diario.php'">
                    <span class="material-symbols-outlined">check_circle</span>
                    Atendidos (Ver todos)
                    <span class="material-symbols-outlined" style="font-size:16px; opacity:0.5;">open_in_new</span>
                </div>
                <?php
                $res_com = $conexion->query("
                    SELECT * FROM turnos
                    WHERE estado IN ('Finalizado','Completado')
                      AND servicio = '$mi_servicio'
                      AND DATE(fecha_creacion) = '$hoy'
                    ORDER BY id DESC LIMIT 5
                ");
                if ($res_com && $res_com->num_rows > 0):
                    while ($row = $res_com->fetch_assoc()): ?>
                    <div class="turno-card" style="border-left-color:var(--blue);">
                        <div class="turno-info">
                            <b><?php echo htmlspecialchars($row['codigo_turno']); ?></b>
                            <small>Finalizado a las <?php echo date("h:i A", strtotime($row['fecha_llamado'])); ?></small>
                        </div>
                    </div>
                    <?php endwhile;
                else: ?>
                    <div class="empty-state">Aún no hay turnos finalizados hoy.</div>
                <?php endif; ?>
            </section>

        </div><!-- /status-grid -->
    </div><!-- /content -->
</main>

<script>
// Auto-recarga cada 15 segundos para mantener los tiempos actualizados
setTimeout(() => location.reload(), 15000);
</script>

</body>
</html>