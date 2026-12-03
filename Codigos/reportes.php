<?php
require_once __DIR__ . "/../includes/sesion.php";

require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../includes/funciones.php";
require_once __DIR__ . "/../includes/funciones_panel.php";

requiereComercianteSesion();

$consulta = $conexion->prepare("SELECT id_negocio FROM negocios WHERE id_comerciante = ?");
$consulta->execute([$_SESSION["comerciante"]["id_comerciante"]]);
$idNegocio = $consulta->fetchColumn();
if (!$idNegocio) {
    avisarYRedirigir("Primero crea tu negocio para poder ver reportes.", "/comerciante/negocio.php");
}

$filas = function ($sql) use ($conexion, $idNegocio) {
    $c = $conexion->prepare($sql);
    $c->execute([$idNegocio]);
    return $c->fetchAll();
};

// Ventas = pedidos entregados
$semanas = $filas("SELECT YEARWEEK(fecha_creacion, 3) AS semana, MIN(DATE(fecha_creacion)) AS desde,
        COUNT(*) AS pedidos, SUM(total) AS ventas, SUM(comision) AS comisiones
    FROM pedidos WHERE id_negocio = ? AND estado = 'entregado'
    GROUP BY YEARWEEK(fecha_creacion, 3) ORDER BY semana DESC LIMIT 8");

$masVendidos = $filas("SELECT d.nombre_producto, SUM(d.cantidad) AS unidades, SUM(d.subtotal) AS importe
    FROM detalle_pedido d INNER JOIN pedidos p ON p.id_pedido = d.id_pedido
    WHERE p.id_negocio = ? AND p.estado = 'entregado'
    GROUP BY d.nombre_producto ORDER BY unidades DESC LIMIT 5");

$maximo = $semanas ? max(array_column($semanas, "ventas")) : 0;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes | Conecta Almoloya</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/estilos.css">
</head>
<body>
<div class="panel-shell">
    <?php imprimirMenuComerciante("reportes.php", $_SESSION["comerciante"]["nombre"]); ?>
    <div class="panel-contenido">
        <div class="panel-encabezado"><h1>Reporte de ventas</h1></div>
        <p class="gris">Cuenta solo pedidos entregados.</p>

        <h3>Ventas por semana</h3>
        <?php if (!$semanas): ?>
            <div class="sin-productos">Todavía no tienes pedidos entregados.</div>
        <?php else: ?>
            <table class="tabla-panel">
                <tr><th>Semana del</th><th>Pedidos</th><th>Total cobrado</th><th>Comisiones incluidas</th><th>Comparación</th></tr>
                <?php foreach ($semanas as $s): ?>
                    <tr>
                        <td><?php echo date("d/m/Y", strtotime($s["desde"])); ?></td>
                        <td><?php echo (int)$s["pedidos"]; ?></td>
                        <td>$<?php echo number_format($s["ventas"], 2); ?></td>
                        <td>$<?php echo number_format($s["comisiones"], 2); ?></td>
                        <td><div class="barra-venta" style="width:<?php echo $maximo > 0 ? round(140 * $s["ventas"] / $maximo) : 0; ?>px"></div></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>

        <h3>Lo más vendido</h3>
        <?php if (!$masVendidos): ?>
            <p class="gris">Aún no hay datos.</p>
        <?php else: ?>
            <table class="tabla-panel">
                <tr><th>Producto</th><th>Unidades</th><th>Importe</th></tr>
                <?php foreach ($masVendidos as $p): ?>
                    <tr><td><?php echo escapar($p["nombre_producto"]); ?></td><td><?php echo (int)$p["unidades"]; ?></td><td>$<?php echo number_format($p["importe"], 2); ?></td></tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
