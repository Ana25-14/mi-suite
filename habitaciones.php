<?php
require 'functions.php';
require_role('admin');

// Manejar todas las acciones CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        $numero = trim($_POST['numero'] ?? '');
        $tipo_habitacion = trim($_POST['tipo_habitacion'] ?? '');
        $precio_noche = (float)($_POST['precio_noche'] ?? 0);
        $estado = $_POST['estado'] ?? 'disponible';
        
        if (!$numero || !$tipo_habitacion || $precio_noche <= 0) {
            flash('Datos incompletos o inválidos', 'danger');
            header('Location: habitaciones.php');
            exit;
        }
        
        try {
            // Verificar si ya existe una habitación con ese número
            $stmt = $pdo->prepare("SELECT id_habitacion FROM Habitacion WHERE numero = ?");
            $stmt->execute([$numero]);
            if ($stmt->fetch()) {
                throw new Exception('Ya existe una habitación con ese número');
            }
            
            $stmt = $pdo->prepare("INSERT INTO Habitacion (numero, tipo_habitacion, estado, precio_noche) VALUES (?, ?, ?, ?)");
            $stmt->execute([$numero, $tipo_habitacion, $estado, $precio_noche]);
            flash('Habitación creada correctamente', 'success');
        } catch (Exception $e) {
            flash('Error al crear habitación: ' . $e->getMessage(), 'danger');
        }
        header('Location: habitaciones.php');
        exit;
    }
    
    if ($action === 'update') {
        $id_habitacion = (int)($_POST['id_habitacion'] ?? 0);
        $numero = trim($_POST['numero'] ?? '');
        $tipo_habitacion = trim($_POST['tipo_habitacion'] ?? '');
        $precio_noche = (float)($_POST['precio_noche'] ?? 0);
        $estado = $_POST['estado'] ?? 'disponible';
        
        if (!$id_habitacion || !$numero || !$tipo_habitacion || $precio_noche <= 0) {
            flash('Datos incompletos o inválidos', 'danger');
            header('Location: habitaciones.php');
            exit;
        }
        
        try {
            // Verificar si ya existe otra habitación con ese número
            $stmt = $pdo->prepare("SELECT id_habitacion FROM Habitacion WHERE numero = ? AND id_habitacion != ?");
            $stmt->execute([$numero, $id_habitacion]);
            if ($stmt->fetch()) {
                throw new Exception('Ya existe otra habitación con ese número');
            }
            
            $stmt = $pdo->prepare("UPDATE Habitacion SET numero = ?, tipo_habitacion = ?, estado = ?, precio_noche = ? WHERE id_habitacion = ?");
            $stmt->execute([$numero, $tipo_habitacion, $estado, $precio_noche, $id_habitacion]);
            flash('Habitación actualizada correctamente', 'success');
        } catch (Exception $e) {
            flash('Error al actualizar habitación: ' . $e->getMessage(), 'danger');
        }
        header('Location: habitaciones.php');
        exit;
    }
    
    if ($action === 'delete') {
        $id_habitacion = (int)($_POST['id_habitacion'] ?? 0);
        
        if (!$id_habitacion) {
            flash('ID de habitación no válido', 'danger');
            header('Location: habitaciones.php');
            exit;
        }
        
        try {
            // Verificar si la habitación tiene reservas activas
            $stmt = $pdo->prepare("
                SELECT COUNT(*) as count 
                FROM Reserva 
                WHERE id_habitacion = ? 
                AND estado_reserva_real NOT IN ('cancelada', 'finalizada')
            ");
            $stmt->execute([$id_habitacion]);
            $result = $stmt->fetch();
            
            if ($result && $result['count'] > 0) {
                throw new Exception('No se puede eliminar la habitación porque tiene reservas activas');
            }
            
            $stmt = $pdo->prepare("DELETE FROM Habitacion WHERE id_habitacion = ?");
            $stmt->execute([$id_habitacion]);
            flash('Habitación eliminada correctamente', 'success');
        } catch (Exception $e) {
            flash('Error al eliminar habitación: ' . $e->getMessage(), 'danger');
        }
        header('Location: habitaciones.php');
        exit;
    }
}

// Obtener todas las habitaciones
$habitaciones = $pdo->query("
    SELECT h.*, 
           (SELECT COUNT(*) FROM Reserva r WHERE r.id_habitacion = h.id_habitacion AND r.estado_reserva_real NOT IN ('cancelada', 'finalizada')) as reservas_activas
    FROM Habitacion h 
    ORDER BY CAST(h.numero AS UNSIGNED), h.numero
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Gestión de Habitaciones - Hotel GrandPalace</title>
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
        .table-hover tbody tr:hover { 
            background-color: rgba(102, 126, 234, 0.1); 
        }
        .estado-disponible { background-color: #d4edda; }
        .estado-ocupada { background-color: #f8d7da; }
        .estado-limpieza { background-color: #fff3cd; }
        .estado-mantenimiento { background-color: #e2e3e5; }
        .stat-card {
            border-radius: 10px;
            border: none;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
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
            <h5>Gestión de Habitaciones</h5>
            <p class="lead">Control de Alojamiento</p>
            
            <ul class="nav-links">
                <li><a href="admin_dashboard.php"><i class="bi bi-house"></i> Dashboard</a></li>
                <li><a href="empleados.php"><i class="bi bi-people"></i> Empleados</a></li>
                <li><a href="cargos.php"><i class="bi bi-person-badge"></i> Cargos</a></li>
                <li><a href="habitaciones.php" class="active"><i class="bi bi-door-closed"></i> Habitaciones</a></li>
                <li><a href="reservas.php"><i class="bi bi-calendar-check"></i> Reservas</a></li>
                <li><a href="reportes.php"><i class="bi bi-graph-up"></i> Reportes</a></li>
            </ul>
            
            <div class="mt-4">
                <small>Sistema de Gestión Hotelera</small>
            </div>
        </div>

        <!-- Main Content -->
        <div class="content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3><i class="bi bi-door-closed"></i> Gestión de Habitaciones</h3>
                <button type="button" class="btn btn-primary-custom" data-bs-toggle="modal" data-bs-target="#crearHabitacionModal">
                    <i class="bi bi-plus-circle"></i> Nueva Habitación
                </button>
            </div>

            <?php if ($m = get_flash()): ?>
                <?= $m ?>
            <?php endif; ?>

            <!-- Estadísticas rápidas -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card text-white bg-primary stat-card">
                        <div class="card-body">
                            <h5 class="card-title">Total</h5>
                            <p class="card-text display-6"><?= count($habitaciones) ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-white bg-success stat-card">
                        <div class="card-body">
                            <h5 class="card-title">Disponibles</h5>
                            <p class="card-text display-6">
                                <?= count(array_filter($habitaciones, fn($h) => $h['estado'] === 'disponible')) ?>
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-white bg-danger stat-card">
                        <div class="card-body">
                            <h5 class="card-title">Ocupadas</h5>
                            <p class="card-text display-6">
                                <?= count(array_filter($habitaciones, fn($h) => $h['estado'] === 'ocupada')) ?>
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-white bg-warning stat-card">
                        <div class="card-body">
                            <h5 class="card-title">Limpieza</h5>
                            <p class="card-text display-6">
                                <?= count(array_filter($habitaciones, fn($h) => $h['estado'] === 'limpieza')) ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Número</th>
                            <th>Tipo</th>
                            <th>Estado</th>
                            <th>Precio/Noche</th>
                            <th>Reservas Activas</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($habitaciones)): ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">
                                    No hay habitaciones registradas
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach($habitaciones as $h): ?>
                            <tr class="estado-<?= $h['estado'] ?>">
                                <td><strong>#<?= $h['id_habitacion'] ?></strong></td>
                                <td>
                                    <strong><?= htmlspecialchars($h['numero']) ?></strong>
                                </td>
                                <td><?= htmlspecialchars($h['tipo_habitacion']) ?></td>
                                <td>
                                    <span class="badge bg-<?= 
                                        $h['estado'] == 'disponible' ? 'success' : 
                                        ($h['estado'] == 'ocupada' ? 'danger' : 
                                        ($h['estado'] == 'limpieza' ? 'warning' : 'secondary')) 
                                    ?>">
                                        <?= ucfirst($h['estado']) ?>
                                    </span>
                                </td>
                                <td>
                                    <strong>$<?= number_format($h['precio_noche'], 2) ?></strong>
                                </td>
                                <td>
                                    <?php if ($h['reservas_activas'] > 0): ?>
                                        <span class="badge bg-info"><?= $h['reservas_activas'] ?> reserva(s)</span>
                                    <?php else: ?>
                                        <span class="text-muted">Ninguna</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm" role="group">
                                        <button type="button" class="btn btn-warning" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#editarHabitacionModal"
                                                onclick="cargarDatosEdicion(
                                                    '<?= $h['id_habitacion'] ?>',
                                                    '<?= htmlspecialchars($h['numero']) ?>',
                                                    '<?= htmlspecialchars($h['tipo_habitacion']) ?>',
                                                    '<?= $h['estado'] ?>',
                                                    '<?= $h['precio_noche'] ?>'
                                                )">
                                            <i class="bi bi-pencil"></i> Editar
                                        </button>
                                        
                                        <button type="button" class="btn btn-danger" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#eliminarHabitacionModal"
                                                onclick="cargarDatosEliminacion(
                                                    '<?= $h['id_habitacion'] ?>',
                                                    '<?= htmlspecialchars($h['numero']) ?>',
                                                    '<?= $h['reservas_activas'] ?>'
                                                )">
                                            <i class="bi bi-trash"></i> Eliminar
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modales (mantienen el mismo código) -->
    <div class="modal fade" id="crearHabitacionModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="post">
                    <div class="modal-header">
                        <h5 class="modal-title">Crear Nueva Habitación</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="create">
                        <div class="mb-3">
                            <label for="numero" class="form-label">Número de Habitación *</label>
                            <input type="text" class="form-control" id="numero" name="numero" required 
                                   placeholder="Ej: 101, 202, 301...">
                            <div class="form-text">El número debe ser único.</div>
                        </div>
                        <div class="mb-3">
                            <label for="tipo_habitacion" class="form-label">Tipo de Habitación *</label>
                            <select class="form-control" id="tipo_habitacion" name="tipo_habitacion" required>
                                <option value="">Seleccionar tipo...</option>
                                <option value="Sencilla">Sencilla</option>
                                <option value="Doble">Doble</option>
                                <option value="Suite">Suite</option>
                                <option value="Familiar">Familiar</option>
                                <option value="Ejecutiva">Ejecutiva</option>
                                <option value="Presidencial">Presidencial</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="precio_noche" class="form-label">Precio por Noche *</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" step="0.01" min="0" class="form-control" 
                                       id="precio_noche" name="precio_noche" required 
                                       placeholder="0.00">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="estado" class="form-label">Estado Inicial *</label>
                            <select class="form-control" id="estado" name="estado" required>
                                <option value="disponible">Disponible</option>
                                <option value="limpieza">Limpieza</option>
                                <option value="mantenimiento">Mantenimiento</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary-custom">Crear Habitación</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editarHabitacionModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="post">
                    <div class="modal-header">
                        <h5 class="modal-title">Editar Habitación</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="id_habitacion" id="id_habitacion_edit">
                        <div class="mb-3">
                            <label for="numero_edit" class="form-label">Número de Habitación *</label>
                            <input type="text" class="form-control" id="numero_edit" name="numero" required>
                        </div>
                        <div class="mb-3">
                            <label for="tipo_habitacion_edit" class="form-label">Tipo de Habitación *</label>
                            <select class="form-control" id="tipo_habitacion_edit" name="tipo_habitacion" required>
                                <option value="Sencilla">Sencilla</option>
                                <option value="Doble">Doble</option>
                                <option value="Suite">Suite</option>
                                <option value="Familiar">Familiar</option>
                                <option value="Ejecutiva">Ejecutiva</option>
                                <option value="Presidencial">Presidencial</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="precio_noche_edit" class="form-label">Precio por Noche *</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" step="0.01" min="0" class="form-control" 
                                       id="precio_noche_edit" name="precio_noche" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="estado_edit" class="form-label">Estado *</label>
                            <select class="form-control" id="estado_edit" name="estado" required>
                                <option value="disponible">Disponible</option>
                                <option value="ocupada">Ocupada</option>
                                <option value="limpieza">Limpieza</option>
                                <option value="mantenimiento">Mantenimiento</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary-custom">Guardar Cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="eliminarHabitacionModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="post">
                    <div class="modal-header">
                        <h5 class="modal-title">Confirmar Eliminación</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id_habitacion" id="id_habitacion_delete">
                        <div class="alert alert-warning">
                            <h6><i class="bi bi-exclamation-triangle"></i> ¿Está seguro de eliminar esta habitación?</h6>
                            <p class="mb-2">Habitación: <strong id="numero_habitacion_delete"></strong></p>
                            <p class="mb-0" id="info_reservas_delete"></p>
                        </div>
                        <div class="alert alert-danger" id="alerta_reservas_activas" style="display: none;">
                            <strong>¡Atención!</strong> Esta habitación tiene reservas activas y no puede ser eliminada.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-danger" id="btn_confirmar_eliminar">Eliminar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function cargarDatosEdicion(id, numero, tipo, estado, precio) {
            document.getElementById('id_habitacion_edit').value = id;
            document.getElementById('numero_edit').value = numero;
            document.getElementById('tipo_habitacion_edit').value = tipo;
            document.getElementById('estado_edit').value = estado;
            document.getElementById('precio_noche_edit').value = precio;
        }
        
        function cargarDatosEliminacion(id, numero, reservasActivas) {
            document.getElementById('id_habitacion_delete').value = id;
            document.getElementById('numero_habitacion_delete').textContent = numero;
            
            const infoReservas = document.getElementById('info_reservas_delete');
            const alertaReservas = document.getElementById('alerta_reservas_activas');
            const btnEliminar = document.getElementById('btn_confirmar_eliminar');
            
            if (parseInt(reservasActivas) > 0) {
                infoReservas.innerHTML = `<span class="text-danger"><strong>Reservas activas: ${reservasActivas}</strong></span>`;
                alertaReservas.style.display = 'block';
                btnEliminar.disabled = true;
                btnEliminar.classList.add('disabled');
            } else {
                infoReservas.textContent = 'No tiene reservas activas.';
                alertaReservas.style.display = 'none';
                btnEliminar.disabled = false;
                btnEliminar.classList.remove('disabled');
            }
        }
    </script>
</body>
</html>