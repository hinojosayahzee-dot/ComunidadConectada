<?php
require_once __DIR__ . "/includes/sesion.php";

require_once __DIR__ . "/config/conexion.php";
require_once __DIR__ . "/includes/funciones.php";

$q = trim(is_string($_GET["q"] ?? null) ? $_GET["q"] : "");
$cat = filter_input(INPUT_GET, "cat", FILTER_VALIDATE_INT) ?: 0;
$filtrando = $q !== "" || $cat > 0;

// Negocios (por nombre, descripción, categoría o por los productos que venden)
$sql = SQL_NEGOCIOS;
$params = [];
if ($cat) { $sql .= " AND n.id_categoria_negocio = ?"; $params[] = $cat; }
$consulta = $conexion->prepare($sql . " ORDER BY n.fecha_creacion DESC");
$consulta->execute($params);
$negocios = $consulta->fetchAll();

if ($q !== "") {
    $vende = [];
    foreach ($conexion->query("SELECT id_negocio, nombre FROM productos WHERE estado = 'disponible'") as $fila) {
        $vende[$fila["id_negocio"]][] = $fila["nombre"];
    }
    foreach ($negocios as &$n) $n["vende"] = implode(" ", $vende[$n["id_negocio"]] ?? []);
    unset($n);
    $negocios = filtrarPorBusqueda($negocios, $q, ["nombre", "descripcion", "categoria", "vende"]);
}

// Productos
$sql = "SELECT p.*, n.nombre AS nombre_negocio, n.slug, n.ofrece_domicilio, c.nombre AS categoria
    FROM productos p
    INNER JOIN negocios n ON n.id_negocio = p.id_negocio
    INNER JOIN categorias_negocio c ON c.id_categoria_negocio = n.id_categoria_negocio
    WHERE n.estado = 'activo' AND p.estado = 'disponible' AND (p.controla_inventario = 0 OR p.stock > 0)";
$params = [];
if ($cat) { $sql .= " AND n.id_categoria_negocio = ?"; $params[] = $cat; }
$sql .= " ORDER BY p.fecha_publicacion DESC, p.id_producto DESC";
if ($q === "") $sql .= " LIMIT " . ($filtrando ? 40 : 10);
$consulta = $conexion->prepare($sql);
$consulta->execute($params);
$productos = $consulta->fetchAll();
if ($q !== "") {
    $productos = array_slice(filtrarPorBusqueda($productos, $q, ["nombre", "descripcion"]), 0, 40);
}

$sugerencia = null;
if ($q !== "") {
    $textos = $conexion->query("SELECT CONCAT_WS(' ', n.nombre, n.descripcion, c.nombre) FROM negocios n
        INNER JOIN categorias_negocio c ON c.id_categoria_negocio = n.id_categoria_negocio WHERE n.estado = 'activo'
        UNION ALL SELECT CONCAT_WS(' ', p.nombre, p.descripcion) FROM productos p
        INNER JOIN negocios n ON n.id_negocio = p.id_negocio
        WHERE p.estado = 'disponible' AND n.estado = 'activo'")->fetchAll(PDO::FETCH_COLUMN);
    $sugerencia = corregirBusqueda($q, $textos);
}

$cupones = [];
if (!$filtrando) {
    $cupones = $conexion->query("SELECT cu.*, n.nombre AS nombre_negocio, n.slug FROM cupones cu
        INNER JOIN negocios n ON n.id_negocio = cu.id_negocio
        WHERE cu.activo = 1 AND n.estado = 'activo' AND (cu.vence IS NULL OR cu.vence >= CURDATE())
        ORDER BY cu.id_cupon DESC LIMIT 8")->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Compra en los negocios de Almoloya de Alquisiras: productos, promociones y pedidos por WhatsApp.">
    <title>Conecta Almoloya | Compra local en Almoloya</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/estilos.css">
</head>
<body>
<?php require __DIR__ . "/includes/header_publico.php"; ?>

<main class="contenedor">

<?php if (!$filtrando): ?>
    <section class="banner">
        <div>
            <h1>Todo Almoloya, en tu celular</h1>
            <p>Encuentra negocios de tu comunidad, pide en línea y contacta directo por WhatsApp.</p>
            <a href="<?php echo BASE_URL; ?>/directorio.php" class="btn-principal">Ver negocios</a>
            <a href="<?php echo BASE_URL; ?>/comerciante/registro.php" class="btn-secundario">Publica gratis tu negocio</a>
        </div>
        <span class="banner-icono" aria-hidden="true">🛍️</span>
    </section>
<?php endif; ?>

    <?php if (!$filtrando): ?>
    <nav class="accesos" aria-label="Accesos rápidos">
        <a class="acceso" href="<?php echo BASE_URL; ?>/directorio.php?abiertos=1"><span aria-hidden="true">🕒</span><div><strong>Abiertos ahora</strong><small>Pide en este momento</small></div></a>
        <a class="acceso" href="<?php echo BASE_URL; ?>/directorio.php?envios=1"><span aria-hidden="true">🚚</span><div><strong>Con envío</strong><small>Recibe en tu casa</small></div></a>
        <a class="acceso" href="<?php echo BASE_URL; ?>/cliente/mis_pedidos.php"><span aria-hidden="true">🧾</span><div><strong>Mis pedidos</strong><small>Revisa su estado</small></div></a>
        <a class="acceso" href="<?php echo BASE_URL; ?>/comerciante/login.php"><span aria-hidden="true">💼</span><div><strong>Soy comerciante</strong><small>Entra a tu panel</small></div></a>
    </nav>
    <?php endif; ?>

    <nav class="categorias-fila" aria-label="Categorías">
        <a href="<?php echo BASE_URL; ?>/index.php" class="categoria-chip <?php echo $cat ? "" : "activa"; ?>"><span>✨</span>Todo</a>
        <?php foreach ($categoriasMenu as $c): ?>
            <a href="<?php echo BASE_URL; ?>/index.php?cat=<?php echo (int)$c["id_categoria_negocio"]; ?>"
               class="categoria-chip <?php echo $cat === (int)$c["id_categoria_negocio"] ? "activa" : ""; ?>">
                <span><?php echo iconoCategoria($c["nombre"]); ?></span><?php echo escapar($c["nombre"]); ?></a>
        <?php endforeach; ?>
    </nav>

    <?php if ($cupones): ?>
    <section class="seccion" id="promociones">
        <h2>Promociones y cupones</h2>
        <div class="cupones-fila">
            <?php foreach ($cupones as $cu): ?>
                <a class="cupon" href="<?php echo BASE_URL; ?>/negocio.php?slug=<?php echo urlencode($cu["slug"]); ?>">
                    <strong><?php echo $cu["tipo"] === "porcentaje" ? (float)$cu["valor"] . "% OFF" : "$" . number_format($cu["valor"], 0) . " OFF"; ?></strong>
                    <span><?php echo escapar($cu["nombre_negocio"]); ?></span>
                    <code><?php echo escapar($cu["codigo"]); ?></code>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($sugerencia): ?>
        <div class="alerta alerta-info" style="margin-top:12px;">
            ¿Quisiste decir <a class="enlace-ver" href="<?php echo BASE_URL; ?>/index.php?q=<?php echo urlencode($sugerencia); ?><?php echo $cat ? "&amp;cat=" . $cat : ""; ?>"><?php echo escapar($sugerencia); ?></a>?
        </div>
    <?php endif; ?>

    <?php if ($filtrando && !$negocios && !$productos): ?>
        <div class="sin-productos">
            <h3>No encontramos resultados</h3>
            <p>Intenta con otra palabra o categoría.</p>
        </div>
    <?php endif; ?>

    <?php if ($productos): ?>
    <section class="seccion">
        <h2><?php echo $filtrando ? "Productos" : "Lo más nuevo"; ?></h2>
        <div class="productos-grid">
            <?php foreach ($productos as $p): ?>
                <a class="producto-card" href="<?php echo BASE_URL; ?>/negocio.php?slug=<?php echo urlencode($p["slug"]); ?>#p<?php echo (int)$p["id_producto"]; ?>">
                    <div class="producto-imagen">
                        <?php if ($p["imagen"]): ?><img src="<?php echo escapar(urlRecurso($p["imagen"])); ?>" alt="" loading="lazy">
                        <?php else: ?><?php echo iconoCategoria($p["categoria"]); ?><?php endif; ?>
                    </div>
                    <div class="producto-info">
                        <div class="precio">$<?php echo number_format($p["precio"], 2); ?></div>
                        <?php if ($p["ofrece_domicilio"]): ?><div class="envio">Envío a domicilio</div><?php endif; ?>
                        <h3><?php echo escapar($p["nombre"]); ?></h3>
                        <small><?php echo escapar($p["nombre_negocio"]); ?></small>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($negocios): ?>
    <section class="seccion" id="negocios">
        <h2>Negocios de la comunidad</h2>
        <div class="negocios-grid"><?php foreach ($negocios as $n) tarjetaNegocio($n); ?></div>
    </section>
    <?php elseif (!$filtrando): ?>
        <div class="sin-productos"><h3>Todavía no hay negocios</h3><p>¡Sé el primero en registrar el tuyo!</p></div>
    <?php endif; ?>

    <?php if (!$filtrando) bloquePublicidad($conexion); ?>

</main>

<?php require __DIR__ . "/includes/footer_publico.php"; ?>
</body>
</html>
