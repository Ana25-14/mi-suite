<?php
require 'functions.php';
require_role('admin');

// Manejar todas las acciones CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        $nombre = trim($_POST['nombre'] ?? '');
        $documento = trim($_POST['documento'] ?? '');
        $telefono = trim($_POST['telefono'] ?? '');
        $correo = trim($_POST['correo'] ?? '');
        $usuario = trim($_POST['usuario'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $id_cargo = (int)($_POST['id_cargo'] ?? 0);
        
        if (!$nombre || !$documento || !$usuario || !$password || !$id_cargo) {
            flash('Todos los campos obligatorios deben ser llenados', 'danger');
            header('Location: empleados.php');
            exit;
        }
        
        try {
            $pdo->beginTransaction();
            
            // Verificar si ya existe una persona con ese documento
            $stmt = $pdo->prepare("SELECT id_persona FROM Persona WHERE documento = ?");
            $stmt->execute([$documento]);
            if ($stmt->fetch()) {
                throw new Exception('Ya existe una persona con ese documento');
            }
            
            // Verificar si ya existe un empleado con ese usuario
            $stmt = $pdo->prepare("SELECT id_empleado FROM Empleado WHERE usuario_emp = ?");
            $stmt->execute([$usuario]);
            if ($stmt->fetch()) {
                throw new Exception('Ya existe un empleado con ese usuario');
            }
            
            // Crear persona
            $stmt = $pdo->prepare("INSERT INTO Persona (nombre, documento, telefono, correo) VALUES (?, ?, ?, ?)");
            $stmt->execute([$nombre, $documento, $telefono, $correo]);
            $id_persona = $pdo->lastInsertId();
            
            // Crear empleado (sin hash por ahora)
            $stmt = $pdo->prepare("INSERT INTO Empleado (id_persona, id_cargo, usuario_emp, contrasena_emp) VALUES (?, ?, ?, ?)");
            $stmt->execute([$id_persona, $id_cargo, $usuario, $password]);
            
            $pdo->commit();
            flash('Empleado creado correctamente', 'success');
        } catch (Exception $e) {
            $pdo->rollBack();
            flash('Error al crear empleado: ' . $e->getMessage(), 'danger');
        }
        header('Location: empleados.php');
        exit;
    }
    
    if ($action === 'update') {
        $id_empleado = (int)($_POST['id_empleado'] ?? 0);
        $nombre = trim($_POST['nombre'] ?? '');
        $documento = trim($_POST['documento'] ?? '');
        $telefono = trim($_POST['telefono'] ?? '');
        $correo = trim($_POST['correo'] ?? '');
        $usuario = trim($_POST['usuario'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $id_cargo = (int)($_POST['id_cargo'] ?? 0);
        
        if (!$id_empleado || !$nombre || !$documento || !$usuario || !$id_cargo) {
            flash('Todos los campos obligatorios deben ser llenados', 'danger');
            header('Location: empleados.php');
            exit;
        }
        
        try {
            $pdo->beginTransaction();
            
            // Obtener id_persona del empleado
            $stmt = $pdo->prepare("SELECT id_persona FROM Empleado WHERE id_empleado = ?");
            $stmt->execute([$id_empleado]);
            $empleado = $stmt->fetch();
            
            if (!$empleado) {
                throw new Exception('Empleado no encontrado');
            }
            
            $id_persona = $empleado['id_persona'];
            
            // Verificar si ya existe otra persona con ese documento
            $stmt = $pdo->prepare("SELECT id_persona FROM Persona WHERE documento = ? AND id_persona != ?");
            $stmt->execute([$documento, $id_persona]);
            if ($stmt->fetch()) {
                throw new Exception('Ya existe otra persona con ese documento');
            }
            
            // Verificar si ya existe otro empleado con ese usuario
            $stmt = $pdo->prepare("SELECT id_empleado FROM Empleado WHERE usuario_emp = ? AND id_empleado != ?");
            $stmt->execute([$usuario, $id_empleado]);
            if ($stmt->fetch()) {
                throw new Exception('Ya existe otro empleado con ese usuario');
            }
            
            // Actualizar persona
            $stmt = $pdo->prepare("UPDATE Persona SET nombre = ?, documento = ?, telefono = ?, correo = ? WHERE id_persona = ?");
            $stmt->execute([$nombre, $documento, $telefono, $correo, $id_persona]);
            
            // Actualizar empleado
            if (!empty($password)) {
                $stmt = $pdo->prepare("UPDATE Empleado SET id_cargo = ?, usuario_emp = ?, contrasena_emp = ? WHERE id_empleado = ?");
                $stmt->execute([$id_cargo, $usuario, $password, $id_empleado]);
            } else {
                $stmt = $pdo->prepare("UPDATE Empleado SET id_cargo = ?, usuario_emp = ? WHERE id_empleado = ?");
                $stmt->execute([$id_cargo, $usuario, $id_empleado]);
            }
            
            $pdo->commit();
            flash('Empleado actualizado correctamente', 'success');
        } catch (Exception $e) {
            $pdo->rollBack();
            flash('Error al actualizar empleado: ' . $e->getMessage(), 'danger');
        }
        header('Location: empleados.php');
        exit;
    }
    
    if ($action === 'delete') {
        $id_empleado = (int)($_POST['id_empleado'] ?? 0);
        
        if (!$id_empleado) {
            flash('ID de empleado no válido', 'danger');
            header('Location: empleados.php');
            exit;
        }
        
        try {
            // Verificar si es el administrador principal (Daniel Arias)
            $stmt = $pdo->prepare("
                SELECT p.nombre 
                FROM Empleado e 
                JOIN Persona p ON e.id_persona = p.id_persona 
                WHERE e.id_empleado = ?
            ");
            $stmt->execute([$id_empleado]);
            $empleado = $stmt->fetch();
            
            if ($empleado && $empleado['nombre'] === 'Daniel Arias') {
                throw new Exception('No se puede eliminar al administrador principal del sistema');
            }
            
            // Desactivar empleado (no eliminar)
            $stmt = $pdo->prepare("UPDATE Empleado SET activo = FALSE WHERE id_empleado = ?");
            $stmt->execute([$id_empleado]);
            
            flash('Empleado eliminado correctamente', 'success');
        } catch (Exception $e) {
            flash('Error al eliminar empleado: ' . $e->getMessage(), 'danger');
        }
        header('Location: empleados.php');
        exit;
    }
    
    if ($action === 'reactivar') {
        $id_empleado = (int)($_POST['id_empleado'] ?? 0);
        
        if (!$id_empleado) {
            flash('ID de empleado no válido', 'danger');
            header('Location: empleados.php');
            exit;
        }
        
        try {
            $stmt = $pdo->prepare("UPDATE Empleado SET activo = TRUE WHERE id_empleado = ?");
            $stmt->execute([$id_empleado]);
            
            flash('Empleado reactivado correctamente', 'success');
        } catch (Exception $e) {
            flash('Error al reactivar empleado: ' . $e->getMessage(), 'danger');
        }
        header('Location: empleados.php');
        exit;
    }
}

// Obtener filtro de estado
$filtro_estado = $_GET['estado'] ?? 'activos';
$where_condition = "e.activo = TRUE";

if ($filtro_estado === 'inactivos') {
    $where_condition = "e.activo = FALSE";
} elseif ($filtro_estado === 'todos') {
    $where_condition = "1=1";
}

// Inicializar variables para evitar errores
$empleados = [];
$cargos = [];
$stats = ['total' => 0, 'activos' => 0, 'inactivos' => 0];

try {
    // Obtener todos los empleados según el filtro
    $empleados = $pdo->query("
        SELECT e.*, p.nombre, p.documento, p.telefono, p.correo, c.nombre_cargo, c.funcion
        FROM Empleado e
        JOIN Persona p ON e.id_persona = p.id_persona
        JOIN Cargo c ON e.id_cargo = c.id_cargo
        WHERE $where_condition
        ORDER BY p.nombre
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Obtener cargos para los selects
    $cargos = $pdo->query("SELECT * FROM Cargo ORDER BY nombre_cargo")->fetchAll(PDO::FETCH_ASSOC);

    // Estadísticas
    $stats_result = $pdo->query("
        SELECT 
            COUNT(*) as total,
            SUM(e.activo = TRUE) as activos,
            SUM(e.activo = FALSE) as inactivos
        FROM Empleado e
    ")->fetch(PDO::FETCH_ASSOC);
    
    if ($stats_result) {
        $stats = $stats_result;
    }
    
} catch (Exception $e) {
    // Mostrar error detallado para debugging
    error_log("Error al cargar datos en empleados.php: " . $e->getMessage());
    flash('Error al cargar datos: ' . $e->getMessage(), 'danger');
}

// Debug: Verificar datos cargados
error_log("Empleados encontrados: " . count($empleados));
error_log("Cargos encontrados: " . count($cargos));
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Gestión de Empleados - Hotel GrandPalace</title>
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
        h3, h5, h6 {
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
        .modal-header {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            border-radius: 10px 10px 0 0;
        }
        .alert-custom {
            border-radius: 10px;
            border: none;
        }
        .filter-btn {
            border-radius: 8px;
            padding: 8px 16px;
            font-weight: 500;
            transition: all 0.3s;
        }
        .filter-btn:hover {
            transform: translateY(-1px);
        }
        .table-hover tbody tr:hover { 
            background-color: rgba(102, 126, 234, 0.1); 
            transform: scale(1.01);
            transition: all 0.2s;
        }
        .badge-admin { 
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
            color: white;
        }
        .badge-empleado { 
            background: linear-gradient(135deg, #0d6efd 0%, #0b5ed7 100%);
            color: white;
        }
        .stats-card {
            border-radius: 10px;
            border: none;
            color: white;
            transition: all 0.3s;
        }
        .stats-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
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
                    <i class="bi bi-people me-2"></i>Gestión de Empleados
                </a>
                <div class="d-flex ms-auto">
                    <span class="navbar-text me-3">
                        <i class="bi bi-person-circle me-1"></i><?=htmlspecialchars($_SESSION['nombre'])?>
                    </span>
                    <a href="admin_dashboard.php" class="btn btn-outline-light">
                        <i class="bi bi-arrow-left me-1"></i>Volver al Dashboard
                    </a>
                </div>
            </div>
        </nav>

        <div class="content-area">
            <?php if ($m = get_flash()): ?>
                <?= $m ?>
            <?php endif; ?>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3><i class="bi bi-people me-2"></i>Gestión de Empleados</h3>
                <button type="button" class="btn btn-primary-custom" data-bs-toggle="modal" data-bs-target="#crearEmpleadoModal">
                    <i class="bi bi-plus-circle me-1"></i>Nuevo Empleado
                </button>
            </div>

            <!-- Estadísticas -->
            <div class="row mb-4">
                <div class="col-md-4 mb-3">
                    <div class="card stats-card text-white" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                        <div class="card-body text-center">
                            <i class="bi bi-people display-6 mb-2"></i>
                            <h5 class="card-title">Total</h5>
                            <p class="card-text display-6 fw-bold"><?= $stats['total'] ?? 0 ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <div class="card stats-card text-white bg-success">
                        <div class="card-body text-center">
                            <i class="bi bi-check-circle display-6 mb-2"></i>
                            <h5 class="card-title">Activos</h5>
                            <p class="card-text display-6 fw-bold"><?= $stats['activos'] ?? 0 ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <div class="card stats-card text-white bg-warning">
                        <div class="card-body text-center">
                            <i class="bi bi-pause-circle display-6 mb-2"></i>
                            <h5 class="card-title">Inactivos</h5>
                            <p class="card-text display-6 fw-bold"><?= $stats['inactivos'] ?? 0 ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filtros -->
            <div class="card card-custom mb-4">
                <div class="card-body">
                    <h5 class="card-title mb-3"><i class="bi bi-funnel me-2"></i>Filtrar Empleados</h5>
                    <div class="btn-group" role="group">
                        <a href="empleados.php?estado=activos" class="btn filter-btn <?= $filtro_estado === 'activos' ? 'btn-primary' : 'btn-outline-primary' ?>">
                            <i class="bi bi-check-circle me-1"></i>Activos (<?= $stats['activos'] ?? 0 ?>)
                        </a>
                        <a href="empleados.php?estado=inactivos" class="btn filter-btn <?= $filtro_estado === 'inactivos' ? 'btn-warning' : 'btn-outline-warning' ?>">
                            <i class="bi bi-pause-circle me-1"></i>Inactivos (<?= $stats['inactivos'] ?? 0 ?>)
                        </a>
                        <a href="empleados.php?estado=todos" class="btn filter-btn <?= $filtro_estado === 'todos' ? 'btn-secondary' : 'btn-outline-secondary' ?>">
                            <i class="bi bi-people me-1"></i>Todos (<?= $stats['total'] ?? 0 ?>)
                        </a>
                    </div>
                    <div class="mt-3 text-muted">
                        <i class="bi bi-info-circle me-1"></i>Mostrando <?= count($empleados) ?> empleado(s)
                    </div>
                </div>
            </div>

            <!-- Tabla de empleados -->
            <div class="card card-custom">
                <div class="card-body">
                    <h5 class="card-title mb-3"><i class="bi bi-list-check me-2"></i>Lista de Empleados</h5>
                    <div class="table-responsive">
                        <table class="table table-custom table-hover">
                            <thead>
                                <tr>
                                    <th><i class="bi bi-hash me-1"></i>ID</th>
                                    <th><i class="bi bi-person me-1"></i>Nombre</th>
                                    <th><i class="bi bi-card-text me-1"></i>Documento</th>
                                    <th><i class="bi bi-telephone me-1"></i>Contacto</th>
                                    <th><i class="bi bi-person-badge me-1"></i>Usuario</th>
                                    <th><i class="bi bi-briefcase me-1"></i>Cargo</th>
                                    <th><i class="bi bi-info-circle me-1"></i>Estado</th>
                                    <th><i class="bi bi-gear me-1"></i>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($empleados)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center text-muted py-4">
                                            <i class="bi bi-people display-4 d-block mb-2"></i>
                                            No hay empleados <?= $filtro_estado === 'activos' ? 'activos' : ($filtro_estado === 'inactivos' ? 'inactivos' : '') ?>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach($empleados as $e): ?>
                                    <tr>
                                        <td><strong>#<?= $e['id_empleado'] ?></strong></td>
                                        <td>
                                            <strong><?= htmlspecialchars($e['nombre']) ?></strong>
                                            <?php if ($e['nombre'] === 'Daniel Arias'): ?>
                                                <span class="badge badge-custom badge-admin">
                                                    <i class="bi bi-shield-check me-1"></i>Admin Principal
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td><code><?= htmlspecialchars($e['documento']) ?></code></td>
                                        <td>
                                            <div><i class="bi bi-telephone me-1"></i><?= htmlspecialchars($e['telefono'] ?? 'N/A') ?></div>
                                            <div class="text-muted small"><i class="bi bi-envelope me-1"></i><?= htmlspecialchars($e['correo'] ?? 'N/A') ?></div>
                                        </td>
                                        <td>
                                            <code><?= htmlspecialchars($e['usuario_emp']) ?></code>
                                        </td>
                                        <td>
                                            <div class="fw-bold"><?= htmlspecialchars($e['nombre_cargo']) ?></div>
                                            <div class="text-muted small"><?= htmlspecialchars($e['funcion'] ?? '') ?></div>
                                        </td>
                                        <td>
                                            <?php if ($e['activo']): ?>
                                                <span class="badge badge-custom bg-success">
                                                    <i class="bi bi-check-circle me-1"></i>Activo
                                                </span>
                                            <?php else: ?>
                                                <span class="badge badge-custom bg-danger">
                                                    <i class="bi bi-x-circle me-1"></i>Inactivo
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="btn-group-vertical btn-group-sm" role="group">
                                                <!-- Botón Editar -->
                                                <button type="button" class="btn btn-warning mb-1" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#editarEmpleadoModal"
                                                        onclick="cargarDatosEdicion(
                                                            '<?= $e['id_empleado'] ?>',
                                                            '<?= htmlspecialchars($e['nombre']) ?>',
                                                            '<?= htmlspecialchars($e['documento']) ?>',
                                                            '<?= htmlspecialchars($e['telefono'] ?? '') ?>',
                                                            '<?= htmlspecialchars($e['correo'] ?? '') ?>',
                                                            '<?= htmlspecialchars($e['usuario_emp']) ?>',
                                                            '<?= $e['id_cargo'] ?>'
                                                        )">
                                                    <i class="bi bi-pencil me-1"></i>Editar
                                                </button>
                                                
                                                <?php if ($e['activo']): ?>
                                                    <!-- Botón Desactivar -->
                                                    <button type="button" class="btn btn-danger" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#eliminarEmpleadoModal"
                                                            onclick="cargarDatosEliminacion(
                                                                '<?= $e['id_empleado'] ?>',
                                                                '<?= htmlspecialchars($e['nombre']) ?>',
                                                                '<?= htmlspecialchars($e['nombre_cargo']) ?>',
                                                                '<?= $e['nombre'] === 'Daniel Arias' ? 'true' : 'false' ?>'
                                                            )">
                                                        <i class="bi bi-person-dash me-1"></i>Desactivar
                                                    </button>
                                                <?php else: ?>
                                                    <!-- Botón Reactivar -->
                                                    <form method="post" class="d-inline">
                                                        <input type="hidden" name="action" value="reactivar">
                                                        <input type="hidden" name="id_empleado" value="<?= $e['id_empleado'] ?>">
                                                        <button type="submit" class="btn btn-success" 
                                                                onclick="return confirm('¿Reactivar a <?= htmlspecialchars($e['nombre']) ?>?')">
                                                            <i class="bi bi-person-check me-1"></i>Reactivar
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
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
        </div>
    </div>

    <!-- Modal para crear empleado -->
    <div class="modal fade" id="crearEmpleadoModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="post">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-person-plus me-2"></i>Crear Nuevo Empleado</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="create">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <h6><i class="bi bi-person me-2"></i>Información Personal</h6>
                                <div class="mb-3">
                                    <label for="nombre" class="form-label">Nombre Completo *</label>
                                    <input type="text" class="form-control form-control-custom" id="nombre" name="nombre" required>
                                </div>
                                <div class="mb-3">
                                    <label for="documento" class="form-label">Documento *</label>
                                    <input type="text" class="form-control form-control-custom" id="documento" name="documento" required>
                                </div>
                                <div class="mb-3">
                                    <label for="telefono" class="form-label">Teléfono</label>
                                    <input type="text" class="form-control form-control-custom" id="telefono" name="telefono">
                                </div>
                                <div class="mb-3">
                                    <label for="correo" class="form-label">Correo Electrónico</label>
                                    <input type="email" class="form-control form-control-custom" id="correo" name="correo">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <h6><i class="bi bi-person-badge me-2"></i>Información de Cuenta</h6>
                                <div class="mb-3">
                                    <label for="usuario" class="form-label">Usuario *</label>
                                    <input type="text" class="form-control form-control-custom" id="usuario" name="usuario" required>
                                    <div class="form-text">Nombre de usuario para acceder al sistema.</div>
                                </div>
                                <div class="mb-3">
                                    <label for="password" class="form-label">Contraseña *</label>
                                    <input type="password" class="form-control form-control-custom" id="password" name="password" required>
                                    <div class="form-text">Mínimo 6 caracteres.</div>
                                </div>
                                <div class="mb-3">
                                    <label for="id_cargo" class="form-label">Cargo *</label>
                                    <select class="form-control form-control-custom" id="id_cargo" name="id_cargo" required>
                                        <option value="">Seleccionar cargo...</option>
                                        <?php if (!empty($cargos)): ?>
                                            <?php foreach($cargos as $c): ?>
                                                <option value="<?= $c['id_cargo'] ?>"><?= htmlspecialchars($c['nombre_cargo']) ?></option>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <option value="">No hay cargos disponibles</option>
                                        <?php endif; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary-custom">Crear Empleado</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal para editar empleado -->
    <div class="modal fade" id="editarEmpleadoModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="post">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-person-check me-2"></i>Editar Empleado</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="id_empleado" id="id_empleado_edit">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <h6><i class="bi bi-person me-2"></i>Información Personal</h6>
                                <div class="mb-3">
                                    <label for="nombre_edit" class="form-label">Nombre Completo *</label>
                                    <input type="text" class="form-control form-control-custom" id="nombre_edit" name="nombre" required>
                                </div>
                                <div class="mb-3">
                                    <label for="documento_edit" class="form-label">Documento *</label>
                                    <input type="text" class="form-control form-control-custom" id="documento_edit" name="documento" required>
                                </div>
                                <div class="mb-3">
                                    <label for="telefono_edit" class="form-label">Teléfono</label>
                                    <input type="text" class="form-control form-control-custom" id="telefono_edit" name="telefono">
                                </div>
                                <div class="mb-3">
                                    <label for="correo_edit" class="form-label">Correo Electrónico</label>
                                    <input type="email" class="form-control form-control-custom" id="correo_edit" name="correo">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <h6><i class="bi bi-person-badge me-2"></i>Información de Cuenta</h6>
                                <div class="mb-3">
                                    <label for="usuario_edit" class="form-label">Usuario *</label>
                                    <input type="text" class="form-control form-control-custom" id="usuario_edit" name="usuario" required>
                                </div>
                                <div class="mb-3">
                                    <label for="password_edit" class="form-label">Contraseña</label>
                                    <input type="password" class="form-control form-control-custom" id="password_edit" name="password">
                                    <div class="form-text">Dejar en blanco para mantener la contraseña actual.</div>
                                </div>
                                <div class="mb-3">
                                    <label for="id_cargo_edit" class="form-label">Cargo *</label>
                                    <select class="form-control form-control-custom" id="id_cargo_edit" name="id_cargo" required>
                                        <?php if (!empty($cargos)): ?>
                                            <?php foreach($cargos as $c): ?>
                                                <option value="<?= $c['id_cargo'] ?>"><?= htmlspecialchars($c['nombre_cargo']) ?></option>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <option value="">No hay cargos disponibles</option>
                                        <?php endif; ?>
                                    </select>
                                </div>
                            </div>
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

    <!-- Modal para eliminar empleado -->
    <div class="modal fade" id="eliminarEmpleadoModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="post">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-exclamation-triangle me-2"></i>Confirmar Desactivación</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id_empleado" id="id_empleado_delete">
                        <div class="alert alert-warning alert-custom">
                            <h6><i class="bi bi-exclamation-triangle me-2"></i>¿Está seguro de desactivar este empleado?</h6>
                            <p class="mb-2"><strong>Empleado:</strong> <span id="nombre_empleado_delete"></span></p>
                            <p class="mb-0"><strong>Cargo:</strong> <span id="cargo_empleado_delete"></span></p>
                        </div>
                        <div class="alert alert-danger alert-custom" id="alerta_admin_principal" style="display: none;">
                            <i class="bi bi-shield-exclamation me-2"></i>
                            <strong>¡Atención!</strong> Este es el administrador principal del sistema y no puede ser desactivado.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-danger" id="btn_confirmar_eliminar">Desactivar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function cargarDatosEdicion(id, nombre, documento, telefono, correo, usuario, idCargo) {
            document.getElementById('id_empleado_edit').value = id;
            document.getElementById('nombre_edit').value = nombre;
            document.getElementById('documento_edit').value = documento;
            document.getElementById('telefono_edit').value = telefono;
            document.getElementById('correo_edit').value = correo;
            document.getElementById('usuario_edit').value = usuario;
            document.getElementById('id_cargo_edit').value = idCargo;
        }
        
        function cargarDatosEliminacion(id, nombre, cargo, esAdminPrincipal) {
            document.getElementById('id_empleado_delete').value = id;
            document.getElementById('nombre_empleado_delete').textContent = nombre;
            document.getElementById('cargo_empleado_delete').textContent = cargo;
            
            const alertaAdmin = document.getElementById('alerta_admin_principal');
            const btnEliminar = document.getElementById('btn_confirmar_eliminar');
            
            if (esAdminPrincipal === 'true') {
                alertaAdmin.style.display = 'block';
                btnEliminar.disabled = true;
                btnEliminar.classList.add('disabled');
            } else {
                alertaAdmin.style.display = 'none';
                btnEliminar.disabled = false;
                btnEliminar.classList.remove('disabled');
            }
        }
        
        // Validación de formulario de creación
        document.addEventListener('DOMContentLoaded', function() {
            const formCrear = document.querySelector('form[action=""]');
            if (formCrear) {
                formCrear.addEventListener('submit', function(e) {
                    const password = document.getElementById('password').value;
                    if (password.length < 6) {
                        e.preventDefault();
                        alert('La contraseña debe tener al menos 6 caracteres');
                    }
                });
            }
        });
    </script>
</body>
</html>