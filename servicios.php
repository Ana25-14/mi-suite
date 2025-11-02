<?php
require 'functions.php';
require_role('admin');

// Procesar formularios
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        if ($action === 'create') {
            $nombre = trim($_POST['nombre_servicio']);
            $precio = (float)$_POST['precio'];
            
            // Validaciones
            if (empty($nombre)) {
                throw new Exception('El nombre del servicio es requerido');
            }
            if ($precio < 0) {
                throw new Exception('El precio no puede ser negativo');
            }
            
            $stmt = $pdo->prepare("INSERT INTO Servicio (nombre_servicio, precio) VALUES (?, ?)");
            $stmt->execute([$nombre, $precio]);
            
            flash('Servicio creado exitosamente', 'success');
            header('Location: servicios.php');
            exit;
        }
        
        if ($action === 'update') {
            $id = (int)$_POST['id'];
            $nombre = trim($_POST['nombre_servicio']);
            $precio = (float)$_POST['precio'];
            
            // Validaciones
            if (empty($nombre)) {
                throw new Exception('El nombre del servicio es requerido');
            }
            if ($precio < 0) {
                throw new Exception('El precio no puede ser negativo');
            }
            
            $stmt = $pdo->prepare("UPDATE Servicio SET nombre_servicio = ?, precio = ? WHERE id_servicio = ?");
            $stmt->execute([$nombre, $precio, $id]);
            
            flash('Servicio actualizado exitosamente', 'success');
            header('Location: servicios.php');
            exit;
        }
        
        if ($action === 'delete') {
            $id = (int)$_POST['id'];
            
            // Verificar si el servicio existe antes de eliminar
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM Servicio WHERE id_servicio = ?");
            $stmt->execute([$id]);
            $exists = $stmt->fetchColumn();
            
            if (!$exists) {
                throw new Exception('El servicio no existe');
            }
            
            $stmt = $pdo->prepare("DELETE FROM Servicio WHERE id_servicio = ?");
            $stmt->execute([$id]);
            
            flash('Servicio eliminado exitosamente', 'success');
            header('Location: servicios.php');
            exit;
        }
    } catch (Exception $e) {
        flash($e->getMessage(), 'danger');
        header('Location: servicios.php');
        exit;
    }
}

// Obtener servicios
try {
    $servicios = $pdo->query("SELECT * FROM Servicio ORDER BY id_servicio DESC")->fetchAll();
} catch (Exception $e) {
    flash('Error al cargar los servicios: ' . $e->getMessage(), 'danger');
    $servicios = [];
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Gestión de Servicios - Hotel GrandPalace</title>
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
        .card-custom {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .price-badge {
            font-size: 0.9em;
            background-color: #198754;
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
            <h5>Gestión de Servicios</h5>
            <p class="lead">Servicios Adicionales</p>
            
            <ul class="nav-links">
                <li><a href="admin_dashboard.php"><i class="bi bi-house"></i> Dashboard</a></li>
                <li><a href="empleados.php"><i class="bi bi-people"></i> Empleados</a></li>
                <li><a href="cargos.php"><i class="bi bi-person-badge"></i> Cargos</a></li>
                <li><a href="habitaciones.php"><i class="bi bi-door-closed"></i> Habitaciones</a></li>
                <li><a href="productos.php"><i class="bi bi-box-seam"></i> Productos</a></li>
                <li><a href="servicios.php" class="active"><i class="bi bi-tools"></i> Servicios</a></li>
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
                    <i class="bi bi-tools"></i> Gestión de Servicios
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

            <!-- Card de Servicios -->
            <div class="card card-custom">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Lista de Servicios</h5>
                    <button class="btn btn-primary-custom" data-bs-toggle="modal" data-bs-target="#crearServicioModal">
                        <i class="bi bi-plus-circle"></i> Nuevo Servicio
                    </button>
                </div>
                <div class="card-body">
                    <?php if (empty($servicios)): ?>
                        <div class="text-center py-4">
                            <i class="bi bi-tools display-1 text-muted"></i>
                            <p class="text-muted mt-3">No hay servicios registrados</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th>ID</th>
                                        <th>Nombre del Servicio</th>
                                        <th>Precio</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($servicios as $servicio): ?>
                                        <tr>
                                            <td><?= $servicio['id_servicio'] ?></td>
                                            <td><?= htmlspecialchars($servicio['nombre_servicio']) ?></td>
                                            <td>
                                                <span class="badge price-badge">
                                                    $<?= number_format($servicio['precio'], 2) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <button class="btn btn-outline-primary" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#editarServicioModal<?= $servicio['id_servicio'] ?>">
                                                        <i class="bi bi-pencil"></i> Editar
                                                    </button>
                                                    <button class="btn btn-outline-danger" 
                                                            onclick="confirmarEliminacion(<?= $servicio['id_servicio'] ?>, '<?= htmlspecialchars($servicio['nombre_servicio']) ?>')">
                                                        <i class="bi bi-trash"></i> Eliminar
                                                    </button>
                                                </div>

                                                <!-- Modal Editar -->
                                                <div class="modal fade" id="editarServicioModal<?= $servicio['id_servicio'] ?>" tabindex="-1">
                                                    <div class="modal-dialog">
                                                        <div class="modal-content">
                                                            <form method="post">
                                                                <div class="modal-header">
                                                                    <h5 class="modal-title">Editar Servicio</h5>
                                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                                </div>
                                                                <div class="modal-body">
                                                                    <input type="hidden" name="action" value="update">
                                                                    <input type="hidden" name="id" value="<?= $servicio['id_servicio'] ?>">
                                                                    
                                                                    <div class="mb-3">
                                                                        <label class="form-label">Nombre del Servicio *</label>
                                                                        <input type="text" name="nombre_servicio" 
                                                                               value="<?= htmlspecialchars($servicio['nombre_servicio']) ?>" 
                                                                               class="form-control" required>
                                                                    </div>
                                                                    
                                                                    <div class="mb-3">
                                                                        <label class="form-label">Precio *</label>
                                                                        <div class="input-group">
                                                                            <span class="input-group-text">$</span>
                                                                            <input type="number" name="precio" 
                                                                                   value="<?= $servicio['precio'] ?>" 
                                                                                   class="form-control" step="0.01" min="0" required>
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

    <!-- Modal Crear Servicio -->
    <div class="modal fade" id="crearServicioModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="post">
                    <div class="modal-header">
                        <h5 class="modal-title">Crear Nuevo Servicio</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="create">
                        
                        <div class="mb-3">
                            <label class="form-label">Nombre del Servicio *</label>
                            <input type="text" name="nombre_servicio" class="form-control" placeholder="Ingrese el nombre del servicio" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Precio *</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" name="precio" class="form-control" 
                                       placeholder="0.00" step="0.01" min="0" required>
                            </div>
                            <div class="form-text">Ingrese el precio del servicio</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary-custom">Crear Servicio</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Formulario Eliminar (oculto) -->
    <form id="formEliminar" method="post" style="display: none;">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" id="idEliminar">
    </form>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function confirmarEliminacion(id, nombre) {
            if (confirm(`¿Está seguro de que desea eliminar el servicio "${nombre}"?`)) {
                document.getElementById('idEliminar').value = id;
                document.getElementById('formEliminar').submit();
            }
        }

        // Auto-focus en el primer campo del modal al abrirlo
        document.addEventListener('DOMContentLoaded', function() {
            const crearModal = document.getElementById('crearServicioModal');
            if (crearModal) {
                crearModal.addEventListener('shown.bs.modal', function() {
                    const input = this.querySelector('input[name="nombre_servicio"]');
                    if (input) input.focus();
                });
            }
        });
    </script>
</body>
</html>