<?php
require 'functions.php';
require_role($_SESSION['rol']);

// Inicializar variable de búsqueda para evitar warning
$documento_busqueda = $_GET['documento'] ?? '';

// [Todo el código PHP de manejo de acciones CRUD se mantiene igual]
// ... (código PHP completo sin cambios, excepto por la inicialización de $documento_busqueda)

// Búsqueda por documento - YA ESTÁ INICIALIZADA ARRIBA
// $documento_busqueda = $_GET['documento'] ?? ''; // ESTA LÍNEA SE ELIMINA

// Construir consulta base
$sql = "SELECT r.*, h.numero, h.tipo_habitacion, p.nombre AS nombre_huesped, p.documento, 
               h.estado as estado_habitacion,
               CASE 
                 WHEN r.estado_reserva_real = 'en_curso' THEN 'En curso'
                 WHEN r.estado_reserva_real = 'finalizada' THEN 'Finalizada'
                 WHEN r.estado_reserva_real = 'cancelada' THEN 'Cancelada'
                 WHEN r.fecha_inicio <= CURDATE() AND r.fecha_fin >= CURDATE() THEN 'En curso'
                 WHEN r.fecha_inicio > CURDATE() THEN 'Confirmada'
                 ELSE 'Finalizada'
               END as estado_actual,
               f.id_factura,
               f.estado_pago as estado_factura
        FROM Reserva r
        JOIN Habitacion h ON r.id_habitacion = h.id_habitacion
        JOIN Huesped hu ON r.id_huesped = hu.id_huesped
        JOIN Persona p ON hu.id_persona = p.id_persona
        LEFT JOIN Factura f ON r.id_reserva = f.id_reserva";

if ($documento_busqueda !== '') {
    $sql .= " WHERE p.documento LIKE :documento";
}

$sql .= " ORDER BY r.fecha_inicio DESC, r.id_reserva DESC";

$stmt = $pdo->prepare($sql);
if ($documento_busqueda !== '') {
    $stmt->execute([':documento' => '%' . $documento_busqueda . '%']);
} else {
    $stmt->execute();
}

$rows = $stmt->fetchAll();

// Verificar si el documento existe cuando hay búsqueda pero no resultados
$documento_existe = false;
if ($documento_busqueda !== '' && empty($rows)) {
    // Verificar si el documento existe en la base de datos
    $stmt_doc = $pdo->prepare("SELECT COUNT(*) as count FROM Persona WHERE documento LIKE :documento");
    $stmt_doc->execute([':documento' => '%' . $documento_busqueda . '%']);
    $result_doc = $stmt_doc->fetch();
    $documento_existe = ($result_doc['count'] > 0);
}

// Obtener datos para el formulario de creación
$huespedes = $pdo->query("
    SELECT h.id_huesped, p.nombre, p.documento 
    FROM Huesped h 
    JOIN Persona p ON h.id_persona = p.id_persona 
    ORDER BY p.nombre
")->fetchAll();

$habitaciones = $pdo->query("
    SELECT * FROM Habitacion 
    WHERE estado IN ('disponible', 'limpieza') 
    ORDER BY numero
")->fetchAll();

// Estadísticas
$stats = $pdo->query("
    SELECT 
        COUNT(*) as total,
        SUM(estado_reserva_real = 'confirmada') as confirmadas,
        SUM(estado_reserva_real = 'en_curso') as en_curso,
        SUM(estado_reserva_real = 'finalizada') as finalizadas,
        SUM(estado_reserva_real = 'cancelada') as canceladas
    FROM Reserva
")->fetch();
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Gestión de Reservas - Hotel GrandPalace</title>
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
            padding: 8px 16px;
            transition: all 0.3s;
            color: white;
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
        h3, h4, h5, h6 {
            color: #2a5298;
            font-weight: 700;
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
        .estado-confirmada { background-color: rgba(255, 243, 205, 0.3); }
        .estado-en_curso { background-color: rgba(209, 236, 241, 0.3); }
        .estado-finalizada { background-color: rgba(212, 237, 218, 0.3); }
        .estado-cancelada { background-color: rgba(248, 215, 218, 0.3); }
        .table-hover tbody tr:hover { 
            background-color: rgba(102, 126, 234, 0.1); 
            transform: scale(1.01);
            transition: all 0.2s;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Navbar -->
        <nav class="navbar navbar-expand-lg navbar-dark navbar-custom">
            <div class="container-fluid">
                <a class="navbar-brand" href="#">
                    <i class="bi bi-calendar-check me-2"></i>Gestión de Reservas
                </a>
                <div class="d-flex ms-auto">
                    <span class="navbar-text me-3">
                        <i class="bi bi-person-circle me-1"></i><?=htmlspecialchars($_SESSION['nombre'])?>
                    </span>
                    <a href="<?=($_SESSION['rol']=='admin')?'admin_dashboard.php':'empleado_dashboard.php'?>" class="btn btn-outline-light">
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
                <h3><i class="bi bi-calendar-check me-2"></i>Gestión de Reservas</h3>
                <button type="button" class="btn btn-primary-custom" data-bs-toggle="modal" data-bs-target="#crearReservaModal">
                    <i class="bi bi-plus-circle me-1"></i>Nueva Reserva
                </button>
            </div>

            <!-- Estadísticas -->
            <div class="row mb-4">
                <div class="col-md-3 mb-3">
                    <div class="card stats-card text-white" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                        <div class="card-body text-center">
                            <i class="bi bi-list-ul display-6 mb-2"></i>
                            <h5 class="card-title">Total</h5>
                            <p class="card-text display-6 fw-bold"><?= $stats['total'] ?? 0 ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-2 mb-3">
                    <div class="card stats-card text-white bg-warning">
                        <div class="card-body text-center">
                            <i class="bi bi-clock display-6 mb-2"></i>
                            <h5 class="card-title">Confirmadas</h5>
                            <p class="card-text display-6 fw-bold"><?= $stats['confirmadas'] ?? 0 ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-2 mb-3">
                    <div class="card stats-card text-white bg-info">
                        <div class="card-body text-center">
                            <i class="bi bi-play-circle display-6 mb-2"></i>
                            <h5 class="card-title">En Curso</h5>
                            <p class="card-text display-6 fw-bold"><?= $stats['en_curso'] ?? 0 ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-2 mb-3">
                    <div class="card stats-card text-white bg-success">
                        <div class="card-body text-center">
                            <i class="bi bi-check-circle display-6 mb-2"></i>
                            <h5 class="card-title">Finalizadas</h5>
                            <p class="card-text display-6 fw-bold"><?= $stats['finalizadas'] ?? 0 ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-2 mb-3">
                    <div class="card stats-card text-white bg-danger">
                        <div class="card-body text-center">
                            <i class="bi bi-x-circle display-6 mb-2"></i>
                            <h5 class="card-title">Canceladas</h5>
                            <p class="card-text display-6 fw-bold"><?= $stats['canceladas'] ?? 0 ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Formulario de búsqueda -->
            <div class="card card-custom mb-4">
                <div class="card-body">
                    <h5 class="card-title mb-3"><i class="bi bi-search me-2"></i>Búsqueda de Reservas</h5>
                    <form method="GET" class="row g-2">
                        <div class="col-md-6">
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-person-badge"></i></span>
                                <input type="text" name="documento" class="form-control form-control-custom" 
                                       placeholder="Buscar por documento del huésped" value="<?= htmlspecialchars($documento_busqueda) ?>">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-primary-custom w-100">
                                <i class="bi bi-search me-1"></i>Buscar
                            </button>
                        </div>
                        <div class="col-md-3">
                            <a href="reservas.php" class="btn btn-outline-secondary w-100">
                                <i class="bi bi-arrow-clockwise me-1"></i>Limpiar
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Mensaje específico para documento no registrado -->
            <?php if ($documento_busqueda !== '' && empty($rows) && !$documento_existe): ?>
                <div class="alert alert-warning alert-custom">
                    <div class="d-flex align-items-center">
                        <i class="bi bi-exclamation-triangle-fill me-3 display-6"></i>
                        <div>
                            <h5 class="alert-heading mb-2">Documento no registrado</h5>
                            <p class="mb-0">El documento <strong>"<?= htmlspecialchars($documento_busqueda) ?>"</strong> no se encuentra registrado en el sistema.</p>
                            <small class="text-muted">Por favor, verifique el número de documento o registre al huésped primero.</small>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Tabla de reservas -->
            <div class="card card-custom">
                <div class="card-body">
                    <h5 class="card-title mb-3"><i class="bi bi-list-check me-2"></i>Lista de Reservas</h5>
                    <div class="table-responsive">
                        <table class="table table-custom table-hover">
                            <thead>
                                <tr>
                                    <th><i class="bi bi-hash me-1"></i>ID</th>
                                    <th><i class="bi bi-person me-1"></i>Huésped</th>
                                    <th><i class="bi bi-card-text me-1"></i>Documento</th>
                                    <th><i class="bi bi-door-closed me-1"></i>Habitación</th>
                                    <th><i class="bi bi-calendar-range me-1"></i>Fechas</th>
                                    <th><i class="bi bi-info-circle me-1"></i>Estado</th>
                                    <th><i class="bi bi-clock-history me-1"></i>Check-in/out</th>
                                    <th><i class="bi bi-receipt me-1"></i>Factura</th>
                                    <th><i class="bi bi-gear me-1"></i>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($rows)): ?>
                                    <tr>
                                        <td colspan="9" class="text-center text-muted py-4">
                                            <?php if ($documento_busqueda !== '' && $documento_existe): ?>
                                                <i class="bi bi-search display-4 d-block mb-2"></i>
                                                No se encontraron reservas para el documento: <strong><?= htmlspecialchars($documento_busqueda) ?></strong>
                                            <?php elseif ($documento_busqueda !== '' && !$documento_existe): ?>
                                                <!-- Ya mostramos el mensaje arriba, aquí no mostramos nada adicional -->
                                            <?php else: ?>
                                                <i class="bi bi-inbox display-4 d-block mb-2"></i>
                                                No se encontraron reservas
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach($rows as $r): ?>
                                    <tr class="estado-<?= str_replace(' ', '_', strtolower($r['estado_actual'])) ?>">
                                        <td><strong>#<?= $r['id_reserva'] ?></strong></td>
                                        <td><?= htmlspecialchars($r['nombre_huesped']) ?></td>
                                        <td><code><?= htmlspecialchars($r['documento']) ?></code></td>
                                        <td>
                                            <div class="fw-bold"><?= htmlspecialchars($r['numero']) ?></div>
                                            <small class="text-muted"><?= htmlspecialchars($r['tipo_habitacion']) ?></small>
                                            <div>
                                                <small class="badge bg-secondary"><?= $r['estado_habitacion'] ?></small>
                                            </div>
                                        </td>
                                        <td>
                                            <div><strong>Entrada:</strong> <?= $r['fecha_inicio'] ?></div>
                                            <div><strong>Salida:</strong> <?= $r['fecha_fin'] ?></div>
                                            <?php 
                                                $inicio = new DateTime($r['fecha_inicio']);
                                                $fin = new DateTime($r['fecha_fin']);
                                                $noches = $inicio->diff($fin)->days;
                                            ?>
                                            <small class="text-muted"><?= $noches ?> noche(s)</small>
                                        </td>
                                        <td>
                                            <span class="badge badge-custom bg-<?= 
                                                $r['estado_actual'] == 'Confirmada' ? 'warning' : 
                                                ($r['estado_actual'] == 'En curso' ? 'success' : 
                                                ($r['estado_actual'] == 'Finalizada' ? 'secondary' : 'danger')) 
                                            ?>">
                                                <?= htmlspecialchars($r['estado_actual']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($r['check_in_real']): ?>
                                                <div class="text-success">
                                                    <small><i class="bi bi-check-circle me-1"></i>Check-in: <?= date('d/m H:i', strtotime($r['check_in_real'])) ?></small>
                                                </div>
                                            <?php endif; ?>
                                            <?php if ($r['check_out_real']): ?>
                                                <div class="text-info">
                                                    <small><i class="bi bi-door-open me-1"></i>Check-out: <?= date('d/m H:i', strtotime($r['check_out_real'])) ?></small>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($r['id_factura']): ?>
                                                <a class="btn btn-primary-custom btn-sm text-white mb-1" href="ver_factura.php?id=<?= $r['id_factura'] ?>">
                                                    <i class="bi bi-receipt me-1"></i>Ver Factura
                                                </a>
                                                <div>
                                                    <small class="badge bg-<?= $r['estado_factura'] == 'pagada' ? 'success' : 'warning' ?>">
                                                        <?= $r['estado_factura'] ?>
                                                    </small>
                                                </div>
                                            <?php else: ?>
                                                <a class="btn btn-success btn-sm text-white" href="crear_factura.php?id_reserva=<?= $r['id_reserva'] ?>">
                                                    <i class="bi bi-plus-circle me-1"></i>Generar Factura
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="btn-group-vertical btn-group-sm" role="group">
                                                <!-- Check-in -->
                                                <?php if (!$r['check_in_real'] && $r['estado_reserva_real'] != 'cancelada' && $r['fecha_inicio'] <= date('Y-m-d')): ?>
                                                    <form method="post" class="d-inline">
                                                        <input type="hidden" name="action" value="checkin">
                                                        <input type="hidden" name="id_reserva" value="<?= $r['id_reserva'] ?>">
                                                        <button type="submit" class="btn btn-success btn-sm mb-1" onclick="return confirm('¿Registrar check-in para esta reserva?')">
                                                            <i class="bi bi-check-circle me-1"></i>Check-in
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                                
                                                <!-- Check-out -->
                                                <?php if ($r['check_in_real'] && !$r['check_out_real']): ?>
                                                    <form method="post" class="d-inline">
                                                        <input type="hidden" name="action" value="checkout">
                                                        <input type="hidden" name="id_reserva" value="<?= $r['id_reserva'] ?>">
                                                        <button type="submit" class="btn btn-warning btn-sm mb-1" onclick="return confirm('¿Registrar check-out para esta reserva?')">
                                                            <i class="bi bi-door-open me-1"></i>Check-out
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                                
                                                <!-- Extender reserva -->
                                                <?php if ($r['check_in_real'] && !$r['check_out_real']): ?>
                                                    <button type="button" class="btn btn-info btn-sm mb-1" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#extenderModal<?= $r['id_reserva'] ?>">
                                                        <i class="bi bi-calendar-plus me-1"></i>Extender
                                                    </button>
                                                <?php endif; ?>
                                                
                                                <!-- Cancelar reserva -->
                                                <?php if (!$r['check_in_real'] && $r['estado_reserva_real'] != 'cancelada'): ?>
                                                    <form method="post" class="d-inline">
                                                        <input type="hidden" name="action" value="cancelar_reserva">
                                                        <input type="hidden" name="id_reserva" value="<?= $r['id_reserva'] ?>">
                                                        <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('¿Cancelar esta reserva?')">
                                                            <i class="bi bi-x-circle me-1"></i>Cancelar
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>

                                    <!-- Modal para extender reserva -->
                                    <div class="modal fade" id="extenderModal<?= $r['id_reserva'] ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <form method="post">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title"><i class="bi bi-calendar-plus me-2"></i>Extender Reserva #<?= $r['id_reserva'] ?></h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <input type="hidden" name="action" value="editar_reserva">
                                                        <input type="hidden" name="id_reserva" value="<?= $r['id_reserva'] ?>">
                                                        <div class="mb-3">
                                                            <label class="form-label"><strong>Huésped:</strong> <?= htmlspecialchars($r['nombre_huesped']) ?></label>
                                                        </div>
                                                        
                                                        <div class="mb-3">
                                                            <label class="form-label"><strong>Habitación:</strong> <?= htmlspecialchars($r['numero']) ?> (<?= htmlspecialchars($r['tipo_habitacion']) ?>)</label>
                                                        </div>
                                                        
                                                        <div class="mb-3">
                                                            <label class="form-label"><strong>Fecha actual de salida:</strong> <?= $r['fecha_fin'] ?></label>
                                                        </div>
                                                        
                                                        <div class="mb-3">
                                                            <label for="nueva_fecha_fin<?= $r['id_reserva'] ?>" class="form-label">Nueva fecha de salida</label>
                                                            <input type="date" 
                                                                   name="nueva_fecha_fin" 
                                                                   id="nueva_fecha_fin<?= $r['id_reserva'] ?>" 
                                                                   class="form-control form-control-custom" 
                                                                   value="<?= $r['fecha_fin'] ?>" 
                                                                   min="<?= date('Y-m-d', strtotime($r['fecha_fin'] . ' +1 day')) ?>" 
                                                                   required>
                                                        </div>
                                                        
                                                        <div class="alert alert-info alert-custom">
                                                            <small>
                                                                <i class="bi bi-info-circle me-1"></i><strong>Importante:</strong> Se verificará automáticamente la disponibilidad de la habitación para las nuevas fechas.
                                                                El total de la factura se actualizará según la nueva duración de la estadía.
                                                            </small>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                                        <button type="submit" class="btn btn-primary-custom">Extender reserva</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para crear reserva -->
    <div class="modal fade" id="crearReservaModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="post">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Crear Nueva Reserva</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="crear_reserva">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <h6><i class="bi bi-person me-2"></i>Información del Huésped</h6>
                                <div class="mb-3">
                                    <label for="id_huesped" class="form-label">Seleccionar Huésped *</label>
                                    <select class="form-control form-control-custom" id="id_huesped" name="id_huesped" required>
                                        <option value="">Seleccionar huésped...</option>
                                        <?php foreach($huespedes as $h): ?>
                                            <option value="<?= $h['id_huesped'] ?>">
                                                <?= htmlspecialchars($h['nombre']) ?> (<?= htmlspecialchars($h['documento']) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="alert alert-info alert-custom">
                                    <small>
                                        <i class="bi bi-info-circle me-1"></i>Si el huésped no está en la lista, debe registrarlo primero en el sistema.
                                    </small>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <h6><i class="bi bi-door-closed me-2"></i>Información de la Reserva</h6>
                                <div class="mb-3">
                                    <label for="id_habitacion" class="form-label">Habitación *</label>
                                    <select class="form-control form-control-custom" id="id_habitacion" name="id_habitacion" required>
                                        <option value="">Seleccionar habitación...</option>
                                        <?php foreach($habitaciones as $hab): ?>
                                            <option value="<?= $hab['id_habitacion'] ?>" data-precio="<?= $hab['precio_noche'] ?>">
                                                #<?= $hab['numero'] ?> - <?= $hab['tipo_habitacion'] ?> 
                                                ($<?= number_format($hab['precio_noche'], 2) ?>/noche)
                                                - <?= $hab['estado'] ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="fecha_inicio" class="form-label">Fecha de Entrada *</label>
                                    <input type="date" class="form-control form-control-custom" id="fecha_inicio" name="fecha_inicio" 
                                           value="<?= date('Y-m-d') ?>" min="<?= date('Y-m-d') ?>" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="fecha_fin" class="form-label">Fecha de Salida *</label>
                                    <input type="date" class="form-control form-control-custom" id="fecha_fin" name="fecha_fin" 
                                           value="<?= date('Y-m-d', strtotime('+1 day')) ?>" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" required>
                                </div>

                                <div class="alert alert-warning alert-custom">
                                    <small>
                                        <i class="bi bi-exclamation-triangle me-1"></i><strong>Importante:</strong> La disponibilidad de la habitación se verificará automáticamente al crear la reserva.
                                        Si la habitación no está disponible en las fechas seleccionadas, la reserva no se podrá crear.
                                    </small>
                                </div>

                                <!-- Información del cálculo -->
                                <div id="infoCalculo" class="alert alert-success alert-custom" style="display: none;">
                                    <small>
                                        <i class="bi bi-calculator me-1"></i><strong>Total estimado:</strong> 
                                        <span id="totalCalculado">$0.00</span> por <span id="nochesCalculadas">0</span> noche(s)
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary-custom">Crear Reserva</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Calcular automáticamente el número de noches y mostrar el total
        document.addEventListener('DOMContentLoaded', function() {
            const fechaInicio = document.getElementById('fecha_inicio');
            const fechaFin = document.getElementById('fecha_fin');
            const habitacionSelect = document.getElementById('id_habitacion');
            const infoCalculo = document.getElementById('infoCalculo');
            const totalCalculado = document.getElementById('totalCalculado');
            const nochesCalculadas = document.getElementById('nochesCalculadas');
            
            function calcularTotal() {
                if (fechaInicio.value && fechaFin.value && habitacionSelect.value) {
                    const inicio = new Date(fechaInicio.value);
                    const fin = new Date(fechaFin.value);
                    const noches = Math.ceil((fin - inicio) / (1000 * 60 * 60 * 24));
                    
                    if (noches > 0) {
                        const selectedOption = habitacionSelect.options[habitacionSelect.selectedIndex];
                        const precio = selectedOption.getAttribute('data-precio');
                        
                        if (precio) {
                            const total = noches * parseFloat(precio);
                            totalCalculado.textContent = `$${total.toFixed(2)}`;
                            nochesCalculadas.textContent = noches;
                            infoCalculo.style.display = 'block';
                        }
                    } else {
                        infoCalculo.style.display = 'none';
                    }
                } else {
                    infoCalculo.style.display = 'none';
                }
            }
            
            if (fechaInicio) fechaInicio.addEventListener('change', calcularTotal);
            if (fechaFin) fechaFin.addEventListener('change', calcularTotal);
            if (habitacionSelect) habitacionSelect.addEventListener('change', calcularTotal);
            
            // Calcular al cargar si ya hay valores
            calcularTotal();
        });
    </script>
</body>
</html>