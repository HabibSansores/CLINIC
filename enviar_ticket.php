<?php
include 'db.php';

// Arreglo del aviso de sesión: solo inicia si no hay una activa
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Importar clases de PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Tus rutas manuales (verificadas en auth_recuperar.php)
require 'PHPMailer/Exception.php';
require 'PHPMailer/PHPMailer.php';
require 'PHPMailer/SMTP.php';

if (!isset($_GET['id']) || !isset($_SESSION['usuario_id'])) {
    header("Location: servicios.php");
    exit();
}

$turno_id = $_GET['id'];
$usuario_id = $_SESSION['usuario_id'];

// CONSULTA CORREGIDA: Usamos 'nombre_completo' según tu tabla
$query = "SELECT t.*, u.correo, u.nombre_completo FROM turnos t 
          JOIN usuarios u ON t.usuario_id = u.id 
          WHERE t.id = ? AND t.usuario_id = ?";
$stmt = $conexion->prepare($query);
$stmt->bind_param("ii", $turno_id, $usuario_id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

if (!$data) {
    header("Location: servicios.php");
    exit();
}

$mail = new PHPMailer(true);

try {
    // Configuración SMTP idéntica a tu auth_recuperar.php
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = 'habibsansorespersonal@gmail.com'; 
    $mail->Password   = 'ktwn ooea ofae psye'; 
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = 587;

    $mail->setFrom('habibsansorespersonal@gmail.com', 'Clinica General');
    $mail->addAddress($data['correo'], $data['nombre_completo']);

    $mail->isHTML(true);
    $mail->Subject = 'Ticket Confirmado: ' . $data['codigo_turno'];
    
    // Cuerpo del mensaje usando nombre_completo
    $mail->Body = "
        <div style='font-family: sans-serif; border: 1px solid #eee; padding: 20px; border-radius: 10px; max-width: 400px; margin: auto;'>
            <div style='text-align: center; background: #001f3d; color: white; padding: 10px; border-radius: 8px 8px 0 0;'>
                <h2 style='margin: 0;'>Clinica General</h2>
            </div>
            <div style='padding: 20px; text-align: center;'>
                <p>Hola <b>{$data['nombre_completo']}</b>,</p>
                <p>Tu turno ha sido generado correctamente:</p>
                <div style='background: #f5f7f8; padding: 20px; border: 2px dashed #001f3d; border-radius: 10px;'>
                    <span style='font-size: 12px; color: #666;'>CÓDIGO</span><br>
                    <b style='font-size: 48px; color: #001f3d;'>{$data['codigo_turno']}</b><br>
                    <span style='font-weight: bold; color: #1e4fd8;'>{$data['servicio']}</span>
                </div>
                <p style='font-size: 13px; color: #888; margin-top: 15px;'>Espera estimada: ~{$data['tiempo_espera']} minutos</p>
            </div>
        </div>";

    $mail->send();
    $enviado = true;
} catch (Exception $e) {
    $enviado = false;
    // echo "Error: " . $mail->ErrorInfo; // Descomenta esta línea si falla para ver por qué
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>SmartQueue - Enviando</title>
    <meta http-equiv="refresh" content="3;url=ver_turno.php?id=<?php echo $turno_id; ?>">
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Sora', sans-serif; background: #f4f6f9; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .card { background: white; padding: 40px; border-radius: 20px; text-align: center; box-shadow: 0 10px 30px rgba(0,0,0,0.05); width: 300px; }
        .loader-bar { height: 4px; width: 100%; background: #eee; border-radius: 10px; margin-top: 20px; overflow: hidden; }
        .progress { width: 0; height: 100%; background: #001f3d; animation: load 3s linear forwards; }
        @keyframes load { to { width: 100%; } }
    </style>
</head>
<body>
    <div class="card">
        <h3 style="color: #001f3d;"><?php echo $enviado ? "¡Ticket Enviado!" : "Error al enviar"; ?></h3>
        <p style="font-size: 14px; color: #666;">Volviendo a tu turno...</p>
        <div class="loader-bar"><div class="progress"></div></div>
    </div>
</body>
</html>