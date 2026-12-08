<?php
// Incluye el archivo de conexión a la base de datos utilizando BASE_PATH.
require_once BASE_PATH . '/includes/conexion.php';

/**
 * Procesa la actualización del estado de una orden de producción vía POST.
 * 
 * @param mysqli $conn Objeto de conexión a la base de datos.
 */
function procesarActualizacionEstado(mysqli $conn): void {
    // Comprueba si se envió el formulario para actualizar el estado.
    if (isset($_POST['actualizar_estado'])) {
        
        // Obtiene y sanitiza el ID de la orden a entero.
        $id_orden = intval($_POST['id_orden']);
        
        // Obtiene y limpia el nuevo estado seleccionado.
        $nuevo_estado = trim($_POST['nuevo_estado']);
        
        // Lista blanca de estados permitidos para prevenir inyección de datos no válidos.
        $estados_validos = ['Programada', 'En Proceso', 'Terminada', 'Cancelada'];
        
        // Valida que el estado recibido sea estrictamente uno de los permitidos.
        if (in_array($nuevo_estado, $estados_validos)) {
            
            // Define la consulta SQL preparada para actualizar el estado de forma segura.
            $sql = "UPDATE produccion_ordenes SET estado = ? WHERE id = ?";
            
            // Prepara y ejecuta la consulta.
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("si", $nuevo_estado, $id_orden);
            
            if ($stmt->execute()) {
                // ÉXITO: Usamos header() de PHP puro.
                // Gracias a ob_start() en panel.php, esto no causará "headers already sent".
                header("Location: " . BASE_PATH . "/panel.php?vista=funcionalidades/seguimiento");
                // exit() es obligatorio después de header() para detener la ejecución.
                exit();
            } else {
                // ERROR: Muestra un mensaje si la base de datos falla.
                echo "<div class='alert error'>Error al actualizar el estado en la base de datos.</div>";
            }
            
            $stmt->close();
        }
    }
}

/**
 * Obtiene el listado completo de órdenes de producción con su producto asociado.
 * 
 * @param mysqli $conn Objeto de conexión a la base de datos.
 * @return mysqli_result|false Resultado con las órdenes de producción o false en caso de error.
 */
function obtenerOrdenesSeguimiento(mysqli $conn) {
    // Se usa LEFT JOIN para obtener el nombre del producto incluso si la relación falla.
    $sql = "SELECT o.id, o.folio_orden, p.nombre as producto, o.cantidad_programada, o.estado 
              FROM produccion_ordenes o 
              LEFT JOIN cat_productos p ON o.id_producto = p.id 
              ORDER BY o.id DESC";
              
    return $conn->query($sql);
}

// 1. Ejecuta la función de actualización de estado si se envió el formulario POST.
procesarActualizacionEstado($conn);

// 2. Obtiene el listado de órdenes para mostrar en la tabla de seguimiento.
$ordenes = obtenerOrdenesSeguimiento($conn);
?>

<!-- Título de la sección de seguimiento de producción -->
<h2>Seguimiento de Producción</h2>

<!-- Contenedor de la tabla que muestra el estado de las órdenes -->
<div class="table-container">
    <h3>Estado de Órdenes</h3>
    
    <table class="data-table">
        <thead>
            <tr>
                <th>Folio</th>
                <th>Producto</th>
                <th>Cantidad</th>
                <th>Estado Actual</th>
                <th>Cambiar Estado</th>
            </tr>
        </thead>
        <tbody>
            <!-- Comprueba si existen órdenes registradas en la base de datos -->
            <?php if ($ordenes && $ordenes->num_rows > 0): ?>
                
                <!-- Recorre cada registro de orden de producción obtenido -->
                <?php while($row = $ordenes->fetch_assoc()): ?>
                    <tr>
                        <!-- Muestra el folio protegido contra XSS con htmlspecialchars -->
                        <td><strong><?php echo htmlspecialchars($row['folio_orden']); ?></strong></td>
                        
                        <!-- Muestra el nombre del producto protegido contra XSS -->
                        <td><?php echo htmlspecialchars($row['producto'] ?? 'Sin producto'); ?></td>
                        
                        <!-- Muestra la cantidad programada formateada a 2 decimales -->
                        <td><?php echo number_format($row['cantidad_programada'], 2); ?></td>
                        
                        <!-- Muestra el estado actual en negrita para destacarlo visualmente -->
                        <td><strong><?php echo htmlspecialchars($row['estado']); ?></strong></td>
                        
                        <!-- Formulario en línea para cambiar el estado de la orden específica -->
                        <td>
                            <form method="POST" style="display: flex; gap: 5px;">
                                <!-- Campo oculto que lleva el ID de la orden que se va a modificar -->
                                <input type="hidden" name="id_orden" value="<?php echo htmlspecialchars($row['id']); ?>">
                                
                                <!-- Selector con las opciones de estado. 
                                     Se marca como 'selected' el estado que ya tiene la orden. -->
                                <select name="nuevo_estado" style="padding: 3px;">
                                    <option value="Programada" <?php echo ($row['estado'] == 'Programada') ? 'selected' : ''; ?>>Programada</option>
                                    <option value="En Proceso" <?php echo ($row['estado'] == 'En Proceso') ? 'selected' : ''; ?>>En Proceso</option>
                                    <option value="Terminada" <?php echo ($row['estado'] == 'Terminada') ? 'selected' : ''; ?>>Terminada</option>
                                    <option value="Cancelada" <?php echo ($row['estado'] == 'Cancelada') ? 'selected' : ''; ?>>Cancelada</option>
                                </select>
                                
                                <!-- Botón de envío para guardar el cambio de estado -->
                                <button type="submit" name="actualizar_estado" class="btn-save" style="padding: 5px 10px; font-size: 12px;">OK</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
                
            <?php else: ?>
                <!-- Muestra una fila alternativa con mensaje si la tabla de órdenes está vacía -->
                <tr>
                    <td colspan="5" style="text-align: center; padding: 20px; color: #999;">
                        No hay órdenes de producción registradas.
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>