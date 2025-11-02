<?php require 'db.php'; ?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Reservar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-4">
    <a href="index.php" class="btn btn-secondary mb-3">Volver</a>
    <h3>Reservar Habitación</h3>
    
    <?php 
    // Mostrar TODAS las habitaciones (excepto las ocupadas)
    // Porque la disponibilidad se verifica por fechas, no por estado
    $rooms = $pdo->query("SELECT * FROM Habitacion WHERE estado != 'ocupada' ORDER BY numero")->fetchAll(); 
    ?>
    
    <form action="make_reservation_action.php" method="post">
        <input type="hidden" name="action" value="create_public">
        <div class="row g-2">
            <div class="col-md-6">
                <input name="nombre" required class="form-control" placeholder="Nombre completo">
            </div>
            <div class="col-md-3">
                <input name="documento" required class="form-control" placeholder="Documento">
            </div>
            <div class="col-md-3">
                <input name="telefono" class="form-control" placeholder="Teléfono">
            </div>
            <div class="col-md-6">
                <input name="correo" type="email" class="form-control" placeholder="Correo">
            </div>
            <div class="col-md-6">
                <select name="id_habitacion" class="form-select" required>
                    <option value="">Seleccionar habitación...</option>
                    <?php foreach($rooms as $r): ?>
                        <option value="<?= $r['id_habitacion'] ?>">
                            #<?= $r['numero'] ?> - <?= $r['tipo_habitacion'] ?> 
                            (<?= number_format($r['precio_noche'], 2) ?>) 
                            - Estado: <?= $r['estado'] ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <input type="date" name="fecha_inicio" class="form-control" required>
            </div>
            <div class="col-md-3">
                <input type="date" name="fecha_fin" class="form-control" required>
            </div>
            <div class="col-md-12">
                <button class="btn btn-success mt-2">Reservar</button>
                <small class="text-muted d-block mt-1">
                    La disponibilidad se verificará automáticamente según las fechas seleccionadas
                </small>
            </div>
        </div>
    </form>
</body>
</html>