<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include 'db.php';
include 'auth_ventanilla.php'; 

// Capturar el filtro de la URL
$filtro = isset($_GET['filtro']) ? $_GET['filtro'] : 'Todos';

/**
 * LÓGICA DE FILTRADO SINCRONIZADA
 */
$where_clause = "WHERE DATE(fecha_creacion) = CURDATE() AND servicio = '$mi_servicio' ";

if ($filtro == 'En espera') {
    $where_clause .= "AND estado IN ('Pendiente', 'Prioritario') ";
} elseif ($filtro == 'Llamados') {
    $where_clause .= "AND estado IN ('Llamado a ventanilla', 'En atención') ";
} elseif ($filtro == 'Prioritarios') {
    $where_clause .= "AND estado = 'Prioritario' ";
} else {
    // Para 'Todos'
    $where_clause .= "AND estado IN ('Pendiente', 'Prioritario', 'Llamado a ventanilla', 'En atención', 'No se presentó', 'Completado') ";
}

// ORDEN ACTUALIZADO: 1. Atención, 2. Llamados, 3. Prioritarios, 4. Pendientes
$sql_tabla = "SELECT * FROM turnos $where_clause 
              ORDER BY FIELD(estado, 'En atención', 'Llamado a ventanilla', 'Prioritario', 'Pendiente', 'No se presentó', 'Completado'), fecha_creacion ASC";

$res_tabla = $conexion->query($sql_tabla);

// Contador de espera (Pendientes + Prioritarios)
$total_espera = $conexion->query("SELECT COUNT(*) as t FROM turnos WHERE estado IN ('Pendiente', 'Prioritario') AND servicio = '$mi_servicio' AND DATE(fecha_creacion) = CURDATE()")->fetch_assoc()['t'];

if (!$res_tabla) {
    die("Error en la consulta: " . $conexion->error);
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>SmartQueue – Fila de Turnos</title>
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet">
    <style>
        :root { --navy: #1a2235; --blue: #1e4fd8; --bg: #f4f7fa; --border: #e2e8f0; --orange: #f59e0b; --red: #ef4444; --green: #10b981; }
        body { font-family: 'Sora', sans-serif; background: var(--bg); margin: 0; display: flex; height: 100vh; overflow: hidden; }
        .sidebar { width: 260px; background: var(--navy); color: white; display: flex; flex-direction: column; flex-shrink: 0; }
        .nav-item { padding: 12px 25px; display: flex; align-items: center; gap: 15px; color: rgba(255,255,255,0.6); text-decoration: none; font-size: 13px; }
        .nav-item.active { background: rgba(255,255,255,0.05); color: white; border-left: 3px solid var(--blue); }
        main { flex-grow: 1; display: flex; flex-direction: column; overflow: hidden; }
        .top-bar { background: var(--navy); color: white; padding: 10px 30px; font-size: 12px; display: flex; align-items: center; gap: 10px; }
        .content-wrapper { display: grid; grid-template-columns: 1fr 350px; gap: 25px; padding: 30px; overflow-y: auto; }
        
        .queue-table { width: 100%; border-collapse: collapse; background: white; border-radius: 8px; overflow: hidden; font-size: 13px; }
        .queue-table th { text-align: left; padding: 15px; color: #64748b; font-weight: 600; border-bottom: 2px solid var(--bg); font-size: 11px; }
        .queue-table td { padding: 15px; border-bottom: 1px solid var(--bg); }
        .queue-table tr { cursor: pointer; transition: 0.2s; }
        .queue-table tr:hover { background-color: #f8fafc; }
        .queue-table tr.selected { background-color: #eff6ff; border-left: 4px solid var(--blue); }

        .status-badge { padding: 6px 12px; border-radius: 4px; font-size: 10px; font-weight: 700; text-align: center; display: inline-block; width: 115px; text-transform: uppercase; }
        .st-espera { background: #fff7ed; color: #f59e0b; border: 1px solid #fed7aa; }
        .st-atencion { background: #f0fdf4; color: #22c55e; border: 1px solid #bbf7d0; }
        .st-prioritario { background: #f3e8ff; color: #a855f7; border: 1px solid #d8b4fe; }
        .st-cancelado { background: #fee2e2; color: #ef4444; border: 1px solid #fecaca; }
        .st-completado { background: #eff6ff; color: #3b82f6; border: 1px solid #bfdbfe; }
        
        .detail-card { background: white; border-radius: 8px; border: 1px solid var(--border); padding: 25px; position: sticky; top: 0; min-height: 400px; box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1); }
        .service-tag { border: 1.5px solid var(--orange); color: var(--orange); padding: 5px 15px; border-radius: 2px; font-size: 12px; font-weight: 700; display: inline-block; margin-bottom: 25px; background: #fffbeb; }
        .info-row { display: flex; justify-content: space-between; margin-bottom: 18px; font-size: 13px; }
        .info-label { color: #94a3b8; }
        .info-value { color: var(--navy); font-weight: 600; }
        
        .btn-call-now { background: #1e293b; color: white; padding: 14px; border: none; border-radius: 4px; font-weight: 600; width: 100%; margin-top: 10px; font-size: 14px; display: block; text-align: center; text-decoration: none; }
        .btn-outline { background: white; color: #1e293b; border: 1px solid var(--border); padding: 10px; border-radius: 4px; font-weight: 600; width: 100%; font-size: 13px; margin-top: 10px; display: block; text-align: center; text-decoration: none; }
        .btn-danger-link { display: block; text-align: center; color: #ef4444; font-size: 13px; text-decoration: none; margin-top: 15px; font-weight: 600; }

        .filter-bar { display: flex; gap: 10px; margin-bottom: 20px; }
        .filter-btn { padding: 10px 20px; border: 1px solid var(--border); border-radius: 4px; text-decoration: none; font-size: 12px; font-weight: 600; color: var(--navy); background: white; }
        .filter-btn.active { background: var(--navy); color: white; border-color: var(--navy); }
    </style>
</head>
<body>

<aside class="sidebar">
    <div style="padding: 25px; font-weight: 800;">SmartQueue</div>
    <nav>
        <a href="operador_panel.php" class="nav-item"><span class="material-symbols-outlined">dashboard</span> Panel principal</a>
        <a href="fila_turnos.php" class="nav-item active"><span class="material-symbols-outlined">list_alt</span> Fila de turnos</a>
        <a href="llamar_finalizar.php" class="nav-item"><span class="material-symbols-outlined">record_voice_over</span> Llamar turno</a>
        <a href="indicadores.php" class="nav-item"><span class="material-symbols-outlined">analytics</span> Indicadores</a>
        <a href="logout.php" class="nav-item logout-item" style="color:#ff6b6b"><span class="material-symbols-outlined">logout</span> Cerrar Sesión</a>
    </nav>
    <div style="margin-top:auto; padding: 25px; background: #111827;">
        MI VENTANILLA<br><b style="font-size: 24px;"><?php echo $mi_ventanilla; ?></b><br>
        <span style="font-size: 11px; color: var(--blue); font-weight: 600;"><?php echo $mi_servicio; ?></span>
    </div>
</aside>

<main>
    <div class="top-bar">
        <span>SmartQueue</span> • <span>Panel del Operador</span> • <span style="opacity: 0.6;">Fila de Turnos</span>
    </div>

    <div class="content-wrapper">
        <section class="main-panel">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <div id="contador-header">
                    <h2 style="margin:0; color:var(--navy);">Fila de Turnos</h2>
                    <p style="margin:5px 0; color:#64748b; font-size:13px;"><?php echo $total_espera; ?> pacientes en espera para su servicio.</p>
                </div>
            </div>

            <div class="filter-bar">
                <a href="?filtro=Todos" class="filter-btn <?php echo $filtro == 'Todos' ? 'active' : ''; ?>">Todos</a>
                <a href="?filtro=En espera" class="filter-btn <?php echo $filtro == 'En espera' ? 'active' : ''; ?>">En espera</a>
                <a href="?filtro=Llamados" class="filter-btn <?php echo $filtro == 'Llamados' ? 'active' : ''; ?>">En atención</a>
                <a href="?filtro=Prioritarios" class="filter-btn <?php echo $filtro == 'Prioritarios' ? 'active' : ''; ?>">Prioritarios</a>
            </div>

            <div id="contenedor-tabla">
                <table class="queue-table" id="tabla-turnos">
                    <thead>
                        <tr>
                            <th>POS.</th>
                            <th>CÓDIGO</th>
                            <th>SERVICIO</th>
                            <th>HORA</th>
                            <th>ESTADO</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($res_tabla->num_rows > 0): ?>
                            <?php 
                            $pos = 1;
                            while($row = $res_tabla->fetch_assoc()): 
                                $st = $row['estado'];
                                $clase = 'st-espera'; $txt = $st;

                                if($st == 'Llamado a ventanilla') { $clase = 'st-atencion'; $txt = 'Llamado'; }
                                elseif($st == 'En atención') { $clase = 'st-atencion'; $txt = 'Atendiendo'; }
                                elseif($st == 'Prioritario') { $clase = 'st-prioritario'; $txt = 'Prioritario'; }
                                elseif($st == 'No se presentó') { $clase = 'st-cancelado'; $txt = 'Ausente'; }
                                elseif($st == 'Completado') { $clase = 'st-completado'; $txt = 'Finalizado'; }
                            ?>
                            <tr id="fila-<?php echo $row['id']; ?>" onclick='seleccionarTurno(<?php echo json_encode($row); ?>, this)'>
                                <td style="color:#94a3b8;"><?php echo ($st == 'Pendiente' || $st == 'Prioritario') ? $pos++ : '—'; ?></td>
                                <td style="font-weight: 700; color: var(--blue);"><?php echo $row['codigo_turno']; ?></td>
                                <td><?php echo $row['servicio']; ?></td>
                                <td><?php echo date("h:i A", strtotime($row['fecha_creacion'])); ?></td>
                                <td><span class="status-badge <?php echo $clase; ?>"><?php echo $txt; ?></span></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="5" style="text-align:center; padding:40px; color:#64748b;">No hay turnos registrados.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <aside class="side-panel" id="detalle-turno">
            <div class="detail-card" style="display: flex; align-items: center; justify-content: center; color: #94a3b8; text-align: center;">
                <p>Selecciona un turno de la lista para gestionar al paciente</p>
            </div>
        </aside>
    </div>
</main>

<script>
let idSeleccionado = null;

function seleccionarTurno(turno, elemento) {
    idSeleccionado = turno.id; 
    document.querySelectorAll('#tabla-turnos tr').forEach(tr => tr.classList.remove('selected'));
    elemento.classList.add('selected');

    const contenedor = document.getElementById('detalle-turno');
    const hora = new Date(turno.fecha_creacion).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});

    let botonesHTML = '';
    
    if (turno.estado === 'Llamado a ventanilla') {
        botonesHTML = `
            <a href="procesar_turno.php?accion=atender&id=${turno.id}" class="btn-call-now" style="background:var(--blue)">Llegó a Ventanilla</a>
            <a href="procesar_turno.php?accion=no_asistio&id=${turno.id}" class="btn-danger-link">No se presentó</a>
        `;
    } else if (turno.estado === 'En atención') {
        botonesHTML = `
            <div style="background: #f0fdf4; padding: 15px; border-radius: 4px; color: #166534; font-size: 12px; margin-bottom: 15px; text-align: center; font-weight: 600; border: 1px solid #bbf7d0;">PACIENTE EN CONSULTA </div>
            <a href="procesar_turno.php?accion=finalizar&id=${turno.id}" class="btn-call-now" style="background: #000;">Finalizar Atención</a>
        `;
    } else if (turno.estado === 'Pendiente' || turno.estado === 'Prioritario') {
        botonesHTML = `
            <a href="procesar_turno.php?accion=llamar_especifico&id=${turno.id}" class="btn-call-now">Llamar este turno</a>
            <a href="procesar_turno.php?accion=marcar_prioridad&id=${turno.id}" class="btn-outline">Convertir en Prioritario</a>
            <a href="procesar_turno.php?accion=no_asistio&id=${turno.id}" class="btn-danger-link">Cancelar turno</a>
        `;
    } else {
        botonesHTML = `<p style="text-align:center; color:#94a3b8; font-size:12px; margin-top:20px;">Turno finalizado/cerrado.</p>`;
    }

    contenedor.innerHTML = `
        <div class="detail-card">
            <h3 style="font-size: 32px; color: var(--navy); margin: 0 0 5px 0; font-weight: 700;">${turno.codigo_turno}</h3>
            <div class="service-tag">${turno.servicio.toUpperCase()}</div>
            
            <div class="info-row"><span class="info-label">Estado actual</span><span class="info-value" style="color:var(--blue)">${turno.estado}</span></div>
            <div class="info-row"><span class="info-label">Hora registro</span><span class="info-value">${hora}</span></div>
            <div class="info-row"><span class="info-label">Ventanilla</span><span class="info-value"><?php echo $mi_ventanilla; ?></span></div>

            <hr style="border:0; border-top:1px solid #eee; margin: 20px 0;">
            <div class="actions">${botonesHTML}</div>
        </div>
    `;
}

// Auto-actualizar la tabla sin perder la selección
function actualizarFilaDinamica() {
    const urlParams = new URLSearchParams(window.location.search);
    const filtro = urlParams.get('filtro') || 'Todos';
    fetch(window.location.pathname + '?filtro=' + filtro)
        .then(response => response.text())
        .then(html => {
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const nuevaTabla = doc.getElementById('contenedor-tabla');
            const nuevoContador = doc.getElementById('contador-header');
            
            if(nuevaTabla) document.getElementById('contenedor-tabla').innerHTML = nuevaTabla.innerHTML;
            if(nuevoContador) document.getElementById('contador-header').innerHTML = nuevoContador.innerHTML;

            if (idSeleccionado) {
                const fila = document.getElementById('fila-' + idSeleccionado);
                if (fila) fila.classList.add('selected');
            }
        });
}

setInterval(actualizarFilaDinamica, 8000); // Cada 8 segundos
</script>
</body>
</html>