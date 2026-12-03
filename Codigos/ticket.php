<?php
require_once __DIR__ . "/../includes/sesion.php";

require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../includes/funciones.php";

requiereClienteSesion();

$idCliente = $_SESSION["cliente"]["id_cliente"];

$folios = [];
if (!empty($_GET["folios"])) {
    $folios = array_filter(array_map("trim", explode(",", $_GET["folios"])));
} elseif (!empty($_GET["folio"])) {
    $folios = [trim($_GET["folio"])];
}

if (empty($folios)) {
    header("Location: " . BASE_URL . "/cliente/mis_pedidos.php");
    exit;
}

$marcadores = implode(",", array_fill(0, count($folios), "?"));
$consulta = $conexion->prepare("
    SELECT p.*, n.nombre AS nombre_negocio, n.direccion AS direccion_negocio, n.telefono_whatsapp, n.slug
    FROM pedidos p
    INNER JOIN negocios n ON n.id_negocio = p.id_negocio
    WHERE p.folio IN ($marcadores) AND p.id_cliente = ?
");
$consulta->execute([...$folios, $idCliente]);
$pedidos = $consulta->fetchAll();

if (empty($pedidos)) {
    avisarYRedirigir("No encontramos ese pedido o no te pertenece.", "/cliente/mis_pedidos.php");
}

$errores = $_SESSION["errores_checkout"] ?? [];
unset($_SESSION["errores_checkout"]);

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket de pedido | Conecta Almoloya</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/estilos.css">
</head>
<body>
<?php require_once __DIR__ . "/../includes/header_publico.php"; ?>

<main class="contenedor" style="margin:40px auto;max-width:900px;">

    <h1 style="text-align:center;">¡Gracias por tu pedido!</h1>
    <p style="text-align:center;color:var(--gris-texto);">Guarda o imprime cada ticket; lo necesitarás al recoger o recibir tu pedido.</p>

    <?php if (!empty($errores)): ?>
        <div class="alerta alerta-error">
            Algunos productos no pudieron procesarse:
            <ul><?php foreach ($errores as $e): ?><li><?php echo escapar($e); ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>

    <div style="display:grid;gap:26px;margin-top:20px;">
        <?php foreach ($pedidos as $pedido): ?>

            <div class="ticket-tarjeta">
                <div style="text-align:center;">🎟️</div>
                <div class="ticket-folio"><?php echo escapar($pedido["folio"]); ?></div>

                <div class="ticket-linea"><span>Negocio</span><strong><?php echo escapar($pedido["nombre_negocio"]); ?></strong></div>
                <div class="ticket-linea"><span>Entrega</span><strong><?php echo $pedido["tipo_entrega"] === "domicilio" ? "🚚 A domicilio" : "🏪 Recoger en tienda"; ?></strong></div>

                <?php if ($pedido["tipo_entrega"] === "domicilio"): ?>
                    <div class="ticket-linea"><span>Dirección</span><strong><?php echo escapar($pedido["direccion_entrega"]); ?></strong></div>
                <?php else: ?>
                    <div class="ticket-linea"><span>Recoger en</span><strong><?php echo escapar($pedido["direccion_negocio"]); ?></strong></div>
                <?php endif; ?>

                <?php if ($pedido["fecha_limite"]): ?>
                    <div class="ticket-linea"><span>Recoger antes de</span><strong><?php echo date("d/m/Y H:i", strtotime($pedido["fecha_limite"])); ?></strong></div>
                <?php endif; ?>

                <hr style="border:none;border-top:1px dashed var(--borde);margin:14px 0;">

                <?php
                $detalle = $conexion->prepare("SELECT * FROM detalle_pedido WHERE id_pedido = ?");
                $detalle->execute([$pedido["id_pedido"]]);
                foreach ($detalle->fetchAll() as $d):
                ?>
                    <div class="ticket-linea">
                        <span><?php echo (int)$d["cantidad"]; ?>x <?php echo escapar($d["nombre_producto"]); ?></span>
                        <span>$<?php echo number_format($d["subtotal"],2); ?></span>
                    </div>
                <?php endforeach; ?>

                <hr style="border:none;border-top:1px dashed var(--borde);margin:14px 0;">

                <?php if (!empty($pedido["notas"])): ?>
                    <div class="ticket-linea"><span>Notas</span><span><?php echo escapar($pedido["notas"]); ?></span></div>
                <?php endif; ?>
                <div class="ticket-linea"><span>Subtotal</span><span>$<?php echo number_format($pedido["subtotal"],2); ?></span></div>
                <?php if ($pedido["comision"] > 0): ?>
                    <div class="ticket-linea"><span>Comisión (pedido &lt; $<?php echo number_format(MONTO_MINIMO_SIN_COMISION,0); ?>)</span><span>$<?php echo number_format($pedido["comision"],2); ?></span></div>
                <?php endif; ?>
                <?php if ($pedido["costo_envio"] > 0): ?>
                    <div class="ticket-linea"><span>Envío a domicilio</span><span>$<?php echo number_format($pedido["costo_envio"],2); ?></span></div>
                <?php endif; ?>
                <?php if ($pedido["descuento"] > 0): ?>
                    <div class="ticket-linea"><span>Cupón <?php echo escapar($pedido["cupon"]); ?></span><span>-$<?php echo number_format($pedido["descuento"],2); ?></span></div>
                <?php endif; ?>
                <div class="ticket-linea" style="font-weight:800;font-size:17px;color:var(--verde-oscuro);"><span>Total</span><span>$<?php echo number_format($pedido["total"],2); ?></span></div>

                <?php
                $detalle->execute([$pedido["id_pedido"]]);
                $mensaje = "Hola " . $pedido["nombre_negocio"] . ", hice el pedido " . $pedido["folio"] . ":\n";
                foreach ($detalle->fetchAll() as $d) $mensaje .= "• " . $d["cantidad"] . " x " . $d["nombre_producto"] . "\n";
                if (!empty($pedido["notas"])) $mensaje .= "Notas: " . $pedido["notas"] . "\n";
                $mensaje .= "Total: $" . number_format($pedido["total"], 2) . "\n";
                $mensaje .= $pedido["tipo_entrega"] === "domicilio" ? "Entregar en: " . $pedido["direccion_entrega"] : "Paso a recogerlo.";
                ?>
                <a class="btn-whatsapp" style="display:block;margin-top:14px;" target="_blank" rel="noopener"
                   href="<?php echo escapar(enlaceWhatsApp($pedido["telefono_whatsapp"], $mensaje)); ?>">💬 Enviar pedido por WhatsApp</a>

                <?php echo barraEstado($pedido["estado"], $pedido["tipo_entrega"]); ?>
            </div>

        <?php endforeach; ?>
    </div>

    <div style="text-align:center;margin-top:30px;">
        <a href="<?php echo BASE_URL; ?>/cliente/mis_pedidos.php" class="btn-principal" style="text-decoration:none;">Ver todos mis pedidos</a>
    </div>

</main>

<?php require_once __DIR__ . "/../includes/footer_publico.php"; ?>
</body>
</html>
