<?php
require_once __DIR__ . "/../includes/sesion.php";

require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../includes/funciones.php";

requiereClienteSesion();

$idCliente = $_SESSION["cliente"]["id_cliente"];

if ($_SERVER["REQUEST_METHOD"] !== "POST" || !validarCSRF($_POST["token"] ?? "")) {
    avisarYRedirigir("Tu pedido no se envió porque la página expiró. Confírmalo de nuevo.", "/carrito/ver.php");
}

// Verificar que el cliente no esté bloqueado
$estadoCliente = $conexion->prepare("SELECT bloqueado FROM clientes WHERE id_cliente = ?");
$estadoCliente->execute([$idCliente]);
if ((int)$estadoCliente->fetchColumn() === 1) {
    avisarYRedirigir("No puedes hacer pedidos: tu cuenta está bloqueada por pedidos no recogidos.", "/carrito/ver.php");
}

$tieneMembresia = sincronizarMembresia($conexion, $idCliente);
$telefonoContacto = trim($_POST["telefono_contacto"] ?? "");

if (!preg_match('/^[0-9+\s()-]{10,20}$/', $telefonoContacto)) {
    $_SESSION["errores_checkout"] = ["Escribe un teléfono de contacto válido (10 dígitos)."];
    header("Location: " . BASE_URL . "/carrito/ver.php");
    exit;
}

// Traer carrito agrupado por negocio
$consulta = $conexion->prepare("
    SELECT c.id_carrito, c.id_producto, c.id_negocio, c.cantidad,
           p.nombre AS nombre_producto, p.precio, p.stock, p.controla_inventario, p.estado AS estado_producto,
           n.nombre AS nombre_negocio, n.estado AS estado_negocio, n.ofrece_domicilio, n.costo_envio,
           n.tiempo_limite_recoleccion_horas, n.pausado
    FROM carrito c
    INNER JOIN productos p ON p.id_producto = c.id_producto
    INNER JOIN negocios n ON n.id_negocio = c.id_negocio
    WHERE c.id_cliente = ?
");
$consulta->execute([$idCliente]);
$items = $consulta->fetchAll();

if (empty($items)) {
    header("Location: " . BASE_URL . "/carrito/ver.php");
    exit;
}

$porNegocio = [];
foreach ($items as $item) {
    $porNegocio[$item["id_negocio"]][] = $item;
}

$foliosGenerados = [];
$errores = [];

foreach ($porNegocio as $idNegocio => $productosNegocio) {

    $tipoEntrega = ($_POST["entrega_{$idNegocio}"] ?? "recoger") === "domicilio" ? "domicilio" : "recoger";

    if ($tipoEntrega === "domicilio" && !$productosNegocio[0]["ofrece_domicilio"]) {
        $tipoEntrega = "recoger"; // la tienda no ofrece domicilio; se fuerza a recoger
    }

    $direccion = trim($_POST["direccion_{$idNegocio}"] ?? "");

    if ($tipoEntrega === "domicilio" && $direccion === "") {
        $errores[] = "Falta la dirección de entrega para " . $productosNegocio[0]["nombre_negocio"] . ".";
        continue;
    }

    try {
        $conexion->beginTransaction();

        if ($productosNegocio[0]["pausado"]) {
            throw new Exception("No está recibiendo pedidos por ahora. Tus productos siguen en el carrito.");
        }

        // Se apartan primero las filas del carrito: un envío repetido ya no las encuentra
        $idsCarrito = array_column($productosNegocio, "id_carrito");
        $marcadores = implode(",", array_fill(0, count($idsCarrito), "?"));
        $apartar = $conexion->prepare("DELETE FROM carrito WHERE id_carrito IN ($marcadores)");
        $apartar->execute($idsCarrito);
        if ($apartar->rowCount() !== count($idsCarrito)) {
            throw new Exception("Este pedido ya se había enviado. Revisa Mis pedidos.");
        }

        $subtotal = 0;
        $detalleValido = [];

        foreach ($productosNegocio as $item) {

            // Bloquear fila del producto para evitar condiciones de carrera
            $bloqueo = $conexion->prepare("SELECT precio, stock, controla_inventario, estado FROM productos WHERE id_producto = ? FOR UPDATE");
            $bloqueo->execute([$item["id_producto"]]);
            $actual = $bloqueo->fetch();

            if (!$actual || $actual["estado"] !== "disponible" || $item["estado_negocio"] !== "activo") {
                throw new Exception($item["nombre_producto"] . " ya no está disponible.");
            }

            if ($actual["controla_inventario"] && (int)$actual["stock"] < $item["cantidad"]) {
                throw new Exception("No hay suficiente inventario de " . $item["nombre_producto"] . ".");
            }

            $precio = (float)$actual["precio"];
            $subtotalLinea = round($precio * $item["cantidad"], 2);
            $subtotal += $subtotalLinea;

            $detalleValido[] = [
                "id_producto" => $item["id_producto"],
                "nombre" => $item["nombre_producto"],
                "precio" => $precio,
                "cantidad" => $item["cantidad"],
                "subtotal" => $subtotalLinea,
                "controla_inventario" => $actual["controla_inventario"],
            ];
        }

        $totales = calcularTotalesPedido($subtotal, $tieneMembresia, $tipoEntrega === "domicilio", $productosNegocio[0]["costo_envio"]);

        [$descuento, $cupon, $errorCupon] = aplicarCupon($conexion, $idNegocio, $_POST["cupon_{$idNegocio}"] ?? "", $subtotal);
        if ($errorCupon) {
            throw new Exception($errorCupon);
        }
        $totales["total"] = round($totales["total"] - $descuento, 2);

        $notas = $_POST["notas_{$idNegocio}"] ?? "";
        $notas = is_string($notas) ? mb_substr(trim($notas), 0, 500) : "";

        $folio = generarFolio();

        $fechaLimite = null;
        if ($tipoEntrega === "recoger") {
            $horas = (int)$productosNegocio[0]["tiempo_limite_recoleccion_horas"] ?: 24;
            $fechaLimite = date("Y-m-d H:i:s", strtotime("+{$horas} hours"));
        }

        $conexion->prepare("
            INSERT INTO pedidos (
                folio, id_cliente, id_negocio, subtotal, comision, costo_envio, total,
                tipo_entrega, direccion_entrega, telefono_contacto, estado, fecha_limite, descuento, cupon, notas
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pendiente', ?, ?, ?, ?)
        ")->execute([
            $folio, $idCliente, $idNegocio,
            $totales["subtotal"], $totales["comision"], $totales["envio"], $totales["total"],
            $tipoEntrega, $tipoEntrega === "domicilio" ? $direccion : null, $telefonoContacto, $fechaLimite, $descuento, $cupon, $notas !== "" ? $notas : null
        ]);

        $idPedido = (int)$conexion->lastInsertId();

        foreach ($detalleValido as $d) {

            $conexion->prepare("
                INSERT INTO detalle_pedido (id_pedido, id_producto, nombre_producto, precio_unitario, cantidad, subtotal)
                VALUES (?, ?, ?, ?, ?, ?)
            ")->execute([$idPedido, $d["id_producto"], $d["nombre"], $d["precio"], $d["cantidad"], $d["subtotal"]]);

            if ($d["controla_inventario"]) {
                $actualizar = $conexion->prepare("
                    UPDATE productos SET stock = stock - ? WHERE id_producto = ? AND stock >= ?
                ");
                $actualizar->execute([$d["cantidad"], $d["id_producto"], $d["cantidad"]]);

                if ($actualizar->rowCount() !== 1) {
                    throw new Exception("No fue posible actualizar el inventario de " . $d["nombre"] . ".");
                }
            }
        }

        $conexion->commit();

        $foliosGenerados[] = $folio;

    } catch (Exception $e) {
        if ($conexion->inTransaction()) $conexion->rollBack();
        error_log("Error generando pedido: " . $e->getMessage());
        // Los errores de la base de datos no se muestran al cliente
        $errores[] = $productosNegocio[0]["nombre_negocio"] . ": " . ($e instanceof PDOException ? "No se pudo enviar. Intenta de nuevo." : $e->getMessage());
    }
}

if (empty($foliosGenerados)) {
    $_SESSION["errores_checkout"] = $errores;
    header("Location: " . BASE_URL . "/carrito/ver.php");
    exit;
}

$_SESSION["ultimos_folios"] = $foliosGenerados;
$_SESSION["errores_checkout"] = $errores;

header("Location: " . BASE_URL . "/carrito/ticket.php?folios=" . implode(",", $foliosGenerados));
exit;
