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
    avisarYRedirigir("Primero crea tu negocio para poder importar productos.", "/comerciante/negocio.php");
}

$error = "";
$resultados = null;

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["token"] ?? "";

    if (!validarCSRF($token)) {
        $error = "La sesión del formulario expiró.";
    } elseif (empty($_FILES["archivo"]["name"]) || $_FILES["archivo"]["error"] !== UPLOAD_ERR_OK) {
        $error = "Selecciona un archivo CSV válido.";
    } else {

        $extension = strtolower(pathinfo($_FILES["archivo"]["name"], PATHINFO_EXTENSION));

        if (!in_array($extension, ["csv", "txt"])) {
            $error = "El archivo debe ser .csv (puedes exportarlo desde Excel con 'Guardar como > CSV').";
        } else {

            $manejador = fopen($_FILES["archivo"]["tmp_name"], "r");

            // Saltar BOM si existe
            $bom = fread($manejador, 3);
            if ($bom !== chr(0xEF).chr(0xBB).chr(0xBF)) {
                rewind($manejador);
            }

            $encabezado = fgetcsv($manejador);
            $encabezado = array_map(function ($c) { return trim(mb_strtolower($c)); }, $encabezado ?: []);

            $columnasEsperadas = ["sku", "nombre", "descripcion", "precio", "stock", "controla_inventario"];
            $indices = [];
            foreach ($columnasEsperadas as $col) {
                $indices[$col] = array_search($col, $encabezado);
            }

            if ($indices["nombre"] === false || $indices["precio"] === false) {
                $error = "El archivo no tiene las columnas esperadas. Descarga la plantilla e inténtalo de nuevo.";
            } else {

                $creados = 0; $actualizados = 0; $omitidos = 0; $filasConError = [];
                $numeroFila = 1;

                while (($fila = fgetcsv($manejador)) !== false) {

                    $numeroFila++;
                    if (count(array_filter($fila, fn($v) => $v !== null && $v !== "")) === 0) continue; // fila vacía

                    $sku = $indices["sku"] !== false ? trim($fila[$indices["sku"]] ?? "") : "";
                    $nombre = trim($fila[$indices["nombre"]] ?? "");
                    $descripcion = $indices["descripcion"] !== false ? trim($fila[$indices["descripcion"]] ?? "") : "";
                    $precio = $indices["precio"] !== false ? (float)str_replace(",", "", $fila[$indices["precio"]] ?? "0") : 0;
                    $stock = $indices["stock"] !== false ? (int)($fila[$indices["stock"]] ?? 0) : 0;
                    $controlaInventario = $indices["controla_inventario"] !== false
                        ? (in_array(trim((string)($fila[$indices["controla_inventario"]] ?? "1")), ["1","si","sí","true"], true) ? 1 : 0)
                        : 1;

                    if ($nombre === "" || $precio <= 0) {
                        $filasConError[] = "Fila {$numeroFila}: nombre o precio inválido, se omitió.";
                        $omitidos++;
                        continue;
                    }

                    try {
                        // Evitar duplicidad: si el SKU ya existe en este negocio, se actualiza en vez de duplicar
                        $idExistente = null;

                        if ($sku !== "") {
                            $buscar = $conexion->prepare("SELECT id_producto FROM productos WHERE id_negocio = ? AND sku = ?");
                            $buscar->execute([$negocio["id_negocio"], $sku]);
                            $idExistente = $buscar->fetchColumn();
                        }

                        // Sin coincidencia por SKU: buscar por nombre para no duplicar
                        if (!$idExistente) {
                            $buscar = $conexion->prepare("SELECT id_producto FROM productos WHERE id_negocio = ? AND nombre = ? AND (sku IS NULL OR ? = '')");
                            $buscar->execute([$negocio["id_negocio"], $nombre, $sku]);
                            $idExistente = $buscar->fetchColumn();
                        }

                        if ($idExistente) {
                            $conexion->prepare("
                                UPDATE productos SET nombre = ?, descripcion = ?, precio = ?, stock = ?, controla_inventario = ?, estado = 'disponible'
                                WHERE id_producto = ?
                            ")->execute([$nombre, $descripcion, $precio, $controlaInventario ? $stock : 0, $controlaInventario, $idExistente]);
                            $actualizados++;
                        } else {
                            $conexion->prepare("
                                INSERT INTO productos (id_negocio, sku, nombre, descripcion, precio, stock, controla_inventario, estado)
                                VALUES (?, ?, ?, ?, ?, ?, ?, 'disponible')
                            ")->execute([$negocio["id_negocio"], $sku ?: null, $nombre, $descripcion, $precio, $controlaInventario ? $stock : 0, $controlaInventario]);
                            $creados++;
                        }

                    } catch (PDOException $e) {
                        error_log("Error importando fila {$numeroFila}: " . $e->getMessage());
                        $filasConError[] = "Fila {$numeroFila}: error al guardar ({$nombre}).";
                        $omitidos++;
                    }
                }

                fclose($manejador);

                $resultados = [
                    "creados" => $creados,
                    "actualizados" => $actualizados,
                    "omitidos" => $omitidos,
                    "errores" => $filasConError,
                ];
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
    <title>Importar productos | Conecta Almoloya</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/estilos.css">
</head>
<body>

<div class="panel-shell">
    <?php imprimirMenuComerciante("importar.php", $_SESSION["comerciante"]["nombre"]); ?>

    <div class="panel-contenido" style="max-width:650px;">
        <div class="panel-encabezado"><h1>Importar productos por CSV</h1></div>

        <a href="<?php echo BASE_URL; ?>/comerciante/plantilla.php" class="btn-tenue" style="width:auto;display:inline-block;margin-bottom:20px;">
            ⬇️ Descargar plantilla CSV
        </a>

        <?php if ($error !== ""): ?><div class="alerta alerta-error"><?php echo escapar($error); ?></div><?php endif; ?>

        <?php if ($resultados): ?>
            <div class="alerta alerta-exito">
                Importación completada: <?php echo $resultados["creados"]; ?> productos nuevos,
                <?php echo $resultados["actualizados"]; ?> actualizados (mismo SKU),
                <?php echo $resultados["omitidos"]; ?> omitidos.
            </div>
            <?php if (!empty($resultados["errores"])): ?>
                <div class="alerta alerta-info">
                    <strong>Detalle de filas omitidas:</strong>
                    <ul><?php foreach ($resultados["errores"] as $e): ?><li><?php echo escapar($e); ?></li><?php endforeach; ?></ul>
                </div>
            <?php endif; ?>
            <a href="<?php echo BASE_URL; ?>/comerciante/productos.php" class="btn-enviar" style="display:block;text-align:center;text-decoration:none;">Ver mis productos</a>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="form-tarjeta" style="margin-top:20px;">
            <input type="hidden" name="token" value="<?php echo escapar($csrf); ?>">

            <div class="campo">
                <label for="archivo">Archivo CSV con tus productos</label>
                <input type="file" id="archivo" name="archivo" accept=".csv,.txt" required>
                <small class="ayuda">
                    Usa la plantilla descargable. Si un producto ya tiene el mismo SKU en tu negocio,
                    se actualizará en vez de duplicarse.
                </small>
            </div>

            <button type="submit" class="btn-enviar">Importar productos</button>
        </form>
    </div>
</div>

</body>
</html>
