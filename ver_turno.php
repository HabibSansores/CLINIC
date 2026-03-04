<?php
require_once 'db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

$usuario_id = $_SESSION['usuario_id'];

// --- 1. OBTENER TURNO ---
// Si viene ?id=X en la URL, cargar ESE turno específico (verificando que pertenezca al usuario)
// Esto evita que distintas cuentas/sesiones vean el turno equivocado
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $turno_id_url = (int)$_GET['id'];
    $query = "SELECT * FROM turnos 
              WHERE id = ? 
              AND usuario_id = ?
              AND estado IN ('Pendiente', 'Prioritario', 'Llamado a ventanilla', 'En atención')
              LIMIT 1";
    $stmt = $conexion->prepare($query);
    $stmt->bind_param("ii", $turno_id_url, $usuario_id);
} else {
    // Sin id en URL: cargar el turno activo más reciente del usuario
    $query = "SELECT * FROM turnos 
              WHERE usuario_id = ? 
              AND estado IN ('Pendiente', 'Prioritario', 'Llamado a ventanilla', 'En atención') 
              ORDER BY fecha_creacion DESC LIMIT 1";
    $stmt = $conexion->prepare($query);
    $stmt->bind_param("i", $usuario_id);
}
$stmt->execute();
$turno = $stmt->get_result()->fetch_assoc();

if (!$turno) {
    header("Location: servicios.php");
    exit();
}

$id_actual      = $turno['id'];
$servicio_actual = $turno['servicio'];
$fecha_actual   = $turno['fecha_creacion'];

// --- 2. PERSONAS DELANTE — CÁLCULO CORRECTO ---
// Cuenta turnos del mismo servicio que:
//   - Son Pendiente o Prioritario (aún en fila, no atendidos ni cancelados)
//   - Tienen id MENOR al turno actual (llegaron antes — más confiable que fecha)
//   - Son del día de hoy
// Usamos id < ? porque el id es autoincremental y nunca hay colisión de milisegundos
$query_antes = "SELECT COUNT(*) as total FROM turnos 
                WHERE servicio = ?
                  AND estado IN ('Pendiente', 'Prioritario')
                  AND id < ?
                  AND DATE(fecha_creacion) = CURDATE()";
$stmt_antes = $conexion->prepare($query_antes);
$stmt_antes->bind_param("si", $servicio_actual, $id_actual);
$stmt_antes->execute();
$personas_antes = $stmt_antes->get_result()->fetch_assoc()['total'];

// Si el turno ya fue llamado o está en atención, personas delante = 0
if (in_array($turno['estado'], ['Llamado a ventanilla', 'En atención'])) {
    $personas_antes = 0;
}

// --- 3. ESPERA ESTIMADA DINÁMICA ---
// Obtener el tiempo_espera del servicio (valor fijo por servicio)
$min_servicio = max(1, (int)($turno['tiempo_espera'] ?? 20));

// Buscar si hay un turno activo siendo atendido ahora
// Turno activo siendo atendido ahora (distinto al turno del usuario)
$res_activo = $conexion->prepare("
    SELECT fecha_llamado, tiempo_espera, estado FROM turnos 
    WHERE servicio = ?
      AND estado IN ('Llamado a ventanilla', 'En atención')
      AND fecha_llamado IS NOT NULL
      AND id != ?
    ORDER BY fecha_llamado DESC 
    LIMIT 1
");
$res_activo->bind_param("si", $servicio_actual, $id_actual);
$res_activo->execute();
$turno_activo_ahora = $res_activo->get_result()->fetch_assoc();

// Tiempo restante del turno que se está atendiendo ahora
$tiempo_restante_activo = 0;
if ($turno_activo_ahora && $turno_activo_ahora['fecha_llamado']) {
    $min_activo   = max(1, (int)($turno_activo_ahora['tiempo_espera'] ?? $min_servicio));
    $transcurrido = (int)floor((time() - strtotime($turno_activo_ahora['fecha_llamado'])) / 60);

    if ($turno_activo_ahora['estado'] === 'Llamado a ventanilla') {
        // Recién llamado, aún no empezó — tiempo completo disponible
        $tiempo_restante_activo = $min_activo;
    } else {
        // En atención — descontar lo ya transcurrido
        $tiempo_restante_activo = max(0, $min_activo - $transcurrido);
    }
}

// Espera estimada = tiempo restante del activo + (personas delante × min por turno)
if (in_array($turno['estado'], ['Llamado a ventanilla', 'En atención'])) {
    $espera_estimada_txt = "¡Pase ahora!";
} else {
    $espera_min = $tiempo_restante_activo + ($personas_antes * $min_servicio) + $min_servicio;
    $espera_estimada_txt = "~{$espera_min} min";
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartQueue – Tu Turno Activo</title>
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        :root {
          --navy: #1a2235; --blue: #1e4fd8;
          --gray-50: #f4f6f9; --gray-400: #8e98ab;
          --sidebar-w: 420px; --nav-h: 70px;
          --green: #10b981; --orange: #f59e0b;
        }
        body { font-family:'Sora',sans-serif; background:var(--gray-50); color:#1a2235; }
        nav {
            position:fixed; top:0; left:0; right:0; z-index:200; height:var(--nav-h);
            background:var(--navy); display:flex; align-items:center; padding:0 20px;
        }
        .brand { display:flex; align-items:center; gap:10px; color:white; font-weight:800; font-size:16px; margin-right:70px; }
        .brand-icon { width:32px; height:32px; background:rgba(255,255,255,.1); border-radius:8px; display:grid; place-items:center; }
        .nav-steps { display:flex; gap:60px; }
        .nav-step { display:flex; align-items:center; gap:8px; font-size:14px; color:rgba(255,255,255,.3); }
        .nav-step.active { color:white; font-weight:800; background:rgba(255,255,255,0.1); padding:5px 12px; border-radius:8px; }
        .step-num { width:18px; height:18px; border-radius:50%; border:1px solid currentColor; display:grid; place-items:center; font-size:12px; }

        .sidebar { width:var(--sidebar-w); position:fixed; top:var(--nav-h); left:0; bottom:0; background:#0a1223; }
        .sidebar-inner { height:100%; display:flex; flex-direction:column; padding:40px 30px; }
        .sidebar-brand { display:flex; align-items:center; gap:12px; margin-bottom:30px; border-bottom:1px solid rgba(255,255,255,0.1); padding-bottom:20px; }
        .brand-text-container { color:white; }
        .sb-footer { margin-top:auto; }
        .sb-title { color:white; font-size:42px; font-weight:800; line-height:1.1; margin-bottom:15px; }
        .sb-title span { color:#7db3ff; }
        .sb-desc { color:rgba(255,255,255,.5); font-size:14px; line-height:1.6; }

        main { margin-left:var(--sidebar-w); padding:40px; margin-top:var(--nav-h); display:flex; flex-direction:column; align-items:center; justify-content:center; min-height:calc(100vh - var(--nav-h)); }

        .ticket-visual {
            background:white; width:380px; padding:30px; border-radius:20px;
            box-shadow:0 10px 40px rgba(0,0,0,0.1); text-align:center; margin-bottom:30px;
        }
        .ticket-number-box {
            font-size:42px; font-weight:800; color:var(--navy);
            padding:15px 5px; border:2px dashed #e5e7eb; border-radius:12px;
            background:#f8faff; margin:15px 0; white-space:nowrap;
            letter-spacing:-1px; display:block; width:100%; overflow:hidden;
        }
        .aviso-turno {
            background:var(--green); color:white; padding:20px; border-radius:12px;
            margin-bottom:20px; width:380px; text-align:center;
            box-shadow:0 4px 15px rgba(16,185,129,0.3);
            animation:pulse 2s infinite;
        }
        @keyframes pulse { 0%,100% { transform:scale(1); } 50% { transform:scale(1.03); } }

        .ticket-row { display:flex; justify-content:space-between; align-items:center; font-size:14px; margin-bottom:12px; }
        .ticket-row .label { color:#999; }
        .ticket-row .valor { font-weight:700; }

        .badge-blue   { background:#e0e7ff; color:#4338ca; padding:4px 12px; border-radius:20px; font-size:10px; font-weight:800; text-transform:uppercase; }
        .badge-green  { background:#d1fae5; color:#065f46; padding:4px 12px; border-radius:20px; font-size:10px; font-weight:800; text-transform:uppercase; }
        .badge-orange { background:#fef3c7; color:#92400e; padding:4px 12px; border-radius:20px; font-size:10px; font-weight:800; text-transform:uppercase; }

        .actions { width:320px; display:flex; flex-direction:column; gap:10px; }
        .btn { padding:15px; border-radius:10px; font-weight:600; text-decoration:none; display:flex; align-items:center; justify-content:center; gap:10px; font-size:13px; transition:0.2s; cursor:pointer; border:none; width:100%; }
        .btn-dark         { background:var(--navy); color:white; }
        .btn-outline      { background:white; color:var(--navy); border:1px solid #e5e7eb; }
        .btn-danger-light { background:#fff1f1; color:#ef4444; border:1px solid #fee2e2; font-size:14px; margin-top:10px; }

        /* Indicador de sincronización */
        .sync-dot { width:7px; height:7px; border-radius:50%; background:#10b981; display:inline-block; margin-right:5px; animation:blink-dot 2s infinite; }
        @keyframes blink-dot { 0%,100% { opacity:1; } 50% { opacity:0.3; } }
    </style>
</head>
<body>

<nav>
    <div class="brand">
        <div class="brand-icon"><span class="material-symbols-outlined" style="color:white; font-size:20px;">local_hospital</span></div>
        SmartQueue
    </div>
    <div class="nav-steps">
        <div class="nav-step"><div class="step-num">1</div> Selección de servicio</div>
        <div class="nav-step active"><div class="step-num">2</div> Turno generado</div>
    </div>
</nav>

<div class="sidebar">
    <div class="sidebar-inner">
        <div class="sidebar-brand">
            <div class="brand-icon" style="margin-right:12px;"><span class="material-symbols-outlined" style="color:white; font-size:24px;">local_hospital</span></div>
            <div class="brand-text-container">
                <b style="display:block; font-size:16px; text-transform:uppercase;">Clínica General</b>
                <span style="opacity:0.4; font-size:14px; text-transform:uppercase;">Sistema de Turnos</span>
            </div>
        </div>
        <div class="sb-footer">
            <h1 class="sb-title">¡Tu turno ha sido <span>generado!</span></h1>
            <p class="sb-desc">Mantente atento a esta pantalla. Te avisaremos cuando debas pasar a ventanilla.</p>
            <p style="color:rgba(255,255,255,0.3); font-size:12px; margin-top:20px;">
                <span class="sync-dot"></span> Actualizando en tiempo real
            </p>
            <!-- Cuenta regresiva de cierre de sesión automático -->
            <div style="margin-top:16px; padding:12px 16px; background:rgba(255,255,255,0.06); border-radius:8px; border:1px solid rgba(255,255,255,0.1);">
                <p style="color:rgba(255,255,255,0.35); font-size:10px; text-transform:uppercase; font-weight:700; letter-spacing:0.5px; margin-bottom:5px;">
                    <span class="material-symbols-outlined" style="font-size:12px; vertical-align:middle;">lock</span> Seguridad
                </p>
                <p id="logout-countdown" style="color:rgba(255,255,255,0.65); font-size:13px; font-weight:600;">
                    Sesión se cerrará en 60s
                </p>
            </div>
        </div>
    </div>
</div>

<main id="contenido-principal">
    <?php if ($turno['estado'] == 'Llamado a ventanilla'): ?>
        <div class="aviso-turno" id="aviso-llamado">
            <b style="font-size:20px;">¡ES TU TURNO!</b><br>
            <span>Por favor, dirígete a la Ventanilla ahora</span>
        </div>
    <?php endif; ?>

    <div class="ticket-visual">
        <span class="material-symbols-outlined" style="font-size:40px; color:var(--navy);">local_hospital</span>
        <div style="font-weight:800; font-size:18px; text-transform:uppercase; margin-top:5px;">Clínica General</div>
        <span style="font-size:12px; color:var(--gray-400); text-transform:uppercase;">Sistema de Turnos Digital</span>

        <span style="font-size:16px; font-weight:700; color:#1a2334; text-transform:uppercase; margin-top:20px; border-top:1px dashed #eee; padding-top:15px; display:block;">
            <?php echo htmlspecialchars($turno['servicio']); ?>
        </span>

        <div class="ticket-number-box"><?php echo htmlspecialchars($turno['codigo_turno']); ?></div>

        <!-- Estado -->
        <div class="ticket-row">
            <span class="label">Estado</span>
            <?php
                $clase_badge = 'badge-blue';
                if ($turno['estado'] == 'Llamado a ventanilla') $clase_badge = 'badge-green';
                if ($turno['estado'] == 'En atención')          $clase_badge = 'badge-orange';
                if ($turno['estado'] == 'Prioritario')          $clase_badge = 'badge-orange';
            ?>
            <span id="badge-estado" class="<?php echo $clase_badge; ?>"><?php echo htmlspecialchars($turno['estado']); ?></span>
        </div>

        <!-- Personas delante -->
        <div class="ticket-row">
            <span class="label">Personas delante</span>
            <span id="personas-delante" class="valor" style="color:var(--blue);">
                <?php echo $personas_antes; ?>
            </span>
        </div>

        <!-- Espera estimada -->
        <div class="ticket-row">
            <span class="label">Espera est.</span>
            <span id="espera-estimada" class="valor" style="color:<?php echo ($turno['estado'] == 'Llamado a ventanilla') ? 'var(--green)' : 'inherit'; ?>;">
                <?php echo $espera_estimada_txt; ?>
            </span>
        </div>

        <?php if ($turno['estado'] === 'Pendiente' || $turno['estado'] === 'Prioritario'): ?>
            <a href="cancelar_turno.php?id=<?php echo $turno['id']; ?>"
               class="btn btn-danger-light"
               onclick="return confirm('¿Estás seguro de que deseas cancelar tu turno?')">
               Cancelar Turno
            </a>
        <?php endif; ?>

        <br>
        <div style="font-size:12px; color:#bbb; margin-top:8px;">
            <?php
            if (!empty($turno['fecha_creacion'])) {
                $fc = new DateTime($turno['fecha_creacion']);
                echo "Generado: " . $fc->format('d/m/Y H:i');
            }
            ?>
        </div>
    </div>

    <div class="actions">
        <a href="enviar_ticket.php?id=<?php echo $turno['id']; ?>" class="btn btn-dark">
            <span class="material-symbols-outlined">mail</span> Enviar a mi correo
        </a>
        <a href="javascript:window.print()" class="btn btn-outline">
            <span class="material-symbols-outlined">print</span> Imprimir ticket
        </a>
    </div>
</main>

<script>
// ── Datos fijos del turno (no cambian sin recargar) ──────────────
const TURNO_ID     = <?php echo $turno['id']; ?>;
const MIN_SERVICIO = <?php echo $min_servicio; ?>;
let   estadoActual = "<?php echo addslashes($turno['estado']); ?>";
let   yaAnnounced  = false;

// ── AUTO-LOGOUT: cerrar sesión 60 segundos después de cargar la página ──
const SEGUNDOS_LOGOUT = 60;
let segundosRestantes  = SEGUNDOS_LOGOUT;
let logoutEjecutado    = false;

function ejecutarLogout() {
    if (logoutEjecutado) return;
    logoutEjecutado = true;
    // Llamar al endpoint de logout por fetch (no redirige, solo destruye sesión)
    fetch('ver_turno.php?logout=1')
        .finally(() => {
            window.location.href = 'login.php';
        });
}

function actualizarCuentaRegresiva() {
    segundosRestantes--;

    const el = document.getElementById('logout-countdown');
    if (el) {
        if (segundosRestantes > 0) {
            el.textContent = `Sesión se cerrará en ${segundosRestantes}s`;
        } else {
            el.textContent = 'Cerrando sesión...';
            ejecutarLogout();
        }
    }
}

// Iniciar cuenta regresiva cada segundo
const intervalLogout = setInterval(() => {
    actualizarCuentaRegresiva();
    if (segundosRestantes <= 0) clearInterval(intervalLogout);
}, 1000);

// ── Polling cada 3 segundos al endpoint de datos ─────────────────
function revisarEstado() {
    fetch(`ver_turno.php?id=<?php echo $turno['id']; ?>&json=1`)
        .then(r => r.json())
        .then(data => {
            if (!data || data.error) {
                window.location.href = "servicios.php";
                return;
            }

            const nuevoEstado    = data.estado;
            const nuevasPersonas = data.personas_delante;
            const nuevaEspera    = data.espera_estimada;

            // — Actualizar estado badge —
            const badgeEl = document.getElementById('badge-estado');
            if (badgeEl) {
                badgeEl.textContent = nuevoEstado;
                badgeEl.className   = badgeClase(nuevoEstado);
            }

            // — Actualizar personas delante —
            const personasEl = document.getElementById('personas-delante');
            if (personasEl) personasEl.textContent = nuevasPersonas;

            // — Actualizar espera estimada —
            const esperaEl = document.getElementById('espera-estimada');
            if (esperaEl) {
                esperaEl.textContent = nuevaEspera;
                esperaEl.style.color = (nuevoEstado === 'Llamado a ventanilla') ? 'var(--green)' : 'inherit';
            }

            // — Mostrar aviso y sonido al ser llamado —
            if (nuevoEstado === 'Llamado a ventanilla' && estadoActual !== 'Llamado a ventanilla') {
                mostrarAviso();
                if (!yaAnnounced) {
                    yaAnnounced = true;
                    const audio = new Audio('https://www.soundjay.com/buttons/beep-07a.mp3');
                    audio.play().catch(() => {});
                }
            }

            // — Redirigir si turno terminó —
            if (nuevoEstado === 'Completado' || nuevoEstado === 'Cancelado' || nuevoEstado === 'No se presentó') {
                window.location.href = "servicios.php";
            }

            estadoActual = nuevoEstado;
        })
        .catch(err => console.error('Error polling:', err));
}

function badgeClase(estado) {
    if (estado === 'Llamado a ventanilla') return 'badge-green';
    if (estado === 'En atención' || estado === 'Prioritario') return 'badge-orange';
    return 'badge-blue';
}

function mostrarAviso() {
    let aviso = document.getElementById('aviso-llamado');
    if (!aviso) {
        aviso = document.createElement('div');
        aviso.id        = 'aviso-llamado';
        aviso.className = 'aviso-turno';
        aviso.innerHTML = '<b style="font-size:20px;">¡ES TU TURNO!</b><br><span>Por favor, dirígete a la Ventanilla ahora</span>';
        document.getElementById('contenido-principal').prepend(aviso);
    }
}

// Iniciar polling
setInterval(revisarEstado, 3000);
</script>

</body>
</html>

<?php
// ── ENDPOINT JSON para el polling JS ────────────────────────────
// Se activa con ?json=1 en la URL
if (isset($_GET['json'])) {
    ob_clean();
    header('Content-Type: application/json');

    if (!isset($_SESSION['usuario_id'])) {
        echo json_encode(['error' => 'no_session']);
        exit();
    }

    $uid = $_SESSION['usuario_id'];

    // Buscar el turno por id específico (igual que el HTML principal)
    if (isset($_GET['id']) && is_numeric($_GET['id'])) {
        $tid_url = (int)$_GET['id'];
        $q = $conexion->prepare("SELECT * FROM turnos WHERE id = ? AND usuario_id = ? AND estado IN ('Pendiente','Prioritario','Llamado a ventanilla','En atención') LIMIT 1");
        $q->bind_param("ii", $tid_url, $uid);
    } else {
        $q = $conexion->prepare("SELECT * FROM turnos WHERE usuario_id = ? AND estado IN ('Pendiente','Prioritario','Llamado a ventanilla','En atención') ORDER BY fecha_creacion DESC LIMIT 1");
        $q->bind_param("i", $uid);
    }
    $q->execute();
    $t = $q->get_result()->fetch_assoc();

    if (!$t) {
        echo json_encode(['error' => 'no_turno']);
        exit();
    }

    $tid     = $t['id'];
    $svc     = $t['servicio'];
    $min_svc = max(1, (int)($t['tiempo_espera'] ?? 20));

    // Personas delante (id < $tid, estado pendiente/prioritario, hoy)
    $qp = $conexion->prepare("
        SELECT COUNT(*) as total FROM turnos 
        WHERE servicio = ? 
          AND estado IN ('Pendiente','Prioritario') 
          AND id < ? 
          AND DATE(fecha_creacion) = CURDATE()
    ");
    $qp->bind_param("si", $svc, $tid);
    $qp->execute();
    $personas = (int)$qp->get_result()->fetch_assoc()['total'];

    if (in_array($t['estado'], ['Llamado a ventanilla', 'En atención'])) {
        $personas = 0;
    }

    // Turno activo siendo atendido AHORA (excluir el propio turno si fuera el activo)
    // Un turno "Llamado a ventanilla" recién llamado tiene tiempo_espera completo disponible
    $qa = $conexion->prepare("
        SELECT id, fecha_llamado, tiempo_espera, estado FROM turnos 
        WHERE servicio = ? 
          AND estado IN ('Llamado a ventanilla', 'En atención') 
          AND fecha_llamado IS NOT NULL 
          AND id != ?
        ORDER BY fecha_llamado DESC 
        LIMIT 1
    ");
    $qa->bind_param("si", $svc, $tid);
    $qa->execute();
    $activo = $qa->get_result()->fetch_assoc();

    $restante_activo = 0;
    if ($activo && $activo['fecha_llamado']) {
        $min_act      = max(1, (int)($activo['tiempo_espera'] ?? $min_svc));
        $transcurrido = (int)floor((time() - strtotime($activo['fecha_llamado'])) / 60);

        if ($activo['estado'] === 'Llamado a ventanilla') {
            // Recién llamado — aún no ha empezado atención real, tiempo completo disponible
            $restante_activo = $min_act;
        } else {
            // En atención — descontar lo transcurrido
            $restante_activo = max(0, $min_act - $transcurrido);
        }
    }

    // Espera estimada para ESTE turno
    if (in_array($t['estado'], ['Llamado a ventanilla', 'En atención'])) {
        $espera_txt = "¡Pase ahora!";
    } else {
        // tiempo restante del activo + turnos delante × min + el propio turno
        $espera_min = $restante_activo + ($personas * $min_svc) + $min_svc;
        $espera_txt = "~{$espera_min} min";
    }

    echo json_encode([
        'estado'           => $t['estado'],
        'personas_delante' => $personas,
        'espera_estimada'  => $espera_txt,
    ]);
    exit();
}

// ── ENDPOINT LOGOUT: destruye la sesión del usuario ──────────────
// Se activa con ?logout=1, llamado por JS al cumplirse el minuto
if (isset($_GET['logout'])) {
    ob_clean();
    header('Content-Type: application/json');
    session_unset();
    session_destroy();
    echo json_encode(['ok' => true]);
    exit();
}
?>