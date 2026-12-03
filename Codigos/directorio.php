<?php
require_once __DIR__ . "/includes/sesion.php";

require_once __DIR__ . "/config/conexion.php";
require_once __DIR__ . "/includes/funciones.php";

$cat = filter_input(INPUT_GET, "cat", FILTER_VALIDATE_INT) ?: 0;
$envios = !empty($_GET["envios"]);
$abiertos = !empty($_GET["abiertos"]);

$sql = SQL_NEGOCIOS;
$params = [];
if ($cat) { $sql .= " AND n.id_categoria_negocio = ?"; $params[] = $cat; }
if ($envios) { $sql .= " AND n.ofrece_domicilio = 1"; }
$consulta = $conexion->prepare($sql . " ORDER BY n.nombre");
$consulta->execute($params);
$negocios = $consulta->fetchAll();

if ($abiertos) {
    $negocios = array_filter($negocios, fn($n) => estaAbierto($n["hora_apertura"], $n["hora_cierre"]) === true);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Directorio de comercios y servicios | Conecta Almoloya</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/estilos.css">
</head>
<body>
<?php require __DIR__ . "/includes/header_publico.php"; ?>

<main class="contenedor">
    <h1>Directorio de comercios y servicios</h1>

    <form class="filtros" method="GET">
        <select name="cat" aria-label="Categoría">
            <option value="">Todas las categorías</option>
            <?php foreach ($categoriasMenu as $c): ?>
                <option value="<?php echo (int)$c["id_categoria_negocio"]; ?>" <?php echo $cat === (int)$c["id_categoria_negocio"] ? "selected" : ""; ?>><?php echo escapar($c["nombre"]); ?></option>
            <?php endforeach; ?>
        </select>
        <label><input type="checkbox" name="abiertos" value="1" <?php echo $abiertos ? "checked" : ""; ?>> Abiertos ahora</label>
        <label><input type="checkbox" name="envios" value="1" <?php echo $envios ? "checked" : ""; ?>> Con envío</label>
        <button type="submit" class="btn-principal">Filtrar</button>
    </form>

    <?php if ($negocios): ?>
        <div class="negocios-grid"><?php foreach ($negocios as $n) tarjetaNegocio($n); ?></div>
    <?php else: ?>
        <div class="sin-productos"><h3>No hay negocios con esos filtros</h3></div>
    <?php endif; ?>

    <?php bloquePublicidad($conexion); ?>
</main>

<?php require __DIR__ . "/includes/footer_publico.php"; ?>
</body>
</html>
