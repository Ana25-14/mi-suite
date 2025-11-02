<?php
require 'db.php';

$action = $_POST['action'] ?? ($_GET['action'] ?? '');

// Si se llama desde reservas.php para cancelar
if ($action === 'cancel') {
    $id_reserva = (int)($_POST['id_reserva'] ?? 0);
    if ($id_reserva) {
        $pdo->beginTransaction();
        $pdo->prepare("UPDATE Reserva SET estado_reserva = 'cancelada', estado_reserva_real = 'cancelada' WHERE id_reserva = ?")->execute([$id_reserva]);
        $pdo->commit();
        header('Location: reservas.php'); 
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: make_reservation.php'); 
    exit;
}

if ($action !== 'create_public') {
    header('Location: make_reservation.php'); 
    exit;
}

$nombre = trim($_POST['nombre'] ?? '');
$documento = trim($_POST['documento'] ?? '');
$telefono = trim($_POST['telefono'] ?? '');
$correo = trim($_POST['correo'] ?? '');
$id_habitacion = (int)($_POST['id_habitacion'] ?? 0);
$fecha_inicio = $_POST['fecha_inicio'] ?? '';
$fecha_fin = $_POST['fecha_fin'] ?? '';

if ($nombre === '' || $documento === '' || !$id_habitacion || !$fecha_inicio || !$fecha_fin) {
    die('Datos incompletos.');
}

$di = DateTime::createFromFormat('Y-m-d', $fecha_inicio);
$df = DateTime::createFromFormat('Y-m-d', $fecha_fin);
if (!$di || !$df || $df <= $di) die('Fechas inválidas.');

try {
    $pdo->beginTransaction();

    // Persona / Huesped
    $stmt = $pdo->prepare("SELECT * FROM Persona WHERE documento = ?");
    $stmt->execute([$documento]);
    $persona = $stmt->fetch();
    if (!$persona) {
        $stmt = $pdo->prepare("INSERT INTO Persona (nombre, documento, telefono, correo) VALUES (?, ?, ?, ?)");
        $stmt->execute([$nombre, $documento, $telefono, $correo]);
        $id_persona = $pdo->lastInsertId();
    } else {
        $id_persona = $persona['id_persona'];
        // actualizar contacto
        $pdo->prepare("UPDATE Persona SET nombre = ?, telefono = ?, correo = ? WHERE id_persona = ?")->execute([$nombre, $telefono, $correo, $id_persona]);
    }

    $stmt = $pdo->prepare("SELECT * FROM Huesped WHERE id_persona = ?");
    $stmt->execute([$id_persona]); 
    $h = $stmt->fetch();
    if (!$h) {
        $pdo->prepare("INSERT INTO Huesped (id_persona) VALUES (?)")->execute([$id_persona]);
        $id_huesped = $pdo->lastInsertId();
    } else {
        $id_huesped = $h['id_huesped'];
    }

    // VERIFICAR DISPONIBILIDAD POR FECHAS - usando el nuevo campo estado_reserva_real
    $check = $pdo->prepare("
        SELECT COUNT(*) as cnt FROM Reserva
        WHERE id_habitacion = :hab
          AND estado_reserva_real NOT IN ('cancelada', 'finalizada')
          AND NOT (fecha_fin <= :inicio OR fecha_inicio >= :fin)
    ");
    $check->execute([':hab' => $id_habitacion, ':inicio' => $fecha_inicio, ':fin' => $fecha_fin]);
    $resCheck = $check->fetch();
    if ($resCheck && (int)$resCheck['cnt'] > 0) {
        $pdo->rollBack();
        die('Lo sentimos — la habitación no está disponible en esas fechas.');
    }

    // CREAR RESERVA - NO CAMBIAR ESTADO DE LA HABITACIÓN
    $id_empleado = null;
    $estado_real = ($fecha_inicio <= date('Y-m-d')) ? 'en_curso' : 'confirmada';
    
    $stmt = $pdo->prepare("INSERT INTO Reserva (id_huesped, id_empleado, id_habitacion, fecha_inicio, fecha_fin, estado_reserva, estado_reserva_real) VALUES (?, ?, ?, ?, ?, 'confirmada', ?)");
    $stmt->execute([$id_huesped, $id_empleado, $id_habitacion, $fecha_inicio, $fecha_fin, $estado_real]);
    $id_reserva = $pdo->lastInsertId();

    // NOTA: NO ACTUALIZAMOS EL ESTADO DE LA HABITACIÓN AQUÍ
    // La habitación permanece en su estado actual (disponible/limpieza)
    // y podrá ser reservada para otras fechas que no se solapen

    // Crear factura automática (estancia)
    $stmt = $pdo->prepare("SELECT precio_noche, numero FROM Habitacion WHERE id_habitacion = ?");
    $stmt->execute([$id_habitacion]);
    $hab = $stmt->fetch();
    if (!$hab) { 
        $pdo->rollBack(); 
        die("Habitación no encontrada."); 
    }
    
    $interval = $di->diff($df);
    $noches = (int)$interval->format('%a');
    if ($noches <= 0) $noches = 1;
    $precio_noche = (float)$hab['precio_noche'];
    $total = round($precio_noche * $noches, 2);
    $fecha_factura = (new DateTime())->format('Y-m-d');
    
    $pdo->prepare("INSERT INTO Factura (id_reserva, fecha_factura, total, estado_pago) VALUES (?, ?, ?, 'pendiente')")
        ->execute([$id_reserva, $fecha_factura, $total]);
    $id_factura = $pdo->lastInsertId();
    
    $descripcion = "Estancia habitación #{$hab['numero']} - {$noches} noche(s)";
    $pdo->prepare("INSERT INTO DetalleFactura (id_factura, descripcion_detalle, cantidad, precio_unitario, subtotal) VALUES (?, ?, ?, ?, ?)")
        ->execute([$id_factura, $descripcion, $noches, $precio_noche, $total]);

    $pdo->commit();
    header("Location: ver_factura.php?id={$id_factura}");
    exit;

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    die("Error: " . $e->getMessage());
}
?>