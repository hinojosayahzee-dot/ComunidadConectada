<?php
require_once __DIR__ . "/../includes/sesion.php";
require_once __DIR__ . "/../includes/funciones.php";

cerrarSesion();
header("Location: " . BASE_URL . "/comerciante/login.php");
exit;
