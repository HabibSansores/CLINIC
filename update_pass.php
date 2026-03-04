<?php
include 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = mysqli_real_escape_string($conexion, $_POST['email']);
    $nueva_pass = $_POST['nueva_password'];
    $confirmar = $_POST['confirmar_password'];

    // 1. Validar seguridad (Mínimo 8 caracteres, Mayúscula y Número)
    if (!preg_match('/^(?=.*[A-Z])(?=.*\d).{8,}$/', $nueva_pass)) {
        header("Location: cambiar_pass.php?email=$email&error=pass_debil");
        exit();
    }

    // 2. Validar que coincidan los campos
    if ($nueva_pass !== $confirmar) {
        header("Location: cambiar_pass.php?email=$email&error=no_coinciden");
        exit();
    }

    // 3. --- NUEVA VALIDACIÓN: Verificar que no sea igual a la actual ---
    $consulta = mysqli_query($conexion, "SELECT password FROM usuarios WHERE correo = '$email' LIMIT 1");
    $usuario = mysqli_fetch_assoc($consulta);

    if ($usuario) {
        // Comparamos la nueva clave con el hash que ya existe en la BD
        if (password_verify($nueva_pass, $usuario['password'])) {
            header("Location: cambiar_pass.php?email=$email&error=igual_a_anterior");
            exit();
        }

        // 4. Si todo está bien, Hashear y Actualizar
        $pass_hash = password_hash($nueva_pass, PASSWORD_BCRYPT);
        $sql = "UPDATE usuarios SET password = '$pass_hash' WHERE correo = '$email'";
        
        if (mysqli_query($conexion, $sql)) {
            header("Location: login.php?cambio=exitoso");
        } else {
            echo "Error: " . mysqli_error($conexion);
        }
    } else {
        echo "Error: Usuario no encontrado.";
    }
}
?>