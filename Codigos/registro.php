<?php
require_once __DIR__ . "/../includes/sesion.php";

require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../includes/funciones.php";

if (!empty($_SESSION["comerciante"])) {
    header("Location: " . BASE_URL . "/comerciante/panel.php");
    exit;
}

$error = "";
$exito = false;
$nombre = "";
$correo = "";
$telefono = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["token"] ?? "";
    $nombre = trim($_POST["nombre"] ?? "");
    $correo = trim(mb_strtolower($_POST["correo"] ?? ""));
    $telefono = trim($_POST["telefono"] ?? "");
    $contrasena = $_POST["contrasena"] ?? "";
    $contrasena2 = $_POST["contrasena2"] ?? "";

    if (!validarCSRF($token)) {
        $error = "La sesión del formulario expiró.";
    } elseif ($nombre === "") {
        $error = "Escribe tu nombre completo.";
    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $error = "Escribe un correo válido.";
    } elseif (!preg_match('/^[0-9+\s()-]{10,20}$/', $telefono)) {
        $error = "Escribe un teléfono válido.";
    } elseif (strlen($contrasena) < 8) {
        $error = "La contraseña debe tener al menos 8 caracteres.";
    } elseif ($contrasena !== $contrasena2) {
        $error = "Las contraseñas no coinciden.";
    } else {

        $existe = $conexion->prepare("SELECT id_comerciante FROM comerciantes WHERE correo = ?");
        $existe->execute([$correo]);

        if ($existe->fetch()) {
            $error = "Ya existe una cuenta con ese correo.";
        } else {

            $hash = password_hash($contrasena, PASSWORD_DEFAULT);

            $conexion->prepare("
                INSERT INTO comerciantes (nombre, correo, contrasena_hash, telefono, estado)
                VALUES (?, ?, ?, ?, 'aprobado')
            ")->execute([$nombre, $correo, $hash, $telefono]);

            enviarCorreo($correo, "Tu cuenta está lista — Conecta Almoloya",
                "<p>Hola {$nombre},</p><p>Tu cuenta de dueño está lista. Ya puedes iniciar sesión y crear tu negocio.</p>");

            $exito = true;
        }
    }
}

$csrf = tokenCSRF();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar mi negocio | Conecta Almoloya</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/estilos.css">
</head>
<body>

<main class="form-contenedor">
    <a href="<?php echo BASE_URL; ?>/index.php" class="volver">← Volver al inicio</a>

    <div class="form-tarjeta">
        <h1>Registra tu negocio</h1>
        <p>Crea tu cuenta de dueño y después registra tu negocio.</p>

        <?php if ($exito): ?>

            <div class="alerta alerta-exito">
                ¡Cuenta creada! Ya puedes iniciar sesión y crear tu negocio.
            </div>
            <a href="<?php echo BASE_URL; ?>/comerciante/login.php" class="btn-tenue">Ir a iniciar sesión</a>

        <?php else: ?>

            <?php if ($error !== ""): ?><div class="alerta alerta-error"><?php echo escapar($error); ?></div><?php endif; ?>

            <form method="POST">
                <input type="hidden" name="token" value="<?php echo escapar($csrf); ?>">

                <div class="campo">
                    <label for="nombre">Nombre completo del dueño</label>
                    <input type="text" id="nombre" name="nombre" value="<?php echo escapar($nombre); ?>" required>
                </div>

                <div class="campo">
                    <label for="correo">Correo electrónico</label>
                    <input type="email" id="correo" name="correo" value="<?php echo escapar($correo); ?>" required>
                </div>

                <div class="campo">
                    <label for="telefono">Teléfono</label>
                    <input type="tel" id="telefono" name="telefono" value="<?php echo escapar($telefono); ?>" required>
                </div>

                <div class="fila-campos">
                    <div class="campo">
                        <label for="contrasena">Contraseña</label>
                        <input type="password" id="contrasena" name="contrasena" minlength="8" required>
                    </div>
                    <div class="campo">
                        <label for="contrasena2">Confirmar contraseña</label>
                        <input type="password" id="contrasena2" name="contrasena2" minlength="8" required>
                    </div>
                </div>

                <button type="submit" class="btn-enviar">Crear cuenta</button>
            </form>

        <?php endif; ?>

        <div class="enlace-secundario">¿Ya tienes cuenta? <a href="<?php echo BASE_URL; ?>/comerciante/login.php">Inicia sesión</a></div>
    </div>
    <?php botonesNavegacion(); ?>
</main>

</body>
</html>
