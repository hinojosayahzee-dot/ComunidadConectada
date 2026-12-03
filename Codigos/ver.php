<?php
require_once __DIR__ . "/../includes/sesion.php";

require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../includes/funciones.php";

requiereClienteSesion();

$idCliente = $_SESSION["cliente"]["id_cliente"];

$tieneMembresia = sincronizarMembresia($conexion, $idCliente);

$consulta = $conexion->prepare("
    SELECT
        c.id_carrito, c.cantidad, c.id_producto, c.id_negocio,
        p.nombre AS nombre_producto, p.precio, p.imagen, p.stock, p.controla_inventario, p.estado AS estado_producto,
        n.nombre AS nombre_negocio, n.slug, n.ofrece_domicilio, n.costo_envio, n.estado AS estado_negocio
    FROM carrito c
    INNER JOIN productos p ON p.id_producto = c.id_producto
    INNER JOIN negocios n ON n.id_negocio = c.id_negocio
    WHERE c.id_cliente = ?
    ORDER BY n.nombre, p.nombre
");
$consulta->execute([$idCliente]);
$filas = $consulta->fetchAll();

// Agrupar por negocio
$tiendas = [];
foreach ($filas as $fila) {
    $idNegocio = $fila["id_negocio"];
    if (!isset($tiendas[$idNegocio])) {
        $tiendas[$idNegocio] = [
            "nombre" => $fila["nombre_negocio"],
            "slug" => $fila["slug"],
            "ofrece_domicilio" => $fila["ofrece_domicilio"],
            "costo_envio" => $fila["costo_envio"],
            "productos" => [],
            "subtotal" => 0,
        ];
    }

    $disponible = $fila["estado_producto"] === "disponible" && $fila["estado_negocio"] === "activo";
    $subtotalLinea = $fila["precio"] * $fila["cantidad"];

    $tiendas[$idNegocio]["productos"][] = $fila + ["disponible" => $disponible, "subtotal_linea" => $subtotalLinea];

    if ($disponible) {
        $tiendas[$idNegocio]["subtotal"] += $subtotalLinea;
    }
}

$csrf = tokenCSRF();

$errores = $_SESSION["errores_checkout"] ?? [];
unset($_SESSION["errores_checkout"]);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi carrito | Conecta Almoloya</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/estilos.css">
</head>
<body>
<?php require_once __DIR__ . "/../includes/header_publico.php"; ?>

<main class="contenedor">

    <a href="<?php echo BASE_URL; ?>/index.php#negocios" class="volver">← Seguir comprando</a>

    <h1>Mi carrito</h1>

    <?php foreach ($errores as $e): ?><div class="alerta alerta-error"><?php echo escapar($e); ?></div><?php endforeach; ?>

    <?php if (empty($tiendas)): ?>

        <div class="sin-productos">
            <h3>Tu carrito está vacío</h3>
            <p>Explora los negocios de tu comunidad y agrega productos.</p>
            <a href="<?php echo BASE_URL; ?>/index.php#negocios" class="btn-principal" style="display:inline-block;margin-top:14px;text-decoration:none;">Ver negocios</a>
        </div>

    <?php else: ?>

        <?php if (!$tieneMembresia): ?>
            <div class="alerta alerta-info">
                Los pedidos por tienda menores a $<?php echo number_format(MONTO_MINIMO_SIN_COMISION,2); ?> MXN tienen una comisión del
                <?php echo (int)(PORCENTAJE_COMISION*100); ?>%. <a href="<?php echo BASE_URL; ?>/cliente/membresia.php">Hazte socio</a> y evítala.
            </div>
        <?php endif; ?>

        <form method="POST" action="<?php echo BASE_URL; ?>/carrito/confirmar.php" id="formCheckout">
            <input type="hidden" name="token" value="<?php echo escapar($csrf); ?>">

            <div class="carrito-layout">

                <div>
                    <?php foreach ($tiendas as $idNegocio => $tienda): ?>

                        <div class="carrito-tienda">
                            <h3><?php echo escapar($tienda["nombre"]); ?></h3>

                            <?php foreach ($tienda["productos"] as $prod): ?>
                                <div class="carrito-fila">
                                    <div class="carrito-producto">
                                        <div class="carrito-miniatura">
                                            <?php if ($prod["imagen"]): ?>
                                                <img src="<?php echo escapar(urlRecurso($prod["imagen"])); ?>" style="width:100%;height:100%;object-fit:cover;">
                                            <?php else: ?>📦<?php endif; ?>
                                        </div>
                                        <div>
                                            <strong><?php echo escapar($prod["nombre_producto"]); ?></strong><br>
                                            <small>$<?php echo number_format($prod["precio"],2); ?> c/u</small>
                                            <?php if (!$prod["disponible"]): ?><br><small style="color:var(--rojo);">Ya no disponible, se excluirá</small><?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="carrito-acciones">
                                        <input type="number" form="item<?php echo (int)$prod['id_carrito']; ?>" name="cantidad" value="<?php echo (int)$prod['cantidad']; ?>" min="1"
                                               max="<?php echo $prod['controla_inventario'] ? max(1,(int)$prod['stock']) : 99; ?>"
                                               onchange="this.form.submit()" aria-label="Cantidad">
                                        <strong>$<?php echo number_format($prod["subtotal_linea"],2); ?></strong>
                                        <button type="submit" form="borrar<?php echo (int)$prod['id_carrito']; ?>" class="btn-mini btn-mini-rojo" aria-label="Quitar">✕</button>
                                    </div>
                                </div>
                            <?php endforeach; ?>

                            <div class="campo" style="margin-top:14px;">
                                <label for="cupon_<?php echo $idNegocio; ?>">¿Tienes un cupón de esta tienda?</label>
                                <input type="text" id="cupon_<?php echo $idNegocio; ?>" name="cupon_<?php echo $idNegocio; ?>" maxlength="20" placeholder="Código (opcional)">
                            </div>

                            <div class="campo">
                                <label for="notas_<?php echo $idNegocio; ?>">Notas para el negocio (opcional)</label>
                                <textarea id="notas_<?php echo $idNegocio; ?>" name="notas_<?php echo $idNegocio; ?>" maxlength="500" placeholder="Ejemplo: sin cebolla, tocar el portón"></textarea>
                            </div>

                            <div style="margin-top:14px;">
                                <label style="font-weight:700;display:block;margin-bottom:8px;">Entrega para esta tienda</label>

                                <label style="font-weight:500;margin-right:16px;">
                                    <input type="radio" name="entrega_<?php echo $idNegocio; ?>" value="recoger" checked
                                           onclick="document.getElementById('dir_<?php echo $idNegocio; ?>').style.display='none'">
                                    Recoger en tienda
                                </label>

                                <?php if ($tienda["ofrece_domicilio"]): ?>
                                    <label style="font-weight:500;">
                                        <input type="radio" name="entrega_<?php echo $idNegocio; ?>" value="domicilio"
                                               onclick="document.getElementById('dir_<?php echo $idNegocio; ?>').style.display='block'">
                                        Envío a domicilio (+$<?php echo number_format($tienda["costo_envio"],2); ?>)
                                    </label>
                                <?php endif; ?>

                                <div id="dir_<?php echo $idNegocio; ?>" style="display:none;margin-top:10px;">
                                    <input type="text" name="direccion_<?php echo $idNegocio; ?>" placeholder="Dirección completa de entrega" style="width:100%;padding:10px;border:1px solid var(--borde);border-radius:8px;">
                                </div>
                            </div>
                        </div>

                    <?php endforeach; ?>

                    <div class="campo">
                        <label for="telefono_contacto">Teléfono de contacto para tus pedidos</label>
                        <input type="tel" id="telefono_contacto" name="telefono_contacto" placeholder="Ejemplo: 7221234567" required>
                    </div>
                </div>

                <div class="resumen-carrito">
                    <h3 style="margin-top:0;">Resumen</h3>
                    <?php
                    // Mismo cálculo que usa confirmar.php: la comisión es por pedido de cada tienda
                    $subtotalGeneral = 0;
                    $comisionGeneral = 0;
                    foreach ($tiendas as $id => $t) {
                        $totales = calcularTotalesPedido($t["subtotal"], $tieneMembresia, false, 0);
                        $subtotalGeneral += $totales["subtotal"];
                        $comisionGeneral += $totales["comision"];
                        ?>
                        <div class="resumen-linea"><span><?php echo escapar($t["nombre"]); ?></span><span>$<?php echo number_format($totales["subtotal"],2); ?></span></div>
                        <?php if ($totales["comision"] > 0): ?>
                            <div class="resumen-linea"><small>Comisión <?php echo (int)(PORCENTAJE_COMISION*100); ?>% (faltan $<?php echo number_format(MONTO_MINIMO_SIN_COMISION - $totales["subtotal"],2); ?> para evitarla)</small><span>$<?php echo number_format($totales["comision"],2); ?></span></div>
                        <?php endif; ?>
                        <?php if ($t["ofrece_domicilio"] && $t["subtotal"] > 0): ?>
                            <div class="resumen-linea linea-envio" data-tienda="<?php echo (int)$id; ?>" data-envio="<?php echo (float)$t["costo_envio"]; ?>" style="display:none;"><small>Envío a domicilio</small><span>$<?php echo number_format($t["costo_envio"],2); ?></span></div>
                        <?php endif; ?>
                    <?php } ?>
                    <div class="resumen-linea"><span>Subtotal productos</span><span>$<?php echo number_format($subtotalGeneral,2); ?></span></div>
                    <div class="resumen-linea"><span>Comisión</span><span>$<?php echo number_format($comisionGeneral,2); ?></span></div>
                    <div class="resumen-linea total"><span>Total</span><strong id="totalCarritoResumen" data-base="<?php echo round($subtotalGeneral + $comisionGeneral, 2); ?>">$<?php echo number_format($subtotalGeneral + $comisionGeneral,2); ?></strong></div>
                    <p class="gris" style="font-size:12px;margin:0;">Si usas un cupón, el descuento se aplica al confirmar.</p>
                    <button type="submit" class="boton-confirmar" style="margin-top:16px;">Confirmar pedido</button>
                    <p style="font-size:12px;color:var(--gris-texto);margin-top:10px;">
                        Se generará un ticket por cada tienda, con su propio tiempo límite de recolección.
                    </p>
                </div>

            </div>
        </form>

        <?php foreach ($filas as $f): foreach (["item" => null, "borrar" => 0] as $prefijo => $fija): ?>
            <form method="POST" action="<?php echo BASE_URL; ?>/carrito/eliminar.php" id="<?php echo $prefijo . (int)$f["id_carrito"]; ?>">
                <input type="hidden" name="token" value="<?php echo escapar($csrf); ?>">
                <input type="hidden" name="id_carrito" value="<?php echo (int)$f["id_carrito"]; ?>">
                <?php if ($fija !== null): ?><input type="hidden" name="cantidad" value="0"><?php endif; ?>
            </form>
        <?php endforeach; endforeach; ?>

    <?php endif; ?>

</main>

<script>
// Suma el envío al total cuando se elige entrega a domicilio
(function () {
    var total = document.getElementById("totalCarritoResumen");
    if (!total) return;
    function actualizar() {
        document.querySelectorAll('input[name^="direccion_"]').forEach(function (campo) {
            var opcion = document.querySelector('input[name="' + campo.name.replace("direccion_", "entrega_") + '"]:checked');
            campo.required = !!opcion && opcion.value === "domicilio";
        });
        var suma = parseFloat(total.dataset.base);
        document.querySelectorAll(".linea-envio").forEach(function (linea) {
            var opcion = document.querySelector('input[name="entrega_' + linea.dataset.tienda + '"]:checked');
            var domicilio = opcion && opcion.value === "domicilio";
            linea.style.display = domicilio ? "flex" : "none";
            if (domicilio) suma += parseFloat(linea.dataset.envio);
        });
        total.textContent = "$" + suma.toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
    var formulario = document.getElementById("formCheckout");
    formulario.addEventListener("change", actualizar);
    formulario.addEventListener("invalid", function (e) {
        mostrarAdvertencia(e.target.name.indexOf("direccion_") === 0
            ? "Escribe la dirección de entrega para continuar."
            : "Revisa los datos marcados: falta información para confirmar tu pedido.");
    }, true);
    actualizar();
})();
</script>

<?php require_once __DIR__ . "/../includes/footer_publico.php"; ?>
</body>
</html>
