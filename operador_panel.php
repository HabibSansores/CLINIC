<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
date_default_timezone_set('America/Merida'); 
include 'db.php';
include 'auth_ventanilla.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

$nombre_completo = $_SESSION['usuario_nombre'] ?? 'Operador'; 
$ventanilla = $mi_ventanilla;

// --- 1. SISTEMA LIMPIADOR AUTOMÁTICO (CADUCIDAD 15 MIN) ---
// Filtra solo por servicio (la tabla turnos no tiene columna ventanilla)
$minutos_tolerancia = 15;
$sql_limpiador = "UPDATE turnos 
                  SET estado = 'No se presentó' 
                  WHERE estado = 'Llamado a ventanilla' 
                  AND servicio = '$mi_servicio'
                  AND fecha_llamado < DATE_SUB(NOW(), INTERVAL $minutos_tolerancia MINUTE)";
$conexion->query($sql_limpiador);

// --- CONSULTAS DE DATOS (filtradas por servicio + fecha de hoy) ---
$hora_actual = (int)date('H');
$tipo_turno  = ($hora_actual >= 6 && $hora_actual < 14) ? "Turno de mañana" : "Turno de tarde";

$total_espera = $conexion->query("
    SELECT COUNT(*) as t FROM turnos 
    WHERE estado IN ('Pendiente', 'Prioritario') 
      AND servicio = '$mi_servicio'
      AND DATE(fecha_creacion) = CURDATE()
")->fetch_assoc()['t'];

$total_atendidos = $conexion->query("
    SELECT COUNT(*) as t FROM turnos 
    WHERE estado   = 'Completado' 
      AND servicio = '$mi_servicio'
      AND DATE(fecha_creacion) = CURDATE()
")->fetch_assoc()['t'];

$no_presentaron = $conexion->query("
    SELECT COUNT(*) as t FROM turnos 
    WHERE estado   = 'No se presentó' 
      AND servicio = '$mi_servicio'
      AND DATE(fecha_creacion) = CURDATE()
")->fetch_assoc()['t'];

// =============================================
// PROMEDIO DE ESPERA — BASADO EN tiempo_espera
// Filtrado por servicio + ventanilla
// =============================================

// PASO 1: Leer tiempo_espera configurado para este servicio
// (es un valor fijo por servicio: CG=20, UR=5, FA=10, etc.)
$res_tiempo_servicio = $conexion->query("
    SELECT tiempo_espera 
    FROM turnos 
    WHERE servicio = '$mi_servicio' 
      AND tiempo_espera > 0
    ORDER BY id DESC 
    LIMIT 1
")->fetch_assoc();

// Fallback: 10 min si no hay registros aún
$min_por_turno = max(1, (int)($res_tiempo_servicio['tiempo_espera'] ?? 10));

// PASO 2: Turno activo del servicio (llamado a ventanilla o en atención)
$res_actual = $conexion->query("
    SELECT * FROM turnos 
    WHERE estado   IN ('Llamado a ventanilla', 'En atención') 
      AND servicio = '$mi_servicio'
    ORDER BY FIELD(estado, 'En atención', 'Llamado a ventanilla'), fecha_llamado DESC 
    LIMIT 1
");
$turno_actual = $res_actual->fetch_assoc();

// Tiempo transcurrido del turno activo y cuánto le queda
$tiempo_ya_usado = 0;
$tiempo_restante_turno_actual = 0;

if ($turno_actual && $turno_actual['fecha_llamado']) {
    $inicio_llamado   = new DateTime($turno_actual['fecha_llamado']);
    $ahora_dt         = new DateTime();
    $diff_seg         = $ahora_dt->getTimestamp() - $inicio_llamado->getTimestamp();
    $tiempo_ya_usado  = (int)floor($diff_seg / 60);

    // Tiempo restante = tiempo_espera del turno activo - minutos ya transcurridos
    $min_turno_activo             = max(1, (int)($turno_actual['tiempo_espera'] ?? $min_por_turno));
    $tiempo_restante_turno_actual = max(0, $min_turno_activo - $tiempo_ya_usado);
}

// PASO 3: Turnos pendientes del servicio (aún sin ventanilla asignada)
// Se ordenan: Prioritario primero, luego por fecha de creación (FIFO)
$res_pendientes_detalle = $conexion->query("
    SELECT id, codigo_turno, servicio, estado, tiempo_espera, fecha_creacion
    FROM turnos 
    WHERE estado IN ('Pendiente', 'Prioritario')
      AND servicio = '$mi_servicio'
      AND DATE(fecha_creacion) = CURDATE()
    ORDER BY CASE WHEN estado = 'Prioritario' THEN 1 ELSE 2 END, fecha_creacion ASC
");

$pendientes_lista = [];
while ($row = $res_pendientes_detalle->fetch_assoc()) {
    $pendientes_lista[] = $row;
}
$pendientes_count = count($pendientes_lista);

// PASO 4: Calcular espera acumulada por posición usando tiempo_espera de cada turno
// Espera del turno en posición P = tiempo_restante_actual + suma(tiempo_espera de pos 1..P-1) + tiempo_espera[P]
// El promedio general = promedio de todas las esperas individuales

$espera_por_posicion = []; // espera estimada para cada turno en fila
$acumulado = $tiempo_restante_turno_actual; // empieza con lo que queda del turno activo

foreach ($pendientes_lista as $idx => $pt) {
    $te = max(1, (int)($pt['tiempo_espera'] ?? $min_por_turno));
    // El turno en posición $idx+1 espera el acumulado ANTES de que lo llamen
    $espera_por_posicion[$pt['id']] = $acumulado;
    $acumulado += $te; // siguiente turno espera también la duración de este
}

// Promedio de espera = promedio de todos los tiempos de espera individuales
if ($pendientes_count > 0) {
    $suma_esperas  = array_sum($espera_por_posicion);
    $prom_estimado = round($suma_esperas / $pendientes_count);
    $espera_promedio = "~{$prom_estimado} min";
} elseif ($turno_actual) {
    // Solo hay turno activo, próximo espera lo que reste
    $espera_promedio = "~" . max(1, $tiempo_restante_turno_actual) . " min";
} else {
    $espera_promedio = "0 min";
}

// =============================================
// FIN DEL CÁLCULO DE PROMEDIO DE ESPERA
// =============================================

/* FILA DE PRÓXIMOS — reutilizamos $pendientes_lista ya calculada (máx 5) */
$proximos_lista = array_slice($pendientes_lista, 0, 5);

// Tiempo transcurrido del turno activo (para mostrar en pantalla)
$tiempo_transcurrido = "0 min 0 seg";
if ($turno_actual && $turno_actual['fecha_llamado']) {
    $inicio = new DateTime($turno_actual['fecha_llamado']);
    $ahora = new DateTime();
    $diferencia = $inicio->diff($ahora);
    $tiempo_transcurrido = $diferencia->format('%i min %s seg');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>SmartQueue – Panel del Operador</title>
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet">
    <style>
        :root { --navy: #1a2235; --blue: #1e4fd8; --bg: #f4f7fa; --text: #8e98ab; --green: #10b981; --red: #ef4444; --orange: #f59e0b; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Sora', sans-serif; background: var(--bg); display: flex; height: 100vh; overflow: hidden; }
        
        .sidebar { width: 260px; background: var(--navy); color: white; display: flex; flex-direction: column; flex-shrink: 0; }
        .sidebar-header { padding: 25px; font-size: 14px; font-weight: 700; opacity: 0.8; }
        .nav-item { padding: 12px 25px; display: flex; align-items: center; gap: 15px; color: rgba(255,255,255,0.6); text-decoration: none; font-size: 13px; transition: 0.3s; }
        .nav-item:hover { background: rgba(255,255,255,0.05); color: white; }
        .nav-item.active { background: rgba(255,255,255,0.05); color: white; border-left: 3px solid var(--blue); }
        .logout-item { color: #ff6b6b; margin-top: 5px; }
        .logout-item:hover { background: rgba(239, 68, 68, 0.1); color: #ff4444; }
        .ventanilla-box { margin-top: auto; padding: 25px; background: rgba(0,0,0,0.1); font-size: 12px; }

        main { flex-grow: 1; padding: 30px 40px; overflow-y: auto; }
        .panel-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 30px; }
        .header-left h1 { font-size: 24px; color: var(--navy); font-weight: 800; }
        .header-left p { font-size: 13px; color: var(--text); margin-top: 5px; }
        .header-right { text-align: right; }
        .header-right .time { font-size: 30px; font-weight: 800; color: var(--navy); }
        .header-right .date { font-size: 12px; color: var(--blue); font-weight: 600; text-transform: capitalize; }

        .stats-container { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 30px; }
        .stat-box { background: white; padding: 20px; border-radius: 8px; display: flex; align-items: center; gap: 15px; border: 1px solid #edf2f7; }
        .stat-val { font-size: 24px; font-weight: 800; color: var(--navy); display: block; }
        .stat-label { font-size: 11px; color: var(--text); font-weight: 600; }

        /* Tooltip para explicar el cálculo del promedio */
        .stat-box-espera { position: relative; cursor: help; }
        .stat-box-espera:hover .espera-tooltip { display: block; }
        .espera-tooltip {
            display: none;
            position: absolute;
            bottom: calc(100% + 8px);
            left: 50%;
            transform: translateX(-50%);
            background: var(--navy);
            color: white;
            font-size: 11px;
            padding: 8px 12px;
            border-radius: 6px;
            white-space: nowrap;
            z-index: 10;
            font-weight: 400;
            line-height: 1.5;
        }
        .espera-tooltip::after {
            content: '';
            position: absolute;
            top: 100%;
            left: 50%;
            transform: translateX(-50%);
            border: 5px solid transparent;
            border-top-color: var(--navy);
        }

        .call-card { background: #1a2235; color: white; border-radius: 8px; padding: 25px 45px; display: flex; flex-direction: column; gap: 20px; margin-bottom: 35px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); }
        .call-content { display: flex; align-items: center; justify-content: space-between; width: 100%; }
        .call-main-info { display: flex; align-items: center; gap: 45px; }
        .call-number { font-size: 68px; font-weight: 800; letter-spacing: -2px; }
        .call-details h4 { font-size: 20px; font-weight: 700; margin-bottom: 4px; color: #fff; }
        .call-details p { font-size: 13px; color: rgba(255,255,255,0.5); }

        .badge-status { background: #10b981; color: white; padding: 10px 18px; border-radius: 8px; font-weight: 800; font-size: 11px; margin-right: 15px; }
        .badge-atencion { background: var(--orange); }

        .btn-finish { background: #000000; color: white; padding: 12px 25px; border-radius: 6px; font-weight: 700; text-decoration: none; font-size: 13px; transition: 0.2s; border: 1px solid rgba(255,255,255,0.2); }
        .btn-atender { background: var(--blue); color: white; padding: 12px 25px; border-radius: 6px; font-weight: 700; text-decoration: none; font-size: 13px; transition: 0.2s; }
        .btn-recall { background: rgba(255,255,255,0.1); color: white; padding: 12px 18px; border-radius: 6px; font-weight: 600; text-decoration: none; margin-left: 10px; font-size: 13px; display: flex; align-items: center; gap: 8px; }
        
        .timer-alerta { color: var(--red) !important; font-weight: 800; animation: blink 1s infinite; }
        @keyframes blink { 50% { opacity: 0.5; } }

        .table-queue { background: white; border-radius: 8px; border: 1px solid #edf2f7; overflow: hidden; }
        .row-queue { display: grid; grid-template-columns: 60px 120px 1fr 140px 100px; padding: 15px 25px; border-bottom: 1px solid #f7fafc; align-items: center; }
        .btn-prio { color: var(--orange); border: 1px solid var(--orange); padding: 5px 10px; border-radius: 4px; font-size: 10px; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 4px; transition: 0.2s; }
        .tag-prio { background: #fff3e0; color: #e65100; padding: 3px 8px; border-radius: 4px; font-size: 10px; font-weight: 800; }

        /* Etiqueta de min/turno debajo del promedio */
        .stat-sublabel { font-size: 10px; color: var(--blue); font-weight: 600; margin-top: 2px; display: block; }
    </style>
</head>
<body>

<aside class="sidebar">
    <div class="sidebar-header">SmartQueue</div>
    <nav>
        <a href="operador_panel.php" class="nav-item active">
            <span class="material-symbols-outlined">dashboard</span> Panel principal
        </a>
        <a href="fila_turnos.php" class="nav-item">
            <span class="material-symbols-outlined">list_alt</span> Fila de turnos
        </a>
        <a href="llamar_finalizar.php" class="nav-item">
            <span class="material-symbols-outlined">record_voice_over</span> Llamar turno
        </a>
        <a href="logout.php" class="nav-item logout-item">
            <span class="material-symbols-outlined">logout</span> Cerrar Sesión
        </a>
    </nav>
    <div class="ventanilla-box">
        Mi Ventanilla<br>
        <b>Ventanilla <?php echo $ventanilla; ?></b><br>
        <small style="color:var(--blue)"><?php echo $mi_servicio; ?></small>
    </div>
</aside>

<main>
    <div class="panel-header">
        <div class="header-left">
            <h1>Panel del Operador</h1>
            <p>
                Bienvenida, <?php echo htmlspecialchars($nombre_completo); ?> 
                · <?php echo $mi_servicio; ?> 
                · <?php echo $tipo_turno; ?>
            </p>
        </div>
        <div class="header-right">
            <div class="time" id="reloj-header"><?php echo date("H:i"); ?></div>
            <div class="date">
                <?php
                $dias  = ["Domingo","Lunes","Martes","Miércoles","Jueves","Viernes","Sábado"];
                $meses = ["","Enero","Febrero","Marzo","Abril","Mayo","Junio","Julio","Agosto","Septiembre","Octubre","Noviembre","Diciembre"];
                echo $dias[date('w')] . " " . date('d') . " de " . $meses[(int)date('n')] . ", " . date('Y');
                ?>
            </div>
        </div>
    </div>

    <div class="stats-container">
        <div class="stat-box">
            <span class="material-symbols-outlined">menu</span>
            <div>
                <span class="stat-val"><?php echo $total_espera; ?></span>
                <span class="stat-label">En espera</span>
            </div>
        </div>
        <div class="stat-box">
            <span class="material-symbols-outlined" style="color:var(--green)">check_circle</span>
            <div>
                <span class="stat-val"><?php echo $total_atendidos; ?></span>
                <span class="stat-label">Atendidos hoy</span>
            </div>
        </div>
        <div class="stat-box">
            <span class="material-symbols-outlined" style="color:var(--red)">not_interested</span>
            <div>
                <span class="stat-val"><?php echo $no_presentaron; ?></span>
                <span class="stat-label">No se presentaron</span>
            </div>
        </div>

        <!-- STAT: Espera promedio con tooltip explicativo -->
        <div class="stat-box stat-box-espera">
            <span class="material-symbols-outlined" style="color:var(--orange)">schedule</span>
            <div>
                <span class="stat-val" id="espera-promedio-val"><?php echo $espera_promedio; ?></span>
                <span class="stat-label">Espera promedio</span>
                <span class="stat-sublabel" id="espera-sublabel">~<?php echo $min_por_turno; ?> min/turno</span>
            </div>
            <div class="espera-tooltip" id="espera-tooltip">
                <?php if ($pendientes_count > 0): ?>
                    <?php echo $pendientes_count; ?> turno(s) en fila<br>
                    Tiempo configurado del servicio: <?php echo $min_por_turno; ?> min/turno<br>
                    <?php if ($turno_actual): ?>
                        Turno activo: ~<span id="tooltip-restante"><?php echo $tiempo_restante_turno_actual; ?></span> min restantes
                    <?php endif; ?>
                <?php else: ?>
                    Sin fila activa · <?php echo $min_por_turno; ?> min/turno (según servicio)
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- TARJETA TURNO ACTIVO -->
    <div class="call-card">
        <?php if ($turno_actual): ?>
            <div class="call-content">
                <div class="call-main-info">
                    <div class="call-number"><?php echo htmlspecialchars($turno_actual['codigo_turno']); ?></div>
                    <div class="call-details">
                        <h4><?php echo htmlspecialchars($turno_actual['servicio']); ?></h4>
                        <p>
                            Estado: <b><?php echo strtoupper($turno_actual['estado']); ?></b>
                            · ⏳ <span id="timer-atencion"><?php echo $tiempo_transcurrido; ?></span>
                        </p>
                    </div>
                </div>
                <div style="display:flex; align-items:center;">
                    <?php if ($turno_actual['estado'] == 'Llamado a ventanilla'): ?>
                        <div class="badge-status">LLAMADO...</div>
                        <a href="procesar_turno.php?accion=atender&id=<?php echo $turno_actual['id']; ?>" class="btn-atender">
                            Llegó a ventanilla
                        </a>
                        <a href="javascript:location.reload()" class="btn-recall">
                            <span class="material-symbols-outlined">volume_up</span> Re-llamar
                        </a>
                    <?php else: ?>
                        <div class="badge-status badge-atencion">EN ATENCIÓN</div>
                        <a href="procesar_turno.php?accion=finalizar&id=<?php echo $turno_actual['id']; ?>" class="btn-finish"
                           onclick="return confirm('¿Finalizar esta atención?')">
                            Finalizar turno
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="call-content">
                <div class="call-main-info">
                    <div class="call-number" style="opacity:0.1;">-- ---</div>
                    <div class="call-details">
                        <h4>Sin turno activo</h4>
                        <p>Listo para llamar al siguiente en <b><?php echo htmlspecialchars($mi_servicio); ?></b></p>
                    </div>
                </div>
                <a href="procesar_turno.php?accion=llamar_siguiente"
                   style="background:var(--green); color:white; padding:15px 30px; border-radius:8px; font-weight:800; text-decoration:none;">
                    LLAMAR SIGUIENTE
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- FILA DE PRÓXIMOS -->
    <h3 style="font-size:14px; margin-bottom:15px; color:var(--navy); font-weight:700;">
        Próximos en fila
        <?php if ($pendientes_count > 0): ?>
            <span id="espera-rango" style="font-size:11px; color:var(--text); font-weight:400; margin-left:8px;">
                · espera estimada por posición:
                <?php
                $primero = reset($espera_por_posicion);
                $ultimo  = end($espera_por_posicion);
                if ($pendientes_count == 1) {
                    echo "~{$primero} min";
                } else {
                    echo "~{$primero} – ~{$ultimo} min";
                }
                ?>
            </span>
        <?php endif; ?>
    </h3>

    <div class="table-queue">
        <?php if (!empty($proximos_lista)): ?>
            <?php
            $pos = 1;
            foreach ($proximos_lista as $p):
                $espera_pos = $espera_por_posicion[$p['id']] ?? 0;
                $te_turno   = max(1, (int)($p['tiempo_espera'] ?? $min_por_turno));
            ?>
            <div class="row-queue" data-pos="<?php echo $pos; ?>" data-te="<?php echo $te_turno; ?>">
                <span style="color:var(--text)"><?php echo $pos; ?></span>
                <span style="font-weight:700; color:var(--blue)"><?php echo htmlspecialchars($p['codigo_turno']); ?></span>
                <span style="font-size:13px;"><?php echo htmlspecialchars($p['servicio']); ?></span>
                <div style="text-align:center;">
                    <?php if ($p['estado'] == 'Pendiente'): ?>
                        <a href="procesar_turno.php?accion=marcar_prioridad&id=<?php echo $p['id']; ?>" class="btn-prio">
                            <span class="material-symbols-outlined" style="font-size:14px;">star</span> Prioridad
                        </a>
                    <?php else: ?>
                        <span class="tag-prio">PREFERENCIAL</span>
                    <?php endif; ?>
                </div>
                <!-- Espera estimada individual — se actualiza en JS -->
                <span class="espera-fila-val" style="text-align:right; font-size:11px; color:var(--orange); font-weight:700;">
                    ~<?php echo $espera_pos; ?> min
                </span>
            </div>
            <?php $pos++; endforeach; ?>
        <?php else: ?>
            <div style="padding:20px; text-align:center; color:var(--text); font-size:12px;">
                No hay pacientes en espera.
            </div>
        <?php endif; ?>
    </div>
</main>

<script>
// ─── DATOS FIJOS DESDE PHP (no cambian sin recargar) ──────────────
const FECHA_LLAMADO   = "<?php echo $turno_actual['fecha_llamado'] ?? ''; ?>";
const MIN_TURNO_ACTIVO = <?php echo $turno_actual ? max(1, (int)($turno_actual['tiempo_espera'] ?? $min_por_turno)) : 0; ?>;
const MIN_POR_TURNO   = <?php echo $min_por_turno; ?>;
const PENDIENTES_COUNT = <?php echo $pendientes_count; ?>;
const HAY_TURNO_ACTIVO = <?php echo $turno_actual ? 'true' : 'false'; ?>;
const LIMITE_MS        = <?php echo $minutos_tolerancia; ?> * 60 * 1000;

// tiempo_espera individual de cada fila (en orden de posición)
const TE_FILA = [<?php
    $te_arr = [];
    foreach ($proximos_lista as $p) {
        $te_arr[] = max(1, (int)($p['tiempo_espera'] ?? $min_por_turno));
    }
    echo implode(',', $te_arr);
?>];

// ─── ANUNCIO DE VOZ ───────────────────────────────────────────────
function anunciarTurno(codigo, ventanilla) {
    if ('speechSynthesis' in window) {
        window.speechSynthesis.cancel();
        const codigoSeparado = codigo.split('').join(' ');
        const msg = new SpeechSynthesisUtterance(
            `Turno ${codigoSeparado}, pase a ventanilla ${ventanilla}`
        );
        msg.lang = 'es-ES';
        msg.rate = 0.8;
        window.speechSynthesis.speak(msg);
    }
}

// ─── MOTOR PRINCIPAL — se ejecuta cada segundo ────────────────────
function actualizarTodo() {
    const ahora = Date.now();

    // 1. Calcular minutos ya transcurridos del turno activo
    let minTranscurridos = 0;
    let tiempoRestante   = 0;

    if (HAY_TURNO_ACTIVO && FECHA_LLAMADO) {
        const fechaInicio  = new Date(FECHA_LLAMADO.replace(/-/g, "/")).getTime();
        const diffMs       = ahora - fechaInicio;
        const diffSeg      = Math.floor(diffMs / 1000);
        minTranscurridos   = Math.floor(diffMs / 60000);
        tiempoRestante     = Math.max(0, MIN_TURNO_ACTIVO - minTranscurridos);

        // — Timer del turno activo —
        const minUI  = Math.floor(diffSeg / 60);
        const segUI  = diffSeg % 60;
        const timer  = document.getElementById('timer-atencion');
        if (timer) {
            timer.textContent = `${minUI} min ${segUI} seg`;
            if (diffMs >= LIMITE_MS) timer.classList.add('timer-alerta');
        }

        // — Tooltip: minutos restantes del turno activo —
        const tooltipRest = document.getElementById('tooltip-restante');
        if (tooltipRest) tooltipRest.textContent = tiempoRestante;
    }

    // 2. Recalcular espera acumulada para cada turno en fila
    //    usando tiempoRestante del activo como punto de partida
    const esperasPorPosicion = [];
    let acumulado = tiempoRestante;

    for (let i = 0; i < TE_FILA.length; i++) {
        esperasPorPosicion.push(acumulado);  // este turno espera 'acumulado' min
        acumulado += TE_FILA[i];             // el siguiente espera también la duración de este
    }

    // 3. Actualizar el indicador "Espera promedio"
    const elPromedioVal = document.getElementById('espera-promedio-val');
    if (elPromedioVal) {
        if (PENDIENTES_COUNT > 0) {
            const suma = esperasPorPosicion.reduce((a, b) => a + b, 0);
            const prom = Math.round(suma / PENDIENTES_COUNT);
            elPromedioVal.textContent = `~${prom} min`;
        } else if (HAY_TURNO_ACTIVO) {
            elPromedioVal.textContent = `~${Math.max(1, tiempoRestante)} min`;
        } else {
            elPromedioVal.textContent = '0 min';
        }
    }

    // 4. Actualizar espera individual de cada fila
    const filas = document.querySelectorAll('.espera-fila-val');
    filas.forEach((el, i) => {
        if (esperasPorPosicion[i] !== undefined) {
            el.textContent = `~${esperasPorPosicion[i]} min`;
        }
    });

    // 5. Actualizar rango en el encabezado de la fila
    const rango = document.getElementById('espera-rango');
    if (rango && esperasPorPosicion.length > 0) {
        const primero = esperasPorPosicion[0];
        const ultimo  = esperasPorPosicion[esperasPorPosicion.length - 1];
        rango.textContent = esperasPorPosicion.length === 1
            ? `~${primero} min`
            : `~${primero} – ~${ultimo} min`;
    }
}

// ─── RELOJ EN TIEMPO REAL ────────────────────────────────────────
function actualizarReloj() {
    const ahora   = new Date();
    const horas   = String(ahora.getHours()).padStart(2, '0');
    const minutos = String(ahora.getMinutes()).padStart(2, '0');
    const reloj   = document.getElementById('reloj-header');
    if (reloj) reloj.textContent = `${horas}:${minutos}`;
}

// ─── AUTO-RECARGA cada 30 seg (para el limpiador PHP) ────────────
setTimeout(() => location.reload(), 30000);

// ─── INIT ─────────────────────────────────────────────────────────
window.onload = function () {
    <?php if ($turno_actual && $turno_actual['estado'] == 'Llamado a ventanilla'): ?>
        anunciarTurno(
            "<?php echo htmlspecialchars($turno_actual['codigo_turno']); ?>",
            "<?php echo $ventanilla; ?>"
        );
    <?php endif; ?>

    // Ejecutar inmediatamente y luego cada segundo
    actualizarTodo();
    setInterval(actualizarTodo, 1000);
    setInterval(actualizarReloj, 1000);
};
</script>
</body>
</html>