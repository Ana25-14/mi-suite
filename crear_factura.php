<?php
require 'functions.php';
require_role('admin'); // solo admin puede crear manualmente

$id_reserva = (int)($_GET['id_reserva'] ?? 0);
if (!$id_reserva) { header('Location: reservas.php'); exit; }

// comprobar si ya tiene factura
$f = $pdo->prepare("SELECT id_factura FROM Factura WHERE id_reserva = ?");
$f->execute([$id_reserva]); if ($f->fetch()) { flash('Factura ya existe'); header('Location: reservas.php'); exit; }

// calcular total: sumar consumos + estancia (si no hay estancia se toma precio_noche * noches)
$res = $pdo->prepare("SELECT r.*, h.precio_noche FROM Reserva r JOIN Habitacion h ON r.id_habitacion = h.id_habitacion WHERE r.id_reserva = ?");
$res->execute([$id_reserva]); $r = $res->fetch();
if (!$r) { flash('Reserva no encontrada'); header('Location: reservas.php'); exit; }

$di = new DateTime($r['fecha_inicio']); $df = new DateTime($r['fecha_fin']); $noches = max(1, (int)$di->diff($df)->format('%a'));
$estancia_total = $r['precio_noche'] * $noches;

// sumar consumos existentes
$cons = $pdo->prepare("SELECT SUM(total_con) AS s FROM Consumo WHERE id_reserva = ?");
$cons->execute([$id_reserva]); $cs = $cons->fetch();
$consumos_total = (float)($cs['s'] ?? 0);

$total = round($estancia_total + $consumos_total, 2);
$fecha = (new DateTime())->format('Y-m-d');

$pdo->beginTransaction();
$pdo->prepare("INSERT INTO Factura (id_reserva, fecha_factura, total, estado_pago) VALUES (?, ?, ?, 'pendiente')")->execute([$id_reserva, $fecha, $total]);
$id_factura = $pdo->lastInsertId();
// detalle estancia
$pdo->prepare("INSERT INTO DetalleFactura (id_factura, descripcion_detalle, cantidad, precio_unitario, subtotal) VALUES (?, ?, ?, ?, ?)")
    ->execute([$id_factura, "Estancia ({$noches} noche(s))", $noches, $r['precio_noche'], $estancia_total]);
// detalles por consumo (si se desea, se pueden añadir individualmente)
$pdo->commit();
header("Location: ver_factura.php?id={$id_factura}"); exit;
