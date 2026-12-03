<?php
require_once __DIR__ . "/../includes/sesion.php";

require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../includes/funciones.php";
require_once __DIR__ . "/../includes/funciones_panel.php";

requiereComercianteSesion();
$id = $_SESSION["comerciante"]["id_comerciante"];
$yo = "/comerciante/configuracion.php";

$consulta = $conexion->prepare("SELECT * FROM comerciantes WHERE id_comerciante = ?");
$consulta->execute([$id]);
$cuenta = $consulta->fetch();

$consulta = $conexion->prepare("SELECT id_negocio, pausado FROM negocios WHERE id_comerciante = ?");
$consulta->execute([$id]);
$negocio = $consulta->fetch();

$error = $exito = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!validarCSRF($_POST["token"] ?? "")) {
        avisarYRedirigir("La página expiró. Intenta de nuevo.", $yo);
    }
    $accion = $_POST["accion"] ?? "";

    if ($accion === "datos") {
        $nombre = trim($_POST["nombre"] ?? "");
        $telefono = trim($_POST["telefono"] ?? "");
        $correo = trim(mb_strtolower($_POST["correo"] ?? ""));

        $otro = $conexion->prepare("SELECT 1 FROM comerciantes WHERE correo = ? AND id_comerciante <> ?");
        $otro->execute([$correo, $id]);

        if ($nombre === "" || mb_strlen($nombre) > 100) $error = "Escribe tu nombre.";
        elseif (!preg_match('/^[0-9+\s()-]{10,20}$/', $telefono)) $error = "Escribe un teléfono válido.";
        elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) $error = "Escribe un correo válido.";
        elseif ($otro->fetchColumn()) $error = "Ese correo ya está en otra cuenta.";
        // Cambiar el correo permite recuperar la cuenta: se pide la contraseña
        elseif ($correo !== mb_strtolower($cuenta["correo"]) && !password_verify($_POST["actual"] ?? "", $cuenta["contrasena_hash"])) {
            $error = "Para cambiar el correo, escribe tu contraseña actual.";
        } else {
            $conexion->prepare("UPDATE comerciantes SET nombre = ?, telefono = ?, correo = ? WHERE id_comerciante = ?")
                ->execute([$nombre, $telefono, $correo, $id]);
            $_SESSION["comerciante"]["nombre"] = $nombre;
            $_SESSION["comerciante"]["correo"] = $correo;
            $exito = "Tus datos se guardaron.";
        }

    } elseif ($accion === "contrasena") {
        $nueva = $_POST["nueva"] ?? "";
        if (intentosAcceso("config:" . $id, "revisar")) $error = "Demasiados intentos. Espera " . MINUTOS_ESPERA . " minutos.";
        elseif (!password_verify($_POST["actual"] ?? "", $cuenta["contrasena_hash"])) {
            intentosAcceso("config:" . $id, "fallo");
            $error = "La contraseña actual no es correcta.";
        } elseif (strlen($nueva) < 8) $error = "La contraseña nueva debe tener al menos 8 caracteres.";
        elseif ($nueva !== ($_POST["repetir"] ?? "")) $error = "Las contraseñas nuevas no coinciden.";
        else {
            $conexion->prepare("UPDATE comerciantes SET contrasena_hash = ? WHERE id_comerciante = ?")
                ->execute([password_hash($nueva, PASSWORD_DEFAULT), $id]);
            intentosAcceso("config:" . $id, "exito");
            session_regenerate_id(true);
            $exito = "Contraseña actualizada.";
        }

    } elseif ($accion === "pausa" && $negocio) {
        $negocio["pausado"] = ($_POST["pausar"] ?? "") === "1" ? 1 : 0;
        $conexion->prepare("UPDATE negocios SET pausado = ? WHERE id_negocio = ?")->execute([$negocio["pausado"], $negocio["id_negocio"]]);
        $exito = $negocio["pausado"] ? "Pedidos en pausa." : "Ya estás recibiendo pedidos.";
    }

    $consulta = $conexion->prepare("SELECT * FROM comerciantes WHERE id_comerciante = ?");
    $consulta->execute([$id]);
    $cuenta = $consulta->fetch();
}

$csrf = tokenCSRF();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configuración | Conecta Almoloya</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/estilos.css">
</head>
<body>
<div class="panel-shell">
    <?php imprimirMenuComerciante("configuracion.php", $_SESSION["comerciante"]["nombre"]); ?>
    <div class="panel-contenido" style="max-width:720px;">
        <div class="panel-encabezado"><h1>Configuración</h1></div>
        <?php if ($exito): ?><div class="alerta alerta-exito"><?php echo escapar($exito); ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alerta alerta-error"><?php echo escapar($error); ?></div><?php endif; ?>

        <form method="POST" class="form-tarjeta seccion-config">
            <h3>Mis datos</h3>
            <input type="hidden" name="token" value="<?php echo escapar($csrf); ?>">
            <input type="hidden" name="accion" value="datos">
            <div class="campo"><label for="nombre">Nombre</label><input type="text" id="nombre" name="nombre" maxlength="100" value="<?php echo escapar($cuenta["nombre"]); ?>" required></div>
            <div class="campo"><label for="telefono">Teléfono</label><input type="tel" id="telefono" name="telefono" value="<?php echo escapar($cuenta["telefono"]); ?>" required></div>
            <div class="campo"><label for="correo">Correo</label><input type="email" id="correo" name="correo" value="<?php echo escapar($cuenta["correo"]); ?>" required></div>
            <div class="campo"><label for="actual_correo">Contraseña actual (solo si cambias el correo)</label><input type="password" id="actual_correo" name="actual" autocomplete="current-password"></div>
            <button type="submit" class="btn-enviar">Guardar datos</button>
        </form>

        <form method="POST" class="form-tarjeta seccion-config">
            <h3>Cambiar contraseña</h3>
            <input type="hidden" name="token" value="<?php echo escapar($csrf); ?>">
            <input type="hidden" name="accion" value="contrasena">
            <div class="campo"><label for="actual">Contraseña actual</label><input type="password" id="actual" name="actual" autocomplete="current-password" required></div>
            <div class="campo"><label for="nueva">Contraseña nueva</label><input type="password" id="nueva" name="nueva" minlength="8" autocomplete="new-password" required></div>
            <div class="campo"><label for="repetir">Repetir contraseña nueva</label><input type="password" id="repetir" name="repetir" minlength="8" autocomplete="new-password" required></div>
            <button type="submit" class="btn-enviar">Cambiar contraseña</button>
        </form>

        <?php if ($negocio): ?>
            <form method="POST" class="form-tarjeta seccion-config">
                <h3>Pedidos</h3>
                <input type="hidden" name="token" value="<?php echo escapar($csrf); ?>">
                <input type="hidden" name="accion" value="pausa">
                <input type="hidden" name="pausar" value="<?php echo $negocio["pausado"] ? 0 : 1; ?>">
                <p><?php echo $negocio["pausado"] ? "⏸️ Tu negocio está en pausa." : "🟢 Estás recibiendo pedidos."; ?></p>
                <button type="submit" class="btn-tenue"><?php echo $negocio["pausado"] ? "Reanudar pedidos" : "Pausar pedidos"; ?></button>
            </form>
        <?php endif; ?>

        <div class="form-tarjeta seccion-config">
            <h3>Más ajustes</h3>
            <p><a class="enlace-ver" href="<?php echo BASE_URL; ?>/comerciante/negocio.php">Logo, horario, envío y datos del negocio →</a></p>
            <p><a class="enlace-ver" href="<?php echo BASE_URL; ?>/comerciante/promociones.php">Cupones y cliente frecuente →</a></p>
            <p class="gris">El sonido de pedidos se enciende o apaga con el botón 🔔 del menú; se guarda en cada dispositivo.</p>
        </div>
    </div>
</div>
</body>
</html>
