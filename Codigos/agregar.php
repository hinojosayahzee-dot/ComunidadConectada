<?php
require_once __DIR__ . "/../includes/sesion.php";

header("Content-Type: application/json; charset=UTF-8");

require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../includes/funciones.php";

if (empty($_SESSION["cliente"]["id_cliente"])) {
    // Guardamos a dónde volver y pedimos iniciar sesión
    $_SESSION["redirigir_despues_login"] = $_SERVER["HTTP_REFERER"] ?? BASE_URL . "/index.php";
    echo json_encode(["error" => "Debes iniciar sesión para agregar productos al carrito.", "redirigir" => BASE_URL . "/cliente/login.php"]);
    exit;
}

$idCliente = $_SESSION["cliente"]["id_cliente"];
$idProducto = filter_input(INPUT_POST, "id_producto", FILTER_VALIDATE_INT);
$cantidad = filter_input(INPUT_POST, "cantidad", FILTER_VALIDATE_INT);

if (!$idProducto || !$cantidad || $cantidad < 1 || $cantidad > 99) {
    echo json_encode(["error" => "Cantidad o producto no válido."]);
    exit;
}

try {

    $consulta = $conexion->prepare("
        SELECT p.id_producto, p.id_negocio, p.stock, p.controla_inventario, p.estado, n.estado AS estado_negocio, n.pausado
        FROM productos p
        INNER JOIN negocios n ON n.id_negocio = p.id_negocio
        WHERE p.id_producto = ?
    ");
    $consulta->execute([$idProducto]);
    $producto = $consulta->fetch();

    if (!$producto || $producto["estado"] !== "disponible" || $producto["estado_negocio"] !== "activo") {
        echo json_encode(["error" => "Este producto ya no está disponible."]);
        exit;
    }

    if ($producto["pausado"]) {
        echo json_encode(["error" => "Este negocio no está recibiendo pedidos por ahora."]);
        exit;
    }

    if ($producto["controla_inventario"] && $cantidad > (int)$producto["stock"]) {
        echo json_encode(["error" => "Solo hay " . (int)$producto["stock"] . " unidades disponibles."]);
        exit;
    }

    // Insertar o acumular cantidad si ya estaba en el carrito
    $existente = $conexion->prepare("SELECT id_carrito, cantidad FROM carrito WHERE id_cliente = ? AND id_producto = ?");
    $existente->execute([$idCliente, $idProducto]);
    $fila = $existente->fetch();

    // Lo que ya está en el carrito también cuenta contra el inventario
    $nuevaCantidad = min(99, ($fila ? (int)$fila["cantidad"] : 0) + $cantidad);
    if ($producto["controla_inventario"] && $nuevaCantidad > (int)$producto["stock"]) {
        echo json_encode(["error" => "Solo hay " . (int)$producto["stock"] . " unidades y ya tienes " . (int)($fila["cantidad"] ?? 0) . " en tu carrito."]);
        exit;
    }

    $conexion->prepare("INSERT INTO carrito (id_cliente, id_producto, id_negocio, cantidad) VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE cantidad = VALUES(cantidad)")
        ->execute([$idCliente, $idProducto, $producto["id_negocio"], $nuevaCantidad]);

    $total = $conexion->prepare("SELECT COALESCE(SUM(cantidad),0) FROM carrito WHERE id_cliente = ?");
    $total->execute([$idCliente]);

    echo json_encode(["ok" => true, "totalCarrito" => (int)$total->fetchColumn()]);

} catch (PDOException $e) {
    error_log($e->getMessage());
    echo json_encode(["error" => "No fue posible agregar el producto. Intenta nuevamente."]);
}
