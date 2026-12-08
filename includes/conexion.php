<?php
// Se definen las credenciales de acceso al servidor de base de datos MariaDB
$host = "127.0.0.1"; // Dirección del servidor local
$usuario = "root"; // Usuario con privilegios en la base de datos
$contrasena = "Fernando@2022"; // Contraseña configurada para el usuario root
$base_datos = "planta_local"; // Nombre de la base de datos del proyecto

// Se crea una nueva instancia de conexión usando la extensión mysqli (MySQL Improved)
$conn = new mysqli($host, $usuario, $contrasena, $base_datos);

// Se verifica si ocurrió algún error durante el intento de conexión
if ($conn->connect_error) {
    // Si hay error, se detiene la ejecución del script y se muestra el mensaje de error
    // Esto es útil durante el desarrollo para identificar problemas de conexión rápidamente
    die("Error de conexión: " . $conn->connect_error);
}

// Se establece el juego de caracteres a utf8mb4.
// Esto es crucial para soportar correctamente acentos, letras como la 'ñ' y caracteres especiales sin corromper los datos.
$conn->set_charset("utf8mb4");
?>