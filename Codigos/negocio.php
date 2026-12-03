<?php
require_once __DIR__ . "/../includes/sesion.php";

require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../includes/funciones.php";
require_once __DIR__ . "/../includes/funciones_panel.php";

requiereComercianteSesion();

$idComerciante = $_SESSION["comerciante"]["id_comerciante"];

$consultaNegocio = $conexion->prepare("SELECT * FROM negocios WHERE id_comerciante = ?");
$consultaNegocio->execute([$idComerciante]);
$negocio = $consultaNegocio->fetch();

$categorias = $conexion->query("SELECT * FROM categorias_negocio ORDER BY nombre")->fetchAll();

$error = "";
$exito = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["token"] ?? "";
    $nombre = trim($_POST["nombre"] ?? "");
    $idCategoria = filter_input(INPUT_POST, "id_categoria_negocio", FILTER_VALIDATE_INT);
    $descripcion = trim($_POST["descripcion"] ?? "");
    $whatsapp = trim($_POST["telefono_whatsapp"] ?? "");
    $direccion = trim($_POST["direccion"] ?? "");
    $municipio = trim($_POST["municipio"] ?? "Almoloya de Alquisiras");
    $diasAtencion = trim($_POST["dias_atencion"] ?? "");
    $horaApertura = $_POST["hora_apertura"] ?? "";
    $horaCierre = $_POST["hora_cierre"] ?? "";
    $ofreceDomicilio = isset($_POST["ofrece_domicilio"]) ? 1 : 0;
    $costoEnvio = filter_input(INPUT_POST, "costo_envio", FILTER_VALIDATE_FLOAT) ?: 0;
    $zonaEnvio = trim($_POST["zona_envio"] ?? "");
    $tiempoLimite = filter_input(INPUT_POST, "tiempo_limite_recoleccion_horas", FILTER_VALIDATE_INT) ?: 24;

    if (!validarCSRF($token)) {
        $error = "La sesión del formulario expiró.";
    } elseif ($nombre === "" || !$idCategoria) {
        $error = "El nombre y la categoría son obligatorios.";
    } elseif (!preg_match('/^[0-9+\s()-]{10,20}$/', $whatsapp)) {
        $error = "Escribe un número de WhatsApp válido (con código de país, ej. 52...).";
    } else {

        // Manejo de logo (opcional)
        $rutaLogo = $negocio["logo"] ?? null;

        [$nueva, $errorImagen] = guardarImagen("logo", "negocios", "negocio_" . $idComerciante);
        if ($errorImagen) { $error = $errorImagen; }
        if ($nueva) { $rutaLogo = $nueva; }

        $repetido = $conexion->prepare("SELECT 1 FROM negocios WHERE nombre = ? AND id_comerciante <> ?");
        $repetido->execute([$nombre, $idComerciante]);
        if ($error === "" && (!$negocio || mb_strtolower($nombre) !== mb_strtolower($negocio["nombre"])) && $repetido->fetchColumn()) {
            $error = "Ya existe un negocio con ese nombre. Agrega algo que lo distinga, como la colonia.";
        }

        if ($error === "") {

            try {
                if ($negocio) {

                    $conexion->prepare("
                        UPDATE negocios SET
                            nombre = ?, id_categoria_negocio = ?, descripcion = ?, telefono_whatsapp = ?,
                            direccion = ?, municipio = ?, logo = ?, dias_atencion = ?, hora_apertura = ?,
                            hora_cierre = ?, ofrece_domicilio = ?, costo_envio = ?, zona_envio = ?,
                            tiempo_limite_recoleccion_horas = ?
                        WHERE id_negocio = ?
                    ")->execute([
                        $nombre, $idCategoria, $descripcion, $whatsapp, $direccion, $municipio, $rutaLogo,
                        $diasAtencion, $horaApertura ?: null, $horaCierre ?: null, $ofreceDomicilio, $costoEnvio,
                        $zonaEnvio, $tiempoLimite, $negocio["id_negocio"]
                    ]);

                    $exito = "Los datos de tu negocio se actualizaron.";

                } else {

                    $slugBase = generarSlug($nombre);
                    $slug = $slugBase;
                    $sufijo = 1;

                    while (true) {
                        $existeSlug = $conexion->prepare("SELECT id_negocio FROM negocios WHERE slug = ?");
                        $existeSlug->execute([$slug]);
                        if (!$existeSlug->fetch()) break;
                        $slug = $slugBase . "-" . (++$sufijo);
                    }

                    $conexion->prepare("
                        INSERT INTO negocios (
                            id_comerciante, id_categoria_negocio, nombre, slug, descripcion, telefono_whatsapp,
                            direccion, municipio, logo, dias_atencion, hora_apertura, hora_cierre,
                            ofrece_domicilio, costo_envio, zona_envio, tiempo_limite_recoleccion_horas, estado
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'activo')
                    ")->execute([
                        $idComerciante, $idCategoria, $nombre, $slug, $descripcion, $whatsapp,
                        $direccion, $municipio, $rutaLogo, $diasAtencion, $horaApertura ?: null, $horaCierre ?: null,
                        $ofreceDomicilio, $costoEnvio, $zonaEnvio, $tiempoLimite
                    ]);

                    $exito = "¡Tu negocio fue creado! Ya puedes agregar productos.";
                }

                $consultaNegocio->execute([$idComerciante]);
                $negocio = $consultaNegocio->fetch();

            } catch (PDOException $e) {
                error_log("Error guardando negocio: " . $e->getMessage());
                $error = "No fue posible guardar los datos. Intenta nuevamente.";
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
    <title>Mi negocio | Conecta Almoloya</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/estilos.css">
</head>
<body>

<div class="panel-shell">
    <?php imprimirMenuComerciante("negocio.php", $_SESSION["comerciante"]["nombre"]); ?>

    <div class="panel-contenido" style="max-width:720px;">
        <div class="panel-encabezado"><h1><?php echo $negocio ? "Mi negocio" : "Crea tu negocio"; ?></h1></div>

        <?php if ($exito !== ""): ?><div class="alerta alerta-exito"><?php echo escapar($exito); ?></div><?php endif; ?>
        <?php if ($error !== ""): ?><div class="alerta alerta-error"><?php echo escapar($error); ?></div><?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="form-tarjeta">
            <input type="hidden" name="token" value="<?php echo escapar($csrf); ?>">

            <div class="campo">
                <label for="nombre">Nombre del negocio</label>
                <input type="text" id="nombre" name="nombre" value="<?php echo escapar($negocio["nombre"] ?? ""); ?>" required>
            </div>

            <div class="campo">
                <label for="id_categoria_negocio">Categoría</label>
                <select id="id_categoria_negocio" name="id_categoria_negocio" required>
                    <option value="">Selecciona...</option>
                    <?php foreach ($categorias as $c): ?>
                        <option value="<?php echo $c["id_categoria_negocio"]; ?>"
                            <?php echo (isset($negocio["id_categoria_negocio"]) && $negocio["id_categoria_negocio"] == $c["id_categoria_negocio"]) ? "selected" : ""; ?>>
                            <?php echo escapar($c["nombre"]); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="campo">
                <label for="descripcion">Descripción</label>
                <textarea id="descripcion" name="descripcion"><?php echo escapar($negocio["descripcion"] ?? ""); ?></textarea>
            </div>

            <div class="campo">
                <label for="telefono_whatsapp">WhatsApp (con código de país, ej. 527221234567)</label>
                <input type="text" id="telefono_whatsapp" name="telefono_whatsapp" value="<?php echo escapar($negocio["telefono_whatsapp"] ?? ""); ?>" required>
            </div>

            <div class="fila-campos">
                <div class="campo">
                    <label for="direccion">Dirección</label>
                    <input type="text" id="direccion" name="direccion" value="<?php echo escapar($negocio["direccion"] ?? ""); ?>">
                </div>
                <div class="campo">
                    <label for="municipio">Municipio</label>
                    <input type="text" id="municipio" name="municipio" value="<?php echo escapar($negocio["municipio"] ?? "Almoloya de Alquisiras"); ?>">
                </div>
            </div>

            <div class="campo">
                <label for="logo">Logo del negocio</label>
                <input type="file" id="logo" name="logo" accept=".jpg,.jpeg,.png,.webp">
                <?php if (!empty($negocio["logo"])): ?>
                    <small class="ayuda">Logo actual: <img src="<?php echo escapar(urlRecurso($negocio["logo"])); ?>" style="height:30px;vertical-align:middle;border-radius:6px;"></small>
                <?php endif; ?>
            </div>

            <div class="fila-campos">
                <div class="campo">
                    <label for="hora_apertura">Hora de apertura</label>
                    <input type="time" id="hora_apertura" name="hora_apertura" value="<?php echo escapar(substr($negocio["hora_apertura"] ?? "",0,5)); ?>">
                </div>
                <div class="campo">
                    <label for="hora_cierre">Hora de cierre</label>
                    <input type="time" id="hora_cierre" name="hora_cierre" value="<?php echo escapar(substr($negocio["hora_cierre"] ?? "",0,5)); ?>">
                </div>
            </div>

            <div class="campo">
                <label for="dias_atencion">Días de atención</label>
                <input type="text" id="dias_atencion" name="dias_atencion" value="<?php echo escapar($negocio["dias_atencion"] ?? ""); ?>" placeholder="Ej: Lunes a sábado">
            </div>

            <div class="campo">
                <label for="tiempo_limite_recoleccion_horas">Horas límite para que el cliente recoja su pedido</label>
                <input type="number" id="tiempo_limite_recoleccion_horas" name="tiempo_limite_recoleccion_horas" min="1" max="168"
                       value="<?php echo escapar($negocio["tiempo_limite_recoleccion_horas"] ?? 24); ?>" required>
            </div>

            <div class="campo">
                <label><input type="checkbox" name="ofrece_domicilio" value="1" <?php echo !empty($negocio["ofrece_domicilio"]) ? "checked" : ""; ?>
                       onclick="document.getElementById('bloqueDomicilio').style.display=this.checked?'block':'none'">
                    Ofrezco entrega a domicilio
                </label>
            </div>

            <div id="bloqueDomicilio" style="display:<?php echo !empty($negocio["ofrece_domicilio"]) ? "block" : "none"; ?>;">
                <div class="fila-campos">
                    <div class="campo">
                        <label for="costo_envio">Costo de envío (MXN)</label>
                        <input type="number" id="costo_envio" name="costo_envio" step="0.01" min="0" value="<?php echo escapar($negocio["costo_envio"] ?? 0); ?>">
                    </div>
                    <div class="campo">
                        <label for="zona_envio">Zona o colonias a las que entregas</label>
                        <input type="text" id="zona_envio" name="zona_envio" value="<?php echo escapar($negocio["zona_envio"] ?? ""); ?>">
                    </div>
                </div>
            </div>

            <button type="submit" class="btn-enviar"><?php echo $negocio ? "Guardar cambios" : "Crear mi negocio"; ?></button>
        </form>
    </div>
</div>

</body>
</html>
