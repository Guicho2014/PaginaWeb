<?php
// Se incluye el archivo de conexión a la base de datos
require_once BASE_PATH . '/includes/conexion.php';

// Se inicializan las variables de control del formulario
$mensaje = '';
$modo_edicion = false;
// Array con la estructura base de una materia prima (incluye el ID de la unidad de medida)
$materia_editar = ['id' => '', 'nombre' => '', 'id_unidad' => ''];

// Se verifica si el formulario fue enviado por POST
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['guardar'])) {
    // Se limpian los datos de entrada con trim()
    $nombre = trim($_POST['nombre']);
    // Se convierte a entero para garantizar que sea un ID válido de unidad de medida
    $id_unidad = intval($_POST['id_unidad']);
    // Se obtiene el ID del registro a editar, o 0 si es nuevo
    $id_editar = isset($_POST['id_editar']) ? intval($_POST['id_editar']) : 0;
    
    // Se valida que el nombre no esté vacío y que la unidad sea válida (mayor a 0)
    if (!empty($nombre) && $id_unidad > 0) {
        if ($id_editar > 0) {
            // Consulta de actualización con placeholders para prevenir inyección SQL
            $sql = "UPDATE cat_materias_primas SET nombre=?, id_unidad=? WHERE id=?";
            $stmt = $conn->prepare($sql);
            // "sii" = string, integer, integer
            $stmt->bind_param("sii", $nombre, $id_unidad, $id_editar);
            $accion = "actualizada";
        } else {
            // Consulta de inserción
            $sql = "INSERT INTO cat_materias_primas (nombre, id_unidad) VALUES (?, ?)";
            $stmt = $conn->prepare($sql);
            // "si" = string, integer
            $stmt->bind_param("si", $nombre, $id_unidad);
            $accion = "agregada";
        }
        
        if ($stmt->execute()) {
            $mensaje = "<div class='alert success'>Materia prima $accion correctamente.</div>";
        } else {
            $mensaje = "<div class='alert error'>Error al guardar la materia prima.</div>";
        }
        $stmt->close();
    }
}

// Se verifica si se solicitó eliminar una materia prima
if (isset($_GET['eliminar'])) {
    $id_eliminar = intval($_GET['eliminar']);
    
    try {
        $sql = "DELETE FROM cat_materias_primas WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id_eliminar);
        $stmt->execute();
        $stmt->close();
        
        // Se redirige para evitar reenvío del formulario al recargar la página
        header("Location: " . BASE_PATH . "/panel.php?vista=catalogos/materiasPrimas");
        exit();
    } catch (mysqli_sql_exception $e) {
        // Error 1451: violación de llave foránea (la materia prima está en uso)
        if ($e->getCode() == 1451) {
            $mensaje = "<div class='alert error'>No se puede eliminar: esta materia prima ya está en uso en recepciones u otros módulos.</div>";
        } else {
            $mensaje = "<div class='alert error'>Error al eliminar.</div>";
        }
    }
}

// Se verifica si se solicitó editar una materia prima
if (isset($_GET['editar'])) {
    $id_editar = intval($_GET['editar']);
    
    // Se usa sentencia preparada para obtener los datos de forma segura
    $sql = "SELECT * FROM cat_materias_primas WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id_editar);
    $stmt->execute();
    $res = $stmt->get_result();
    
    if ($res && $res->num_rows > 0) {
        $materia_editar = $res->fetch_assoc();
        $modo_edicion = true;
    }
    $stmt->close();
}

// Se consulta la lista de materias primas con su unidad de medida usando LEFT JOIN
// LEFT JOIN asegura que se muestren todas las materias primas, incluso si no tienen unidad asignada
$resultado = $conn->query("SELECT m.id, m.nombre, u.nombre as unidad, u.abreviatura 
                           FROM cat_materias_primas m 
                           LEFT JOIN cat_unidades_medida u ON m.id_unidad = u.id 
                           ORDER BY m.id DESC");

// Se consultan todas las unidades de medida para llenar el <select> del formulario
$unidades = $conn->query("SELECT id, nombre, abreviatura FROM cat_unidades_medida");
?>

<h2>Catálogo: Materias Primas</h2>

<?php echo $mensaje; ?>

<div class="form-container">
    <h3><?php echo $modo_edicion ? 'Editar Materia Prima' : 'Añadir Nueva Materia Prima'; ?></h3>
    
    <form method="POST" action="">
        <!-- Campo oculto con el ID del registro a editar -->
        <input type="hidden" name="id_editar" value="<?php echo htmlspecialchars($materia_editar['id']); ?>">
        
        <div class="form-grid">
            <div>
                <label>Nombre del Material:</label>
                <input type="text" name="nombre" value="<?php echo htmlspecialchars($materia_editar['nombre']); ?>" required>
            </div>
            <div>
                <label>Unidad de Medida:</label>
                <select name="id_unidad" required>
                    <option value="">Selecciona una unidad...</option>
                    <!-- Se recorren todas las unidades para generar las opciones del select -->
                    <?php while($u = $unidades->fetch_assoc()): ?>
                        <!-- Se marca como 'selected' la unidad actual si se está editando -->
                        <option value="<?php echo $u['id']; ?>" <?php echo ($materia_editar['id_unidad'] == $u['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($u['nombre'] . " (" . $u['abreviatura'] . ")"); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
        </div>
        
        <button type="submit" name="guardar" class="btn-save">
            <?php echo $modo_edicion ? 'Actualizar Material' : 'Guardar Material'; ?>
        </button>
        
        <?php if($modo_edicion): ?>
            <a href="panel.php?vista=catalogos/materiasPrimas" style="margin-left: 15px; color: #cc0000; text-decoration: none; font-weight: bold;">Cancelar</a>
        <?php endif; ?>
    </form>
</div>

<div class="table-container">
    <h3>Lista de Materias Primas</h3>
    
    <table class="data-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Nombre del Material</th>
                <th>Unidad de Medida</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($resultado && $resultado->num_rows > 0): ?>
                <?php while($row = $resultado->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['id']); ?></td>
                        <td><?php echo htmlspecialchars($row['nombre']); ?></td>
                        <!-- Se muestra el nombre y abreviatura de la unidad concatenados -->
                        <td><?php echo htmlspecialchars($row['unidad'] . " (" . $row['abreviatura'] . ")"); ?></td>
                        <td>
                            <a href="panel.php?vista=catalogos/materiasPrimas&editar=<?php echo $row['id']; ?>" class="btn-edit">Editar</a>
                            <a href="panel.php?vista=catalogos/materiasPrimas&eliminar=<?php echo $row['id']; ?>" class="btn-delete" onclick="return confirm('¿Seguro que deseas eliminar esta materia prima?');">Eliminar</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="4" style="text-align: center;">No se encontraron materiales.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>