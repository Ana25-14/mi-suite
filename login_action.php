<?php
session_start();
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario_input = trim($_POST['usuario']);
    $password_input = trim($_POST['contrasena']);

    // Buscar en Empleado
    $stmt = $pdo->prepare("SELECT e.*, p.nombre, c.funcion, c.nombre_cargo 
                          FROM Empleado e 
                          JOIN Persona p ON e.id_persona = p.id_persona 
                          LEFT JOIN Cargo c ON e.id_cargo = c.id_cargo 
                          WHERE e.usuario_emp = ? AND e.activo = TRUE");
    $stmt->execute([$usuario_input]);
    $usuario = $stmt->fetch();

    if($usuario && $password_input === $usuario['contrasena_emp']){
        // Determinar el rol basado en el cargo
        // Si el cargo es "Administrador", será admin, cualquier otro será empleado
        $es_admin = ($usuario['nombre_cargo'] === 'Administrador');
        $_SESSION['rol'] = $es_admin ? 'admin' : 'empleado';
        $_SESSION['id_usuario'] = $usuario['id_empleado'];
        $_SESSION['nombre'] = $usuario['nombre'];
        $_SESSION['funcion'] = $usuario['funcion'] ?? '';
        $_SESSION['cargo'] = $usuario['nombre_cargo'] ?? '';
        
        if ($_SESSION['rol'] === 'admin') {
            header("Location: admin_dashboard.php");
        } else {
            header("Location: empleado_dashboard.php");
        }
        exit;
    }

    $_SESSION['login_error'] = "Usuario o contraseña incorrectos";
    header("Location: login.php");
    exit;
}
?>