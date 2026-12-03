<?php
require_once __DIR__ . "/../includes/sesion.php";

require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../includes/funciones.php";

requiereClienteSesion();

$idCliente = $_SESSION["cliente"]["id_cliente"];
$idCarrito = filter_input(INPUT_POST, "id_carrito", FILTER_VALIDATE_INT);
$cantidad = filter_input(INPUT_POST, "cantidad", FILTER_VALIDATE_INT);
$token = $_POST["token"] ?? "";

if ($idCarrito && validarCSRF($token)) {

    if ($cantidad !== false && $cantidad !== null && $cantidad > 0) {
        // Actualizar cantidad (respetando stock)
        $fila = $conexion->prepare("
            SELECT c.id_producto, p.stock, p.controla_inventario
            FROM carrito c INNER JOIN productos p ON p.id_producto = c.id_producto
            WHERE c.id_carrito = ? AND c.id_cliente = ?
        ");
        $fila->execute([$idCarrito, $idCliente]);
        $producto = $fila->fetch();

        if ($producto) {
            $max = $producto["controla_inventario"] ? (int)$producto["stock"] : 99;
            $cantidadFinal = min(max(1, $cantidad), $max);

            $conexion->prepare("UPDATE carrito SET cantidad = ? WHERE id_carrito = ? AND id_cliente = ?")
                ->execute([$cantidadFinal, $idCarrito, $idCliente]);
        }
    } else {
        // Eliminar producto del carrito
        $conexion->prepare("DELETE FROM carrito WHERE id_carrito = ? AND id_cliente = ?")
            ->execute([$idCarrito, $idCliente]);
    }
}

header("Location: " . BASE_URL . "/carrito/ver.php");
exit;
