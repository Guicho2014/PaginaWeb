<?php
/* 
 * FUNCIÓN: generarFolio
 * PROPÓSITO: Crear folios únicos y consecutivos con el formato: PREFIJO-AÑO-NÚMERO (ej. REC-2026-0001)
 * PARÁMETROS: 
 *   - $conn: Objeto de conexión a la base de datos.
 *   - $tabla: Nombre de la tabla donde se guardará el registro.
 *   - $columna_folio: Nombre de la columna que almacena el folio.
 *   - $prefijo: Cadena de texto de 3 letras que identifica el tipo de documento (REC, OP, DES).
 */
function generarFolio($conn, $tabla, $columna_folio, $prefijo) {
    // Se obtiene el año actual en formato de 4 dígitos (ej. 2026)
    $anio = date('Y');
    
    // Se prepara la consulta SQL para buscar el último folio registrado en el año actual.
    // El uso de '?' previene la inyección SQL, y LIKE filtra solo los folios del año y prefijo correctos.
    $sql = "SELECT $columna_folio FROM $tabla 
            WHERE $columna_folio LIKE ? 
            ORDER BY $columna_folio DESC 
            LIMIT 1";
            
    $stmt = $conn->prepare($sql);
    
    // Se construye el patrón de búsqueda. Ejemplo: "REC-2026-%"
    $buscar = "$prefijo-$anio-%";
    
    // Se vincula el parámetro de tipo string ('s') a la variable $buscar
    $stmt->bind_param("s", $buscar);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    // Se verifica si la consulta devolvió al menos un registro (un folio previo)
    if ($resultado->num_rows > 0) {
        $fila = $resultado->fetch_assoc();
        $ultimo_folio = $fila[$columna_folio];
        
        // substr($ultimo_folio, -4) extrae los últimos 4 caracteres del folio (el número consecutivo).
        // Se convierte a entero con (int) y se le suma 1 para obtener el siguiente número.
        $numero = (int)substr($ultimo_folio, -4) + 1;
    } else {
        // Si no existen folios para este año, se inicia la numeración en 1
        $numero = 1;
    }
    
    // sprintf formatea la cadena final, asegurando que el número siempre tenga 4 dígitos con ceros a la izquierda (ej. 0001, 0002)
    return sprintf("%s-%s-%04d", $prefijo, $anio, $numero);
}
?>