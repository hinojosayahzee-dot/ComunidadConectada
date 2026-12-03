<?php
require_once __DIR__ . "/../includes/sesion.php";

require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../includes/funciones.php";

requiereClienteSesion();

$idCliente = $_SESSION["cliente"]["id_cliente"];

liberarPedidosVencidos($conexion);

$consulta = $conexion->prepare("
    SELECT p.*, n.nombre AS nombre_negocio, n.slug
    FROM pedidos p
    INNER JOIN negocios n ON n.id_negocio = p.id_negocio
    WHERE p.id_cliente = ?
    ORDER BY p.fecha_creacion DESC
");
$consulta->execute([$idCliente]);
$pedidos = $consulta->fetchAll();

// =====================================================
// TIENDAS RECOMENDADAS: negocios donde el cliente compra
// con más frecuencia, con sus productos más pedidos ahí.
// =====================================================
$recomendadas = $conexion->prepare("
    SELECT
        n.id_negocio, n.nombre, n.slug, n.logo,
        COUNT(DISTINCT p.id_pedido) AS veces_comprado
    FROM pedidos p
    INNER JOIN negocios n ON n.id_negocio = p.id_negocio
    WHERE p.id_cliente = ? AND p.estado NOT IN ('cancelado','no_recogido')
    GROUP BY n.id_negocio
    ORDER BY veces_comprado DESC
    LIMIT 3
");
$recomendadas->execute([$idCliente]);
$tiendasRecomendadas = $recomendadas->fetchAll();

foreach ($tiendasRecomendadas as &$tienda) {
    $topProductos = $conexion->prepare("
        SELECT dp.nombre_producto, SUM(dp.cantidad) AS cantidad_total
        FROM detalle_pedido dp
        INNER JOIN pedidos p ON p.id_pedido = dp.id_pedido
        WHERE p.id_cliente = ? AND p.id_negocio = ?
        GROUP BY dp.nombre_producto
        ORDER BY cantidad_total DESC
        LIMIT 3
    ");
    $topProductos->execute([$idCliente, $tienda["id_negocio"]]);
    $tienda["productos_frecuentes"] = $topProductos->fetchAll();
}
unset($tienda);

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis pedidos | Conecta Almoloya</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/estilos.css">
</head>
<body>
<?php require_once __DIR__ . "/../includes/header_publico.php"; ?>

<main class="contenedor" style="margin:40px auto;">

    <?php if (!empty($tiendasRecomendadas)): ?>
    <section style="margin-bottom:40px;">
        <h2>Tiendas recomendadas para ti</h2>
        <p style="color:var(--gris-texto);">Basado en los negocios donde compras más seguido.</p>

        <div class="negocios-grid">
            <?php foreach ($tiendasRecomendadas as $tienda): ?>
                <a href="<?php echo BASE_URL; ?>/negocio.php?slug=<?php echo urlencode($tienda["slug"]); ?>" class="negocio-card" style="text-decoration:none;color:inherit;">
                    <div class="negocio-imagen">
                        <?php if ($tienda["logo"]): ?>
                            <img src="<?php echo escapar(urlRecurso($tienda["logo"])); ?>" alt="">
                        <?php else: ?>🏪<?php endif; ?>
                    </div>
                    <div class="negocio-info">
                        <h3><?php echo escapar($tienda["nombre"]); ?></h3>
                        <p>Has comprado aquí <?php echo (int)$tienda["veces_comprado"]; ?> veces.</p>
                        <?php if (!empty($tienda["productos_frecuentes"])): ?>
                            <p style="font-size:12px;">
                                Tus favoritos:
                                <?php echo escapar(implode(", ", array_column($tienda["productos_frecuentes"], "nombre_producto"))); ?>
                            </p>
                        <?php endif; ?>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <h2>Mis pedidos</h2>

    <?php if (empty($pedidos)): ?>
        <div class="sin-productos">
            <h3>Todavía no tienes pedidos</h3>
            <p>Explora los negocios de tu comunidad y haz tu primer pedido.</p>
            <a href="<?php echo BASE_URL; ?>/index.php#negocios" class="btn-principal" style="display:inline-block;margin-top:14px;text-decoration:none;">Ver negocios</a>
        </div>
    <?php else: ?>
        <table class="tabla-panel">
            <tr>
                <th>Folio</th><th>Negocio</th><th>Entrega</th><th>Total</th><th>Estado</th><th>Límite</th><th></th>
            </tr>
            <?php foreach ($pedidos as $p): ?>
                <tr>
                    <td><strong><?php echo escapar($p["folio"]); ?></strong></td>
                    <td><a href="<?php echo BASE_URL; ?>/negocio.php?slug=<?php echo urlencode($p["slug"]); ?>"><?php echo escapar($p["nombre_negocio"]); ?></a></td>
                    <td><?php echo $p["tipo_entrega"] === "domicilio" ? "🚚 Domicilio" : "🏪 Recoger"; ?></td>
                    <td>$<?php echo number_format($p["total"],2); ?></td>
                    <td><?php echo barraEstado($p["estado"], $p["tipo_entrega"]); ?></td>
                    <td><?php echo $p["fecha_limite"] ? date("d/m H:i", strtotime($p["fecha_limite"])) : "—"; ?></td>
                    <td>
                        <a href="<?php echo BASE_URL; ?>/carrito/ticket.php?folio=<?php echo urlencode($p["folio"]); ?>" class="btn-mini btn-mini-gris">Ver ticket</a>
                        <form method="POST" action="<?php echo BASE_URL; ?>/carrito/repetir.php" style="display:inline;">
                            <input type="hidden" name="token" value="<?php echo escapar(tokenCSRF()); ?>">
                            <input type="hidden" name="pedido" value="<?php echo (int)$p["id_pedido"]; ?>">
                            <button type="submit" class="btn-mini btn-mini-verde">Volver a pedir</button>
                        </form>
                        <?php if ($p["estado"] === "pendiente"): ?>
                            <form method="POST" action="<?php echo BASE_URL; ?>/carrito/cancelar.php" style="display:inline;" onsubmit="return confirm('¿Cancelar este pedido?')">
                                <input type="hidden" name="token" value="<?php echo escapar(tokenCSRF()); ?>">
                                <input type="hidden" name="pedido" value="<?php echo (int)$p["id_pedido"]; ?>">
                                <button type="submit" class="btn-mini btn-mini-rojo">Cancelar pedido</button>
                            </form>
                        <?php endif; ?>
                        <?php if ($p["estado"] === "entregado" && !$p["calificado"]): ?>
                            <a href="<?php echo BASE_URL; ?>/calificaciones/calificar.php?pedido=<?php echo (int)$p["id_pedido"]; ?>" class="btn-mini btn-mini-verde">Calificar</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

</main>

<?php require_once __DIR__ . "/../includes/footer_publico.php"; ?>
</body>
</html>
