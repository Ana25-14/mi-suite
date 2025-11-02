<?php
require 'functions.php';
require_role('empleado');

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_reserva = (int)$_POST['id_reserva']; 
    $tipo = $_POST['tipo']; // servicio o producto
    $id_item = (int)$_POST['id_item']; 
    $cantidad = (int)$_POST['cantidad'];
    
    if (!$id_reserva || !$id_item || $cantidad <= 0) { 
        flash('Datos inválidos', 'danger'); 
        header('Location: consumo.php'); 
        exit; 
    }

    try {
        $pdo->beginTransaction();
        $precio = 0;
        $descripcion = '';
        
        if ($tipo === 'servicio') {
            // Obtener datos del servicio
            $stmt = $pdo->prepare("SELECT id_servicio, nombre_servicio, precio FROM Servicio WHERE id_servicio = ?");
            $stmt->execute([$id_item]);
            $servicio = $stmt->fetch();
            
            if (!$servicio) throw new Exception('Servicio no existe');
            
            $precio = (float)$servicio['precio'];
            $total = round($precio * $cantidad, 2);
            $descripcion = $servicio['nombre_servicio'];
            
            // Insertar consumo
            $pdo->prepare("INSERT INTO Consumo (id_reserva, id_servicio, id_producto, cantidad_con, total_con) VALUES (?, ?, NULL, ?, ?)")
                ->execute([$id_reserva, $id_item, $cantidad, $total]);
                
        } else {
            // Obtener datos del producto
            $stmt = $pdo->prepare("SELECT id_producto, nombre_producto, precio_producto, cantidad_disponible FROM Producto WHERE id_producto = ?");
            $stmt->execute([$id_item]);
            $producto = $stmt->fetch();
            
            if (!$producto) throw new Exception('Producto no existe');
            if ($producto['cantidad_disponible'] < $cantidad) throw new Exception('Stock insuficiente. Disponible: ' . $producto['cantidad_disponible']);
            
            $precio = (float)$producto['precio_producto'];
            $total = round($precio * $cantidad, 2);
            $descripcion = $producto['nombre_producto'];
            
            // Insertar consumo
            $pdo->prepare("INSERT INTO Consumo (id_reserva, id_servicio, id_producto, cantidad_con, total_con) VALUES (?, NULL, ?, ?, ?)")
                ->execute([$id_reserva, $id_item, $cantidad, $total]);
                
            // Descontar inventario
            $pdo->prepare("UPDATE Producto SET cantidad_disponible = cantidad_disponible - ? WHERE id_producto = ?")
                ->execute([$cantidad, $id_item]);
        }

        // Gestionar factura
        $stmt = $pdo->prepare("SELECT id_factura FROM Factura WHERE id_reserva = ?");
        $stmt->execute([$id_reserva]);
        $factura_existente = $stmt->fetch();
        
        if ($factura_existente) {
            $id_factura = $factura_existente['id_factura'];
            // Añadir detalle y actualizar total
            $pdo->prepare("INSERT INTO DetalleFactura (id_factura, descripcion_detalle, cantidad, precio_unitario, subtotal) VALUES (?, ?, ?, ?, ?)")
                ->execute([$id_factura, $descripcion, $cantidad, $precio, $total]);
            $pdo->prepare("UPDATE Factura SET total = total + ? WHERE id_factura = ?")
                ->execute([$total, $id_factura]);
        } else {
            // Crear factura si no existe
            $fecha = date('Y-m-d');
            $pdo->prepare("INSERT INTO Factura (id_reserva, fecha_factura, total, estado_pago) VALUES (?, ?, ?, 'pendiente')")
                ->execute([$id_reserva, $fecha, $total]);
            $id_factura = $pdo->lastInsertId();
            $pdo->prepare("INSERT INTO DetalleFactura (id_factura, descripcion_detalle, cantidad, precio_unitario, subtotal) VALUES (?, ?, ?, ?, ?)")
                ->execute([$id_factura, $descripcion, $cantidad, $precio, $total]);
        }

        $pdo->commit();
        flash('Consumo registrado exitosamente y factura actualizada', 'success');
        header('Location: consumo.php'); 
        exit;
        
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash('Error: ' . $e->getMessage(), 'danger'); 
        header('Location: consumo.php'); 
        exit;
    }
}

// Obtener datos para los selectores - CÓDIGO CORREGIDO
try {
    // Consulta para servicios
    $servicios = $pdo->query("SELECT * FROM Servicio ORDER BY nombre_servicio")->fetchAll(PDO::FETCH_ASSOC);
    
    // Consulta para productos con stock disponible
    $productos = $pdo->query("SELECT * FROM Producto WHERE cantidad_disponible > 0 ORDER BY nombre_producto")->fetchAll(PDO::FETCH_ASSOC);
    
    // Consulta para reservas activas
    $reservas = $pdo->query("
        SELECT r.id_reserva, p.nombre, r.estado_reserva_real
        FROM Reserva r 
        JOIN Huesped h ON r.id_huesped = h.id_huesped 
        JOIN Persona p ON h.id_persona = p.id_persona 
        WHERE r.estado_reserva_real IN ('confirmada', 'en_curso')
        ORDER BY r.id_reserva DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener consumos recientes
    $consumos_recientes = $pdo->query("
        SELECT c.*, 
               s.nombre_servicio,
               pr.nombre_producto,
               r.id_reserva,
               p.nombre as huesped_nombre
        FROM Consumo c 
        LEFT JOIN Servicio s ON c.id_servicio = s.id_servicio
        LEFT JOIN Producto pr ON c.id_producto = pr.id_producto
        LEFT JOIN Reserva r ON c.id_reserva = r.id_reserva
        LEFT JOIN Huesped h ON r.id_huesped = h.id_huesped
        LEFT JOIN Persona p ON h.id_persona = p.id_persona
        ORDER BY c.id_consumo DESC 
        LIMIT 20
    ")->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    // Mostrar error detallado para debugging
    error_log("Error al cargar datos: " . $e->getMessage());
    flash('Error al cargar datos: ' . $e->getMessage(), 'danger');
    $servicios = [];
    $productos = [];
    $reservas = [];
    $consumos_recientes = [];
}

// Debug: Verificar datos cargados (puedes comentar esto después)
// echo "<!-- Servicios: " . count($servicios) . " -->";
// echo "<!-- Productos: " . count($productos) . " -->";
// echo "<!-- Reservas: " . count($reservas) . " -->";
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Registro de Consumos - Hotel GrandPalace</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { 
            font-family: 'Inter', Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            margin: 0;
            padding: 20px;
            min-height: 100vh;
        }
        .dashboard-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            overflow: hidden;
            min-height: calc(100vh - 40px);
        }
        .navbar-custom {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%) !important;
            border-radius: 0;
        }
        .content-area {
            padding: 30px;
            background: white;
        }
        .card-custom {
            border: none;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: all 0.3s;
        }
        .card-custom:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        .btn-primary-custom {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 8px;
            padding: 10px 20px;
            transition: all 0.3s;
            color: white;
            font-weight: 600;
        }
        .btn-primary-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }
        .table-custom {
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        .table-custom thead {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
        }
        .badge-custom {
            border-radius: 6px;
            padding: 6px 12px;
        }
        h1, h3, h5 {
            color: #2a5298;
            font-weight: 700;
        }
        .form-control-custom {
            padding: 10px 15px;
            border-radius: 8px;
            border: 2px solid #e1e5e9;
            transition: all 0.3s;
        }
        .form-control-custom:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .alert-custom {
            border-radius: 10px;
            border: none;
        }
        .price-tag {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.9em;
            font-weight: 600;
        }
        .stock-badge {
            font-size: 0.75em;
            background: #6c757d;
            color: white;
            padding: 2px 8px;
            border-radius: 10px;
        }
        .info-panel {
            background: linear-gradient(135deg, #e3f2fd 0%, #f3e5f5 100%);
            border-radius: 10px;
            border-left: 4px solid #667eea;
        }
        .table-hover tbody tr:hover { 
            background-color: rgba(102, 126, 234, 0.1); 
            transform: scale(1.01);
            transition: all 0.2s;
        }
        .card-header-custom {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-bottom: 2px solid #667eea;
            border-radius: 10px 10px 0 0 !important;
        }
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #6c757d;
        }
        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Navbar -->
        <nav class="navbar navbar-expand-lg navbar-dark navbar-custom">
            <div class="container-fluid">
                <a class="navbar-brand" href="#">
                    <i class="bi bi-cart-plus me-2"></i>Registro de Consumos
                </a>
                <div class="d-flex ms-auto">
                    <span class="navbar-text me-3">
                        <i class="bi bi-person-circle me-1"></i><?=htmlspecialchars($_SESSION['nombre'])?>
                    </span>
                    <a href="empleado_dashboard.php" class="btn btn-outline-light">
                        <i class="bi bi-arrow-left me-1"></i>Volver al Dashboard
                    </a>
                </div>
            </div>
        </nav>

        <div class="content-area">
            <!-- Mensajes Flash -->
            <?php if ($mensaje = get_flash()): ?>
                <div class="alert alert-<?= $mensaje['tipo'] ?? 'info' ?> alert-custom alert-dismissible fade show" role="alert">
                    <i class="bi bi-<?= $mensaje['tipo'] == 'success' ? 'check-circle' : 'exclamation-triangle' ?> me-2"></i>
                    <?= htmlspecialchars($mensaje['texto'] ?? $mensaje) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Card de Registro -->
            <div class="card card-custom mb-4">
                <div class="card-header card-header-custom">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-plus-circle me-2"></i>Registrar Nuevo Consumo
                    </h5>
                </div>
                <div class="card-body">
                    <form method="post" id="formConsumo">
                        <div class="row g-3">
                            <!-- Selección de Reserva -->
                            <div class="col-md-4">
                                <label class="form-label fw-bold text-primary-custom">
                                    <i class="bi bi-calendar-check me-1"></i>Reserva *
                                </label>
                                <select name="id_reserva" class="form-control form-control-custom" required id="selectReserva">
                                    <option value="">Seleccionar Reserva...</option>
                                    <?php if (!empty($reservas)): ?>
                                        <?php foreach($reservas as $r): ?>
                                            <option value="<?= $r['id_reserva'] ?>">
                                                #<?= $r['id_reserva'] ?> - <?= htmlspecialchars($r['nombre']) ?> (<?= $r['estado_reserva_real'] ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <option value="">No hay reservas activas</option>
                                    <?php endif; ?>
                                </select>
                            </div>

                            <!-- Tipo de Consumo -->
                            <div class="col-md-2">
                                <label class="form-label fw-bold text-primary-custom">
                                    <i class="bi bi-tags me-1"></i>Tipo *
                                </label>
                                <select name="tipo" class="form-control form-control-custom" required id="selectTipo" onchange="toggleItems()">
                                    <option value="servicio">Servicio</option>
                                    <option value="producto">Producto</option>
                                </select>
                            </div>

                            <!-- Servicios -->
                            <div class="col-md-3" id="divServicios">
                                <label class="form-label fw-bold text-primary-custom">
                                    <i class="bi bi-cup-straw me-1"></i>Servicio *
                                </label>
                                <select name="id_item" class="form-control form-control-custom" id="selectServicios" onchange="actualizarPrecio()">
                                    <?php if (!empty($servicios)): ?>
                                        <?php foreach($servicios as $s): ?>
                                            <option value="<?= $s['id_servicio'] ?>" data-precio="<?= $s['precio'] ?>">
                                                <?= htmlspecialchars($s['nombre_servicio']) ?> - $<?= number_format($s['precio'], 2) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <option value="">No hay servicios disponibles</option>
                                    <?php endif; ?>
                                </select>
                            </div>

                            <!-- Productos -->
                            <div class="col-md-3" id="divProductos" style="display:none;">
                                <label class="form-label fw-bold text-primary-custom">
                                    <i class="bi bi-box-seam me-1"></i>Producto *
                                </label>
                                <select name="id_item" class="form-control form-control-custom" id="selectProductos" onchange="actualizarPrecio()">
                                    <?php if (!empty($productos)): ?>
                                        <?php foreach($productos as $p): ?>
                                            <option value="<?= $p['id_producto'] ?>" data-precio="<?= $p['precio_producto'] ?>" data-stock="<?= $p['cantidad_disponible'] ?>">
                                                <?= htmlspecialchars($p['nombre_producto']) ?> 
                                                <span class="stock-badge">(Stock: <?= $p['cantidad_disponible'] ?>)</span>
                                                - $<?= number_format($p['precio_producto'], 2) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <option value="">No hay productos disponibles</option>
                                    <?php endif; ?>
                                </select>
                            </div>

                            <!-- Cantidad -->
                            <div class="col-md-2">
                                <label class="form-label fw-bold text-primary-custom">
                                    <i class="bi bi-hash me-1"></i>Cantidad *
                                </label>
                                <input type="number" name="cantidad" class="form-control form-control-custom" value="1" min="1" required id="inputCantidad" onchange="calcularTotal()">
                            </div>

                            <!-- Información del Precio y Total -->
                            <div class="col-12">
                                <div class="info-panel p-3">
                                    <div class="row align-items-center">
                                        <div class="col-md-4">
                                            <i class="bi bi-currency-dollar text-primary me-2"></i>
                                            <strong>Precio unitario:</strong> 
                                            <span id="precioUnitario" class="fw-bold text-primary">
                                                <?php if (!empty($servicios)): ?>
                                                    $<?= number_format($servicios[0]['precio'], 2) ?>
                                                <?php else: ?>
                                                    $0.00
                                                <?php endif; ?>
                                            </span>
                                        </div>
                                        <div class="col-md-4">
                                            <i class="bi bi-calculator text-success me-2"></i>
                                            <strong>Total:</strong> 
                                            <span id="totalCalculado" class="price-tag">
                                                <?php if (!empty($servicios)): ?>
                                                    $<?= number_format($servicios[0]['precio'], 2) ?>
                                                <?php else: ?>
                                                    $0.00
                                                <?php endif; ?>
                                            </span>
                                        </div>
                                        <div class="col-md-4">
                                            <i class="bi bi-box text-warning me-2"></i>
                                            <strong>Stock disponible:</strong> 
                                            <span id="stockDisponible" class="fw-bold text-warning">-</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Botón de Registro -->
                            <div class="col-12 mt-4">
                                <button type="submit" class="btn btn-primary-custom me-2" <?= (empty($servicios) && empty($productos)) ? 'disabled' : '' ?>>
                                    <i class="bi bi-check-lg me-1"></i>Registrar Consumo
                                </button>
                                <button type="reset" class="btn btn-outline-secondary">
                                    <i class="bi bi-arrow-clockwise me-1"></i>Limpiar
                                </button>
                            </div>

                            <!-- Mensaje si no hay datos -->
                            <?php if (empty($servicios) && empty($productos)): ?>
                                <div class="col-12">
                                    <div class="alert alert-warning alert-custom mt-3">
                                        <i class="bi bi-exclamation-triangle me-2"></i>
                                        <strong>No hay servicios ni productos disponibles.</strong> 
                                        Contacte al administrador para agregar servicios y productos al sistema.
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Consumos Recientes -->
            <div class="card card-custom">
                <div class="card-header card-header-custom">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-clock-history me-2"></i>Consumos Recientes
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (empty($consumos_recientes)): ?>
                        <div class="empty-state">
                            <i class="bi bi-cart text-secondary"></i>
                            <h5 class="text-secondary">No hay consumos registrados</h5>
                            <p class="text-muted">Los consumos que registres aparecerán en esta lista</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-custom table-hover">
                                <thead>
                                    <tr>
                                        <th><i class="bi bi-hash me-1"></i>ID</th>
                                        <th><i class="bi bi-calendar-check me-1"></i>Reserva</th>
                                        <th><i class="bi bi-person me-1"></i>Huésped</th>
                                        <th><i class="bi bi-tag me-1"></i>Item</th>
                                        <th><i class="bi bi-hash me-1"></i>Cantidad</th>
                                        <th><i class="bi bi-currency-dollar me-1"></i>Total</th>
                                        <th><i class="bi bi-info-circle me-1"></i>Tipo</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($consumos_recientes as $c): ?>
                                        <tr>
                                            <td><strong>#<?= $c['id_consumo'] ?></strong></td>
                                            <td>#<?= $c['id_reserva'] ?></td>
                                            <td><?= htmlspecialchars($c['huesped_nombre'] ?? 'N/A') ?></td>
                                            <td>
                                                <?php if($c['id_servicio']): ?>
                                                    <span class="badge badge-custom bg-info">
                                                        <i class="bi bi-cup-straw me-1"></i>Servicio
                                                    </span> 
                                                    <?= htmlspecialchars($c['nombre_servicio']) ?>
                                                <?php else: ?>
                                                    <span class="badge badge-custom bg-success">
                                                        <i class="bi bi-box-seam me-1"></i>Producto
                                                    </span> 
                                                    <?= htmlspecialchars($c['nombre_producto']) ?>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary"><?= $c['cantidad_con'] ?></span>
                                            </td>
                                            <td>
                                                <strong class="text-success">$<?= number_format($c['total_con'], 2) ?></strong>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?= $c['id_servicio'] ? 'info' : 'success' ?>">
                                                    <?= $c['id_servicio'] ? 'Servicio' : 'Producto' ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleItems() {
            const tipo = document.getElementById('selectTipo').value;
            const divServicios = document.getElementById('divServicios');
            const divProductos = document.getElementById('divProductos');
            
            if (tipo === 'servicio') {
                divServicios.style.display = 'block';
                divProductos.style.display = 'none';
                document.getElementById('selectServicios').setAttribute('name', 'id_item');
                document.getElementById('selectProductos').removeAttribute('name');
            } else {
                divServicios.style.display = 'none';
                divProductos.style.display = 'block';
                document.getElementById('selectProductos').setAttribute('name', 'id_item');
                document.getElementById('selectServicios').removeAttribute('name');
            }
            
            actualizarPrecio();
        }

        function actualizarPrecio() {
            const tipo = document.getElementById('selectTipo').value;
            const select = tipo === 'servicio' ? document.getElementById('selectServicios') : document.getElementById('selectProductos');
            const selectedOption = select.options[select.selectedIndex];
            
            // Verificar si hay opciones disponibles
            if (selectedOption.value === "") {
                document.getElementById('precioUnitario').textContent = '$0.00';
                document.getElementById('totalCalculado').textContent = '$0.00';
                document.getElementById('stockDisponible').textContent = '-';
                return;
            }
            
            const precio = parseFloat(selectedOption.getAttribute('data-precio'));
            
            document.getElementById('precioUnitario').textContent = '$' + precio.toFixed(2);
            
            // Actualizar stock si es producto
            if (tipo === 'producto') {
                const stock = selectedOption.getAttribute('data-stock');
                document.getElementById('stockDisponible').textContent = stock;
                document.getElementById('inputCantidad').max = stock;
            } else {
                document.getElementById('stockDisponible').textContent = '-';
                document.getElementById('inputCantidad').removeAttribute('max');
            }
            
            calcularTotal();
        }

        function calcularTotal() {
            const precioText = document.getElementById('precioUnitario').textContent.replace('$', '');
            const precio = parseFloat(precioText) || 0;
            const cantidad = parseInt(document.getElementById('inputCantidad').value) || 0;
            const total = precio * cantidad;
            
            document.getElementById('totalCalculado').textContent = '$' + total.toFixed(2);
        }

        // Inicializar
        document.addEventListener('DOMContentLoaded', function() {
            actualizarPrecio();
            
            // Validación del formulario
            document.getElementById('formConsumo').addEventListener('submit', function(e) {
                const tipo = document.getElementById('selectTipo').value;
                const cantidad = parseInt(document.getElementById('inputCantidad').value);
                const select = tipo === 'servicio' ? document.getElementById('selectServicios') : document.getElementById('selectProductos');
                const selectedOption = select.options[select.selectedIndex];
                
                // Verificar si hay opciones disponibles
                if (selectedOption.value === "") {
                    e.preventDefault();
                    alert('No hay ' + (tipo === 'servicio' ? 'servicios' : 'productos') + ' disponibles para seleccionar.');
                    return false;
                }
                
                if (tipo === 'producto') {
                    const stock = parseInt(selectedOption.getAttribute('data-stock'));
                    
                    if (cantidad > stock) {
                        e.preventDefault();
                        alert('La cantidad no puede ser mayor al stock disponible (' + stock + ')');
                        return false;
                    }
                }
                
                if (cantidad <= 0) {
                    e.preventDefault();
                    alert('La cantidad debe ser mayor a 0');
                    return false;
                }
            });
        });
    </script>
</body>
</html>