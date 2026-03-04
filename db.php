<?php

$host = getenv('mysql.railway.internal');
$user = getenv('root');
$password = getenv('WqpjqgECtXArwtndSReBGtJTmjViIopK');
$db = getenv('railway');
$port = getenv('3306');

$conn = new mysqli($host, $user, $password, $db, $port);

if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Iniciar sesión global
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

?>

