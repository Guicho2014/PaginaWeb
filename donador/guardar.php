<?php


// Se inicia la sesión para poder guardar mensajes flash
session_start();

// Se incluye la conexión a la base de datos
require_once '../includes/conexion.php';

// Se verifica que el formulario haya sido enviado por POST (previene acceso directo al archivo)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Se recogen y limpian los datos del formulario
    $nombre = trim($_POST['nombre_donador']);
    $telefono = trim($_POST['telefono']);
    
    // intval() convierte el valor a entero. Si no es un número válido, devuelve 0
    $id_materia = intval($_POST['id_materia_prima']);
    
    // floatval() convierte el valor a número decimal (soporta cantidades como 12.5 kg)
    $cantidad = floatval($_POST['cantidad_aproximada']);
    
    // Se valida que los campos obligatorios estén completos
    if (!empty($nombre) && !empty($telefono) && $id_materia > 0) {
        // Se prepara la consulta SQL con placeholders (?) para prevenir inyección SQL
        $sql = "INSERT INTO pre_registros (nombre_donador, telefono, id_materia_prima, cantidad_aproximada) 
                VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        
        // Se vinculan los parámetros: "ssid" = string, string, integer, double
        $stmt->bind_param("ssid", $nombre, $telefono, $id_materia, $cantidad);
        
        if ($stmt->execute()) {
            // Si la inserción fue exitosa, se guarda un mensaje de confirmación en la sesión
            $_SESSION['mensaje_donador'] = "¡Gracias! Tu aviso ha sido enviado. Por favor, acércate a la planta.";
        } else {
            // Si hubo error, se guarda un mensaje genérico (no se expone información técnica)
            $_SESSION['mensaje_donador'] = "Hubo un error al guardar tus datos.";
        }
        
        // Se cierra la sentencia preparada para liberar recursos
        $stmt->close();
    }
}

// Se redirige de vuelta al formulario principal del donador
header("Location: index.php");

// Se detiene la ejecución del script después de la redirección
exit();
?>