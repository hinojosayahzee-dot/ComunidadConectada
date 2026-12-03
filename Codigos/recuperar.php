<?php
// Recuperación de contraseña del dueño: 1) pide código  2) escribe código y contraseña nueva
require_once __DIR__ . "/../includes/sesion.php";

require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../includes/funciones.php";

$error = "";
$info = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!validarCSRF($_POST["token"] ?? "")) {
        $error = "La sesión del formulario expiró. Intenta de nuevo.";

    } elseif (($_POST["paso"] ?? "") === "pedir") {
        $correo = trim(mb_strtolower($_POST["correo"] ?? ""));
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $error = "Escribe un correo válido.";
        } else {
            $_SESSION["recuperar_dueno"] = $correo;
            unset($_SESSION["codigo_local"]);

            $c = $conexion->prepare("SELECT id_comerciante FROM comerciantes WHERE correo = ?");
            $c->execute([$correo]);
            if ($id = $c->fetchColumn()) {
                // Mientras haya un código vigente no se genera otro (evita adivinar a base de pedir nuevos)
                $vigente = $conexion->prepare("SELECT 1 FROM codigos_comerciante WHERE id_comerciante = ? AND expira_en >= NOW()");
                $vigente->execute([$id]);
                if (!$vigente->fetchColumn()) {
                    $codigo = generarCodigo();
                    $conexion->prepare("REPLACE INTO codigos_comerciante (id_comerciante, codigo_hash, expira_en, intentos)
                        VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ? MINUTE), 0)")
                        ->execute([$id, password_hash($codigo, PASSWORD_DEFAULT), MINUTOS_VIGENCIA_CODIGO]);
                    enviarCorreo($correo, "Restablece tu contraseña de dueño",
                        "<p>Tu código es:</p><h2>{$codigo}</h2><p>Vence en " . MINUTOS_VIGENCIA_CODIGO . " minutos.</p>");
                }
            }
        }

    } else {
        $nueva = $_POST["contrasena"] ?? "";
        if (strlen($nueva) < 8) {
            $error = "La contraseña debe tener al menos 8 caracteres.";
        } elseif ($nueva !== ($_POST["contrasena2"] ?? "")) {
            $error = "Las contraseñas no coinciden.";
        } else {
            $c = $conexion->prepare("SELECT k.* FROM codigos_comerciante k
                INNER JOIN comerciantes m ON m.id_comerciante = k.id_comerciante
                WHERE m.correo = ? AND k.expira_en >= NOW() AND k.intentos < 5");
            $c->execute([$_SESSION["recuperar_dueno"] ?? ""]);
            $fila = $c->fetch();

            if ($fila) {
                $conexion->prepare("UPDATE codigos_comerciante SET intentos = intentos + 1 WHERE id_comerciante = ?")
                    ->execute([$fila["id_comerciante"]]);
            }
            if (!$fila || !password_verify(trim($_POST["codigo"] ?? ""), $fila["codigo_hash"])) {
                $error = "El código es incorrecto o ya expiró.";
            } else {
                $conexion->prepare("UPDATE comerciantes SET contrasena_hash = ? WHERE id_comerciante = ?")
                    ->execute([password_hash($nueva, PASSWORD_DEFAULT), $fila["id_comerciante"]]);
                $conexion->prepare("DELETE FROM codigos_comerciante WHERE id_comerciante = ?")->execute([$fila["id_comerciante"]]);
                unset($_SESSION["recuperar_dueno"], $_SESSION["codigo_local"]);
                avisarYRedirigir("Contraseña actualizada. Ya puedes iniciar sesión.", "/comerciante/login.php");
            }
        }
    }
}

$correo = $_SESSION["recuperar_dueno"] ?? "";
if (isset($_GET["otro"])) $correo = "";
if ($correo !== "") $info = "Si el correo está registrado, enviamos un código. Vence en " . MINUTOS_VIGENCIA_CODIGO . " minutos.";
$csrf = tokenCSRF();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar contraseña de dueño | Conecta Almoloya</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/estilos.css">
</head>
<body>
<?php mostrarAviso(); ?>
<main class="form-contenedor">
    <a href="<?php echo BASE_URL; ?>/comerciante/login.php" class="volver">← Volver a inicio de sesión</a>
    <div class="form-tarjeta">
        <h1>Recuperar contraseña de dueño</h1>
        <?php if ($error !== ""): ?><div class="alerta alerta-error"><?php echo escapar($error); ?></div><?php endif; ?>

        <?php if ($correo === ""): ?>
            <form method="POST" action="recuperar.php">
                <input type="hidden" name="token" value="<?php echo escapar($csrf); ?>">
                <input type="hidden" name="paso" value="pedir">
                <div class="campo">
                    <label for="correo">Correo de tu cuenta</label>
                    <input type="email" id="correo" name="correo" required>
                </div>
                <button type="submit" class="btn-enviar">Enviar código</button>
            </form>
        <?php else: ?>
            <div class="alerta alerta-exito"><?php echo escapar($info); ?></div>
            <?php if (esPeticionLocal() && !empty($_SESSION["codigo_local"])): ?>
                <div class="alerta alerta-info">Modo local (sin correo configurado). Tu código es <strong><?php echo escapar($_SESSION["codigo_local"]); ?></strong></div>
            <?php endif; ?>
            <form method="POST" action="recuperar.php">
                <input type="hidden" name="token" value="<?php echo escapar($csrf); ?>">
                <input type="hidden" name="paso" value="cambiar">
                <div class="campo">
                    <label for="codigo">Código recibido</label>
                    <input type="text" id="codigo" name="codigo" maxlength="6" inputmode="numeric" required>
                </div>
                <div class="fila-campos">
                    <div class="campo"><label for="contrasena">Nueva contraseña</label><input type="password" id="contrasena" name="contrasena" minlength="8" required></div>
                    <div class="campo"><label for="contrasena2">Confirmar contraseña</label><input type="password" id="contrasena2" name="contrasena2" minlength="8" required></div>
                </div>
                <button type="submit" class="btn-enviar">Cambiar contraseña</button>
            </form>
            <div class="enlace-secundario"><a href="recuperar.php?otro=1">Usar otro correo o pedir otro código</a></div>
        <?php endif; ?>
    </div>
    <?php botonesNavegacion(); ?>
</main>
</body>
</html>
