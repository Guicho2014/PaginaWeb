<?php

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <!-- Meta viewport para que la página sea responsive en dispositivos móviles -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EcoPlanta | Inicio</title>
    <!-- Se carga la hoja de estilos específica para esta página pública -->
    <link rel="stylesheet" href="assets/css/estilosIndex.css">
</head>
<body>
    <!-- Encabezado público con el logo y el botón de acceso para empleados -->
    <header class="public-header">
        <div class="logo">EcoPlanta</div>
        <!-- Enlace al formulario de login para empleados -->
        <a href="login.php" class="btn-login">Acceso Empleados</a>
    </header>

    <!-- Contenido principal de la página pública -->
    <main class="public-main">
        <h1>Planta Procesadora de Residuos</h1>
        <p>Comprometidos con el medio ambiente. Recibimos, clasificamos y transformamos materiales para darles una segunda vida.</p>
        
        <!-- Contenedor de acciones públicas -->
        <div class="public-actions">
            <!-- Enlace al formulario público de pre-registro para donadores -->
            <a href="donador/index.php" class="btn-main">Quiero Donar Material</a>
        </div>
    </main>

    <!-- Pie de página con el año dinámico usando la función date() de PHP -->
    <footer class="public-footer">
        <p>&copy; <?php echo date('Y'); ?> EcoPlanta. Proyecto Escolar.</p>
    </footer>
</body>
</html>