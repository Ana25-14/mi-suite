<?php
require 'functions.php';
// Actualizar estados automáticamente
actualizar_estados_reservas($pdo);
actualizar_estados_habitaciones($pdo);
require_role('empleado');
$funcion = $_SESSION['funcion'] ?? '';
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Empleado Dashboard - Hotel GrandPalace</title>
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
    .sidebar {
      background: #f8f9fa;
      border-right: 1px solid #e9ecef;
      min-height: calc(100vh - 76px);
    }
    .sidebar .list-group-item {
      border: none;
      border-radius: 8px;
      margin-bottom: 5px;
      padding: 12px 15px;
      transition: all 0.3s;
    }
    .sidebar .list-group-item:hover {
      background-color: #e9ecef;
    }
    .sidebar .list-group-item.active {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      border: none;
      color: white;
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
    h4, h5, h6 {
      color: #2a5298;
      font-weight: 700;
    }
    .function-badge {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      padding: 8px 16px;
      border-radius: 20px;
      font-weight: 600;
    }
  </style>
</head>
<body>
  <div class="dashboard-container">
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark navbar-custom">
      <div class="container-fluid">
        <a class="navbar-brand" href="#">
          <i class="bi bi-person-badge me-2"></i>Empleado - GrandPalace Hotel
        </a>
        <div class="d-flex ms-auto">
          <span class="navbar-text me-3">
            <i class="bi bi-person-circle me-1"></i>Hola, <?=htmlspecialchars($_SESSION['nombre'])?>
          </span>
          <a href="logout.php" class="btn btn-outline-light">
            <i class="bi bi-box-arrow-right me-1"></i>Cerrar sesión
          </a>
        </div>
      </div>
    </nav>

    <div class="container-fluid p-0">
      <div class="row g-0">
        <!-- Sidebar -->
        <div class="col-md-3 sidebar">
          <div class="p-3">
            <div class="list-group">
              <a class="list-group-item list-group-item-action active">
                <i class="bi bi-speedometer2 me-2"></i>Dashboard
              </a>
              <a href="reservas.php" class="list-group-item list-group-item-action">
                <i class="bi bi-calendar-check me-2"></i>Reservas
              </a>
              <a href="consumo.php" class="list-group-item list-group-item-action">
                <i class="bi bi-cart-plus me-2"></i>Registrar Consumo
              </a>
              <a href="tareas.php" class="list-group-item list-group-item-action">
                <i class="bi bi-bucket me-2"></i>Tareas de Limpieza
              </a>
            </div>
          </div>
        </div>

        <!-- Content Area -->
        <div class="col-md-9 content-area">
          <h4 class="mb-4"><i class="bi bi-speedometer2 me-2"></i>Panel de trabajo</h4>
          
          <div class="row mb-4">
            <div class="col-12">
              <div class="card card-custom p-4">
                <div class="card-body">
                  <h5 class="card-title"><i class="bi bi-person-gear me-2"></i>Información del empleado</h5>
                  <p class="mb-1"><strong>Función asignada:</strong></p>
                  <span class="function-badge">
                    <i class="bi bi-tag me-1"></i><?=htmlspecialchars($funcion ?: 'No definida')?>
                  </span>
                </div>
              </div>
            </div>
          </div>

          <hr class="my-4">
          
          <h5 class="mb-3"><i class="bi bi-calendar-check me-2"></i>Reservas Activas</h5>
          
          <?php
          $stmt = $pdo->query("SELECT r.*, h.numero, p.nombre FROM Reserva r
              JOIN Habitacion h ON r.id_habitacion = h.id_habitacion
              JOIN Huesped hu ON r.id_huesped = hu.id_huesped
              JOIN Persona p ON hu.id_persona = p.id_persona
              WHERE r.estado_reserva = 'confirmada'
              ORDER BY fecha_inicio LIMIT 10");
          $rows = $stmt->fetchAll();
          if ($rows):
          ?>
          <div class="table-responsive">
            <table class="table table-custom table-hover">
              <thead>
                <tr>
                  <th><i class="bi bi-person me-1"></i>Huésped</th>
                  <th><i class="bi bi-door-closed me-1"></i>Hab</th>
                  <th><i class="bi bi-calendar-event me-1"></i>Inicio</th>
                  <th><i class="bi bi-calendar-x me-1"></i>Fin</th>
                  <th><i class="bi bi-info-circle me-1"></i>Estado</th>
                  <th><i class="bi bi-gear me-1"></i>Acciones</th>
                </tr>
              </thead>
              <tbody>
              <?php foreach($rows as $r): ?>
                <tr>
                  <td><?=htmlspecialchars($r['nombre'])?></td>
                  <td><?=htmlspecialchars($r['numero'])?></td>
                  <td><?=$r['fecha_inicio']?></td>
                  <td><?=$r['fecha_fin']?></td>
                  <td>
                    <span class="badge badge-custom bg-success">
                      <?=htmlspecialchars($r['estado_reserva'])?>
                    </span>
                  </td>
                  <td>
                    <?php
                      $f = $pdo->prepare("SELECT id_factura FROM Factura WHERE id_reserva = ?");
                      $f->execute([$r['id_reserva']]); $ff = $f->fetch();
                      if ($ff):
                    ?>
                      <a class="btn btn-primary-custom btn-sm text-white" href="ver_factura.php?id=<?=$ff['id_factura']?>">
                        <i class="bi bi-receipt me-1"></i>Factura
                      </a>
                    <?php else: ?>
                      <span class="text-muted">
                        <i class="bi bi-receipt me-1"></i>Sin factura
                      </span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php else: ?>
            <div class="alert alert-info text-center">
              <i class="bi bi-info-circle me-2"></i>No hay reservas activas.
            </div>
          <?php endif; ?>

        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>