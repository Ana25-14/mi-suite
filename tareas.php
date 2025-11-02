<?php
require 'functions.php';
require_role('empleado');

// Crear tarea
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fecha = $_POST['fecha_tarea']; 
    $desc = $_POST['descripcion_tarea']; 
    $id_habitacion = (int)$_POST['id_habitacion'];
    $productos = $_POST['productos'] ?? []; // array de id_producto => cantidad
    
    try {
        $pdo->beginTransaction();
        
        // Insertar tarea de limpieza
        $pdo->prepare("INSERT INTO TareaLimpieza (fecha_tarea, descripcion_tarea, id_habitacion, estado) VALUES (?, ?, ?, 'completada')")
            ->execute([$fecha, $desc, $id_habitacion]);
        $id_tarea = $pdo->lastInsertId();
        
        // Asociar productos y descontar stock
        foreach($productos as $id_prod => $cant) {
            $cant = (int)$cant;
            if ($cant <= 0) continue;
            
            // Verificar stock y tipo de producto
            $stmt = $pdo->prepare("SELECT cantidad_disponible, tipo_producto FROM Producto WHERE id_producto = ?");
            $stmt->execute([$id_prod]); 
            $p = $stmt->fetch();
            
            if (!$p) throw new Exception("Producto no existe: $id_prod");
            if ($p['cantidad_disponible'] < $cant) throw new Exception("Stock insuficiente para producto ID $id_prod");
            
            // Descontar inventario
            $pdo->prepare("UPDATE Producto SET cantidad_disponible = cantidad_disponible - ? WHERE id_producto = ?")
                ->execute([$cant, $id_prod]);
                
            // Registrar producto usado en la tarea (si existe tabla intermedia)
            try {
                $pdo->prepare("INSERT INTO TareaProducto (id_tarea, id_producto, cantidad_utilizada) VALUES (?, ?, ?)")
                    ->execute([$id_tarea, $id_prod, $cant]);
            } catch (Exception $e) {
                // Si la tabla no existe, continuar sin error
                error_log("Tabla TareaProducto no existe: " . $e->getMessage());
            }
        }
        
        $pdo->commit();
        flash('Tarea de limpieza registrada exitosamente y stock actualizado', 'success');
        header('Location: tareas.php'); 
        exit;
        
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash('Error: '.$e->getMessage(), 'danger'); 
        header('Location: tareas.php'); 
        exit;
    }
}

// Obtener datos - CÓDIGO CORREGIDO
try {
    $habitaciones = $pdo->query("SELECT * FROM Habitacion ORDER BY numero")->fetchAll(PDO::FETCH_ASSOC);
    
    // DEBUG: Verificar estructura de la tabla Producto
    $columnas_producto = $pdo->query("DESCRIBE Producto")->fetchAll(PDO::FETCH_ASSOC);
    error_log("Columnas de Producto: " . print_r($columnas_producto, true));
    
    // Consulta mejorada para productos de limpieza
    // Primero intentamos buscar por tipo_producto
    $productos_limpieza = $pdo->query("
        SELECT * FROM Producto 
        WHERE (tipo_producto LIKE '%limpieza%' OR tipo_producto LIKE '%Limpieza%' OR tipo_producto LIKE '%aseo%' OR tipo_producto LIKE '%Aseo%')
        AND cantidad_disponible > 0
        ORDER BY nombre_producto
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    // Si no hay resultados, buscamos por nombre
    if (empty($productos_limpieza)) {
        $productos_limpieza = $pdo->query("
            SELECT * FROM Producto 
            WHERE (nombre_producto LIKE '%jabón%' OR nombre_producto LIKE '%jabon%' OR 
                  nombre_producto LIKE '%detergente%' OR nombre_producto LIKE '%limpiador%' OR
                  nombre_producto LIKE '%desinfectante%' OR nombre_producto LIKE '%toalla%' OR 
                  nombre_producto LIKE '%papel%' OR nombre_producto LIKE '%escoba%' OR
                  nombre_producto LIKE '%trapo%' OR nombre_producto LIKE '%guante%' OR
                  nombre_producto LIKE '%limpia%' OR nombre_producto LIKE '%aseo%')
            AND cantidad_disponible > 0
            ORDER BY nombre_producto
        ")->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Si aún no hay resultados, mostrar TODOS los productos disponibles
    if (empty($productos_limpieza)) {
        $productos_limpieza = $pdo->query("
            SELECT * FROM Producto 
            WHERE cantidad_disponible > 0
            ORDER BY nombre_producto
        ")->fetchAll(PDO::FETCH_ASSOC);
        
        // Si encontramos productos pero no específicamente de limpieza, mostrar advertencia
        if (!empty($productos_limpieza)) {
            flash('No se encontraron productos específicos de limpieza. Mostrando todos los productos disponibles. Contacte al administrador para categorizar correctamente los productos.', 'warning');
        }
    }
    
    // Obtener tareas recientes
    $tareas = $pdo->query("
        SELECT t.*, h.numero 
        FROM TareaLimpieza t 
        JOIN Habitacion h ON t.id_habitacion = h.id_habitacion 
        ORDER BY t.fecha_tarea DESC, t.id_tarea DESC 
        LIMIT 20
    ")->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    // Mostrar error detallado para debugging
    error_log("Error al cargar datos en tareas.php: " . $e->getMessage());
    flash('Error al cargar datos: ' . $e->getMessage(), 'danger');
    $habitaciones = [];
    $productos_limpieza = [];
    $tareas = [];
}

// Debug: Verificar datos cargados
error_log("Productos de limpieza encontrados: " . count($productos_limpieza));
error_log("Habitaciones encontradas: " . count($habitaciones));
error_log("Tareas encontradas: " . count($tareas));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Gestión de Tareas de Limpieza - Hotel GrandPalace</title>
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
        h1, h3, h5, h6 {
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
        .product-card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
            border-left: 4px solid #0dcaf0;
            transition: all 0.3s;
        }
        .product-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.12);
        }
        .stock-badge {
            font-size: 0.75em;
            padding: 3px 8px;
            border-radius: 10px;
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
        .table-hover tbody tr:hover { 
            background-color: rgba(102, 126, 234, 0.1); 
            transform: scale(1.01);
            transition: all 0.2s;
        }
        .section-title {
            color: #2a5298;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .debug-info {
            background: #f8f9fa;
            border-left: 4px solid #dc3545;
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 5px;
            font-size: 0.9em;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Navbar -->
        <nav class="navbar navbar-expand-lg navbar-dark navbar-custom">
            <div class="container-fluid">
                <a class="navbar-brand" href="#">
                    <i class="bi bi-brush me-2"></i>Gestión de Tareas de Limpieza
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

            <!-- Información de Debug (puedes eliminar esto en producción) -->
            <?php if (false): // Cambiar a true para ver información de debug ?>
            <div class="debug-info">
                <strong>Debug Info:</strong><br>
                Productos encontrados: <?= count($productos_limpieza) ?><br>
                Habitaciones encontradas: <?= count($habitaciones) ?><br>
                Tareas encontradas: <?= count($tareas) ?>
            </div>
            <?php endif; ?>

            <!-- Card de Registro -->
            <div class="card card-custom mb-4">
                <div class="card-header card-header-custom">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-plus-circle me-2"></i>Registrar Nueva Tarea de Limpieza
                    </h5>
                </div>
                <div class="card-body">
                    <form method="post" id="formTarea">
                        <div class="row g-3">
                            <!-- Fecha -->
                            <div class="col-md-3">
                                <label class="form-label fw-bold text-primary-custom">
                                    <i class="bi bi-calendar me-1"></i>Fecha *
                                </label>
                                <input type="date" name="fecha_tarea" class="form-control form-control-custom" value="<?= date('Y-m-d') ?>" required>
                            </div>

                            <!-- Habitación -->
                            <div class="col-md-3">
                                <label class="form-label fw-bold text-primary-custom">
                                    <i class="bi bi-door-closed me-1"></i>Habitación *
                                </label>
                                <select name="id_habitacion" class="form-control form-control-custom" required>
                                    <option value="">Seleccionar Habitación...</option>
                                    <?php if (!empty($habitaciones)): ?>
                                        <?php foreach($habitaciones as $h): ?>
                                            <option value="<?= $h['id_habitacion'] ?>">
                                                Habitación #<?= $h['numero'] ?> 
                                                <?= isset($h['tipo_habitacion']) ? " - " . $h['tipo_habitacion'] : '' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <option value="">No hay habitaciones disponibles</option>
                                    <?php endif; ?>
                                </select>
                            </div>

                            <!-- Descripción -->
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-primary-custom">
                                    <i class="bi bi-card-text me-1"></i>Descripción de la Tarea *
                                </label>
                                <input name="descripcion_tarea" class="form-control form-control-custom" placeholder="Ej: Limpieza completa, cambio de sábanas, etc." required>
                            </div>

                            <!-- Productos de Limpieza -->
                            <div class="col-12 mt-4">
                                <h5 class="section-title">
                                    <i class="bi bi-cart-check me-2"></i>Productos de Limpieza Utilizados
                                </h5>
                                <p class="text-muted mb-3">
                                    <i class="bi bi-info-circle me-1"></i>Se descontará automáticamente del inventario
                                </p>
                                
                                <?php if (empty($productos_limpieza)): ?>
                                    <div class="alert alert-warning alert-custom">
                                        <div class="d-flex align-items-center">
                                            <i class="bi bi-exclamation-triangle display-6 me-3"></i>
                                            <div>
                                                <h6 class="alert-heading mb-2">No hay productos disponibles</h6>
                                                <p class="mb-0">No se encontraron productos de limpieza en el inventario.</p>
                                                <small class="text-muted">Contacte al administrador para agregar productos de limpieza al sistema.</small>
                                            </div>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="alert alert-info alert-custom">
                                        <i class="bi bi-info-circle me-2"></i>
                                        <strong>Se encontraron <?= count($productos_limpieza) ?> producto(s) de limpieza.</strong> 
                                        Seleccione las cantidades utilizadas en la tarea.
                                    </div>
                                    <div class="row">
                                        <?php foreach($productos_limpieza as $p): ?>
                                            <div class="col-md-4 mb-3">
                                                <div class="card product-card h-100">
                                                    <div class="card-body">
                                                        <h6 class="card-title text-primary">
                                                            <i class="bi bi-tag me-1"></i><?= htmlspecialchars($p['nombre_producto']) ?>
                                                        </h6>
                                                        <?php if (isset($p['tipo_producto'])): ?>
                                                            <small class="text-muted">
                                                                <i class="bi bi-tags me-1"></i><?= htmlspecialchars($p['tipo_producto']) ?>
                                                            </small>
                                                        <?php endif; ?>
                                                        <div class="d-flex justify-content-between align-items-center mb-2 mt-2">
                                                            <span class="text-muted">
                                                                <i class="bi bi-box me-1"></i>Stock: 
                                                                <span class="badge stock-badge bg-<?= $p['cantidad_disponible'] > 5 ? 'success' : ($p['cantidad_disponible'] > 0 ? 'warning' : 'danger') ?>">
                                                                    <?= $p['cantidad_disponible'] ?>
                                                                </span>
                                                            </span>
                                                            <span class="fw-bold text-success">
                                                                <i class="bi bi-currency-dollar me-1"></i><?= number_format($p['precio_producto'], 2) ?>
                                                            </span>
                                                        </div>
                                                        <div class="mt-3">
                                                            <label class="form-label small fw-bold">
                                                                <i class="bi bi-hash me-1"></i>Cantidad utilizada:
                                                            </label>
                                                            <input type="number" 
                                                                   min="0" 
                                                                   max="<?= $p['cantidad_disponible'] ?>" 
                                                                   name="productos[<?= $p['id_producto'] ?>]" 
                                                                   class="form-control form-control-custom form-control-sm" 
                                                                   placeholder="0"
                                                                   value="0"
                                                                   onchange="validarCantidad(this, <?= $p['cantidad_disponible'] ?>)">
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Botones -->
                            <div class="col-12 mt-4">
                                <button type="submit" class="btn btn-primary-custom me-2" <?= (empty($productos_limpieza) || empty($habitaciones)) ? 'disabled' : '' ?>>
                                    <i class="bi bi-check-lg me-1"></i>Registrar Tarea
                                </button>
                                <button type="reset" class="btn btn-outline-secondary">
                                    <i class="bi bi-arrow-clockwise me-1"></i>Limpiar
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Historial de Tareas -->
            <div class="card card-custom">
                <div class="card-header card-header-custom">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-clock-history me-2"></i>Historial de Tareas Recientes
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (empty($tareas)): ?>
                        <div class="empty-state">
                            <i class="bi bi-brush text-secondary"></i>
                            <h5 class="text-secondary">No hay tareas de limpieza registradas</h5>
                            <p class="text-muted">Las tareas de limpieza que registres aparecerán en esta lista</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-custom table-hover">
                                <thead>
                                    <tr>
                                        <th><i class="bi bi-hash me-1"></i>ID</th>
                                        <th><i class="bi bi-calendar me-1"></i>Fecha</th>
                                        <th><i class="bi bi-door-closed me-1"></i>Habitación</th>
                                        <th><i class="bi bi-card-text me-1"></i>Descripción</th>
                                        <th><i class="bi bi-info-circle me-1"></i>Estado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($tareas as $t): ?>
                                        <tr>
                                            <td><strong>#<?= $t['id_tarea'] ?></strong></td>
                                            <td><?= date('d/m/Y', strtotime($t['fecha_tarea'])) ?></td>
                                            <td>
                                                <span class="badge badge-custom bg-primary">
                                                    <i class="bi bi-hash me-1"></i><?= $t['numero'] ?>
                                                </span>
                                            </td>
                                            <td><?= htmlspecialchars($t['descripcion_tarea']) ?></td>
                                            <td>
                                                <span class="badge badge-custom bg-<?= $t['estado'] == 'completada' ? 'success' : 'warning' ?>">
                                                    <i class="bi bi-<?= $t['estado'] == 'completada' ? 'check-circle' : 'clock' ?> me-1"></i>
                                                    <?= $t['estado'] ?? 'completada' ?>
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
        function validarCantidad(input, stockDisponible) {
            const cantidad = parseInt(input.value) || 0;
            
            if (cantidad < 0) {
                input.value = 0;
                alert('La cantidad no puede ser negativa');
                return;
            }
            
            if (cantidad > stockDisponible) {
                input.value = stockDisponible;
                alert('La cantidad no puede ser mayor al stock disponible (' + stockDisponible + ')');
                return;
            }
        }

        // Validación del formulario
        document.getElementById('formTarea').addEventListener('submit', function(e) {
            const fechaInput = document.querySelector('input[name="fecha_tarea"]');
            const fechaSeleccionada = new Date(fechaInput.value);
            const hoy = new Date();
            hoy.setHours(0, 0, 0, 0);
            
            if (fechaSeleccionada > hoy) {
                e.preventDefault();
                alert('La fecha de la tarea no puede ser futura');
                return false;
            }
            
            // Verificar que al menos un producto tenga cantidad > 0
            const productosInputs = document.querySelectorAll('input[name^="productos"]');
            let alMenosUnProducto = false;
            
            productosInputs.forEach(input => {
                if (parseInt(input.value) > 0) {
                    alMenosUnProducto = true;
                }
            });
            
            if (!alMenosUnProducto) {
                if (!confirm('No ha seleccionado ningún producto. ¿Desea registrar la tarea sin productos?')) {
                    e.preventDefault();
                    return false;
                }
            }
        });

        // Auto-completar descripción basada en la habitación seleccionada
        document.querySelector('select[name="id_habitacion"]').addEventListener('change', function() {
            const descInput = document.querySelector('input[name="descripcion_tarea"]');
            if (!descInput.value) {
                descInput.value = 'Limpieza completa de habitación';
            }
        });
    </script>
</body>
</html>