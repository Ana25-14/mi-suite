<?php
require 'functions.php';
require_role('admin');

// Manejar todas las acciones CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        $nombre_cargo = trim($_POST['nombre_cargo'] ?? '');
        $funcion = trim($_POST['funcion'] ?? '');
        
        if (!$nombre_cargo) {
            flash('El nombre del cargo es obligatorio', 'danger');
            header('Location: cargos.php');
            exit;
        }
        
        try {
            // Verificar si ya existe un cargo con ese nombre
            $stmt = $pdo->prepare("SELECT id_cargo FROM Cargo WHERE nombre_cargo = ?");
            $stmt->execute([$nombre_cargo]);
            if ($stmt->fetch()) {
                throw new Exception('Ya existe un cargo con ese nombre');
            }
            
            $stmt = $pdo->prepare("INSERT INTO Cargo (nombre_cargo, funcion) VALUES (?, ?)");
            $stmt->execute([$nombre_cargo, $funcion]);
            
            flash('Cargo creado correctamente', 'success');
        } catch (Exception $e) {
            flash('Error al crear cargo: ' . $e->getMessage(), 'danger');
        }
        header('Location: cargos.php');
        exit;
    }
    
    if ($action === 'update') {
        $id_cargo = (int)($_POST['id_cargo'] ?? 0);
        $nombre_cargo = trim($_POST['nombre_cargo'] ?? '');
        $funcion = trim($_POST['funcion'] ?? '');
        
        if (!$id_cargo || !$nombre_cargo) {
            flash('Datos incompletos', 'danger');
            header('Location: cargos.php');
            exit;
        }
        
        try {
            // Verificar si ya existe otro cargo con ese nombre
            $stmt = $pdo->prepare("SELECT id_cargo FROM Cargo WHERE nombre_cargo = ? AND id_cargo != ?");
            $stmt->execute([$nombre_cargo, $id_cargo]);
            if ($stmt->fetch()) {
                throw new Exception('Ya existe otro cargo con ese nombre');
            }
            
            $stmt = $pdo->prepare("UPDATE Cargo SET nombre_cargo = ?, funcion = ? WHERE id_cargo = ?");
            $stmt->execute([$nombre_cargo, $funcion, $id_cargo]);
            
            flash('Cargo actualizado correctamente', 'success');
        } catch (Exception $e) {
            flash('Error al actualizar cargo: ' . $e->getMessage(), 'danger');
        }
        header('Location: cargos.php');
        exit;
    }
    
    if ($action === 'delete') {
        $id_cargo = (int)($_POST['id_cargo'] ?? 0);
        
        if (!$id_cargo) {
            flash('ID de cargo no válido', 'danger');
            header('Location: cargos.php');
            exit;
        }
        
        try {
            // Verificar si el cargo está siendo usado por algún empleado
            $stmt = $pdo->prepare("
                SELECT COUNT(*) as count 
                FROM Empleado 
                WHERE id_cargo = ? 
                AND activo = TRUE
            ");
            $stmt->execute([$id_cargo]);
            $result = $stmt->fetch();
            
            if ($result && $result['count'] > 0) {
                throw new Exception('No se puede eliminar el cargo porque está asignado a empleados activos');
            }
            
            // Verificar si es el cargo de Administrador (protección especial)
            $stmt = $pdo->prepare("SELECT nombre_cargo FROM Cargo WHERE id_cargo = ?");
            $stmt->execute([$id_cargo]);
            $cargo = $stmt->fetch();
            
            if ($cargo && $cargo['nombre_cargo'] === 'Administrador') {
                throw new Exception('No se puede eliminar el cargo de Administrador por seguridad del sistema');
            }
            
            $stmt = $pdo->prepare("DELETE FROM Cargo WHERE id_cargo = ?");
            $stmt->execute([$id_cargo]);
            
            flash('Cargo eliminado correctamente', 'success');
        } catch (Exception $e) {
            flash('Error al eliminar cargo: ' . $e->getMessage(), 'danger');
        }
        header('Location: cargos.php');
        exit;
    }
}

// Obtener todos los cargos
$cargos = $pdo->query("
    SELECT c.*, 
           (SELECT COUNT(*) FROM Empleado e WHERE e.id_cargo = c.id_cargo AND e.activo = TRUE) as empleados_activos,
           (SELECT COUNT(*) FROM Empleado e WHERE e.id_cargo = c.id_cargo) as total_empleados
    FROM Cargo c 
    ORDER BY c.nombre_cargo
")->fetchAll();

// Estadísticas
$stats = $pdo->query("
    SELECT 
        COUNT(*) as total_cargos,
        SUM((SELECT COUNT(*) FROM Empleado e WHERE e.id_cargo = c.id_cargo AND e.activo = TRUE) > 0) as cargos_en_uso
    FROM Cargo c
")->fetch();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Gestión de Cargos - Hotel GrandPalace</title>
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
        .cargo-admin { 
            background-color: #fff3cd; 
        }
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
            <h5>Gestión de Cargos</h5>
            <p class="lead">Administración del Personal</p>
            
            <ul class="nav-links">
                <li><a href="admin_dashboard.php"><i class="bi bi-house"></i> Dashboard</a></li>
                <li><a href="empleados.php"><i class="bi bi-people"></i> Empleados</a></li>
                <li><a href="cargos.php" class="active"><i class="bi bi-person-badge"></i> Cargos</a></li>
                <li><a href="habitaciones.php"><i class="bi bi-door-closed"></i> Habitaciones</a></li>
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
                <h3><i class="bi bi-person-badge"></i> Gestión de Cargos</h3>
                <button type="button" class="btn btn-primary-custom" data-bs-toggle="modal" data-bs-target="#crearCargoModal">
                    <i class="bi bi-plus-circle"></i> Nuevo Cargo
                </button>
            </div>

            <?php if ($m = get_flash()): ?>
                <?= $m ?>
            <?php endif; ?>

            <!-- Estadísticas -->
            <div class="row mb-4">
                <div class="col-md-4">
                    <div class="card text-white bg-primary stat-card">
                        <div class="card-body">
                            <h5 class="card-title">Total Cargos</h5>
                            <p class="card-text display-6"><?= $stats['total_cargos'] ?? 0 ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card text-white bg-success stat-card">
                        <div class="card-body">
                            <h5 class="card-title">En Uso</h5>
                            <p class="card-text display-6"><?= $stats['cargos_en_uso'] ?? 0 ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card text-white bg-info stat-card">
                        <div class="card-body">
                            <h5 class="card-title">Disponibles</h5>
                            <p class="card-text display-6"><?= ($stats['total_cargos'] ?? 0) - ($stats['cargos_en_uso'] ?? 0) ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Nombre del Cargo</th>
                            <th>Función/Descripción</th>
                            <th>Empleados Activos</th>
                            <th>Total Empleados</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($cargos)): ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">
                                    No hay cargos registrados
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach($cargos as $c): ?>
                            <tr class="<?= $c['nombre_cargo'] === 'Administrador' ? 'cargo-admin' : '' ?>">
                                <td><strong>#<?= $c['id_cargo'] ?></strong></td>
                                <td>
                                    <strong><?= htmlspecialchars($c['nombre_cargo']) ?></strong>
                                    <?php if ($c['nombre_cargo'] === 'Administrador'): ?>
                                        <span class="badge bg-warning">Sistema</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($c['funcion']): ?>
                                        <?= htmlspecialchars($c['funcion']) ?>
                                    <?php else: ?>
                                        <span class="text-muted">Sin descripción</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($c['empleados_activos'] > 0): ?>
                                        <span class="badge bg-success"><?= $c['empleados_activos'] ?> activo(s)</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">0 activos</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-info"><?= $c['total_empleados'] ?> total</span>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm" role="group">
                                        <button type="button" class="btn btn-warning" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#editarCargoModal"
                                                onclick="cargarDatosEdicion(
                                                    '<?= $c['id_cargo'] ?>',
                                                    '<?= htmlspecialchars($c['nombre_cargo']) ?>',
                                                    '<?= htmlspecialchars($c['funcion']) ?>'
                                                )">
                                            <i class="bi bi-pencil"></i> Editar
                                        </button>
                                        
                                        <button type="button" class="btn btn-danger" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#eliminarCargoModal"
                                                onclick="cargarDatosEliminacion(
                                                    '<?= $c['id_cargo'] ?>',
                                                    '<?= htmlspecialchars($c['nombre_cargo']) ?>',
                                                    '<?= $c['empleados_activos'] ?>',
                                                    '<?= $c['total_empleados'] ?>',
                                                    '<?= $c['nombre_cargo'] === 'Administrador' ? 'true' : 'false' ?>'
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
    <div class="modal fade" id="crearCargoModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="post">
                    <div class="modal-header">
                        <h5 class="modal-title">Crear Nuevo Cargo</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="create">
                        <div class="mb-3">
                            <label for="nombre_cargo" class="form-label">Nombre del Cargo *</label>
                            <input type="text" class="form-control" id="nombre_cargo" name="nombre_cargo" required 
                                   placeholder="Ej: Recepcionista, Limpieza, Gerente...">
                            <div class="form-text">El nombre debe ser único en el sistema.</div>
                        </div>
                        <div class="mb-3">
                            <label for="funcion" class="form-label">Función/Descripción</label>
                            <textarea class="form-control" id="funcion" name="funcion" rows="3" 
                                      placeholder="Describa las responsabilidades y funciones de este cargo..."></textarea>
                            <div class="form-text">Opcional, pero recomendado para claridad.</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary-custom">Crear Cargo</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editarCargoModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="post">
                    <div class="modal-header">
                        <h5 class="modal-title">Editar Cargo</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="id_cargo" id="id_cargo_edit">
                        <div class="mb-3">
                            <label for="nombre_cargo_edit" class="form-label">Nombre del Cargo *</label>
                            <input type="text" class="form-control" id="nombre_cargo_edit" name="nombre_cargo" required>
                        </div>
                        <div class="mb-3">
                            <label for="funcion_edit" class="form-label">Función/Descripción</label>
                            <textarea class="form-control" id="funcion_edit" name="funcion" rows="3"></textarea>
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

    <div class="modal fade" id="eliminarCargoModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="post">
                    <div class="modal-header">
                        <h5 class="modal-title">Confirmar Eliminación</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id_cargo" id="id_cargo_delete">
                        <div class="alert alert-warning">
                            <h6><i class="bi bi-exclamation-triangle"></i> ¿Está seguro de eliminar este cargo?</h6>
                            <p class="mb-1"><strong>Cargo:</strong> <span id="nombre_cargo_delete"></span></p>
                            <p class="mb-1"><strong>Empleados activos:</strong> <span id="empleados_activos_delete"></span></p>
                            <p class="mb-0"><strong>Total empleados:</strong> <span id="total_empleados_delete"></span></p>
                        </div>
                        <div class="alert alert-danger" id="alerta_empleados_activos" style="display: none;">
                            <strong>¡Atención!</strong> Este cargo tiene empleados activos y no puede ser eliminado.
                            Debe reasignar o desactivar a los empleados primero.
                        </div>
                        <div class="alert alert-danger" id="alerta_admin_principal" style="display: none;">
                            <strong>¡Atención!</strong> Este es el cargo de Administrador y no puede ser eliminado por seguridad del sistema.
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
        function cargarDatosEdicion(id, nombre, funcion) {
            document.getElementById('id_cargo_edit').value = id;
            document.getElementById('nombre_cargo_edit').value = nombre;
            document.getElementById('funcion_edit').value = funcion;
        }
        
        function cargarDatosEliminacion(id, nombre, empleadosActivos, totalEmpleados, esAdmin) {
            document.getElementById('id_cargo_delete').value = id;
            document.getElementById('nombre_cargo_delete').textContent = nombre;
            document.getElementById('empleados_activos_delete').textContent = empleadosActivos;
            document.getElementById('total_empleados_delete').textContent = totalEmpleados;
            
            const alertaEmpleados = document.getElementById('alerta_empleados_activos');
            const alertaAdmin = document.getElementById('alerta_admin_principal');
            const btnEliminar = document.getElementById('btn_confirmar_eliminar');
            
            if (esAdmin === 'true') {
                alertaAdmin.style.display = 'block';
                alertaEmpleados.style.display = 'none';
                btnEliminar.disabled = true;
                btnEliminar.classList.add('disabled');
            } else if (parseInt(empleadosActivos) > 0) {
                alertaEmpleados.style.display = 'block';
                alertaAdmin.style.display = 'none';
                btnEliminar.disabled = true;
                btnEliminar.classList.add('disabled');
            } else {
                alertaEmpleados.style.display = 'none';
                alertaAdmin.style.display = 'none';
                btnEliminar.disabled = false;
                btnEliminar.classList.remove('disabled');
            }
        }
    </script>
</body>
</html>