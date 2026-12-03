<?php
// =====================================================
// CONEXIÓN A LA BASE DE DATOS (WAMP / MySQL)
// =====================================================

$host   = "localhost";
$bd     = "minegocio_digital";
$usuario = "root";
$clave  = ""; // WAMP por defecto no tiene contraseña para root

try {

    $conexion = new PDO(
        "mysql:host={$host};dbname={$bd};charset=utf8mb4",
        $usuario,
        $clave,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );

} catch (PDOException $e) {
    error_log("Error de conexión: " . $e->getMessage());
    die("No fue posible conectar con la base de datos. Verifica que WAMP esté encendido y que la base 'minegocio_digital' exista.");
}

require_once __DIR__ . "/../includes/extras.php";

// Zona horaria para que fechas límite y tickets sean correctas (PHP y MySQL iguales)
date_default_timezone_set("America/Mexico_City");
$conexion->exec("SET time_zone = '" . date("P") . "'");
