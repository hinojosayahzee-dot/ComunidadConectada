<?php
require_once __DIR__ . "/../includes/sesion.php";

require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../includes/funciones.php";
require_once __DIR__ . "/../includes/funciones_panel.php";

requiereComercianteSesion();

$idComerciante = $_SESSION["comerciante"]["id_comerciante"];

$negocio = $conexion->prepare("SELECT * FROM negocios WHERE id_comerciante = ?");
$negocio->execute([$idComerciante]);
$negocio = $negocio->fetch();

if ($negocio && $_SERVER["REQUEST_METHOD"] === "POST") {
    if (!validarCSRF($_POST["token"] ?? "")) {
        avisarYRedirigir("La página expiró. Intenta de nuevo.", "/comerciante/panel.php");
    }
    $conexion->prepare("UPDATE negocios SET pausado = ? WHERE id_negocio = ?")
        ->execute([($_POST["pausar"] ?? "") === "1" ? 1 : 0, $negocio["id_negocio"]]);
    header("Location: " . BASE_URL . "/comerciante/panel.php");
    exit;
}

$resumen = ["pendientes" => 0, "productos" => 0, "ventas_mes" => 0, "calificacion" => 0];
$pedidosRecientes = [];

if ($negocio) {

    liberarPedidosVencidos($conexion);

    $consultaPendientes = $conexion->prepare("
        SELECT COUNT(*) FROM pedidos WHERE id_negocio = ? AND estado IN ('pendiente','aceptado','listo','en_camino')
    ");
    $consultaPendientes->execute([$negocio["id_negocio"]]);
    $resumen["pendientes"] = (int)$consultaPendientes->fetchColumn();

    $resumen["productos"] = (int)$conexion->query("SELECT COUNT(*) FROM productos WHERE id_negocio = {$negocio['id_negocio']} AND estado = 'disponible'")->fetchColumn();

    $resumen["ventas_mes"] = (float)$conexion->query("
        SELECT COALESCE(SUM(total),0) FROM pedidos
        WHERE id_negocio = {$negocio['id_negocio']} AND estado = 'entregado'
          AND MONTH(fecha_creacion) = MONTH(CURDATE()) AND YEAR(fecha_creacion) = YEAR(CURDATE())
    ")->fetchColumn();

    $resumen["calificacion"] = (float)$conexion->query("
        SELECT COALESCE(AVG(estrellas),0) FROM calificaciones WHERE id_negocio = {$negocio['id_negocio']}
    ")->fetchColumn();

    $consultaRecientes = $conexion->prepare("
        SELECT * FROM pedidos WHERE id_negocio = ? ORDER BY fecha_creacion DESC LIMIT 8
    ");
    $consultaRecientes->execute([$negocio["id_negocio"]]);
    $pedidosRecientes = $consultaRecientes->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel del comerciante | Conecta Almoloya</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/estilos.css">
</head>
<body>

<div class="panel-shell">
    <?php imprimirMenuComerciante("panel.php", $_SESSION["comerciante"]["nombre"]); ?>

    <div class="panel-contenido">
        <div class="panel-encabezado">
            <h1>Hola, <?php echo escapar($_SESSION["comerciante"]["nombre"]); ?> 👋</h1>
            <a href="<?php echo BASE_URL; ?>/index.php" class="btn-tenue" style="width:auto;">Ver sitio público</a>
        </div>

        <?php if (!$negocio): ?>

            <div class="alerta alerta-info">
                Todavía no has creado tu negocio. <a href="<?php echo BASE_URL; ?>/comerciante/negocio.php">Crea tu negocio aquí →</a>
            </div>

        <?php else: ?>

            <?php $miTienda = urlAbsoluta("/negocio.php?slug=" . urlencode($negocio["slug"])); ?>
            <div class="alerta alerta-info">
                Tu tienda en línea: <a href="<?php echo escapar($miTienda); ?>"><strong><?php echo escapar($miTienda); ?></strong></a><br>
                <a class="btn-mini btn-mini-verde" target="_blank" rel="noopener"
                   href="https://wa.me/?text=<?php echo rawurlencode("Ya puedes ver mi catálogo y pedir en línea: " . $miTienda); ?>">Compartir por WhatsApp</a>
            </div>

            <form method="POST" class="lealtad estado-pedidos">
                <input type="hidden" name="token" value="<?php echo escapar(tokenCSRF()); ?>">
                <input type="hidden" name="pausar" value="<?php echo $negocio["pausado"] ? 0 : 1; ?>">
                <span><?php echo $negocio["pausado"] ? "⏸️ <b>Tu negocio está en pausa.</b> No entran pedidos nuevos." : "🟢 <b>Estás recibiendo pedidos.</b>"; ?></span>
                <button type="submit" class="btn-mini <?php echo $negocio["pausado"] ? "btn-mini-verde" : "btn-mini-gris"; ?>"><?php echo $negocio["pausado"] ? "Reanudar pedidos" : "Pausar pedidos"; ?></button>
            </form>

            <?php
            $pasos = [
                ["Sube tu logo", !empty($negocio["logo"]), "negocio.php"],
                ["Pon tu horario", $negocio["hora_apertura"] && $negocio["hora_cierre"], "negocio.php"],
                ["Escribe una descripción", trim((string)$negocio["descripcion"]) !== "", "negocio.php"],
                ["Publica al menos 3 productos", $resumen["productos"] >= 3, "producto_nuevo.php"],
            ];
            $hechos = count(array_filter(array_column($pasos, 1)));
            ?>
            <?php if ($hechos < count($pasos)): ?>
                <div class="lealtad guia">
                    <strong>Completa tu negocio: <?php echo $hechos; ?> de <?php echo count($pasos); ?></strong>
                    <progress max="<?php echo count($pasos); ?>" value="<?php echo $hechos; ?>"></progress>
                    <ul>
                        <?php foreach ($pasos as [$texto, $listo, $archivo]): ?>
                            <li><?php if ($listo): ?>✅ <s><?php echo $texto; ?></s><?php else: ?>⬜ <a href="<?php echo BASE_URL; ?>/comerciante/<?php echo $archivo; ?>"><?php echo $texto; ?> →</a><?php endif; ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <nav class="accesos accesos-panel" aria-label="Accesos rápidos">
                <?php foreach ([
                    "producto_nuevo.php" => ["➕", "Agregar producto"],
                    "pedidos.php" => ["🧾", "Ver pedidos"],
                    "productos.php" => ["📦", "Mis productos"],
                    "promociones.php" => ["🎟️", "Promociones"],
                ] as $archivo => [$icono, $texto]): ?>
                    <a class="acceso" href="<?php echo BASE_URL; ?>/comerciante/<?php echo $archivo; ?>"><span aria-hidden="true"><?php echo $icono; ?></span><div><strong><?php echo $texto; ?></strong></div></a>
                <?php endforeach; ?>
            </nav>

            <?php
            $bajos = $conexion->prepare("SELECT nombre, stock FROM productos WHERE id_negocio = ? AND estado = 'disponible' AND controla_inventario = 1 AND stock <= 5 ORDER BY stock LIMIT 8");
            $bajos->execute([$negocio["id_negocio"]]);
            $bajos = $bajos->fetchAll();
            ?>
            <?php if ($bajos): ?>
                <div class="alerta alerta-error">
                    <strong>⚠️ Inventario bajo:</strong>
                    <?php echo escapar(implode(", ", array_map(fn($b) => $b["nombre"] . " (" . $b["stock"] . ")", $bajos))); ?>.
                    <a href="<?php echo BASE_URL; ?>/comerciante/productos.php"><strong>Actualizar productos</strong></a>
                </div>
            <?php endif; ?>

            <div class="tarjetas-resumen">
                <div class="tarjeta-resumen"><strong><?php echo $resumen["pendientes"]; ?></strong><span>Pedidos activos</span></div>
                <div class="tarjeta-resumen"><strong><?php echo $resumen["productos"]; ?></strong><span>Productos publicados</span></div>
                <div class="tarjeta-resumen"><strong>$<?php echo number_format($resumen["ventas_mes"],2); ?></strong><span>Ventas entregadas este mes</span></div>
                <div class="tarjeta-resumen"><strong><?php echo number_format($resumen["calificacion"],1); ?> ★</strong><span>Calificación promedio</span></div>
            </div>

            <h3>Pedidos recientes</h3>

            <?php if (empty($pedidosRecientes)): ?>
                <p style="color:var(--gris-texto);">Todavía no has recibido pedidos.</p>
            <?php else: ?>
                <table class="tabla-panel">
                    <tr><th>Folio</th><th>Entrega</th><th>Total</th><th>Estado</th><th>Fecha</th></tr>
                    <?php foreach ($pedidosRecientes as $p): ?>
                        <tr>
                            <td><?php echo escapar($p["folio"]); ?></td>
                            <td><?php echo $p["tipo_entrega"] === "domicilio" ? "🚚 Domicilio" : "🏪 Recoger"; ?></td>
                            <td>$<?php echo number_format($p["total"],2); ?></td>
                            <td><span class="pill pill-<?php echo $p["estado"]; ?>"><?php echo escapar(str_replace("_"," ",$p["estado"])); ?></span></td>
                            <td><?php echo date("d/m/Y H:i", strtotime($p["fecha_creacion"])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
                <p style="margin-top:12px;"><a href="<?php echo BASE_URL; ?>/comerciante/pedidos.php">Ver todos los pedidos →</a></p>
            <?php endif; ?>

        <?php endif; ?>
    </div>
</div>

</body>
</html>
