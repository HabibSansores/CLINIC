<?php
include 'db.php';
session_start();

// Importar clases de PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Verifica que estas rutas sean correctas según tu carpeta
require 'PHPMailer/Exception.php';
require 'PHPMailer/PHPMailer.php';
require 'PHPMailer/SMTP.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Usamos 'email' porque así se llama el name de tu input en el formulario
    $correo = mysqli_real_escape_string($conexion, $_POST['email']);
    
    $check = mysqli_query($conexion, "SELECT * FROM usuarios WHERE correo = '$correo'");
    
    if (mysqli_num_rows($check) > 0) {
        $codigo = rand(100000, 999999);
        // La fecha de expiración por si quieres darle seguridad extra
        $expira = date("Y-m-d H:i:s", strtotime('+1 hour'));

        // Limpiamos códigos anteriores para este correo antes de insertar el nuevo
        mysqli_query($conexion, "DELETE FROM recuperacion_pass WHERE correo = '$correo'");
        
        // Insertamos el nuevo código
        mysqli_query($conexion, "INSERT INTO recuperacion_pass (correo, codigo, fecha_expiracion) VALUES ('$correo', '$codigo', '$expira')");

        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = 'habibsansorespersonal@gmail.com'; 
            $mail->Password   = 'ktwn ooea ofae psye'; 
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;

            $mail->setFrom('habibsansorespersonal@gmail.com', 'Clinica General');
            $mail->addAddress($correo);

            $mail->isHTML(true);
            $mail->Subject = 'Codigo de Recuperacion - Clinica General';
            $mail->Body    = "
                <div style='font-family: sans-serif; border: 1px solid #eee; padding: 20px; border-radius: 10px;'>
                    <h2 style='color: #001f3d;'>Recuperación de Contraseña</h2>
                    <p>Has solicitado restablecer tu contraseña. Tu código de verificación es:</p>
                    <h1 style='background: #f5f7f8; padding: 10px; text-align: center; letter-spacing: 5px; color: #001f3d;'>$codigo</h1>
                    <p>Este código expirará en 1 hora.</p>
                </div>";

            $mail->send();
            
            // Importante: Mandamos el email por la URL para que el siguiente archivo sepa de quién es el código
            header("Location: verificar_codigo.php?email=" . urlencode($correo));
            exit();

        } catch (Exception $e) {
            echo "Error al enviar: {$mail->ErrorInfo}";
        }
    } else {
        header("Location: recuperar.php?error=no_existe");
        exit();
    }
}
?>