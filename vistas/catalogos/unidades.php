<?php
// Se incluye el archivo de conexión a la base de datos
require_once BASE_PATH . '/includes/conexion.php';

// Se inicializan las variables de control
$mensaje = '';
$modo_edicion = false;
$unidad_editar = ['id' => '', 'nombre' => '', 'abreviatura' => ''];

// Se verifica si el formulario fue enviado por POST
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['guardar'])) {
    // Se limpian los datos de entrada
    $nombre = trim($_POST['nombre']);
    $abreviatura = trim($_POST['abreviatura']);
    $id_editar = isset($_POST['id_editar']) ? intval($_POST['id_editar']) : 0;
    
    // Se valida que ambos campos obligatorios estén completos
    if (!empty($nombre) && !empty($abreviatura)) {
        if ($id_editar > 0) {
            // Consulta de actualización
            $sql = "UPDATE cat_unidades_medida SET nombre=?, abreviatura=? WHERE id=?";
            $stmt = $conn->prepare($sql);
            // "ssi" = string, string, integer
            $stmt->bind_param("ssi", $nombre, $abreviatura, $id_editar);
            $accion = "actualizada";
        } else {
            // Consulta de inserción
            $sql = "INSERT INTO cat_unidades_medida (nombre, abreviatura) VALUES (?, ?)";
            $stmt = $conn->prepare($sql);
            // "ss" = string, string
            $stmt->bind_param("ss", $nombre, $abreviatura);
            $accion = "agregada";
        }
        
        if ($stmt->execute()) {
            $mensaje = "<div class='alert success'>Unidad $accion correctamente.</div>";
        } else {
            $mensaje = "<div class='alert error'>Error al guardar la unidad.</div>";
        }
        $stmt->close();
    }
}

// Se verifica si se solicitó eliminar una unidad
if (isset($_GET['eliminar'])) {
    $id_eliminar = intval($_GET['eliminar']);
    
    try {
        $sql = "DELETE FROM cat_unidades_medida WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id_eliminar);
        $stmt->execute();
        $stmt->close();
        
        header("Location: " . BASE_PATH . "/panel.php?vista=catalogos/unidades");
        exit();
    } catch (mysqli_sql_exception $e) {
        // Error 1451: la unidad está siendo usada por materias primas o productos
        if ($e->getCode() == 1451) {
            $mensaje = "<div class='alert error'>No se puede eliminar: esta unidad está en uso en productos o materias primas.</div>";
        } else {
            $mensaje = "<div class='alert error'>Error al eliminar.</div>";
        }
    }
}

// Se verifica si se solicitó editar una unidad
if (isset($_GET['editar'])) {
    $id_editar = intval($_GET['editar']);
    
    $sql = "SELECT * FROM cat_unidades_medida WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id_editar);
    $stmt->execute();
    $res = $stmt->get_result();
    
    if ($res && $res->num_rows > 0) {
        $unidad_editar = $res->fetch_assoc();
        $modo_edicion = true;
    }
    $stmt->close();
}

// Se consulta la lista de unidades ordenadas por ID descendente
$resultado = $conn->query("SELECT * FROM cat_unidades_medida ORDER BY id DESC");
?>

<h2>Catálogo: Unidades de Medida</h2>

<?php echo $mensaje; ?>

<div class="form-container">
    <h3><?php echo $modo_edicion ? 'Editar Unidad' : 'Añadir Nueva Unidad'; ?></h3>
    
    <form method="POST" action="">
        <input type="hidden" name="id_editar" value="<?php echo htmlspecialchars($unidad_editar['id']); ?>">
        
        <div class="form-grid">
            <div>
                <label>Nombre:</label>
                <input type="text" name="nombre" value="<?php echo htmlspecialchars($unidad_editar['nombre']); ?>" required>
            </div>
            <div>
                <label>Abreviatura:</label>
                <input type="text" name="abreviatura" value="<?php echo htmlspecialchars($unidad_editar['abreviatura']); ?>" required>
            </div>
        </div>
        
        <button type="submit" name="guardar" class="btn-save">
            <?php echo $modo_edicion ? 'Actualizar' : 'Guardar'; ?>
        </button>
        
        <?php if($modo_edicion): ?>
            <a href="panel.php?vista=catalogos/unidades" style="margin-left: 15px; color: #cc0000; text-decoration: none; font-weight: bold;">Cancelar</a>
        <?php endif; ?>
    </form>
</div>

<div class="table-container">
    <h3>Lista de Unidades de Medida</h3>
    
    <table class="data-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Nombre</th>
                <th>Abreviatura</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($resultado && $resultado->num_rows > 0): ?>
                <?php while($row = $resultado->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['id']); ?></td>
                        <td><?php echo htmlspecialchars($row['nombre']); ?></td>
                        <td><?php echo htmlspecialchars($row['abreviatura']); ?></td>
                        <td>
                            <a href="panel.php?vista=catalogos/unidades&editar=<?php echo $row['id']; ?>" class="btn-edit">Editar</a>
                            <a href="panel.php?vista=catalogos/unidades&eliminar=<?php echo $row['id']; ?>" class="btn-delete" onclick="return confirm('¿Seguro que deseas eliminar esta unidad?');">Eliminar</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="4" style="text-align: center;">No hay unidades registradas.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>