<?php
require_once 'db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verificar que venga un ID y que el usuario esté logueado
if (!isset($_GET['id']) || !isset($_SESSION['usuario_id'])) {
    header("Location: servicios.php");
    exit();
}

$id_turno = $_GET['id'];
$usuario_id = $_SESSION['usuario_id'];

// Consultar los datos del turno para mostrarlos en la confirmación
$query = "SELECT * FROM turnos WHERE id = ? AND usuario_id = ? AND estado = 'Pendiente'";
$stmt = $conexion->prepare($query);
$stmt->bind_param("ii", $id_turno, $usuario_id);
$stmt->execute();
$turno = $stmt->get_result()->fetch_assoc();

// Si no existe el turno o ya no está pendiente, volvemos
if (!$turno) {
    header("Location: servicios.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartQueue – Cancelar Turno</title>
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        :root {
          --navy: #1a2235; --blue: #1e4fd8; --accent: #e63946;
          --gray-50: #f4f6f9; --gray-400: #8e98ab; --gray-800: #1a2235;
          --sidebar-w: 420px; --nav-h: 70px;
        }
        body { font-family:'Sora',sans-serif; background:var(--gray-50); color:var(--gray-800); height: 100vh; overflow: hidden; }

        /* NAV SUPERIOR */
        nav { 
            position:fixed; top:0; left:0; right:0; z-index:200; height:var(--nav-h); 
            background:var(--navy); display:flex; align-items:center; padding:0 20px; 
        }
        .brand { display:flex; align-items:center; gap:10px; color:white; font-weight:800; font-size:16px; margin-right:30px; margin-right: 70px; }
        .brand-icon { width:32px; height:32px; background:rgba(255,255,255,.1); border-radius:8px; display:grid; place-items:center; }
        
        .nav-steps { display:flex; gap:60px; }
        .nav-step { display:flex; align-items:center; gap:8px; font-size:14px; color:rgba(255,255,255,.3); }
        .nav-step.active { color:white; font-weight:800; background: rgba(255,255,255,0.1); padding: 5px 12px; border-radius: 8px; }
        .step-num { width:18px; height:18px; border-radius:50%; border:1px solid currentColor; display:grid; place-items:center; font-size:12px; }
        .step-num.active {background-color: #007bff; /* azul */ color: white; border-color: #007bff;
}


        /* SIDEBAR */
        .sidebar { width:var(--sidebar-w); position:fixed; top:var(--nav-h); left:0; bottom:0; background:#0a1223; padding: 40px 30px; display:flex; flex-direction:column; }
        .sidebar-brand { display:flex; align-items:center; gap:12px; margin-bottom: 50px; }
        .sidebar-brand-icon { width:40px; height:40px; background:white; border-radius:8px; display:grid; place-items:center; }
        .sidebar-brand-name { color:white; font-weight:700; font-size:14px; text-transform:uppercase; letter-spacing:1px; }
        .sidebar-brand-sub { color:rgba(255,255,255,0.4); font-size:11px; text-transform:uppercase; display:block; }

        .sb-main-text { margin-top: auto; margin-bottom: 40px; }
        .sb-title { color:white; font-size:38px; font-weight:800; line-height:1; margin-bottom:20px; }
        .sb-title span { color:var(--accent); }
        .sb-desc { color:rgba(255,255,255,.5); font-size:14px; line-height:1.6; }

        /* CONTENIDO */
        main { margin-left:var(--sidebar-w); padding:40px; margin-top: var(--nav-h); display: flex; justify-content: center; }
        .cancel-card { width: 100%; background: white; border-radius: 20px; padding: 20px;}
.wrap-3 {
    width: 100%;
    display: flex;
    flex-direction: column; /* 🔥 uno debajo del otro */
    gap: 20px;
}

.wrap-3 > div {
       width: 100%;
}
        .header-info { display: flex; justify-content: space-between; align-items: center;padding-bottom: 20px; }
        .ticket-code { font-size: 48px; font-weight: 800; color: var(--navy); }
        .ticket-svc { font-size: 16px; font-weight: 700; color: var(--gray-800); }
        .ticket-time { font-size: 13px; color: var(--gray-400); margin-top: 5px; }
        .badge-wait { border: 2px solid #ffcc00; color: #ff9900; padding: 10px 30px; border-radius: 30px; font-weight: 700; text-transform: uppercase; font-size: 15px; }

        .alert-box { background: #fff5f5; border: 1px solid #fed7d7; border-radius: 15px; padding: 40px; text-align: center; margin-bottom: 5px; }
        .alert-icon { font-size: 80px; color: var(--accent); margin-bottom: 20px; opacity: 0.8; }
        .alert-title { font-size: 24px; font-weight: 800; margin-bottom: 15px; color: var(--navy); }
        .alert-desc { font-size: 15px; color: #666; line-height: 1.6; max-width: 450px; margin: 0 auto; }

        /* BOTONES */
        .btn-cancel-final { 
            width: 100%; background: var(--accent); color: white; padding: 20px; border-radius: 12px; 
            font-weight: 800; border: none; cursor: pointer; font-size: 16px; margin-bottom: 20px;
            transition: 0.3s; display: block; text-decoration: none; text-align: center;
        }
        .btn-cancel-final:hover { background: #d63031; transform: translateY(-2px); }
        
        .btn-keep { 
            width: 100%; background: transparent; color: var(--navy); padding: 5px; 
            font-weight: 600; border: none; cursor: pointer; font-size: 14px; 
            text-decoration: none; display: block; text-align: center; opacity: 0.7;
        }
        .btn-keep:hover { opacity: 1; }
    </style>
</head>
<body>

<nav>
    <div class="brand">
        <span class="material-symbols-outlined">add_box</span> SmartQueue
    </div>
    <div class="nav-steps">
        <div class="nav-step"><div class="step-num">1</div> Selección de servicio</div>
        <div class="nav-step"><div class="step-num">2</div> Turno generado</div>
        <div class="nav-step active"><div class="step-num active">3</div> Cancelar turno</div>
    </div>
</nav>

<div class="sidebar">
    <div class="sidebar-brand">
        <div class="sidebar-brand-icon">
            <span class="material-symbols-outlined" style="color:var(--navy); font-size:24px;">add_box</span>
        </div>
        <div>
            <span class="sidebar-brand-name">Clínica General</span>
            <span class="sidebar-brand-sub">Sistema de Turnos</span>
        </div>
    </div>
    
    <div class="sb-main-text">
        <h1 class="sb-title">¿Seguro que quieres <span>cancelar?</span></h1>
        <p class="sb-desc">Perderás tu lugar en la fila y deberás sacar un nuevo turno.</p>
    </div>
</div>

<main>
    <div class="wrap-3">
    <div class="cancel-card">
        <div class="header-info">
            <div>
                <div class="ticket-code"><?php echo $turno['codigo_turno']; ?></div>
                <div class="ticket-svc"><?php echo $turno['servicio']; ?></div>
                <div class="ticket-time">En espera · Generado hoy <?php echo date('h:i a', strtotime($turno['fecha_creacion'])); ?></div>
            </div>
            <div class="badge-wait">En espera</div>
        </div>
    </div>


        <div class="alert-box">
            <span class="material-symbols-outlined alert-icon">cancel</span>
            <h2 class="alert-title">¿Está seguro de cancelar?</h2>
            <p class="alert-desc">
                Si cancela su turno <strong><?php echo $turno['codigo_turno']; ?></strong> perderá su lugar en la fila de 
                <?php echo $turno['servicio']; ?>. Deberá sacar un nuevo turno para ser atendido.
            </p>
        </div>


        <a href="procesar_cancelacion.php?id=<?php echo $id_turno; ?>" class="btn-cancel-final">
            Sí, cancelar mi turno
        </a>
        <a href="ver_turno.php?id=<?php echo $id_turno; ?>" class="btn-keep">
            No, mantener mi turno
        </a> 
        <br>
<br> 
</div>
<br>
<br>
</main>

</body>
</html>