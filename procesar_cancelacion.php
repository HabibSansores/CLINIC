<?php
require_once 'db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_GET['id']) || !isset($_SESSION['usuario_id'])) {
    header("Location: servicios.php");
    exit();
}

$id_turno = $_GET['id'];
$usuario_id = $_SESSION['usuario_id'];

// Ejecutamos la eliminación del turno
$query = "DELETE FROM turnos WHERE id = ? AND usuario_id = ?";
$stmt = $conexion->prepare($query);
$stmt->bind_param("ii", $id_turno, $usuario_id);
$resultado = $stmt->execute();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Turno Cancelado – SmartQueue</title>
    <meta http-equiv="refresh" content="3;url=servicios.php">
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;600;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        :root {
          --navy: #1a2235; --blue: #1e4fd8; --accent: #e63946;
          --gray-50: #f4f6f9;
        }
        body { 
            font-family: 'Sora', sans-serif; 
            background-color: var(--gray-50); 
            margin: 0; 
        }

        /* NAV SUPERIOR CORREGIDO (Sin paso 3) */
        nav { 
            position:fixed; top:0; left:0; right:0; z-index:200; height:60px; 
            background:var(--navy); display:flex; align-items:center; padding:0 20px; 
        }
        .brand { display:flex; align-items:center; gap:10px; color:white; font-weight:700; font-size:14px; margin-right:40px; }
        
        .nav-steps { display:flex; gap:20px; }
        .nav-step { display:flex; align-items:center; gap:8px; font-size:12px; color:rgba(255,255,255,.4); }
        .nav-step.active { 
            color:white; font-weight:600; background: rgba(255,255,255,0.1); 
            padding: 8px 15px; border-radius: 8px; border-bottom: 2px solid var(--blue);
        }
        .step-num { width:22px; height:22px; border-radius:50%; border:1px solid currentColor; display:grid; place-items:center; font-size:10px; }
        .nav-step.active .step-num { background:var(--blue); border-color:var(--blue); }

        /* CONTENIDO CENTRAL */
        .wrapper {
            display: flex; justify-content: center; align-items: center; 
            height: 100vh; padding-top: 60px;
        }
        .success-card {
            background: white; padding: 50px; border-radius: 24px;
            text-align: center; box-shadow: 0 15px 35px rgba(0,0,0,0.05);
            max-width: 450px; width: 90%;
        }
        .icon-box {
            width: 80px; height: 80px; background: #ecfdf5; color: #10b981;
            border-radius: 50%; display: grid; place-items: center;
            margin: 0 auto 25px;
        }
        h1 { color: #1a2235; font-size: 24px; font-weight: 800; margin-bottom: 15px; }
        p { color: #6b7280; line-height: 1.6; margin-bottom: 30px; }
        
        .loader-bar {
            height: 4px; width: 100%; background: #eee;
            border-radius: 10px; overflow: hidden; position: relative;
        }
        .loader-progress {
            height: 100%; background: var(--blue); width: 0;
            animation: progress 3s linear forwards;
        }
        @keyframes progress {
            to { width: 100%; }
        }
        .footer-text { font-size: 12px; color: #9ca3af; margin-top: 20px; }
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
        <div class="nav-step active"><div class="step-num">3</div> Cancelar turno</div>
    </div>
</nav>

<div class="wrapper">
    <div class="success-card">
        <div class="icon-box">
            <span class="material-symbols-outlined" style="font-size: 48px;">check_circle</span>
        </div>
        
        <?php if ($resultado): ?>
            <h1>Turno Cancelado</h1>
            <p>Tu turno ha sido liberado exitosamente. Ahora puedes solicitar uno nuevo si lo necesitas.</p>
        <?php else: ?>
            <h1>Hubo un problema</h1>
            <p>No pudimos procesar la cancelación. Serás redirigido para intentarlo de nuevo.</p>
        <?php endif; ?>

        <div class="loader-bar">
            <div class="loader-progress"></div>
        </div>
        <p class="footer-text">Redirigiendo a servicios en 3 segundos...</p>
        
        <a href="servicios.php" style="color: var(--blue); font-weight: 600; text-decoration: none; font-size: 14px;">
            Haga clic aquí si no es redirigido
        </a>
    </div>
</div>

</body>
</html>