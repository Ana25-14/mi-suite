<?php
session_start();
echo "<h3>Debug de Sesión:</h3>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

echo "<h3>Debug de Headers:</h3>";
echo "<pre>";
print_r(headers_list());
echo "</pre>";
?>