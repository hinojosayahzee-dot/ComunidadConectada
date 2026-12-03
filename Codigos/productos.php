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
    avisarYRedirigir("Primero crea tu negocio para poder ver tus productos.", "/comerciante/negocio.php");
}

// Dar de baja / reactivar sin borrar (mantiene historial en pedidos)
if ($_SERVER["REQUEST_METHOD"] === "POST" && validarCSRF($_POST["token"] ?? "")) {

    $idProducto = filter_input(INPUT_POST, "id_producto", FILTER_VALIDATE_INT);
    $accion = $_POST["accion"] ?? "";

    if ($idProducto) {
        if ($accion === "baja") {
            $conexion->prepare("UPDATE productos SET estado = 'baja', fecha_baja = NOW() WHERE id_producto = ? AND id_negocio = ?")
                ->execute([$idProducto, $negocio["id_negocio"]]);
        } elseif ($accion === "agotado") {
            $conexion->prepare("UPDATE productos SET controla_inventario = 1, stock = 0 WHERE id_producto = ? AND id_negocio = ?")
                ->execute([$idProducto, $negocio["id_negocio"]]);
        } elseif ($accion === "reactivar") {
            $conexion->prepare("UPDATE productos SET estado = 'disponible', fecha_baja = NULL WHERE id_producto = ? AND id_negocio = ?")
                ->execute([$idProducto, $negocio["id_negocio"]]);
        }
    }

    header("Location: " . BASE_URL . "/comerciante/productos.php");
    exit;
}

$filtro = $_GET["estado"] ?? "disponible";
$filtro = in_array($filtro, ["disponible","baja","todos"]) ? $filtro : "disponible";

$sql = "SELECT * FROM productos WHERE id_negocio = ?";
if ($filtro !== "todos") $sql .= " AND estado = '" . $filtro . "'";
$sql .= " ORDER BY fecha_publicacion DESC";

$consulta = $conexion->prepare($sql);
$consulta->execute([$negocio["id_negocio"]]);
$productos = $consulta->fetchAll();

$csrf = tokenCSRF();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis productos | Conecta Almoloya</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/estilos.css">
</head>
<body>

<div class="panel-shell">
    <?php imprimirMenuComerciante("productos.php", $_SESSION["comerciante"]["nombre"]); ?>

    <div class="panel-contenido">
        <div class="panel-encabezado">
            <h1>Mis productos</h1>
            <div style="display:flex;gap:10px;">
                <a href="<?php echo BASE_URL; ?>/comerciante/importar.php" class="btn-tenue" style="width:auto;">📥 Importar CSV</a>
                <a href="<?php echo BASE_URL; ?>/comerciante/producto_nuevo.php" class="btn-comerciante">➕ Nuevo producto</a>
            </div>
        </div>

        <div style="margin-bottom:16px;">
            <a href="?estado=disponible" class="btn-mini <?php echo $filtro==='disponible'?'btn-mini-verde':'btn-mini-gris'; ?>">Disponibles</a>
            <a href="?estado=baja" class="btn-mini <?php echo $filtro==='baja'?'btn-mini-verde':'btn-mini-gris'; ?>">Dados de baja</a>
            <a href="?estado=todos" class="btn-mini <?php echo $filtro==='todos'?'btn-mini-verde':'btn-mini-gris'; ?>">Todos</a>
        </div>

        <?php if (empty($productos)): ?>
            <p style="color:var(--gris-texto);">No hay productos en esta vista.</p>
        <?php else: ?>
            <table class="tabla-panel">
                <tr><th>Producto</th><th>SKU</th><th>Precio</th><th>Stock</th><th>Estado</th><th></th></tr>
                <?php foreach ($productos as $p): ?>
                    <tr>
                        <td style="display:flex;align-items:center;gap:10px;">
                            <div style="width:40px;height:40px;background:var(--verde-claro);border-radius:6px;overflow:hidden;display:flex;align-items:center;justify-content:center;">
                                <?php if ($p["imagen"]): ?><img src="<?php echo escapar(urlRecurso($p["imagen"])); ?>" style="width:100%;height:100%;object-fit:cover;"><?php else: ?>📦<?php endif; ?>
                            </div>
                            <?php echo escapar($p["nombre"]); ?>
                        </td>
                        <td><?php echo escapar($p["sku"] ?: "—"); ?></td>
                        <td>$<?php echo number_format($p["precio"],2); ?></td>
                        <td><?php echo $p["controla_inventario"] ? (int)$p["stock"] : "No controlado"; ?></td>
                        <?php $agotado = $p["controla_inventario"] && (int)$p["stock"] <= 0; ?>
                        <td><?php if ($p["estado"] === "disponible" && $agotado): ?><span class="badge-agotado">Agotado</span><?php else: ?><span class="pill pill-<?php echo $p["estado"]; ?>"><?php echo $p["estado"] === "disponible" ? "Disponible" : "Dado de baja"; ?></span><?php endif; ?></td>
                        <td style="white-space:nowrap;">
                            <a href="<?php echo BASE_URL; ?>/comerciante/producto_editar.php?id=<?php echo (int)$p['id_producto']; ?>" class="btn-mini btn-mini-gris">Editar</a>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="token" value="<?php echo escapar($csrf); ?>">
                                <input type="hidden" name="id_producto" value="<?php echo (int)$p['id_producto']; ?>">
                                <?php if ($p["estado"] === "disponible" && !$agotado): ?>
                                    <button type="submit" name="accion" value="agotado" class="btn-mini btn-mini-gris" onclick="return confirm('¿Marcar como agotado? Las existencias quedarán en 0.')">Marcar agotado</button>
                                <?php elseif ($p["estado"] === "disponible"): ?>
                                    <a class="btn-mini btn-mini-verde" href="<?php echo BASE_URL; ?>/comerciante/producto_editar.php?id=<?php echo (int)$p["id_producto"]; ?>">Reponer existencias</a>
                                <?php endif; ?>
                                <?php if ($p["estado"] === "disponible"): ?>
                                    <button type="submit" name="accion" value="baja" class="btn-mini btn-mini-rojo" style="border:none;" onclick="return confirm('¿Dar de baja este producto? No se eliminará, solo dejará de mostrarse.')">Dar de baja</button>
                                <?php else: ?>
                                    <button type="submit" name="accion" value="reactivar" class="btn-mini btn-mini-verde" style="border:none;">Reactivar</button>
                                <?php endif; ?>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
