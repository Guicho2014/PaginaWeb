<?php

// Se inicia la sesión para poder recuperar mensajes flash guardados en la sesión anterior
session_start();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pre-registro de Material | EcoPlanta</title>
    <link rel="stylesheet" href="../assets/css/donador.css">
</head>
<body>
    <div class="form-container">
        <h1>Pre-registro de Material</h1>
        <p>Déjanos tus datos y dinos qué material traerás a la planta. Un empleado te esperará.</p>

        <!-- Se verifica si existe un mensaje flash en la sesión (éxito o error del envío anterior) -->
        <?php if(isset($_SESSION['mensaje_donador'])): ?>
            <div class="alert success">
                <!-- Se imprime el mensaje de forma segura para prevenir XSS -->
                <?php 
                echo htmlspecialchars($_SESSION['mensaje_donador'], ENT_QUOTES, 'UTF-8'); 
                // Se elimina el mensaje de la sesión para que no se muestre al recargar la página
                unset($_SESSION['mensaje_donador']); 
                ?>
            </div>
        <?php endif; ?>

        <!-- Formulario que envía los datos a guardar.php mediante POST -->
        <form action="guardar.php" method="POST">
            <div class="form-group">
                <label>Nombre Completo o Empresa:</label>
                <!-- Campo de texto con validación HTML5 (required) -->
                <input type="text" name="nombre_donador" required>
            </div>
            
            <div class="form-group">
                <label>Teléfono de Contacto:</label>
                <!-- type="tel" muestra teclado numérico en dispositivos móviles -->
                <input type="tel" name="telefono" required>
            </div>
            
            <div class="form-group">
                <label>Material a entregar:</label>
                <select name="id_materia_prima" required>
                    <option value="">Selecciona el material...</option>
                    <?php
                    // Se incluye la conexión a la base de datos
                    require_once '../includes/conexion.php';
                    
                    // Se consultan todos los materiales disponibles en el catálogo
                    // Se usa una consulta simple porque no hay datos de entrada del usuario que filtrar
                    $materias = $conn->query("SELECT id, nombre FROM cat_materias_primas");
                    
                    // Se recorren los resultados para generar las opciones del select
                    while($row = $materias->fetch_assoc()) {
                        // Se usa htmlspecialchars para prevenir XSS al mostrar datos de la BD
                        echo "<option value='" . htmlspecialchars($row['id']) . "'>" . 
                             htmlspecialchars($row['nombre']) . "</option>";
                    }
                    ?>
                </select>
            </div>
            
            <div class="form-group">
                <label>Cantidad aproximada (en kg):</label>
                <!-- step="0.01" permite decimales, min="0.01" evita cantidades negativas o cero -->
                <input type="number" step="0.01" name="cantidad_aproximada" required min="0.01">
            </div>
            
            <button type="submit" class="btn-submit">Enviar Aviso</button>
        </form>

        <!-- Enlace para regresar a la página principal pública -->
        <a href="../index.php" class="link-back">Volver al inicio</a>
    </div>
</body>
</html>