<?php
require_once __DIR__ . "/../includes/sesion.php";

require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../includes/funciones.php";
require_once __DIR__ . "/../includes/funciones_panel.php";

requiereComercianteSesion();

$idComerciante = $_SESSION["comerciante"]["id_comerciante"];

$negocio = $conexion->prepare("SELECT id_negocio FROM negocios WHERE id_comerciante = ?");
$negocio->execute([$idComerciante]);
$negocio = $negocio->fetch();

if (!$negocio) {
    avisarYRedirigir("Primero crea tu negocio para poder ver pedidos.", "/comerciante/negocio.php");
}

liberarPedidosVencidos($conexion);

$siguienteEstado = [
    "pendiente" => "aceptado",
    "aceptado" => "listo",
    "listo" => "entregado",       // para recoger: listo -> entregado al presentarse
    "en_camino" => "entregado",
];

if ($_SERVER["REQUEST_METHOD"] === "POST" && validarCSRF($_POST["token"] ?? "")) {

    $idPedido = filter_input(INPUT_POST, "id_pedido", FILTER_VALIDATE_INT);
    $accion = $_POST["accion"] ?? "";

    $pedido = $conexion->prepare("SELECT * FROM pedidos WHERE id_pedido = ? AND id_negocio = ?");
    $pedido->execute([$idPedido, $negocio["id_negocio"]]);
    $pedido = $pedido->fetch();

    if ($pedido) {

        if ($accion === "avanzar") {

            $nuevoEstado = $pedido["estado"];

            if ($pedido["estado"] === "aceptado" && $pedido["tipo_entrega"] === "domicilio") {
                $nuevoEstado = "en_camino";
            } elseif (isset($siguienteEstado[$pedido["estado"]])) {
                $nuevoEstado = $siguienteEstado[$pedido["estado"]];
            }

            $extra = $nuevoEstado === "entregado" ? ", fecha_entrega = NOW()" : "";

            $conexion->prepare("UPDATE pedidos SET estado = ? {$extra} WHERE id_pedido = ? AND estado = ?")
                ->execute([$nuevoEstado, $idPedido, $pedido["estado"]]);

        } elseif ($accion === "cancelar" && in_array($pedido["estado"], ["pendiente","aceptado","listo"])) {

            try {
                $conexion->beginTransaction();

                $detalles = $conexion->prepare("SELECT id_producto, cantidad FROM detalle_pedido WHERE id_pedido = ?");
                $detalles->execute([$idPedido]);

                foreach ($detalles->fetchAll() as $d) {
                    $conexion->prepare("UPDATE productos SET stock = stock + ? WHERE id_producto = ? AND controla_inventario = 1")
                        ->execute([$d["cantidad"], $d["id_producto"]]);
                }

                $cambio = $conexion->prepare("UPDATE pedidos SET estado = 'cancelado' WHERE id_pedido = ? AND estado = ?");
                $cambio->execute([$idPedido, $pedido["estado"]]);

                // Si el estado cambió mientras tanto, no se regresa el inventario dos veces
                if ($cambio->rowCount() === 1) $conexion->commit(); else $conexion->rollBack();

            } catch (Exception $e) {
                $conexion->rollBack();
                error_log("Error cancelando pedido: " . $e->getMessage());
            }
        }
    }

    header("Location: " . BASE_URL . "/comerciante/pedidos.php" . (!empty($_GET["estado"]) ? "?estado=" . urlencode($_GET["estado"]) : ""));
    exit;
}

$filtro = $_GET["estado"] ?? "activos";

$sql = "SELECT * FROM pedidos WHERE id_negocio = ?";
if ($filtro === "activos") {
    $sql .= " AND estado IN ('pendiente','aceptado','listo','en_camino')";
} elseif ($filtro !== "todos") {
    $sql .= " AND estado = " . $conexion->quote($filtro);
}
$sql .= " ORDER BY fecha_creacion DESC";

$consulta = $conexion->prepare($sql);
$consulta->execute([$negocio["id_negocio"]]);
$pedidos = $consulta->fetchAll();

$csrf = tokenCSRF();

$etiquetaBoton = [
    "pendiente" => "Aceptar pedido",
    "aceptado" => "Marcar listo / en camino",
    "listo" => "Marcar entregado",
    "en_camino" => "Marcar entregado",
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pedidos | Conecta Almoloya</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/estilos.css">
</head>
<body>

<div class="panel-shell">
    <?php imprimirMenuComerciante("pedidos.php", $_SESSION["comerciante"]["nombre"]); ?>

    <div class="panel-contenido">
        <div class="panel-encabezado"><h1>Pedidos recibidos</h1></div>

        <div style="margin-bottom:16px;">
            <a href="?estado=activos" class="btn-mini <?php echo $filtro==='activos'?'btn-mini-verde':'btn-mini-gris'; ?>">Activos</a>
            <a href="?estado=entregado" class="btn-mini <?php echo $filtro==='entregado'?'btn-mini-verde':'btn-mini-gris'; ?>">Entregados</a>
            <a href="?estado=cancelado" class="btn-mini <?php echo $filtro==='cancelado'?'btn-mini-verde':'btn-mini-gris'; ?>">Cancelados</a>
            <a href="?estado=no_recogido" class="btn-mini <?php echo $filtro==='no_recogido'?'btn-mini-verde':'btn-mini-gris'; ?>">No recogidos</a>
            <a href="?estado=todos" class="btn-mini <?php echo $filtro==='todos'?'btn-mini-verde':'btn-mini-gris'; ?>">Todos</a>
        </div>

        <?php if (empty($pedidos)): ?>
            <p style="color:var(--gris-texto);">No hay pedidos en esta vista.</p>
        <?php else: ?>

            <?php foreach ($pedidos as $p): ?>

                <?php
                $detalle = $conexion->prepare("SELECT * FROM detalle_pedido WHERE id_pedido = ?");
                $detalle->execute([$p["id_pedido"]]);
                $productos = $detalle->fetchAll();
                ?>

                <div class="carrito-tienda">
                    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
                        <div>
                            <strong><?php echo escapar($p["folio"]); ?></strong>
                            <span class="pill pill-<?php echo $p["estado"]; ?>" style="margin-left:8px;"><?php echo escapar(str_replace("_"," ",$p["estado"])); ?></span>
                            <div style="font-size:13px;color:var(--gris-texto);margin-top:4px;">
                                <?php echo $p["tipo_entrega"] === "domicilio" ? "🚚 Entrega a domicilio" : "🏪 El cliente recoge en tienda"; ?>
                                · <a class="enlace-whatsapp" target="_blank" rel="noopener" href="<?php echo escapar(enlaceWhatsApp($p["telefono_contacto"], "Hola, te escribo sobre tu pedido " . $p["folio"] . ".")); ?>">WhatsApp <?php echo escapar($p["telefono_contacto"]); ?></a>
                                <?php if ($p["cupon"]): ?> · Cupón <?php echo escapar($p["cupon"]); ?> (-$<?php echo number_format($p["descuento"], 2); ?>)<?php endif; ?>
                                <?php if ($p["fecha_limite"]): ?> · Límite: <?php echo date("d/m H:i", strtotime($p["fecha_limite"])); ?><?php endif; ?>
                            </div>
                            <?php if ($p["direccion_entrega"]): ?>
                                <div style="font-size:13px;color:var(--gris-texto);">📍 <?php echo escapar($p["direccion_entrega"]); ?></div>
                            <?php endif; ?>
                        </div>

                        <div style="text-align:right;">
                            <div style="font-size:20px;font-weight:800;color:var(--verde-oscuro);">$<?php echo number_format($p["total"],2); ?></div>

                            <?php if (isset($etiquetaBoton[$p["estado"]])): ?>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="token" value="<?php echo escapar($csrf); ?>">
                                    <input type="hidden" name="id_pedido" value="<?php echo (int)$p['id_pedido']; ?>">
                                    <button type="submit" name="accion" value="avanzar" class="btn-mini btn-mini-verde"><?php echo $etiquetaBoton[$p["estado"]]; ?></button>
                                </form>
                            <?php endif; ?>

                            <?php if (in_array($p["estado"], ["pendiente","aceptado","listo"])): ?>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="token" value="<?php echo escapar($csrf); ?>">
                                    <input type="hidden" name="id_pedido" value="<?php echo (int)$p['id_pedido']; ?>">
                                    <button type="submit" name="accion" value="cancelar" class="btn-mini btn-mini-rojo" onclick="return confirm('¿Cancelar este pedido? El inventario se regresará.')">Cancelar</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if (!empty($p["notas"])): ?>
                        <div class="alerta alerta-info" style="margin:10px 0 0;">📝 <?php echo escapar($p["notas"]); ?></div>
                    <?php endif; ?>

                    <ul style="margin:12px 0 0;padding-left:18px;font-size:14px;">
                        <?php foreach ($productos as $d): ?>
                            <li><?php echo (int)$d["cantidad"]; ?>x <?php echo escapar($d["nombre_producto"]); ?> — $<?php echo number_format($d["subtotal"],2); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>

            <?php endforeach; ?>

        <?php endif; ?>
    </div>
</div>

</body>
</html>
