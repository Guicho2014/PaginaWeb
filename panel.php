<?php
// 1. INICIA EL BÚFER DE SALIDA (Output Buffering)
// Esto retiene todo el HTML en memoria hasta el final del script.
// Permite que las vistas incluidas puedan usar header("Location: ...") 
// sin causar el error "headers already sent" (pantalla en blanco).
ob_start();

// Se desactiva la visualización de errores en pantalla por motivos de seguridad.
ini_set('display_errors', 0);
// Se mantiene el reporte de errores para el log del servidor.
error_reporting(E_ALL);

// Se inicia la sesión para verificar permisos de acceso.
session_start();

// Se define la ruta absoluta del directorio actual para inclusiones seguras.
define('BASE_PATH', __DIR__);

// Si no existe la variable de sesión, el usuario no ha iniciado sesión.
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

// Se obtiene la vista solicitada, o 'inicio' por defecto.
$vista = isset($_GET['vista']) ? $_GET['vista'] : 'inicio';

// Lista blanca (allowlist) de vistas permitidas para prevenir Inclusión Local de Archivos (LFI).
$vistas_permitidas = [
    'inicio',
    'funcionalidades/recepcion',
    'funcionalidades/programacion',
    'funcionalidades/asignacion',
    'funcionalidades/seguimiento',
    'funcionalidades/calidad',
    'funcionalidades/trazabilidad',
    'funcionalidades/desperdicios',
    'funcionalidades/despacho',
    'funcionalidades/reportes',
    'funcionalidades/alertas',
    'catalogos/materiasPrimas',
    'catalogos/productos',
    'catalogos/proveedores',
    'catalogos/clientes',
    'catalogos/empleados',
    'catalogos/maquinaria',
    'catalogos/areas',
    'catalogos/unidades',
    'catalogos/tiposDesperdicio',
    'catalogos/mantenimiento'
];

// Si la vista no está en la lista blanca, se fuerza la vista de inicio.
if (!in_array($vista, $vistas_permitidas)) {
    $vista = 'inicio';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Control | EcoPlanta</title>
    <link rel="stylesheet" href="assets/css/panel.css">
</head>
<body>
    <aside class="sidebar">
        <div class="sidebar-header">
            <h2>EcoPlanta</h2>
            <p>Bienvenido, <strong><?php echo htmlspecialchars($_SESSION['usuario_nombre'], ENT_QUOTES, 'UTF-8'); ?></strong></p>
        </div>
        
        <nav class="sidebar-nav">
            <h3>Procesos</h3>
            <a href="?vista=inicio" class="<?php echo ($vista == 'inicio') ? 'active' : ''; ?>">Inicio</a>
            <a href="?vista=funcionalidades/recepcion" class="<?php echo ($vista == 'funcionalidades/recepcion') ? 'active' : ''; ?>">Recepción</a>
            <a href="?vista=funcionalidades/programacion" class="<?php echo ($vista == 'funcionalidades/programacion') ? 'active' : ''; ?>">Programación</a>
            <a href="?vista=funcionalidades/seguimiento" class="<?php echo ($vista == 'funcionalidades/seguimiento') ? 'active' : ''; ?>">Seguimiento</a>
            <a href="?vista=funcionalidades/despacho" class="<?php echo ($vista == 'funcionalidades/despacho') ? 'active' : ''; ?>">Despacho</a>
            
            <h3>Catálogos</h3>
            <a href="?vista=catalogos/materiasPrimas" class="<?php echo ($vista == 'catalogos/materiasPrimas') ? 'active' : ''; ?>">Materias Primas</a>
            <a href="?vista=catalogos/productos" class="<?php echo ($vista == 'catalogos/productos') ? 'active' : ''; ?>">Productos</a>
            <a href="?vista=catalogos/proveedores" class="<?php echo ($vista == 'catalogos/proveedores') ? 'active' : ''; ?>">Proveedores</a>
            <a href="?vista=catalogos/clientes" class="<?php echo ($vista == 'catalogos/clientes') ? 'active' : ''; ?>">Clientes</a>
            <a href="?vista=catalogos/empleados" class="<?php echo ($vista == 'catalogos/empleados') ? 'active' : ''; ?>">Empleados</a>
            <a href="?vista=catalogos/maquinaria" class="<?php echo ($vista == 'catalogos/maquinaria') ? 'active' : ''; ?>">Maquinaria</a>
            <a href="?vista=catalogos/areas" class="<?php echo ($vista == 'catalogos/areas') ? 'active' : ''; ?>">Áreas</a>
            <a href="?vista=catalogos/unidades" class="<?php echo ($vista == 'catalogos/unidades') ? 'active' : ''; ?>">Unidades</a>
        </nav>
        
        <div class="sidebar-footer">
            <a href="logout.php" class="btn-logout">Cerrar Sesión</a>
        </div>
    </aside>

    <main class="main-content">
        <?php
        // Se construye la ruta del archivo de la vista.
        $ruta_archivo = 'vistas/' . $vista . '.php';
        
        // Doble capa de seguridad: verificar que el archivo exista físicamente.
        if (file_exists($ruta_archivo)) {
            include($ruta_archivo);
        } else {
            echo "<h2>Error 404</h2><p>La vista solicitada no existe.</p>";
        }
        ?>
    </main>
</body>
</html>
<?php
// 2. FINALIZA Y ENVÍA EL BÚFER DE SALIDA
// Libera todo el HTML acumulado en memoria y lo envía al navegador del cliente.
ob_end_flush();
?>