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
    avisarYRedirigir("Primero crea tu negocio para poder editar productos.", "/comerciante/negocio.php");
}

$idProducto = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

$consulta = $conexion->prepare("SELECT * FROM productos WHERE id_producto = ? AND id_negocio = ?");
$consulta->execute([$idProducto, $negocio["id_negocio"]]);
$producto = $consulta->fetch();

if (!$producto) {
    avisarYRedirigir("Ese producto no existe o no es de tu negocio.", "/comerciante/productos.php");
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["token"] ?? "";
    $nombre = trim($_POST["nombre"] ?? "");
    $descripcion = trim($_POST["descripcion"] ?? "");
    $precio = filter_input(INPUT_POST, "precio", FILTER_VALIDATE_FLOAT);
    $sku = trim($_POST["sku"] ?? "");
    $controlaInventario = isset($_POST["controla_inventario"]) ? 1 : 0;
    $stock = filter_input(INPUT_POST, "stock", FILTER_VALIDATE_INT) ?: 0;

    if (!validarCSRF($token)) {
        $error = "La sesión del formulario expiró.";
    } elseif ($nombre === "") {
        $error = "Escribe un nombre válido.";
    } elseif ($precio === false || $precio <= 0) {
        $error = "Escribe un precio válido.";
    } else {

        if ($sku !== "") {
            $existe = $conexion->prepare("SELECT id_producto FROM productos WHERE id_negocio = ? AND sku = ? AND id_producto <> ?");
            $existe->execute([$negocio["id_negocio"], $sku, $idProducto]);
            if ($existe->fetch()) {
                $error = "Ya tienes otro producto con ese SKU.";
            }
        }

        $repetido = $conexion->prepare("SELECT 1 FROM productos WHERE id_negocio = ? AND nombre = ? AND id_producto <> ?");
        $repetido->execute([$negocio["id_negocio"], $nombre, $idProducto]);
        if ($error === "" && mb_strtolower($nombre) !== mb_strtolower($producto["nombre"]) && $repetido->fetchColumn()) {
            $error = "Ya tienes otro producto con ese nombre.";
        }

        if ($error === "") {

            $rutaImagen = $producto["imagen"];

            [$nueva, $errorImagen] = guardarImagen("imagen", "productos", "producto_" . $negocio["id_negocio"]);
            if ($errorImagen) { $error = $errorImagen; }
            if ($nueva) { $rutaImagen = $nueva; }

            if ($error === "") {
                $conexion->prepare("
                    UPDATE productos SET
                        nombre = ?, descripcion = ?, precio = ?, sku = ?, imagen = ?,
                        stock = ?, controla_inventario = ?
                    WHERE id_producto = ? AND id_negocio = ?
                ")->execute([
                    $nombre, $descripcion, $precio, $sku ?: null, $rutaImagen,
                    $controlaInventario ? $stock : 0, $controlaInventario,
                    $idProducto, $negocio["id_negocio"]
                ]);

                guardarCategoriaProducto($conexion, $idProducto);
                header("Location: " . BASE_URL . "/comerciante/productos.php?actualizado=1");
                exit;
            }
        }
    }

    // Recargar valores para reflejar lo que el usuario intentó guardar
    $producto = array_merge($producto, [
        "nombre" => $nombre, "descripcion" => $descripcion, "precio" => $precio,
        "sku" => $sku, "stock" => $stock, "controla_inventario" => $controlaInventario
    ]);
}

$csrf = tokenCSRF();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar producto | Conecta Almoloya</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/estilos.css">
</head>
<body>

<div class="panel-shell">
    <?php imprimirMenuComerciante("productos.php", $_SESSION["comerciante"]["nombre"]); ?>

    <div class="panel-contenido" style="max-width:650px;">
        <div class="panel-encabezado"><h1>Editar producto</h1></div>

        <?php if ($error !== ""): ?><div class="alerta alerta-error"><?php echo escapar($error); ?></div><?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="form-tarjeta">
            <input type="hidden" name="token" value="<?php echo escapar($csrf); ?>">

            <div class="campo">
                <label for="nombre">Nombre del producto</label>
                <input type="text" id="nombre" name="nombre" maxlength="150" value="<?php echo escapar($producto["nombre"]); ?>" required>
            </div>

            <?php campoCategoriaProducto($conexion, $producto["id_categoria_producto"]); ?>

            <div class="campo">
                <label for="descripcion">Descripción</label>
                <textarea id="descripcion" name="descripcion"><?php echo escapar($producto["descripcion"]); ?></textarea>
            </div>

            <div class="fila-campos">
                <div class="campo">
                    <label for="precio">Precio (MXN)</label>
                    <input type="number" id="precio" name="precio" step="0.01" min="0.01" value="<?php echo escapar($producto["precio"]); ?>" required>
                </div>
                <div class="campo">
                    <label for="sku">Código / SKU</label>
                    <input type="text" id="sku" name="sku" maxlength="60" value="<?php echo escapar($producto["sku"]); ?>">
                </div>
            </div>

            <div class="campo">
                <label><input type="checkbox" id="controla_inventario" name="controla_inventario" value="1" <?php echo $producto["controla_inventario"] ? "checked" : ""; ?>
                       onclick="document.getElementById('bloqueStock').style.display=this.checked?'block':'none'">
                    Controlar inventario
                </label>
            </div>

            <div class="campo" id="bloqueStock" style="display:<?php echo $producto["controla_inventario"] ? "block" : "none"; ?>;">
                <label for="stock">Existencias disponibles</label>
                <input type="number" id="stock" name="stock" min="0" value="<?php echo escapar($producto["stock"]); ?>">
            </div>

            <div class="campo">
                <label for="imagen">Cambiar imagen (opcional)</label>
                <input type="file" id="imagen" name="imagen" accept=".jpg,.jpeg,.png,.webp">
                <?php if ($producto["imagen"]): ?>
                    <small class="ayuda">Actual: <img src="<?php echo escapar(urlRecurso($producto["imagen"])); ?>" style="height:40px;vertical-align:middle;border-radius:6px;"></small>
                <?php endif; ?>
            </div>

            <button type="submit" class="btn-enviar">Guardar cambios</button>
        </form>

        <a href="<?php echo BASE_URL; ?>/comerciante/productos.php" class="volver" style="margin-top:14px;display:inline-block;">← Volver a mis productos</a>
    </div>
</div>

</body>
</html>
