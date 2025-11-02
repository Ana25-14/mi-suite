<?php
require 'db.php';
if (isset($_SESSION['rol'])) {
    if ($_SESSION['rol'] === 'admin') header('Location: admin_dashboard.php');
    else header('Location: empleado_dashboard.php');
    exit;
}
header('Location: login.php');
exit;
?>