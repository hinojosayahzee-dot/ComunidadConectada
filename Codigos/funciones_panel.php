<?php
// Utilidades para imprimir el menú lateral de los paneles.

function imprimirMenuComerciante($activo, $nombre) {
    $items = [
        "panel.php" => ["grafica", "Resumen"],
        "negocio.php" => ["tienda", "Mi negocio"],
        "productos.php" => ["caja", "Productos"],
        "producto_nuevo.php" => ["mas", "Nuevo producto"],
        "importar.php" => ["subir", "Importar por CSV"],
        "pedidos.php" => ["pedidos", "Pedidos"],
        "promociones.php" => ["cupon", "Promociones"],
        "publicidad.php" => ["megafono", "Publicidad"],
        "reportes.php" => ["grafica", "Reportes"],
        "clientes.php" => ["clientes", "Clientes"],
        "qr.php" => ["qr", "Código QR"],
        "configuracion.php" => ["ajustes", "Configuración"],
    ];
    ?>
    <?php mostrarAviso(); ?>
    <div class="panel-menu">
        <div class="panel-titulo">
            🏪 <?php echo htmlspecialchars($nombre, ENT_QUOTES, "UTF-8"); ?>
        </div>
        <?php foreach ($items as $archivo => $etiqueta): ?>
            <a href="<?php echo BASE_URL; ?>/comerciante/<?php echo $archivo; ?>" class="<?php echo $activo === $archivo ? "activo" : ""; ?>">
                <?php echo icono($etiqueta[0]) . " " . $etiqueta[1]; ?>
            </a>
        <?php endforeach; ?>
        <a href="<?php echo BASE_URL; ?>/index.php"><?php echo icono("mundo"); ?> Ver sitio</a>
        <a href="<?php echo BASE_URL; ?>/comerciante/logout.php" style="color:var(--rojo);"><?php echo icono("salir"); ?> Salir</a>
        <script src="<?php echo BASE_URL; ?>/js/funciones.js"></script>
        <script src="<?php echo BASE_URL; ?>/js/pedidos_nuevos.js"></script>
    </div>
    <?php
}
