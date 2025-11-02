<?php
require 'functions.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_factura = (int)$_POST['id_factura']; 
    $monto = (float)$_POST['monto']; 
    $metodo = $_POST['metodo_pago']; 
    $fecha = $_POST['fecha_pago'];
    
    // Datos de tarjeta si aplica
    $numero_tarjeta = $_POST['numero_tarjeta'] ?? '';
    $nombre_tarjeta = $_POST['nombre_tarjeta'] ?? '';
    $fecha_vencimiento = $_POST['fecha_vencimiento'] ?? '';
    $cvv = $_POST['cvv'] ?? '';
    
    if (!$id_factura || $monto <= 0) { 
        flash('Datos inválidos', 'danger'); 
        header('Location: pagos.php'); 
        exit; 
    }
    
    try {
        $pdo->beginTransaction();
        
        // Insertar pago con datos de tarjeta si es necesario
        if ($metodo === 'Tarjeta' && !empty($numero_tarjeta)) {
            $stmt = $pdo->prepare("INSERT INTO Pago (id_factura, fecha_pago, monto, metodo_pago, estado_pago_attr, numero_tarjeta, nombre_tarjeta, fecha_vencimiento, cvv) VALUES (?, ?, ?, ?, 'realizado', ?, ?, ?, ?)");
            $stmt->execute([$id_factura, $fecha, $monto, $metodo, $numero_tarjeta, $nombre_tarjeta, $fecha_vencimiento, $cvv]);
        } else {
            $pdo->prepare("INSERT INTO Pago (id_factura, fecha_pago, monto, metodo_pago, estado_pago_attr) VALUES (?, ?, ?, ?, 'realizado')")
                ->execute([$id_factura, $fecha, $monto, $metodo]);
        }
        
        // Actualizar factura - restar el monto pagado
        $pdo->prepare("UPDATE Factura SET total = total - ? WHERE id_factura = ?")
            ->execute([$monto, $id_factura]);
        
        // Si total <= 0 marcar como pagada
        $t = $pdo->prepare("SELECT total FROM Factura WHERE id_factura = ?"); 
        $t->execute([$id_factura]); 
        $tt = $t->fetch();
        
        if ($tt && (float)$tt['total'] <= 0) {
            $pdo->prepare("UPDATE Factura SET estado_pago = 'pagada' WHERE id_factura = ?")
                ->execute([$id_factura]);
        }
        
        $pdo->commit();
        flash('Pago registrado correctamente', 'success');
    } catch (Exception $e) {
        $pdo->rollBack();
        flash('Error al registrar pago: ' . $e->getMessage(), 'danger');
    }
    
    header('Location: pagos.php'); 
    exit;
}

// Obtener facturas pendientes
try {
    $facturas = $pdo->query("SELECT f.*, r.id_reserva FROM Factura f JOIN Reserva r ON f.id_reserva = r.id_reserva WHERE f.estado_pago != 'pagada' ORDER BY f.fecha_factura DESC")->fetchAll();
    
    // Obtener historial de pagos
    $pagos = $pdo->query("SELECT p.*, f.id_reserva FROM Pago p JOIN Factura f ON p.id_factura = f.id_factura ORDER BY p.fecha_pago DESC")->fetchAll();
} catch (Exception $e) {
    flash('Error al cargar datos: ' . $e->getMessage(), 'danger');
    $facturas = [];
    $pagos = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Gestión de Pagos - Hotel GrandPalace</title>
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
        .main-container {
            display: flex;
            max-width: 1400px;
            width: 100%;
            background: white;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            overflow: hidden;
            margin: 0 auto;
        }
        .sidebar {
            flex: 0 0 300px;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            padding: 30px;
        }
        .content {
            flex: 1;
            padding: 30px;
            overflow-y: auto;
            max-height: 100vh;
        }
        .hotel-logo {
            font-size: 2rem;
            margin-bottom: 20px;
            text-align: center;
        }
        .nav-links {
            list-style: none;
            padding: 0;
            margin-top: 30px;
        }
        .nav-links li {
            margin-bottom: 10px;
        }
        .nav-links a {
            color: white;
            text-decoration: none;
            padding: 10px 15px;
            border-radius: 8px;
            display: block;
            transition: all 0.3s;
        }
        .nav-links a:hover {
            background: rgba(255,255,255,0.1);
        }
        .nav-links a.active {
            background: rgba(255,255,255,0.2);
        }
        .btn-primary-custom {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s;
            color: white;
        }
        .btn-primary-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }
        .card-custom {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .card-input {
            background: linear-gradient(45deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px;
            padding: 20px;
        }
        .card-logo {
            font-size: 2rem;
            text-align: right;
        }
        .form-group {
            margin-bottom: 1rem;
        }
        @media (max-width: 768px) {
            .main-container {
                flex-direction: column;
            }
            .sidebar {
                flex: none;
            }
        }
    </style>
</head>
<body>
    <div class="main-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="hotel-logo">
                <i class="bi bi-building"></i>
                <h4>Hotel GrandPalace</h4>
            </div>
            <h5>Gestión de Pagos</h5>
            <p class="lead">Control Financiero</p>
            
            <ul class="nav-links">
                <li><a href="admin_dashboard.php"><i class="bi bi-house"></i> Dashboard</a></li>
                <li><a href="empleados.php"><i class="bi bi-people"></i> Empleados</a></li>
                <li><a href="cargos.php"><i class="bi bi-person-badge"></i> Cargos</a></li>
                <li><a href="habitaciones.php"><i class="bi bi-door-closed"></i> Habitaciones</a></li>
                <li><a href="reservas.php"><i class="bi bi-calendar-check"></i> Reservas</a></li>
                <li><a href="pagos.php" class="active"><i class="bi bi-credit-card"></i> Pagos</a></li>
                <li><a href="reportes.php"><i class="bi bi-graph-up"></i> Reportes</a></li>
            </ul>
            
            <div class="mt-4">
                <small>Sistema de Gestión Hotelera</small>
            </div>
        </div>

        <!-- Main Content -->
        <div class="content">
            <!-- Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3">
                    <i class="bi bi-credit-card"></i> Gestión de Pagos
                </h1>
                <a href="admin_dashboard.php" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> Volver al Dashboard
                </a>
            </div>

            <!-- Mensajes Flash -->
            <?php if ($mensaje = get_flash()): ?>
                <div class="alert alert-<?= $mensaje['tipo'] ?? 'info' ?> alert-dismissible fade show" role="alert">
                    <?= htmlspecialchars($mensaje['texto'] ?? $mensaje) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Card Registrar Pago -->
            <div class="card card-custom mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-plus-circle"></i> Registrar Nuevo Pago
                    </h5>
                </div>
                <div class="card-body">
                    <form method="post" id="formPago" class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Factura *</label>
                            <select name="id_factura" class="form-select" required id="selectFactura">
                                <option value="">Seleccionar Factura</option>
                                <?php foreach($facturas as $f): ?>
                                    <option value="<?= $f['id_factura'] ?>" data-total="<?= $f['total'] ?>">
                                        #<?= $f['id_factura'] ?> - Res <?= $f['id_reserva'] ?> - 
                                        Total: $<?= number_format($f['total'], 2) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-3">
                            <label class="form-label">Fecha de Pago *</label>
                            <input type="date" name="fecha_pago" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        
                        <div class="col-md-3">
                            <label class="form-label">Monto *</label>
                            <input name="monto" type="number" step="0.01" class="form-control" placeholder="0.00" required id="inputMonto">
                            <div class="form-text" id="montoAyuda"></div>
                        </div>
                        
                        <div class="col-md-2">
                            <label class="form-label">Método de Pago *</label>
                            <select name="metodo_pago" class="form-control" required id="selectMetodo">
                                <option value="">Seleccionar</option>
                                <option value="Efectivo">Efectivo</option>
                                <option value="Tarjeta">Tarjeta</option>
                                <option value="Transferencia">Transferencia</option>
                            </select>
                        </div>
                        
                        <div class="col-12">
                            <button type="button" class="btn btn-primary-custom" id="btnRegistrarPago">
                                <i class="bi bi-check-lg"></i> Registrar Pago
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="row">
                <!-- Facturas Pendientes -->
                <div class="col-md-6">
                    <div class="card card-custom">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="bi bi-receipt"></i> Facturas Pendientes
                            </h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($facturas)): ?>
                                <div class="text-center py-3 text-muted">
                                    <i class="bi bi-check-circle display-4"></i>
                                    <p class="mt-2">No hay facturas pendientes</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover">
                                        <thead>
                                            <tr>
                                                <th>Factura</th>
                                                <th>Reserva</th>
                                                <th>Total</th>
                                                <th>Estado</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach($facturas as $f): ?>
                                                <tr>
                                                    <td>#<?= $f['id_factura'] ?></td>
                                                    <td><?= $f['id_reserva'] ?></td>
                                                    <td>$<?= number_format($f['total'], 2) ?></td>
                                                    <td>
                                                        <span class="badge bg-warning"><?= $f['estado_pago'] ?></span>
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

                <!-- Historial de Pagos -->
                <div class="col-md-6">
                    <div class="card card-custom">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="bi bi-clock-history"></i> Historial de Pagos
                            </h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($pagos)): ?>
                                <div class="text-center py-3 text-muted">
                                    <i class="bi bi-credit-card display-4"></i>
                                    <p class="mt-2">No hay pagos registrados</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover">
                                        <thead>
                                            <tr>
                                                <th>Factura</th>
                                                <th>Monto</th>
                                                <th>Método</th>
                                                <th>Fecha</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach($pagos as $p): ?>
                                                <tr>
                                                    <td>#<?= $p['id_factura'] ?></td>
                                                    <td>$<?= number_format($p['monto'], 2) ?></td>
                                                    <td>
                                                        <span class="badge bg-<?= $p['metodo_pago'] == 'Efectivo' ? 'success' : ($p['metodo_pago'] == 'Tarjeta' ? 'primary' : 'info') ?>">
                                                            <?= $p['metodo_pago'] ?>
                                                        </span>
                                                    </td>
                                                    <td><?= $p['fecha_pago'] ?></td>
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
        </div>
    </div>

    <!-- Modal para Datos de Tarjeta -->
    <div class="modal fade" id="modalTarjeta" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-credit-card"></i> Datos de Tarjeta
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="card-input mb-4">
                        <div class="card-logo">
                            <i class="bi bi-credit-card-2-front"></i>
                        </div>
                        <div class="form-group">
                            <label class="form-label text-white">Número de Tarjeta</label>
                            <input type="text" name="numero_tarjeta" class="form-control" placeholder="1234 5678 9012 3456" maxlength="19" id="numeroTarjeta">
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label text-white">Nombre en la Tarjeta</label>
                                    <input type="text" name="nombre_tarjeta" class="form-control" placeholder="JUAN PEREZ" id="nombreTarjeta">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label class="form-label text-white">Vencimiento</label>
                                    <input type="text" name="fecha_vencimiento" class="form-control" placeholder="MM/AA" maxlength="5" id="fechaVencimiento">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label class="form-label text-white">CVV</label>
                                    <input type="text" name="cvv" class="form-control" placeholder="123" maxlength="3" id="cvvTarjeta">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary-custom" id="btnConfirmarTarjeta">
                        <i class="bi bi-lock"></i> Confirmar Pago con Tarjeta
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const selectFactura = document.getElementById('selectFactura');
            const inputMonto = document.getElementById('inputMonto');
            const selectMetodo = document.getElementById('selectMetodo');
            const formPago = document.getElementById('formPago');
            const btnRegistrarPago = document.getElementById('btnRegistrarPago');
            const modalTarjeta = new bootstrap.Modal(document.getElementById('modalTarjeta'));
            const btnConfirmarTarjeta = document.getElementById('btnConfirmarTarjeta');
            
            // Actualizar monto máximo cuando se selecciona factura
            selectFactura.addEventListener('change', function() {
                const selectedOption = this.options[this.selectedIndex];
                const total = selectedOption.getAttribute('data-total');
                if (total) {
                    inputMonto.max = total;
                    inputMonto.value = total;
                    document.getElementById('montoAyuda').textContent = `Máximo: $${parseFloat(total).toFixed(2)}`;
                }
            });
            
            // Validar monto
            inputMonto.addEventListener('change', function() {
                const total = selectFactura.options[selectFactura.selectedIndex]?.getAttribute('data-total');
                if (total && parseFloat(this.value) > parseFloat(total)) {
                    alert('El monto no puede ser mayor al total de la factura');
                    this.value = total;
                }
            });
            
            // Manejar registro de pago
            btnRegistrarPago.addEventListener('click', function() {
                if (!formPago.checkValidity()) {
                    formPago.reportValidity();
                    return;
                }
                
                const metodo = selectMetodo.value;
                
                if (metodo === 'Tarjeta') {
                    // Mostrar modal para datos de tarjeta
                    modalTarjeta.show();
                } else {
                    // Enviar formulario directamente para otros métodos
                    formPago.submit();
                }
            });
            
            // Confirmar pago con tarjeta
            btnConfirmarTarjeta.addEventListener('click', function() {
                // Validar datos de tarjeta
                const numero = document.getElementById('numeroTarjeta').value.replace(/\s/g, '');
                const nombre = document.getElementById('nombreTarjeta').value;
                const vencimiento = document.getElementById('fechaVencimiento').value;
                const cvv = document.getElementById('cvvTarjeta').value;
                
                if (!numero || numero.length < 16) {
                    alert('Por favor ingrese un número de tarjeta válido');
                    return;
                }
                
                if (!nombre) {
                    alert('Por favor ingrese el nombre en la tarjeta');
                    return;
                }
                
                if (!vencimiento || !vencimiento.match(/^\d{2}\/\d{2}$/)) {
                    alert('Por favor ingrese una fecha de vencimiento válida (MM/AA)');
                    return;
                }
                
                if (!cvv || cvv.length !== 3) {
                    alert('Por favor ingrese un CVV válido (3 dígitos)');
                    return;
                }
                
                // Crear campos ocultos para los datos de la tarjeta
                const camposTarjeta = ['numero_tarjeta', 'nombre_tarjeta', 'fecha_vencimiento', 'cvv'];
                camposTarjeta.forEach(campo => {
                    let input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = campo;
                    input.value = document.querySelector(`[name="${campo}"]`).value;
                    formPago.appendChild(input);
                });
                
                // Enviar formulario
                formPago.submit();
            });
            
            // Formatear número de tarjeta
            document.getElementById('numeroTarjeta').addEventListener('input', function(e) {
                let value = e.target.value.replace(/\s/g, '').replace(/\D/g, '');
                let formattedValue = '';
                
                for (let i = 0; i < value.length; i++) {
                    if (i > 0 && i % 4 === 0) {
                        formattedValue += ' ';
                    }
                    formattedValue += value[i];
                }
                
                e.target.value = formattedValue.substring(0, 19);
            });
            
            // Formatear fecha de vencimiento
            document.getElementById('fechaVencimiento').addEventListener('input', function(e) {
                let value = e.target.value.replace(/\D/g, '');
                if (value.length >= 2) {
                    e.target.value = value.substring(0, 2) + '/' + value.substring(2, 4);
                } else {
                    e.target.value = value;
                }
            });
            
            // Solo números para CVV
            document.getElementById('cvvTarjeta').addEventListener('input', function(e) {
                e.target.value = e.target.value.replace(/\D/g, '').substring(0, 3);
            });
        });
    </script>
</body>
</html>