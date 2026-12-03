<?php
require_once __DIR__ . "/../includes/sesion.php";

require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../includes/funciones.php";

$idCliente = $_SESSION["recuperar_id_cliente"] ?? null;

if (!$idCliente) {
    header("Location: " . BASE_URL . "/cliente/recuperar.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["token"] ?? "";
    $codigo = trim($_POST["codigo"] ?? "");
    $contrasena = $_POST["contrasena"] ?? "";
    $contrasena2 = $_POST["contrasena2"] ?? "";

    if (!validarCSRF($token)) {
        $error = "La sesión del formulario expiró.";
    } elseif (strlen($contrasena) < 8) {
        $error = "La contraseña debe tener al menos 8 caracteres.";
    } elseif ($contrasena !== $contrasena2) {
        $error = "Las contraseñas no coinciden.";
    } else {

        $_SESSION["intentos_codigo"] = ($_SESSION["intentos_codigo"] ?? 0) + 1;
        if ($_SESSION["intentos_codigo"] > 5) {
            $conexion->prepare("UPDATE codigos_verificacion SET usado = 1 WHERE id_cliente = ?")->execute([$idCliente]);
            $_SESSION["intentos_codigo"] = 0;
        }

        $consulta = $conexion->prepare("
            SELECT id_codigo FROM codigos_verificacion
            WHERE id_cliente = ? AND tipo = 'recuperacion' AND codigo = ? AND usado = 0 AND expira_en >= NOW()
            ORDER BY id_codigo DESC LIMIT 1
        ");
        $consulta->execute([$idCliente, $codigo]);
        $fila = $consulta->fetch();

        if (intentosAcceso("codigo:" . $idCliente, "revisar")) {
            $error = "Demasiados intentos. Espera " . MINUTOS_ESPERA . " minutos.";
        } elseif (!$fila) {
            intentosAcceso("codigo:" . $idCliente, "fallo");
            $error = "El código es incorrecto o ya expiró.";
        } else {

            $conexion->prepare("UPDATE codigos_verificacion SET usado = 1 WHERE id_codigo = ?")->execute([$fila["id_codigo"]]);

            $hash = password_hash($contrasena, PASSWORD_DEFAULT);
            $conexion->prepare("UPDATE clientes SET contrasena_hash = ? WHERE id_cliente = ?")->execute([$hash, $idCliente]);

            unset($_SESSION["recuperar_id_cliente"], $_SESSION["recuperar_correo"]);

            header("Location: " . BASE_URL . "/cliente/login.php?restablecida=1");
            exit;
        }
    }
}

$csrf = tokenCSRF();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restablecer contraseña | Conecta Almoloya</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/estilos.css">
</head>
<body>
<main class="form-contenedor">
    <div class="form-tarjeta">
        <h1>Restablecer contraseña</h1>
        <p>Escribe el código que enviamos a <?php echo escapar($_SESSION["recuperar_correo"] ?? "tu correo"); ?> y tu nueva contraseña.</p>

        <?php if ($error !== ""): ?><div class="alerta alerta-error"><?php echo escapar($error); ?></div><?php endif; ?>

        <?php if (esPeticionLocal() && !empty($_SESSION["codigo_local"])): ?>
            <div class="alerta alerta-info">Modo local (sin correo configurado). Tu código es <strong><?php echo escapar($_SESSION["codigo_local"]); ?></strong></div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="token" value="<?php echo escapar($csrf); ?>">

            <div class="campo">
                <label for="codigo">Código recibido</label>
                <input type="text" id="codigo" name="codigo" maxlength="6" inputmode="numeric" required>
            </div>

            <div class="fila-campos">
                <div class="campo">
                    <label for="contrasena">Nueva contraseña</label>
                    <input type="password" id="contrasena" name="contrasena" minlength="8" required>
                </div>
                <div class="campo">
                    <label for="contrasena2">Confirmar contraseña</label>
                    <input type="password" id="contrasena2" name="contrasena2" minlength="8" required>
                </div>
            </div>

            <button type="submit" class="btn-enviar">Restablecer contraseña</button>
        </form>
    </div>
    <?php botonesNavegacion(); ?>
</main>
</body>
</html>
