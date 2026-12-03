<?php
// El cliente cancela un pedido que el negocio todavía no acepta. No cuenta como falta.
require_once __DIR__ . "/../includes/sesion.php";

require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../includes/funciones.php";

requiereClienteSesion();
$idCliente = $_SESSION["cliente"]["id_cliente"];
$destino = "/cliente/mis_pedidos.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST" || !validarCSRF($_POST["token"] ?? "")) {
    avisarYRedirigir("La página expiró. Intenta de nuevo.", $destino);
}
$idPedido = (int)($_POST["pedido"] ?? 0);

try {
    $conexion->beginTransaction();

    // La condición en el UPDATE evita cancelar si el negocio lo aceptó en ese momento
    $cancelar = $conexion->prepare("UPDATE pedidos SET estado = 'cancelado'
        WHERE id_pedido = ? AND id_cliente = ? AND estado = 'pendiente'");
    $cancelar->execute([$idPedido, $idCliente]);

    if ($cancelar->rowCount() !== 1) {
        $conexion->rollBack();
        avisarYRedirigir("Ese pedido ya no se puede cancelar. Escríbele al negocio por WhatsApp.", $destino);
    }

    $detalles = $conexion->prepare("SELECT id_producto, cantidad FROM detalle_pedido WHERE id_pedido = ?");
    $detalles->execute([$idPedido]);
    $regresar = $conexion->prepare("UPDATE productos SET stock = stock + ? WHERE id_producto = ? AND controla_inventario = 1");
    foreach ($detalles->fetchAll() as $d) {
        $regresar->execute([$d["cantidad"], $d["id_producto"]]);
    }

    $conexion->commit();
} catch (PDOException $e) {
    if ($conexion->inTransaction()) $conexion->rollBack();
    error_log("Error cancelando pedido: " . $e->getMessage());
    avisarYRedirigir("No fue posible cancelar el pedido. Intenta de nuevo.", $destino);
}

avisarYRedirigir("Tu pedido fue cancelado.", $destino);
