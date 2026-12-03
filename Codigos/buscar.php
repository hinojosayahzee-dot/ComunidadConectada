<?php
// =====================================================
// AJAX: sugiere un negocio parecido cuando la búsqueda
// local del index.php no encontró coincidencias.
// =====================================================

header("Content-Type: application/json; charset=UTF-8");

require_once __DIR__ . "/config/conexion.php";
require_once __DIR__ . "/includes/funciones.php";

$busqueda = is_string($_GET["q"] ?? null) ? mb_substr(trim($_GET["q"]), 0, 100) : "";

if ($busqueda === "") {
    echo json_encode(["sugerencia" => null]);
    exit;
}

try {

    $nombres = $conexion->query("
        SELECT nombre FROM negocios WHERE estado = 'activo'
    ")->fetchAll(PDO::FETCH_COLUMN);

    $sugerencia = sugerirCoincidencia($busqueda, $nombres);

    echo json_encode(["sugerencia" => $sugerencia]);

} catch (PDOException $e) {
    error_log($e->getMessage());
    echo json_encode(["sugerencia" => null]);
}
