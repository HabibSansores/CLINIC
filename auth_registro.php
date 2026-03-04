<?php
include 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre = mysqli_real_escape_string($conexion, $_POST['nombre_completo']);
    $correo = mysqli_real_escape_string($conexion, $_POST['correo']);
    $telefono = mysqli_real_escape_string($conexion, $_POST['telefono']);
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
    $rol = 'paciente'; 

    // --- INICIO DE LA SOLUCIÓN: Verificación de duplicados ---
    $check_query = "SELECT correo, telefono FROM usuarios WHERE correo = '$correo' OR telefono = '$telefono' LIMIT 1";
    $result_check = mysqli_query($conexion, $check_query);
    $user_existente = mysqli_fetch_assoc($result_check);

    if ($user_existente) {
        if ($user_existente['correo'] === $correo) {
            header("Location: registro.php?error=correo_duplicado");
        } else if ($user_existente['telefono'] === $telefono) {
            header("Location: registro.php?error=telefono_duplicado");
        }
        exit(); // Detenemos la ejecución aquí
    }
    // --- FIN DE LA SOLUCIÓN ---

    // Si no hubo duplicados, procedemos con el registro normal
    $sql = "INSERT INTO usuarios (nombre_completo, correo, telefono, password, rol) 
            VALUES ('$nombre', '$correo', '$telefono', '$password', '$rol')";

    if (mysqli_query($conexion, $sql)) {
        header("Location: login.php?registro=exitoso");
        exit();
    } else {
        echo "Error crítico: " . mysqli_error($conexion);
    }
}
?>