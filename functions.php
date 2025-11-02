<?php
session_start();
require_once 'db.php';

function is_logged() {
    return isset($_SESSION['rol']);
}

function require_role($role) {
    if (!is_logged() || $_SESSION['rol'] !== $role) {
        header('Location: login.php');
        exit;
    }
}

// Función para verificar si el usuario actual es administrador
function es_administrador() {
    return isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin';
}

// Función para verificar si el usuario puede gestionar empleados
function puede_gestionar_empleados() {
    return es_administrador();
}

function flash($msg, $type = 'info') {
    $_SESSION['flash'] = $msg;
    $_SESSION['flash_type'] = $type;
}

function get_flash() {
    if (isset($_SESSION['flash'])) {
        $m = $_SESSION['flash'];
        $type = $_SESSION['flash_type'] ?? 'info';
        unset($_SESSION['flash'], $_SESSION['flash_type']);
        
        // Retornar HTML listo para mostrar
        return '<div class="alert alert-' . htmlspecialchars($type) . '">' . htmlspecialchars($m) . '</div>';
    }
    return null;
}

function get_flash_message() {
    if (isset($_SESSION['flash'])) {
        $m = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $m;
    }
    return null;
}
// Función para actualizar estados de reservas automáticamente
// Función para actualizar estados de reservas automáticamente
function actualizar_estados_reservas($pdo) {
    // Actualizar reservas confirmadas que deben pasar a "en curso"
    $sql = "UPDATE Reserva 
            SET estado_reserva_real = 'en_curso' 
            WHERE id_reserva IN (
                SELECT id_reserva FROM (
                    SELECT id_reserva 
                    FROM Reserva 
                    WHERE estado_reserva_real = 'confirmada' 
                    AND fecha_inicio <= CURDATE() 
                    AND fecha_fin >= CURDATE()
                    AND check_in_real IS NULL
                ) AS temp
            )";
    $pdo->exec($sql);
    
    // Actualizar reservas en curso que deben pasar a "finalizadas" (si no tienen check-out)
    $sql = "UPDATE Reserva 
            SET estado_reserva_real = 'finalizada' 
            WHERE id_reserva IN (
                SELECT id_reserva FROM (
                    SELECT id_reserva 
                    FROM Reserva 
                    WHERE estado_reserva_real = 'en_curso' 
                    AND fecha_fin < CURDATE() 
                    AND check_out_real IS NULL
                ) AS temp
            )";
    $pdo->exec($sql);
}
// Función para actualizar estados de habitaciones automáticamente
function actualizar_estados_habitaciones($pdo) {
    // Cambiar habitaciones de reservadas a disponibles si la reserva ya pasó
    $sql = "UPDATE Habitacion 
            SET estado = 'disponible' 
            WHERE id_habitacion IN (
                SELECT id_habitacion FROM (
                    SELECT h.id_habitacion
                    FROM Habitacion h 
                    JOIN Reserva r ON h.id_habitacion = r.id_habitacion 
                    WHERE h.estado = 'reservada' 
                    AND r.estado_reserva_real = 'finalizada' 
                    AND r.fecha_fin < CURDATE()
                ) AS temp
            )";
    $pdo->exec($sql);
    
    // Cambiar habitaciones de ocupadas a limpieza si la reserva finalizó hoy
    $sql = "UPDATE Habitacion 
            SET estado = 'limpieza' 
            WHERE id_habitacion IN (
                SELECT id_habitacion FROM (
                    SELECT h.id_habitacion
                    FROM Habitacion h 
                    JOIN Reserva r ON h.id_habitacion = r.id_habitacion 
                    WHERE h.estado = 'ocupada' 
                    AND r.estado_reserva_real = 'finalizada' 
                    AND r.fecha_fin = CURDATE()
                ) AS temp
            )";
    $pdo->exec($sql);
}
?>