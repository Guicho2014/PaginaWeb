<?php
// Se debe iniciar la sesión para poder manipularla y destruirla correctamente
session_start();

// session_unset() libera todas las variables de sesión registradas actualmente 
// (como usuario_id, usuario_nombre, usuario_rol, etc.)
session_unset();

// session_destroy() destruye todos los datos asociados a la sesión actual en el servidor
session_destroy();

// Se redirige al usuario a la página de inicio de sesión
header("Location: login.php");

// exit() es obligatorio después de usar header() para detener la ejecución del script.
// Esto evita que se procese cualquier código adicional por accidente después de la redirección.
exit();
?>