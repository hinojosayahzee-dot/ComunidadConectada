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
    avisarYRedirigir("Primero crea tu negocio para poder agregar productos.", "/comerciante/negocio.php");
}

$error = "";
$nombre = ""; $descripcion = ""; $precio = ""; $sku = ""; $stock = 0; $controlaInventario = 1;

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
    } elseif ($nombre === "" || mb_strlen($nombre) > 150) {
        $error = "Escribe un nombre de producto válido.";
    } elseif ($precio === false || $precio <= 0) {
        $error = "Escribe un precio válido.";
    } elseif ($controlaInventario && $stock < 0) {
        $error = "El stock no puede ser negativo.";
    } else {

        // Evitar duplicidad por SKU dentro del mismo negocio
        if ($sku !== "") {
            $existe = $conexion->prepare("SELECT id_producto FROM productos WHERE id_negocio = ? AND sku = ?");
            $existe->execute([$negocio["id_negocio"], $sku]);
            if ($existe->fetch()) {
                $error = "Ya tienes un producto con ese SKU.";
            }
        }

        $repetido = $conexion->prepare("SELECT 1 FROM productos WHERE id_negocio = ? AND nombre = ?");
        $repetido->execute([$negocio["id_negocio"], $nombre]);
        if ($error === "" && $repetido->fetchColumn()) {
            $error = "Ya tienes un producto con ese nombre. Edítalo o reactívalo en Productos.";
        }

        if ($error === "") {

            $rutaImagen = null;

            [$nueva, $errorImagen] = guardarImagen("imagen", "productos", "producto_" . $negocio["id_negocio"]);
            if ($errorImagen) { $error = $errorImagen; }
            if ($nueva) { $rutaImagen = $nueva; }

            if ($error === "") {
                $conexion->prepare("
                    INSERT INTO productos (id_negocio, sku, nombre, descripcion, precio, imagen, stock, controla_inventario, estado)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'disponible')
                ")->execute([
                    $negocio["id_negocio"], $sku ?: null, $nombre, $descripcion, $precio, $rutaImagen,
                    $controlaInventario ? $stock : 0, $controlaInventario
                ]);

                guardarCategoriaProducto($conexion, (int)$conexion->lastInsertId());
                header("Location: " . BASE_URL . "/comerciante/productos.php?creado=1");
                exit;
            }
        }
    }
}

$csrf = tokenCSRF();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nuevo producto | Conecta Almoloya</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/estilos.css">
</head>
<body>

<div class="panel-shell">
    <?php imprimirMenuComerciante("producto_nuevo.php", $_SESSION["comerciante"]["nombre"]); ?>

    <div class="panel-contenido" style="max-width:650px;">
        <div class="panel-encabezado"><h1>Nuevo producto</h1></div>

        <?php if ($error !== ""): ?><div class="alerta alerta-error"><?php echo escapar($error); ?></div><?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="form-tarjeta">
            <input type="hidden" name="token" value="<?php echo escapar($csrf); ?>">

            <div class="campo">
                <label for="nombre">Nombre del producto</label>
                <input type="text" id="nombre" name="nombre" maxlength="150" value="<?php echo escapar($nombre); ?>" required>
            </div>

            <?php campoCategoriaProducto($conexion, 0); ?>

            <div class="campo">
                <label for="descripcion">Descripción</label>
                <textarea id="descripcion" name="descripcion"><?php echo escapar($descripcion); ?></textarea>
            </div>

            <div class="fila-campos">
                <div class="campo">
                    <label for="precio">Precio (MXN)</label>
                    <input type="number" id="precio" name="precio" step="0.01" min="0.01" value="<?php echo escapar($precio); ?>" required>
                </div>
                <div class="campo">
                    <label for="sku">Código / SKU (opcional)</label>
                    <input type="text" id="sku" name="sku" maxlength="60" value="<?php echo escapar($sku); ?>" placeholder="Ej: REF-001">
                </div>
            </div>

            <div class="campo">
                <label><input type="checkbox" id="controla_inventario" name="controla_inventario" value="1" checked
                       onclick="document.getElementById('bloqueStock').style.display=this.checked?'block':'none'">
                    Controlar inventario de este producto
                </label>
            </div>

            <div class="campo" id="bloqueStock">
                <label for="stock">Existencias disponibles</label>
                <input type="number" id="stock" name="stock" min="0" value="<?php echo escapar($stock); ?>">
            </div>

            <div class="campo">
                <label for="imagen">Imagen del producto</label>
                <input type="file" id="imagen" name="imagen" accept=".jpg,.jpeg,.png,.webp">
            </div>

            <button type="submit" class="btn-enviar">Guardar producto</button>
        </form>
    </div>
</div>

</body>
</html>
