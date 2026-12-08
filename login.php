<?php
// Se inicia la sesión para poder almacenar y verificar las variables de usuario
session_start();

// Se incluye el archivo que contiene la configuración de la conexión a la base de datos
require_once 'includes/conexion.php';

// Se inicializa la variable de error como cadena vacía
$error = '';

// Si el usuario ya tiene una sesión activa (ya inició sesión), se le redirige directamente al panel
if (isset($_SESSION['usuario_id'])) {
    header("Location: panel.php");
    exit(); // Se detiene la ejecución para evitar que se cargue el resto de la página
}

// Se verifica si el formulario fue enviado mediante el método HTTP POST
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Se recogen los datos del formulario y se limpian de espacios en blanco al inicio y al final con trim()
    $usuario = trim($_POST['usuario']);
    $password = trim($_POST['password']);
    
    // Se valida que ningún campo obligatorio esté vacío
    if (empty($usuario) || empty($password)) {
        $error = "Por favor completa todos los campos.";
    } else {
        // Se prepara la consulta SQL para buscar al usuario.
        // El uso de '?' en lugar de concatenar variables previene ataques de Inyección SQL.
        $sql = "SELECT id, usuario, password, rol FROM usuarios WHERE usuario = ? AND estado = 'Activo'";
        $stmt = $conn->prepare($sql);
        
        if ($stmt) {
            // Se vincula el parámetro 's' (string) a la variable $usuario
            $stmt->bind_param("s", $usuario);
            $stmt->execute();
            $resultado = $stmt->get_result();
            
            // Se verifica si la consulta encontró exactamente un registro activo
            if ($resultado->num_rows === 1) {
                $fila = $resultado->fetch_assoc();
                
                // Se usa password_verify para comparar de forma segura la contraseña ingresada 
                // con el hash bcrypt almacenado en la base de datos. Nunca se compara texto plano.
                if (password_verify($password, $fila['password'])) {
                    // Se regenera el ID de sesión para prevenir ataques de fijación de sesión (session fixation)
                    session_regenerate_id(true);
                    
                    // Se guardan los datos del usuario en variables de sesión para usarlos en toda la aplicación
                    $_SESSION['usuario_id'] = $fila['id'];
                    $_SESSION['usuario_nombre'] = $fila['usuario'];
                    $_SESSION['usuario_rol'] = $fila['rol'];
                    
                    // Se redirige al usuario al panel de control principal
                    header("Location: panel.php");
                    exit();
                } else {
                    // Mensaje genérico de error. No se especifica si falló la contraseña o el usuario 
                    // para no revelar información útil a posibles atacantes.
                    $error = "Credenciales inválidas.";
                }
            } else {
                $error = "Credenciales inválidas.";
            }
            // Se cierra la sentencia preparada para liberar recursos de memoria
            $stmt->close();
        } else {
            $error = "Error en el sistema. Intenta más tarde.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | EcoPlanta</title>
    <link rel="stylesheet" href="assets/css/login.css">
</head>
<body>
    <div class="login-container">
        <h1>Acceso al Sistema</h1>
        
        <?php if(!empty($error)): ?>
            <div class="error-message">
                <!-- Se usa htmlspecialchars para prevenir ataques XSS (Cross-Site Scripting) 
                     al mostrar mensajes de error que podrían contener caracteres especiales -->
                <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label>Usuario:</label>
                <input type="text" name="usuario" required autocomplete="username">
            </div>
            <div class="form-group">
                <label>Contraseña:</label>
                <input type="password" name="password" required autocomplete="current-password">
            </div>
            <button type="submit" class="btn-submit">Entrar</button>
        </form>
        
        <a href="index.php" class="link-back">Volver al inicio</a>
    </div>
</body>
</html>