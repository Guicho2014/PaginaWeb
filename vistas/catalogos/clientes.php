<?php
// Se incluye el archivo de conexión a la base de datos
require_once BASE_PATH . '/includes/conexion.php';

// Se inicializan las variables de control
$mensaje = '';
$modo_edicion = false;
$cli_editar = ['id' => '', 'nombre_empresa' => '', 'contacto' => '', 'telefono' => '', 'direccion' => ''];

// Se verifica si el formulario fue enviado por POST
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['guardar'])) {
    // Se limpian los datos de entrada
    $nombre_empresa = trim($_POST['nombre_empresa']);
    $contacto = trim($_POST['contacto']);
    $telefono = trim($_POST['telefono']);
    $direccion = trim($_POST['direccion']);
    $id_editar = isset($_POST['id_editar']) ? intval($_POST['id_editar']) : 0;
    
    // Se valida que el nombre de la empresa no esté vacío
    if (!empty($nombre_empresa)) {
        if ($id_editar > 0) {
            // Consulta de actualización
            $sql = "UPDATE cat_clientes SET nombre_empresa=?, contacto=?, telefono=?, direccion=? WHERE id=?";
            $stmt = $conn->prepare($sql);
            // "ssssi" = string, string, string, string, integer
            $stmt->bind_param("ssssi", $nombre_empresa, $contacto, $telefono, $direccion, $id_editar);
            $accion = "actualizado";
        } else {
            // Consulta de inserción
            $sql = "INSERT INTO cat_clientes (nombre_empresa, contacto, telefono, direccion) VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            // "ssss" = string, string, string, string
            $stmt->bind_param("ssss", $nombre_empresa, $contacto, $telefono, $direccion);
            $accion = "agregado";
        }
        
        if ($stmt->execute()) {
            $mensaje = "<div class='alert success'>Cliente $accion correctamente.</div>";
        } else {
            $mensaje = "<div class='alert error'>Error al guardar.</div>";
        }
        $stmt->close();
    }
}

// Se verifica si se solicitó eliminar un cliente
if (isset($_GET['eliminar'])) {
    $id_eliminar = intval($_GET['eliminar']);
    
    try {
        $sql = "DELETE FROM cat_clientes WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id_eliminar);
        $stmt->execute();
        $stmt->close();
        
        header("Location: " . BASE_PATH . "/panel.php?vista=catalogos/clientes");
        exit();
    } catch (mysqli_sql_exception $e) {
        // Error 1451: el cliente tiene despachos asociados
        if ($e->getCode() == 1451) {
            $mensaje = "<div class='alert error'>No se puede eliminar: este cliente ya tiene despachos asociados.</div>";
        } else {
            $mensaje = "<div class='alert error'>Error al eliminar.</div>";
        }
    }
}

// Se verifica si se solicitó editar un cliente
if (isset($_GET['editar'])) {
    $id_editar = intval($_GET['editar']);
    
    $sql = "SELECT * FROM cat_clientes WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id_editar);
    $stmt->execute();
    $res = $stmt->get_result();
    
    if ($res && $res->num_rows > 0) {
        $cli_editar = $res->fetch_assoc();
        $modo_edicion = true;
    }
    $stmt->close();
}

// Se consulta la lista de clientes ordenados por ID descendente
$resultado = $conn->query("SELECT * FROM cat_clientes ORDER BY id DESC");
?>

<h2>Catálogo: Clientes</h2>

<?php echo $mensaje; ?>

<div class="form-container">
    <h3><?php echo $modo_edicion ? 'Editar Cliente' : 'Añadir Nuevo Cliente'; ?></h3>
    
    <form method="POST" action="">
        <input type="hidden" name="id_editar" value="<?php echo htmlspecialchars($cli_editar['id']); ?>">
        
        <div class="form-grid">
            <div>
                <label>Empresa:</label>
                <input type="text" name="nombre_empresa" value="<?php echo htmlspecialchars($cli_editar['nombre_empresa']); ?>" required>
            </div>
            <div>
                <label>Contacto:</label>
                <input type="text" name="contacto" value="<?php echo htmlspecialchars($cli_editar['contacto']); ?>">
            </div>
            <div>
                <label>Teléfono:</label>
                <input type="text" name="telefono" value="<?php echo htmlspecialchars($cli_editar['telefono']); ?>">
            </div>
            <div>
                <label>Dirección:</label>
                <input type="text" name="direccion" value="<?php echo htmlspecialchars($cli_editar['direccion']); ?>">
            </div>
        </div>
        
        <button type="submit" name="guardar" class="btn-save">
            <?php echo $modo_edicion ? 'Actualizar' : 'Guardar'; ?>
        </button>
        
        <?php if($modo_edicion): ?>
            <a href="panel.php?vista=catalogos/clientes" style="margin-left: 15px; color: #cc0000; text-decoration: none; font-weight: bold;">Cancelar</a>
        <?php endif; ?>
    </form>
</div>

<div class="table-container">
    <h3>Lista de Clientes</h3>
    
    <table class="data-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Empresa</th>
                <th>Contacto</th>
                <th>Teléfono</th>
                <th>Dirección</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($resultado && $resultado->num_rows > 0): ?>
                <?php while($row = $resultado->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['id']); ?></td>
                        <td><?php echo htmlspecialchars($row['nombre_empresa']); ?></td>
                        <td><?php echo htmlspecialchars($row['contacto']); ?></td>
                        <td><?php echo htmlspecialchars($row['telefono']); ?></td>
                        <td><?php echo htmlspecialchars($row['direccion']); ?></td>
                        <td>
                            <a href="panel.php?vista=catalogos/clientes&editar=<?php echo $row['id']; ?>" class="btn-edit">Editar</a>
                            <a href="panel.php?vista=catalogos/clientes&eliminar=<?php echo $row['id']; ?>" class="btn-delete" onclick="return confirm('¿Seguro que deseas eliminar este cliente?');">Eliminar</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" style="text-align: center;">No hay clientes registrados.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>