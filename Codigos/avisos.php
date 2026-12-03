<?php
// Devuelve el último pedido del negocio, para avisar al dueño cuando llega uno nuevo.
require_once __DIR__ . "/../includes/sesion.php";
header("Content-Type: application/json; charset=UTF-8");

require_once __DIR__ . "/../config/conexion.php";

if (empty($_SESSION["comerciante"]["id_comerciante"])) {
    http_response_code(401);
    echo json_encode(["error" => "sin sesion"]);
    exit;
}

$consulta = $conexion->prepare("SELECT COALESCE(MAX(p.id_pedido),0) FROM pedidos p
    INNER JOIN negocios n ON n.id_negocio = p.id_negocio WHERE n.id_comerciante = ?");
$consulta->execute([$_SESSION["comerciante"]["id_comerciante"]]);

echo json_encode(["ultimo" => (int)$consulta->fetchColumn()]);
