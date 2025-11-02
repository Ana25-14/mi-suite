<?php
session_start();
echo "<h1>Diagnóstico del Sistema Hotelero</h1>";

// Verificar sesión
echo "<h2>Estado de la Sesión:</h2>";
echo "<pre>";
var_dump($_SESSION);
echo "</pre>";

// Verificar base de datos
echo "<h2>Conexión a Base de Datos:</h2>";
try {
    require 'db.php';
    echo "✓ Conexión a BD exitosa<br>";
    
    // Verificar tablas esenciales
    $tablas = ['Empleado', 'Persona', 'Cargo', 'Habitacion'];
    foreach($tablas as $tabla) {
        $result = $pdo->query("SELECT COUNT(*) as count FROM $tabla")->fetch();
        echo "✓ Tabla $tabla: " . $result['count'] . " registros<br>";
    }
    
} catch (Exception $e) {
    echo "✗ Error en BD: " . $e->getMessage() . "<br>";
}

// Verificar archivos esenciales
echo "<h2>Archivos Esenciales:</h2>";
$archivos = ['db.php', 'functions.php', 'login.php', 'login_action.php'];
foreach($archivos as $archivo) {
    if(file_exists($archivo)) {
        echo "✓ $archivo existe<br>";
    } else {
        echo "✗ $archivo NO existe<br>";
    }
}

echo "<h2>Próximos Pasos:</h2>";
echo "<ol>
<li><a href='login.php'>Ir a Login</a></li>
<li><a href='dashboard_simple.php'>Ir a Dashboard Simple</a></li>
<li><a href='logout.php'>Cerrar Sesión (limpiar cookies)</a></li>
</ol>";
?>