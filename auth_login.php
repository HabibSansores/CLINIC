<?php
include 'db.php';
session_start(); // ¡Súper importante! Sin esto no funcionan las sesiones

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = mysqli_real_escape_string($conexion, $_POST['email']);
    $telefono = mysqli_real_escape_string($conexion, $_POST['telefono']);
    $password = $_POST['password'];

    // Buscamos al usuario incluyendo la columna 'rol'
    // Asegúrate de que en tu BD la columna se llame 'correo' o 'email' (aquí uso 'correo' como tu código original)
    // Cambia 'nombre' por el nombre real de tu columna (ej: 'correo' o 'email')
$sql = "SELECT id, rol, password FROM usuarios WHERE correo = '$email' AND telefono = '$telefono' LIMIT 1";
    $resultado = mysqli_query($conexion, $sql);

    if ($resultado && mysqli_num_rows($resultado) > 0) {
        $usuario = mysqli_fetch_assoc($resultado);
        
        if (password_verify($password, $usuario['password'])) {
            // ¡LOGIN EXITOSO!
            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['usuario_nombre'] = $usuario['nombre'];
            $_SESSION['rol'] = $usuario['rol']; // Guardamos el rol en la sesión
            
            // REDIRECCIÓN SEGÚN ROL
            if ($usuario['rol'] === 'admin') {
                header("Location: admin_dashboard.php");
            } elseif ($usuario['rol'] === 'operador') {
                header("Location: operador_panel.php");
            } else {
                header("Location: servicios.php");
            }
            exit();
        } else {
            header("Location: login.php?error=password_incorrecto");
            exit();
        }
    } else {
        header("Location: login.php?error=usuario_no_encontrado");
        exit();
    }
}
?>