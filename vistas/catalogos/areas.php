<?php
// Se incluye el archivo de conexión a la base de datos usando la ruta base definida en panel.php
require_once BASE_PATH . '/includes/conexion.php';

// Se inicializa la variable $mensaje como cadena vacía. Se usará para mostrar alertas de éxito o error al usuario.
$mensaje = '';

// Se inicializa la variable $modo_edicion en false. Controla si el formulario está en modo "crear" o "editar".
$modo_edicion = false;

// Se crea un array con la estructura base de un área. Se usa para rellenar el formulario cuando se edita un registro.
$area_editar = ['id' => '', 'nombre' => '', 'descripcion' => ''];

// Se verifica si el formulario fue enviado mediante el método POST y si se presionó el botón 'guardar'
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['guardar'])) {
    // Se recogen los datos del formulario y se limpian de espacios en blanco al inicio y al final con trim()
    $nombre = trim($_POST['nombre']);
    $descripcion = trim($_POST['descripcion']);
    
    // Se obtiene el ID del registro a editar. Si no existe, se asigna 0 (modo creación).
    // intval() convierte el valor a entero, previniendo inyección de código malicioso.
    $id_editar = isset($_POST['id_editar']) ? intval($_POST['id_editar']) : 0;
    
    // Se valida que el campo obligatorio (nombre) no esté vacío
    if (!empty($nombre)) {
        // Si id_editar es mayor a 0, significa que se está actualizando un registro existente
        if ($id_editar > 0) {
            // Se prepara la consulta SQL de actualización. Los '?' son placeholders que previenen inyección SQL.
            $sql = "UPDATE cat_areas_produccion SET nombre=?, descripcion=? WHERE id=?";
            // Se prepara la sentencia en la conexión para mayor seguridad y rendimiento
            $stmt = $conn->prepare($sql);
            // Se vinculan los parámetros: "ssi" = string, string, integer
            $stmt->bind_param("ssi", $nombre, $descripcion, $id_editar);
            // Se define la acción como "actualizada" para usarla en el mensaje de confirmación
            $accion = "actualizada";
        } else {
            // Si id_editar es 0, se trata de un nuevo registro (inserción)
            $sql = "INSERT INTO cat_areas_produccion (nombre, descripcion) VALUES (?, ?)";
            $stmt = $conn->prepare($sql);
            // Se vinculan los parámetros: "ss" = string, string
            $stmt->bind_param("ss", $nombre, $descripcion);
            // Se define la acción como "agregada" para el mensaje de confirmación
            $accion = "agregada";
        }
        
        // Se ejecuta la sentencia preparada y se verifica si fue exitosa
        if ($stmt->execute()) {
            // Si tuvo éxito, se muestra un mensaje de confirmación con la clase CSS 'success'
            $mensaje = "<div class='alert success'>Área $accion correctamente.</div>";
        } else {
            // Si hubo error, se muestra un mensaje de error con la clase CSS 'error'
            $mensaje = "<div class='alert error'>Error al guardar el área.</div>";
        }
        // Se cierra la sentencia preparada para liberar recursos de memoria
        $stmt->close();
    }
}

// Se verifica si se recibió el parámetro GET 'eliminar' en la URL
if (isset($_GET['eliminar'])) {
    // Se convierte el ID a entero para prevenir inyección SQL a través de la URL
    $id_eliminar = intval($_GET['eliminar']);
    
    // Se usa try/catch para capturar errores de la base de datos, especialmente violaciones de llaves foráneas
    try {
        // Se prepara la consulta de eliminación con un placeholder para el ID
        $sql = "DELETE FROM cat_areas_produccion WHERE id = ?";
        $stmt = $conn->prepare($sql);
        // Se vincula el parámetro de tipo integer ('i')
        $stmt->bind_param("i", $id_eliminar);
        $stmt->execute();
        $stmt->close();
        
        // Si la eliminación fue exitosa, se redirige al usuario a la misma vista para actualizar la lista
        header("Location: " . BASE_PATH . "/panel.php?vista=catalogos/areas");
        // Se detiene la ejecución del script después de la redirección
        exit();
    } catch (mysqli_sql_exception $e) {
        // El código de error 1451 de MySQL indica violación de restricción de llave foránea.
        // Significa que el área está siendo usada en otra tabla (ej: asignaciones de producción).
        if ($e->getCode() == 1451) {
            $mensaje = "<div class='alert error'>No se puede eliminar: esta área ya está en uso en asignaciones de producción.</div>";
        } else {
            // Para otros errores, se muestra un mensaje genérico
            $mensaje = "<div class='alert error'>Error al eliminar.</div>";
        }
    }
}

// Se verifica si se recibió el parámetro GET 'editar' para cargar los datos del área en el formulario
if (isset($_GET['editar'])) {
    // Se convierte el ID a entero por seguridad
    $id_editar = intval($_GET['editar']);
    
    // Se prepara la consulta para obtener los datos del área específica
    $sql = "SELECT * FROM cat_areas_produccion WHERE id = ?";
    $stmt = $conn->prepare($sql);
    // Se vincula el parámetro de tipo integer
    $stmt->bind_param("i", $id_editar);
    $stmt->execute();
    // Se obtiene el resultado de la consulta usando get_result() (método moderno de mysqli)
    $res = $stmt->get_result();
    
    // Si se encontró el registro, se cargan los datos en la variable $area_editar y se activa el modo edición
    if ($res && $res->num_rows > 0) {
        $area_editar = $res->fetch_assoc();
        $modo_edicion = true;
    }
    // Se cierra la sentencia preparada
    $stmt->close();
}

// Se consulta la lista completa de áreas ordenadas del más reciente al más antiguo (por ID descendente)
$resultado = $conn->query("SELECT * FROM cat_areas_produccion ORDER BY id DESC");
?>

<!-- Encabezado principal de la vista -->
<h2>Catálogo: Áreas de Producción</h2>

<!-- Se muestra el mensaje de éxito o error si existe -->
<?php echo $mensaje; ?>

<!-- Contenedor del formulario de creación/edición -->
<div class="form-container">
    <!-- El título del formulario cambia dinámicamente según el modo (crear o editar) -->
    <h3><?php echo $modo_edicion ? 'Editar Área' : 'Añadir Nueva Área'; ?></h3>
    
    <!-- Formulario que envía los datos por POST a la misma página -->
    <form method="POST" action="">
        <!-- Campo oculto que contiene el ID del área que se está editando. Si es 0, se crea uno nuevo. -->
        <input type="hidden" name="id_editar" value="<?php echo htmlspecialchars($area_editar['id']); ?>">
        
        <!-- Contenedor de la cuadrícula del formulario (2 columnas) -->
        <div class="form-grid">
            <div>
                <label>Nombre del Área:</label>
                <!-- htmlspecialchars() previene ataques XSS al mostrar datos que vienen de la base de datos -->
                <input type="text" name="nombre" value="<?php echo htmlspecialchars($area_editar['nombre']); ?>" required>
            </div>
            <div>
                <label>Descripción:</label>
                <!-- El textarea muestra la descripción actual si se está editando, o vacío si es nuevo -->
                <textarea name="descripcion" rows="3"><?php echo htmlspecialchars($area_editar['descripcion']); ?></textarea>
            </div>
        </div>
        
        <!-- El texto del botón cambia según el modo: 'Actualizar' o 'Guardar' -->
        <button type="submit" name="guardar" class="btn-save">
            <?php echo $modo_edicion ? 'Actualizar Área' : 'Guardar Área'; ?>
        </button>
        
        <!-- Si está en modo edición, se muestra un enlace para cancelar y volver a la lista -->
        <?php if($modo_edicion): ?>
            <a href="panel.php?vista=catalogos/areas" style="margin-left: 15px; color: #cc0000; text-decoration: none; font-weight: bold;">Cancelar</a>
        <?php endif; ?>
    </form>
</div>

<!-- Contenedor de la tabla que muestra el listado de áreas -->
<div class="table-container">
    <h3>Lista de Áreas de Producción</h3>
    
    <table class="data-table">
        <!-- Encabezados de las columnas de la tabla -->
        <thead>
            <tr>
                <th>ID</th>
                <th>Nombre del Área</th>
                <th>Descripción</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <!-- Se verifica si la consulta devolvió al menos un registro -->
            <?php if ($resultado && $resultado->num_rows > 0): ?>
                <!-- Se recorre cada registro usando fetch_assoc() que devuelve un array asociativo -->
                <?php while($row = $resultado->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['id']); ?></td>
                        <td><?php echo htmlspecialchars($row['nombre']); ?></td>
                        <td><?php echo htmlspecialchars($row['descripcion']); ?></td>
                        <td>
                            <!-- Enlace para editar: pasa el ID por GET para que el PHP cargue los datos -->
                            <a href="panel.php?vista=catalogos/areas&editar=<?php echo $row['id']; ?>" class="btn-edit">Editar</a>
                            <!-- Enlace para eliminar: usa confirm() de JavaScript para evitar eliminaciones accidentales -->
                            <a href="panel.php?vista=catalogos/areas&eliminar=<?php echo $row['id']; ?>" class="btn-delete" onclick="return confirm('¿Seguro que deseas eliminar esta área?');">Eliminar</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <!-- Mensaje cuando no hay registros en la base de datos -->
                <tr>
                    <td colspan="4" style="text-align: center;">No hay áreas registradas.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>