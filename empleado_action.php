<?php
// Incluir functions.php primero para tener las funciones de autenticación
require 'functions.php';
require_role('admin');

// Ahora podemos usar $pdo porque functions.php incluye db.php
$action = $_POST['action'] ?? '';

if ($action === 'delete') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id) {
        // En lugar de eliminar, marcar como inactivo
        $stmt = $pdo->prepare("UPDATE Empleado SET activo = FALSE WHERE id_empleado = ?");
        $stmt->execute([$id]);
    }
    header('Location: empleados.php'); 
    exit;
}

// Para crear o actualizar
$id_empleado = (int)($_POST['id_empleado'] ?? 0);
$nombre = trim($_POST['nombre'] ?? '');
$documento = trim($_POST['documento'] ?? '');
$telefono = trim($_POST['telefono'] ?? '');
$correo = trim($_POST['correo'] ?? '');
$id_cargo = $_POST['id_cargo'] ?: null;
$usuario_emp = trim($_POST['usuario_emp'] ?? '');
$contrasena = $_POST['contrasena'] ?? '';

if (!$nombre || !$documento || !$usuario_emp) {
    flash('Datos faltantes', 'danger');
    header('Location: empleados.php');
    exit;
}

try {
    $pdo->beginTransaction();

    if ($id_empleado) {
        // ACTUALIZAR empleado existente
        $stmt = $pdo->prepare("SELECT id_persona FROM Empleado WHERE id_empleado = ?");
        $stmt->execute([$id_empleado]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new Exception('Empleado no encontrado.');
        }
        $id_persona = $row['id_persona'];
        
        // Actualizar persona
        $stmt = $pdo->prepare("UPDATE Persona SET nombre=?, documento=?, telefono=?, correo=? WHERE id_persona=?");
        $stmt->execute([$nombre, $documento, $telefono, $correo, $id_persona]);
        
        // Actualizar empleado - solo contraseña si se proporciona
        if (!empty($contrasena)) {
            $stmt = $pdo->prepare("UPDATE Empleado SET id_cargo=?, usuario_emp=?, contrasena_emp=? WHERE id_empleado=?");
            $stmt->execute([$id_cargo, $usuario_emp, $contrasena, $id_empleado]);
        } else {
            $stmt = $pdo->prepare("UPDATE Empleado SET id_cargo=?, usuario_emp=? WHERE id_empleado=?");
            $stmt->execute([$id_cargo, $usuario_emp, $id_empleado]);
        }
        
        flash('Empleado actualizado correctamente', 'success');
    } else {
        // CREAR nuevo empleado
        $stmt = $pdo->prepare("INSERT INTO Persona (nombre, documento, telefono, correo) VALUES (?, ?, ?, ?)");
        $stmt->execute([$nombre, $documento, $telefono, $correo]);
        $id_persona = $pdo->lastInsertId();
        
        // SIN HASH - CONTRASEÑA EN TEXTO PLANO
        $hash = $contrasena ?: '123456';
        
        // INSERT sin rol
        $stmt = $pdo->prepare("INSERT INTO Empleado (id_persona, id_cargo, usuario_emp, contrasena_emp) VALUES (?, ?, ?, ?)");
        $stmt->execute([$id_persona, $id_cargo, $usuario_emp, $hash]);
        
        flash('Empleado creado correctamente', 'success');
    }

    $pdo->commit();
    header('Location: empleados.php');
    exit;
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash('Error: ' . $e->getMessage(), 'danger');
    header('Location: empleados.php');
    exit;
}
?>