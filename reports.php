<?php
require 'functions.php';
require_role('admin');

// Obtener parámetros de fecha si existen
$fecha_inicio = $_GET['fecha_inicio'] ?? date('Y-m-01');
$fecha_fin = $_GET['fecha_fin'] ?? date('Y-m-t');

// Inicializar todas las variables con valores por defecto
$ocupacion = [];
$huespedes_totales = 0;
$huespedes_actuales = 0;
$huespedes_futuros = 0;
$huespedes_mes = 0;
$ingresos_totales = 0;
$ingresos_periodo = 0;
$ingresos_pendientes = 0;
$reservas_estado = [];
$consumos = [];
$inventario_bajo = [];
$ocupacion_tipo = [];
$top_productos = [];
$top_servicios = [];

// Métricas principales (mantener el mismo código PHP)
// ... [todo el código PHP de métricas se mantiene igual] ...
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reportes y Estadísticas - Hotel GrandPalace</title>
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
        .metric-card {
            transition: transform 0.2s;
            border-left: 4px solid #0d6efd;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .metric-card:hover {
            transform: translateY(-2px);
        }
        .bg-ocupada { background-color: #dc3545; }
        .bg-disponible { background-color: #198754; }
        .bg-mantenimiento { background-color: #ffc107; color: #000; }
        .bg-reservada { background-color: #0dcaf0; }
        .progress { height: 8px; }
        .table-hover tbody tr:hover { background-color: rgba(102, 126, 234, 0.1); }
        .card-custom {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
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
            <h5>Reportes y Estadísticas</h5>
            <p class="lead">Análisis del Negocio</p>
            
            <ul class="nav-links">
                <li><a href="admin_dashboard.php"><i class="bi bi-house"></i> Dashboard</a></li>
                <li><a href="empleados.php"><i class="bi bi-people"></i> Empleados</a></li>
                <li><a href="cargos.php"><i class="bi bi-person-badge"></i> Cargos</a></li>
                <li><a href="habitaciones.php"><i class="bi bi-door-closed"></i> Habitaciones</a></li>
                <li><a href="reservas.php"><i class="bi bi-calendar-check"></i> Reservas</a></li>
                <li><a href="pagos.php"><i class="bi bi-credit-card"></i> Pagos</a></li>
                <li><a href="reportes.php" class="active"><i class="bi bi-graph-up"></i> Reportes</a></li>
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
                    <i class="bi bi-graph-up"></i> Reportes y Estadísticas
                </h1>
                <a href="admin_dashboard.php" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> Volver al Dashboard
                </a>
            </div>

            <!-- Filtros -->
            <div class="card card-custom mb-4">
                <div class="card-body">
                    <h5 class="card-title">
                        <i class="bi bi-funnel"></i> Filtros de Fecha
                    </h5>
                    <form method="get" class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Fecha Inicio</label>
                            <input type="date" name="fecha_inicio" class="form-control" value="<?= $fecha_inicio ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Fecha Fin</label>
                            <input type="date" name="fecha_fin" class="form-control" value="<?= $fecha_fin ?>">
                        </div>
                        <div class="col-md-4 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary-custom me-2">
                                <i class="bi bi-filter"></i> Filtrar
                            </button>
                            <a href="reportes.php" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-clockwise"></i> Reset
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Métricas Principales -->
            <div class="row mb-4">
                <div class="col-md-3 mb-3">
                    <div class="card metric-card h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h6 class="card-title text-muted">Huéspedes Totales</h6>
                                    <h3 class="text-primary"><?= number_format($huespedes_totales) ?></h3>
                                </div>
                                <div class="align-self-center">
                                    <i class="bi bi-people display-6 text-primary opacity-50"></i>
                                </div>
                            </div>
                            <small class="text-muted">Total histórico de huéspedes</small>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3 mb-3">
                    <div class="card metric-card h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h6 class="card-title text-muted">Huéspedes Actuales</h6>
                                    <h3 class="text-success"><?= number_format($huespedes_actuales) ?></h3>
                                </div>
                                <div class="align-self-center">
                                    <i class="bi bi-person-check display-6 text-success opacity-50"></i>
                                </div>
                            </div>
                            <small class="text-muted">En el hotel en este momento</small>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3 mb-3">
                    <div class="card metric-card h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h6 class="card-title text-muted">Huéspedes Futuros</h6>
                                    <h3 class="text-info"><?= number_format($huespedes_futuros) ?></h3>
                                </div>
                                <div class="align-self-center">
                                    <i class="bi bi-person-plus display-6 text-info opacity-50"></i>
                                </div>
                            </div>
                            <small class="text-muted">Reservas confirmadas futuras</small>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3 mb-3">
                    <div class="card metric-card h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h6 class="card-title text-muted">Huéspedes del Mes</h6>
                                    <h3 class="text-warning"><?= number_format($huespedes_mes) ?></h3>
                                </div>
                                <div class="align-self-center">
                                    <i class="bi bi-calendar-month display-6 text-warning opacity-50"></i>
                                </div>
                            </div>
                            <small class="text-muted">Período: <?= date('M Y', strtotime($fecha_inicio)) ?></small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Resto del contenido de reportes se mantiene igual -->
            <!-- ... [todo el contenido HTML de reportes se mantiene igual] ... -->
            
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>