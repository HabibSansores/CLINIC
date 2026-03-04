<?php
include 'db.php';
session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = mysqli_real_escape_string($conexion, $_POST['email']);
    $password = $_POST['password'];

    // Usamos la columna 'nombre' como pediste
    $sql = "SELECT id, nombre, password, rol FROM usuarios WHERE email = '$email'";
    $res = mysqli_query($conexion, $sql);
    $usuario = mysqli_fetch_assoc($res);

    if ($usuario && password_verify($password, $usuario['password'])) {
        
        // Guardamos los datos en la sesión para usarlos en el panel
        $_SESSION['usuario_id'] = $usuario['id'];
        $_SESSION['usuario_nombre'] = $usuario['nombre'];
        $_SESSION['rol'] = trim($usuario['rol']);

        // Redirección según el rol
        if ($_SESSION['rol'] == 'admin') {
            header("Location: admin_panel.php");
        } else {
            // Si no es admin, lo mandamos al panel de operador
            header("Location: operador_panel.php");
        }
        exit();
        
    } else {
        // Si los datos son incorrectos, regresa al login con error
        header("Location: login.php?error=usuario_no_encontrado");
        exit();
    }
}
?>