<?php
session_start();
require 'db.php'; 

$id_factura = $_GET['id'] ?? 0;
if(!$id_factura){
    die("No se especificó la factura.");
}

$sql = "SELECT f.id_factura, f.fecha_factura, f.total, f.estado_pago,
               r.id_reserva, r.fecha_inicio, r.fecha_fin,
               h.numero AS habitacion_numero, h.tipo_habitacion, h.precio_noche,
               p.nombre AS huesped_nombre, p.documento
        FROM Factura f
        JOIN Reserva r ON f.id_reserva = r.id_reserva
        JOIN Habitacion h ON r.id_habitacion = h.id_habitacion
        JOIN Huesped hu ON r.id_huesped = hu.id_huesped
        JOIN Persona p ON hu.id_persona = p.id_persona
        WHERE f.id_factura = ?";

$stmt = $pdo->prepare($sql);
$stmt->execute([$id_factura]);
$factura = $stmt->fetch();

if(!$factura){
    die("Factura no encontrada.");
}

$sql_detalle = "SELECT descripcion_detalle, cantidad, precio_unitario, subtotal
                FROM DetalleFactura
                WHERE id_factura = ?";
$stmt_detalle = $pdo->prepare($sql_detalle);
$stmt_detalle->execute([$id_factura]);
$detalles = $stmt_detalle->fetchAll();

$sql_pagos = "SELECT fecha_pago, monto, metodo_pago 
              FROM Pago 
              WHERE id_factura = ? AND estado_pago_attr = 'realizado'";
$stmt_pagos = $pdo->prepare($sql_pagos);
$stmt_pagos->execute([$id_factura]);
$pagos = $stmt_pagos->fetchAll();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Factura #<?= $factura['id_factura'] ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-family: Arial; margin: 20px; }
        .invoice-box { max-width: 800px; margin: auto; padding: 30px; border: 1px solid #eee; }
    </style>
</head>
<body>

<div class="invoice-box">
    <div class="row">
        <div class="col-6">
            <h2>GrandPalace Hotel</h2>
            <p>Sistema de Gestión Hotelera</p>
        </div>
        <div class="col-6 text-end">
            <h3>FACTURA #<?= $factura['id_factura'] ?></h3>
            <p><strong>Fecha:</strong> <?= $factura['fecha_factura'] ?></p>
            <p><strong>Estado:</strong> 
                <span class="badge <?= $factura['estado_pago'] == 'pagada' ? 'bg-success' : 'bg-warning' ?>">
                    <?= ucfirst($factura['estado_pago']) ?>
                </span>
            </p>
        </div>
    </div>

    <hr>

    <div class="row mb-4">
        <div class="col-6">
            <h5>Información del Huésped</h5>
            <p><strong>Nombre:</strong> <?= htmlspecialchars($factura['huesped_nombre']) ?></p>
            <p><strong>Documento:</strong> <?= htmlspecialchars($factura['documento']) ?></p>
        </div>
        <div class="col-6">
            <h5>Información de la Reserva</h5>
            <p><strong>Reserva #:</strong> <?= $factura['id_reserva'] ?></p>
            <p><strong>Habitación:</strong> <?= $factura['habitacion_numero'] ?> (<?= $factura['tipo_habitacion'] ?>)</p>
            <p><strong>Check-in:</strong> <?= $factura['fecha_inicio'] ?></p>
            <p><strong>Check-out:</strong> <?= $factura['fecha_fin'] ?></p>
        </div>
    </div>

    <h5>Detalles de la Factura</h5>
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>Descripción</th>
                <th>Cantidad</th>
                <th>Precio Unitario</th>
                <th>Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($detalles as $d): ?>
            <tr>
                <td><?= htmlspecialchars($d['descripcion_detalle']) ?></td>
                <td><?= $d['cantidad'] ?></td>
                <td>$<?= number_format($d['precio_unitario'], 2) ?></td>
                <td>$<?= number_format($d['subtotal'], 2) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <th colspan="3" class="text-end">TOTAL:</th>
                <th>$<?= number_format($factura['total'], 2) ?></th>
            </tr>
        </tfoot>
    </table>

    <?php if (!empty($pagos)): ?>
    <h5 class="mt-4">Pagos Realizados</h5>
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>Fecha</th>
                <th>Método</th>
                <th>Monto</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($pagos as $pago): ?>
            <tr>
                <td><?= $pago['fecha_pago'] ?></td>
                <td><?= htmlspecialchars($pago['metodo_pago']) ?></td>
                <td>$<?= number_format($pago['monto'], 2) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <div class="mt-4">
        <a href="javascript:window.print()" class="btn btn-primary">Imprimir</a>
        <?php if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin'): ?>
            <a href="admin_dashboard.php" class="btn btn-secondary">Volver al Dashboard</a>
        <?php elseif (isset($_SESSION['rol']) && $_SESSION['rol'] === 'empleado'): ?>
            <a href="empleado_dashboard.php" class="btn btn-secondary">Volver al Dashboard</a>
        <?php else: ?>
            <a href="index.php" class="btn btn-secondary">Volver al Inicio</a>
        <?php endif; ?>
    </div>
</div>

</body>
</html>