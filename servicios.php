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

// --- CAMBIO 1: Verificación de TODOS los estados activos ---
$query_check = "SELECT * FROM turnos 
                WHERE usuario_id = ? 
                AND estado IN ('Pendiente', 'Prioritario', 'Llamado a ventanilla', 'En atención') 
                ORDER BY fecha_creacion DESC LIMIT 1";
$stmt_check = $conexion->prepare($query_check);
$stmt_check->bind_param("i", $usuario_id);
$stmt_check->execute();
$turno_actual = $stmt_check->get_result()->fetch_assoc();
$tiene_turno = ($turno_actual) ? true : false;

$servicios = [
    ['nombre' => 'Consulta General', 'desc' => 'Atención médica de rutina y chequeos preventivos.', 'icon' => 'medical_services', 'color' => '#eaedfa', 'text' => '#3b5bdb', 'badge' => 'green', 'espera' => '~20 min'],
    ['nombre' => 'Urgencias', 'desc' => 'Atención inmediata para situaciones de riesgo crítico.', 'icon' => 'emergency', 'color' => '#fde8e8', 'text' => '#e53e3e', 'badge' => 'red', 'espera' => 'Prioridad Alta'],
    ['nombre' => 'Farmacia', 'desc' => 'Retiro de medicamentos con receta médica vigente.', 'icon' => 'medication', 'color' => '#d9f5e8', 'text' => '#16a34a', 'badge' => 'green', 'espera' => '~10 min'],
    ['nombre' => 'Laboratorio', 'icon' => 'biotech', 'color' => '#ede9fb', 'text' => '#7c3aed', 'badge' => 'orange', 'espera' => '~35 min', 'desc' => 'Análisis de sangre, muestras y estudios de diagnóstico.'],
    ['nombre' => 'Atención al Paciente', 'icon' => 'support_agent', 'color' => '#fde8d0', 'text' => '#ea6c00', 'badge' => 'green', 'espera' => '~12 min', 'desc' => 'Informes, quejas, trámites y orientación general.']
];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartQueue – Selección de Servicio</title>
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet">
    <style>
        /* ... Tus estilos anteriores se mantienen igual ... */
        * { margin:0; padding:0; box-sizing:border-box; }
        :root {
          --navy: #1a2235; --blue: #1e4fd8;
          --gray-50: #f4f6f9; --gray-400: #8e98ab;
          --sidebar-w: 370px; --nav-h: 70px;
        }
        body { font-family:'Sora',sans-serif; background:var(--gray-50); color:#1a2235; }

        nav { 
            position:fixed; top:0; left:0; right:0; z-index:200; height:var(--nav-h); 
            background:var(--navy); display:flex; align-items:center; justify-content: space-between; padding:0 20px; 
        }
        .nav-left { display: flex; align-items: center; }
        .brand { display:flex; align-items:center; gap:10px; color:white; font-weight:800; font-size:16px; margin-right: 70px; }
        .brand-icon { width:32px; height:32px; background:rgba(255,255,255,.1); border-radius:8px; display:grid; place-items:center; }
        
        .nav-steps { display:flex; gap:60px; }
        .nav-step { display:flex; align-items:center; gap:8px; font-size:14px; color:rgba(255,255,255,.3); }
        .nav-step.active { color:white; font-weight:800; background: rgba(255,255,255,0.1); padding: 5px 12px; border-radius: 8px; }
        .step-num { width:18px; height:18px; border-radius:50%; border:1px solid currentColor; display:grid; place-items:center; font-size:12px; }

        .btn-logout {
            display: flex; align-items: center; gap:8px; color: rgba(255,255,255,.6);
            text-decoration: none; font-size: 11px; font-weight: 700; padding: 8px 16px;
            border-radius: 8px; border: 1px solid rgba(255,255,255,.1); transition: 0.3s;
            text-transform: uppercase; letter-spacing: 0.5px;
        }
        .btn-logout:hover { background: #e63946; color: white; border-color: #e63946; }

        .sidebar { width:var(--sidebar-w); position:fixed; top:var(--nav-h); left:0; bottom:0; background:#0a1223; overflow:hidden; }
        .sidebar-photo { position:absolute; inset:0; background:url('https://images.unsplash.com/photo-1519494026892-80bbd2d6fd0d?w=700&q=80') center/cover; opacity: 0.2; }
        .sidebar-inner { position:relative; z-index:1; height:100%; display:flex; flex-direction:column; padding:40px 30px; }
        
        .sidebar-brand { display:flex; align-items:center; gap:12px; margin-bottom: 30px; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 20px; }
        .sidebar-brand-icon { width:42px; height:42px; background:rgba(255,255,255,0.1); border-radius:10px; display:grid; place-items:center; flex-shrink:0; }
        .sidebar-brand-text { display: flex; flex-direction: column; justify-content: center; }
        .sidebar-brand-name { color:white; font-weight:800; font-size:14px; text-transform:uppercase; letter-spacing: 1px; line-height: 1; }
        .sidebar-brand-sub { color:rgba(255,255,255,0.4); font-size:10px; text-transform:uppercase; margin-top: 4px; font-weight: 600; }

        .sb-footer { margin-top:auto; }
        .sb-title { color:white; font-size:32px; font-weight:800; line-height:1.1; margin-bottom:15px; }
        .sb-title span { color:#7db3ff; }
        .sb-desc { color:rgba(255,255,255,.5); font-size:13px; line-height:1.6; }

        main { margin-left:var(--sidebar-w); padding:40px 60px; margin-top: var(--nav-h); }
        .page-heading { font-size:32px; font-weight:800; text-align:center; margin-bottom:10px; }
        .page-sub { color:var(--gray-400); text-align:center; margin-bottom:40px; font-size:15px; }

        /* Estilos del Banner de Turno */
        .alert { display:flex; align-items:center; gap:15px; background:#fff9eb; border:1px solid #f59e0b44; border-left:5px solid #f59e0b; border-radius:12px; padding:20px; margin-bottom:30px; }
        .alert-icon { width:32px; height:32px; background:#f59e0b; border-radius:50%; color:white; display:grid; place-items:center; font-weight:900; flex-shrink:0; }
        .alert-title { font-weight:800; color:#78350f; font-size:14px; text-transform:uppercase; margin-bottom: 4px; }
        .alert-body { font-size:13px; color:#92400e; margin-bottom: 15px; }
        
        .alert-actions { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }

        .btn-go-turno {
            background: var(--navy); color: white; padding: 8px 16px; border-radius: 8px;
            text-decoration: none; font-size: 12px; font-weight: 700; display: inline-flex;
            align-items: center; gap: 8px; transition: 0.3s;
        }
        .btn-go-turno:hover { background: var(--blue); }

        .btn-cancel-redir {
            background: #ef4444; color: white; padding: 8px 16px; border-radius: 8px;
            text-decoration: none; font-size: 12px; font-weight: 700; display: inline-flex;
            align-items: center; gap: 8px; transition: 0.3s;
        }
        .btn-cancel-redir:hover { background: #dc2626; }

        .service-grid { display:grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap:20px; }
        .service-card { background:white; border-radius:24px; border:2px solid transparent; padding:30px; cursor:pointer; box-shadow:0 10px 30px rgba(0,0,0,.04); transition:all .3s ease; }
        .service-card.disabled { opacity: 0.5; cursor: not-allowed; filter: grayscale(1); pointer-events: none; }
        .service-card:hover:not(.disabled) { transform:translateY(-5px); border-color:#c7d9ff; box-shadow:0 15px 35px rgba(30,79,216,.1); }
        .service-card.selected { border-color:var(--blue); background:#f0f4ff; }
        
        .svc-icon { width:56px; height:56px; border-radius:18px; display:grid; place-items:center; margin-bottom:20px; }
        .svc-name { font-size:18px; font-weight:800; margin-bottom:8px; }
        .svc-desc { color:var(--gray-400); font-size:13px; line-height:1.5; margin-bottom:20px; height: 40px; overflow: hidden; }
        .svc-badge { display:flex; align-items:center; gap:6px; font-size:12px; font-weight:700; }
        .svc-badge.green { color:#10b981; }
        .svc-badge.red { color:#e53e3e; }
        .svc-badge.orange { color:#f59e0b; }

        .confirm-bar { position:fixed; bottom:-100px; left:var(--sidebar-w); right:0; background:white; border-top:1px solid #eee; padding:20px 60px; display:flex; align-items:center; justify-content:space-between; transition: 0.4s; z-index: 100; }
        .confirm-bar.active { bottom: 0; }
        .btn-confirm { background:var(--navy); color:white; padding:15px 35px; border-radius:14px; font-weight:700; border:none; cursor:pointer; display:flex; align-items:center; gap:10px; font-family: 'Sora'; }
    </style>
</head>
<body>

<nav>
    <div class="nav-left">
        <div class="brand">
            <div class="brand-icon"><span class="material-symbols-outlined" style="color:white; font-size:20px;">local_hospital</span></div>
            SmartQueue
        </div>
        <div class="nav-steps">
            <div class="nav-step active"><div class="step-num">1</div> Selección de servicio</div>
            <div class="nav-step"><div class="step-num">2</div> Turno generado</div>
        </div>
    </div>
    
    <a href="logout.php" class="btn-logout">
        <span class="material-symbols-outlined" style="font-size:16px;">logout</span>
        Cerrar Sesión
    </a>
</nav>

<div class="sidebar">
    <div class="sidebar-photo"></div>
    <div class="sidebar-inner">
        <div class="sidebar-brand">
            <div class="sidebar-brand-icon">
                <span class="material-symbols-outlined" style="color:white; font-size:24px;">local_hospital</span>
            </div>
            <div class="sidebar-brand-text">
                <span class="sidebar-brand-name">Clínica General</span>
                <span class="sidebar-brand-sub">Sistema de Turnos</span>
            </div>
        </div>
        
        <div class="sb-footer">
            <h1 class="sb-title">Tu salud es nuestra <span>prioridad</span></h1>
            <p class="sb-desc">Selecciona el servicio que necesitas y asiganremos un turno al instante.</p>
        </div>
    </div>
</div>

<main>
    <h2 class="page-heading">Selección de Servicio</h2>
    <p class="page-sub">Por favor, seleccione el área a la que desea dirigirse.</p>

    <?php if ($tiene_turno): ?>
    <div class="alert">
        <div class="alert-icon">!</div>
        <div style="flex: 1;">
            <div class="alert-title">¡Turno activo detectado!</div>
            <div class="alert-body">
                Ya tienes el turno <strong><?php echo $turno_actual['codigo_turno']; ?></strong> asignado (Estado: <?php echo $turno_actual['estado']; ?>). 
                No es posible solicitar uno nuevo hasta finalizar el actual.
            </div>
            <div class="alert-actions">
                <a href="ver_turno.php" class="btn-go-turno">
                    <span class="material-symbols-outlined" style="font-size: 18px;">confirmation_number</span>
                    Ver mi turno actual
                </a>
                
                <?php if ($turno_actual['estado'] == 'Pendiente'): ?>
                    <a href="cancelar_turno.php?id=<?php echo $turno_actual['id']; ?>" 
                       class="btn-cancel-redir" 
                       onclick="return confirm('¿Estás seguro de que deseas cancelar tu turno?')">
                        <span class="material-symbols-outlined" style="font-size: 18px;">close</span>
                        Cancelar turno
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="service-grid">
        <?php foreach ($servicios as $s): ?>
        <div class="service-card <?php echo $tiene_turno ? 'disabled' : ''; ?>" 
             onclick="selectSvc('<?php echo $s['nombre']; ?>', '<?php echo $s['espera']; ?>', this)">
            <div class="svc-icon" style="background:<?php echo $s['color']; ?>; color:<?php echo $s['text']; ?>">
                <span class="material-symbols-outlined" style="font-size:30px;"><?php echo $s['icon']; ?></span>
            </div>
            <div class="svc-name"><?php echo $s['nombre']; ?></div>
            <div class="svc-desc"><?php echo $s['desc']; ?></div>
            <div class="svc-badge <?php echo $s['badge']; ?>">
                <span class="material-symbols-outlined" style="font-size:16px;">history</span>
                Espera: <?php echo $s['espera']; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</main>

<div class="confirm-bar" id="confirmBar">
    <div>
        <p style="font-size:14px; color:#aaa; text-transform:uppercase; font-weight:700;">Servicio Seleccionado</p>
        <p id="confirmText" style="font-weight:800; font-size:18px;">---</p>
    </div>
    <form action="confirmar_turno.php" method="POST">
        <input type="hidden" name="nombre_servicio" id="inputSvc">
        <button type="submit" class="btn-confirm">
            Confirmar y Obtener Turno <span class="material-symbols-outlined">arrow_forward</span>
        </button>
    </form>
</div>

<script>
    function selectSvc(nombre, espera, el) {
        // Si hay un turno activo, no dejar seleccionar (seguridad extra en JS)
        if (el.classList.contains('disabled')) return;

        document.querySelectorAll('.service-card').forEach(c => c.classList.remove('selected'));
        el.classList.add('selected');
        document.getElementById('confirmBar').classList.add('active');
        document.getElementById('confirmText').innerText = nombre + " (" + espera + ")";
        document.getElementById('inputSvc').value = nombre;
    }
</script>

</body>
</html>