<?php
include 'db.php';
session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Recibimos el email (del campo oculto) y el código (del input)
    $email = mysqli_real_escape_string($conexion, $_POST['email']);
    $codigo_ingresado = mysqli_real_escape_string($conexion, $_POST['codigo']);

    // Buscamos en la tabla de recuperación
    $sql = "SELECT * FROM recuperacion_pass WHERE correo = '$email' AND codigo = '$codigo_ingresado' LIMIT 1";
    $resultado = mysqli_query($conexion, $sql);

    if (mysqli_num_rows($resultado) > 0) {
        // CÓDIGO VÁLIDO: Borramos el registro para que el código no se use dos veces
        mysqli_query($conexion, "DELETE FROM recuperacion_pass WHERE correo = '$email'");
        
        // Redirigimos al formulario final de cambio de clave
        header("Location: cambiar_pass.php?email=" . urlencode($email));
        exit();
    } else {
        // Código incorrecto: regresamos con error
        header("Location: verificar_codigo.php?email=$email&error=1");
        exit();
    }
}
?>