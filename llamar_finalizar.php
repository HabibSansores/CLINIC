<?php
include 'db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include 'auth_ventanilla.php';

/* 1. BUSCAR TURNO ACTUAL (Llamado o En atención) */
$sql_actual = "SELECT * FROM turnos 
               WHERE estado IN ('Llamado a ventanilla', 'En atención') 
               AND servicio = '$mi_servicio' LIMIT 1";
$res_actual = $conexion->query($sql_actual);
$turno = $res_actual->fetch_assoc();

/* 2. BUSCAR SIGUIENTE (Para el cuadro azul de la derecha) */
$sql_sig = "SELECT * FROM turnos
            WHERE estado IN ('Pendiente','Prioritario')
            AND servicio = '$mi_servicio'
            ORDER BY FIELD(estado,'Prioritario','Pendiente'), fecha_creacion ASC
            LIMIT 1";
$res_sig = $conexion->query($sql_sig);
$siguiente = $res_sig->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>SmartQueue – Llamar y Finalizar</title>
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet">
    <style>
        :root { --navy: #1a2235; --blue: #1e4fd8; --bg: #f4f7fa; --border: #e2e8f0; --green: #22c55e; }
        body { font-family: 'Sora', sans-serif; background: var(--bg); margin: 0; display: flex; height: 100vh; }
        
        .sidebar { width: 260px; background: var(--navy); color: white; display: flex; flex-direction: column; }
        .nav-item { padding: 15px 25px; display: flex; align-items: center; gap: 15px; color: rgba(255,255,255,0.6); text-decoration: none; font-size: 13px; }
        .nav-item.active { background: rgba(255,255,255,0.05); color: white; border-left: 3px solid var(--blue); }

        main { flex-grow: 1; overflow-y: auto; padding: 0; }
        .top-bar { background: var(--navy); color: white; padding: 12px 30px; font-size: 12px; opacity: 0.9; }
        
        .content { padding: 30px; max-width: 1200px; margin: 0 auto; display: grid; grid-template-columns: 1fr 300px; gap: 25px; }

        .main-card { background: #1e293b; color: white; border-radius: 8px; padding: 30px; display: flex; justify-content: space-between; align-items: center; grid-column: 1 / 2; }
        .turno-grande { font-size: 48px; font-weight: 800; margin: 0; }
        
        .badge-atencion { background: var(--green); color: white; padding: 5px 15px; border-radius: 4px; font-size: 12px; font-weight: 700; text-transform: uppercase; }
        .badge-llamado { background: #f59e0b; color: white; padding: 5px 15px; border-radius: 4px; font-size: 12px; font-weight: 700; text-transform: uppercase; }

        .action-list { background: white; border-radius: 8px; border: 1px solid var(--border); margin-top: 20px; overflow: hidden; }
        .action-item { display: flex; align-items: center; padding: 20px; border-bottom: 1px solid var(--border); text-decoration: none; color: inherit; transition: 0.2s; }
        .action-item:hover { background: #f8fafc; }
        .action-icon { width: 50px; color: #64748b; }
        .action-text b { display: block; color: var(--navy); font-size: 14px; }
        .action-text span { font-size: 12px; color: #94a3b8; }

        .side-cards { display: flex; flex-direction: column; gap: 20px; }
        .confirm-card { background: white; border-radius: 8px; border: 1px solid var(--border); padding: 20px; text-align: center; }
        
        .next-card { background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px; padding: 20px; }
        
        .btn-confirm { background: #1e293b; color: white; width: 100%; padding: 12px; border: none; border-radius: 4px; font-weight: 600; cursor: pointer; margin-top: 15px; text-decoration: none; display: block; text-align: center; }
        .btn-blue { background: #3b82f6; color: white; width: 100%; padding: 12px; border: none; border-radius: 4px; font-weight: 600; cursor: pointer; text-decoration: none; display: block; text-align: center; margin-top: 10px; }
    </style>
</head>
<body>

<aside class="sidebar">
    <div style="padding: 25px; font-weight: 800;">SmartQueue</div>
    <nav>
        <a href="operador_panel.php" class="nav-item"><span class="material-symbols-outlined">dashboard</span> Panel principal</a>
        <a href="fila_turnos.php" class="nav-item"><span class="material-symbols-outlined">list_alt</span> Fila de turnos</a>
        <a href="#" class="nav-item active"><span class="material-symbols-outlined">record_voice_over</span> Llamar turno</a>
        <a href="logout.php" class="nav-item"><span class="material-symbols-outlined">logout</span> Cerrar Sesión</a>
    </nav>
    <div style="margin-top:auto; padding: 25px; background: #111827;">
        MI VENTANILLA<br>
        <b style="font-size: 24px;"><?php echo $mi_ventanilla; ?></b><br>
        <small style="color: var(--blue); font-weight: 600;"><?php echo $mi_servicio; ?></small>
    </div>
</aside>

<main>
    <div class="top-bar">SmartQueue • Panel del Operador • <span>③ Llamar y Finalizar Turno</span></div>

    <div class="content">
        <section>
            <h2 style="color: var(--navy); margin-top: 0;">Llamar y Finalizar Turno</h2>
            <p style="color: #64748b; font-size: 14px; margin-bottom: 25px;">Gestiona las acciones sobre el turno de <b><?php echo $mi_servicio; ?></b></p>

            <?php if ($turno): 
                $es_atencion = ($turno['estado'] == 'En atención');
            ?>
            <div class="main-card">
                <div>
                    <span style="font-size: 11px; opacity: 0.6; letter-spacing: 1px;">TURNO EN GESTIÓN</span>
                    <h1 class="turno-grande"><?php echo $turno['codigo_turno']; ?></h1>
                    <div style="display:flex; gap: 10px; margin-top: 10px;">
                        <?php if($es_atencion): ?>
                            <span class="badge-atencion">En atención</span>
                        <?php else: ?>
                            <span class="badge-llamado">Llamado a ventanilla</span>
                        <?php endif; ?>
                        <span style="background: rgba(255,255,255,0.1); padding: 5px 10px; border-radius: 4px; font-size: 12px;">Ventanilla <?php echo $mi_ventanilla; ?></span>
                    </div>
                </div>
                <div style="text-align: right;">
                    <h3 style="margin:0;"><?php echo $turno['servicio']; ?></h3>
                    <p style="opacity: 0.6; font-size: 13px;">Desde las <?php echo date("h:i A", strtotime($turno['fecha_llamado'])); ?></p>
                </div>
            </div>

            <div class="action-list">
                <?php if (!$es_atencion): ?>
                    <a href="procesar_turno.php?accion=atender&id=<?php echo $turno['id']; ?>" class="action-item">
                        <div class="action-icon"><span class="material-symbols-outlined" style="color:#3b82f6">login</span></div>
                        <div class="action-text"><b>Paciente llegó</b><span>Confirmar que el paciente está en la ventanilla.</span></div>
                    </a>
                    <a href="javascript:location.reload();" class="action-item">
                        <div class="action-icon"><span class="material-symbols-outlined">phone_forwarded</span></div>
                        <div class="action-text"><b>Re-llamar turno</b><span>Vuelve a anunciar el turno en pantalla.</span></div>
                    </a>
                    <a href="procesar_turno.php?accion=no_asistio&id=<?php echo $turno['id']; ?>" class="action-item">
                        <div class="action-icon"><span class="material-symbols-outlined" style="color:#ef4444">cancel</span></div>
                        <div class="action-text"><b>No se presentó</b><span>El paciente no llegó a ventanilla.</span></div>
                    </a>

                <?php else: ?>
                    <a href="procesar_turno.php?accion=finalizar&id=<?php echo $turno['id']; ?>" class="action-item">
                        <div class="action-icon"><span class="material-symbols-outlined" style="color:var(--green)">check_circle</span></div>
                        <div class="action-text"><b>Finalizar atención</b><span>El paciente fue atendido correctamente.</span></div>
                    </a>
                    <?php endif; ?>
            </div>

            <?php else: ?>
                <div class="main-card" style="background: white; color: var(--navy); border: 1px solid var(--border);">
                    <p>No hay turnos activos de <b><?php echo $mi_servicio; ?></b> en esta ventanilla.</p>
                </div>
            <?php endif; ?>
        </section>

        <aside class="side-cards">
            <div class="next-card">
                <span style="font-size: 10px; font-weight: 700; color: #3b82f6; letter-spacing: 1px;">SIGUIENTE EN FILA</span>
                <?php if ($siguiente): ?>
                    <h3 style="margin: 10px 0 5px 0;"><?php echo $siguiente['codigo_turno']; ?></h3>
                    <p style="font-size: 12px; color: #64748b; margin: 0;"><?php echo $siguiente['servicio']; ?></p>
                    <a href="procesar_turno.php?accion=llamar_especifico&id=<?php echo $siguiente['id']; ?>" class="btn-blue">Llamar Siguiente →</a>
                <?php else: ?>
                    <p style="font-size: 12px; color: #64748b; margin-top: 10px;">No hay más turnos en espera.</p>
                <?php endif; ?>
            </div>

            <?php if ($turno && $es_atencion): ?>
            <div class="confirm-card">
                <span class="material-symbols-outlined" style="font-size: 48px; color: var(--green);">check_circle</span>
                <h4>¿Finalizar turno?</h4>
                <b style="font-size: 18px; color: var(--navy);"><?php echo $turno['codigo_turno']; ?></b>
                <a href="procesar_turno.php?accion=finalizar&id=<?php echo $turno['id']; ?>" class="btn-confirm">Confirmar</a>
            </div>
            <?php endif; ?>
        </aside>
    </div>
</main>

</body>
</html>