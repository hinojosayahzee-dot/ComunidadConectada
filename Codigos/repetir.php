<?php
// "Volver a pedir": agrega al carrito los productos de un pedido anterior.
require_once __DIR__ . "/../includes/sesion.php";

require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../includes/funciones.php";

requiereClienteSesion();
$idCliente = $_SESSION["cliente"]["id_cliente"];

if ($_SERVER["REQUEST_METHOD"] !== "POST" || !validarCSRF($_POST["token"] ?? "")) {
    avisarYRedirigir("La página expiró. Intenta de nuevo.", "/cliente/mis_pedidos.php");
}

// Solo pedidos propios y productos que sigan disponibles
$consulta = $conexion->prepare("
    SELECT d.id_producto, d.cantidad, pr.id_negocio, pr.stock, pr.controla_inventario, pr.estado, n.estado AS estado_negocio
    FROM pedidos p
    INNER JOIN detalle_pedido d ON d.id_pedido = p.id_pedido
    INNER JOIN productos pr ON pr.id_producto = d.id_producto
    INNER JOIN negocios n ON n.id_negocio = pr.id_negocio
    WHERE p.id_pedido = ? AND p.id_cliente = ?
");
$consulta->execute([(int)($_POST["pedido"] ?? 0), $idCliente]);

$agregados = 0;
$faltantes = 0;
foreach ($consulta->fetchAll() as $f) {
    $maximo = $f["controla_inventario"] ? min(99, (int)$f["stock"]) : 99;
    $cantidad = min((int)$f["cantidad"], $maximo);

    if ($f["estado"] !== "disponible" || $f["estado_negocio"] !== "activo" || $cantidad < 1) {
        $faltantes++;
        continue;
    }

    // Si ya estaba en el carrito se deja la cantidad del pedido anterior (no se duplica)
    $conexion->prepare("INSERT INTO carrito (id_cliente, id_producto, id_negocio, cantidad) VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE cantidad = VALUES(cantidad)")
        ->execute([$idCliente, $f["id_producto"], $f["id_negocio"], $cantidad]);
    $agregados++;
}

if (!$agregados) {
    avisarYRedirigir("Los productos de ese pedido ya no están disponibles.", "/cliente/mis_pedidos.php");
}
if ($faltantes) {
    $_SESSION["aviso"] = "Algunos productos ya no están disponibles y no se agregaron.";
}
header("Location: " . BASE_URL . "/carrito/ver.php");
exit;
