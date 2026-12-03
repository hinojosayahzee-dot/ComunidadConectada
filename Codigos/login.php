<?php
require_once __DIR__ . "/../includes/sesion.php";

require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../includes/funciones.php";

if (!empty($_SESSION["comerciante"])) {
    header("Location: " . BASE_URL . "/comerciante/panel.php");
    exit;
}

$error = "";
$correo = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["token"] ?? "";
    $correo = trim(mb_strtolower($_POST["correo"] ?? ""));
    $contrasena = $_POST["contrasena"] ?? "";

    if (!validarCSRF($token)) {
        $error = "La sesión del formulario expiró.";
    } elseif (intentosAcceso("dueno:" . $correo, "revisar")) {
        $error = "Demasiados intentos. Espera " . MINUTOS_ESPERA . " minutos o recupera tu contraseña.";
    } else {

        $consulta = $conexion->prepare("SELECT * FROM comerciantes WHERE correo = ?");
        $consulta->execute([$correo]);
        $comerciante = $consulta->fetch();

        if (!$comerciante || !password_verify($contrasena, $comerciante["contrasena_hash"])) {
            intentosAcceso("dueno:" . $correo, "fallo");
            $error = "Correo o contraseña incorrectos.";
        } elseif ($comerciante["estado"] === "rechazado") {
            $error = "Esta cuenta está desactivada.";
        } else {

            intentosAcceso("dueno:" . $correo, "exito");
            session_regenerate_id(true);
            $_SESSION["comerciante"] = [
                "id_comerciante" => $comerciante["id_comerciante"],
                "nombre" => $comerciante["nombre"],
                "correo" => $comerciante["correo"],
            ];

            header("Location: " . BASE_URL . "/comerciante/panel.php");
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
    <title>Acceso de comerciante | Conecta Almoloya</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/estilos.css">
</head>
<body>

<?php mostrarAviso(); ?>
<main class="form-contenedor">
    <a href="<?php echo BASE_URL; ?>/index.php" class="volver">← Volver al inicio</a>

    <div class="form-tarjeta">
        <h1>Panel de comerciante</h1>
        <p>Inicia sesión para administrar tu negocio.</p>

        <?php if ($error !== ""): ?><div class="alerta alerta-error"><?php echo escapar($error); ?></div><?php endif; ?>

        <form method="POST">
            <input type="hidden" name="token" value="<?php echo escapar($csrf); ?>">

            <div class="campo">
                <label for="correo">Correo electrónico</label>
                <input type="email" id="correo" name="correo" value="<?php echo escapar($correo); ?>" required>
            </div>

            <div class="campo">
                <label for="contrasena">Contraseña</label>
                <input type="password" id="contrasena" name="contrasena" required>
            </div>

            <button type="submit" class="btn-enviar">Iniciar sesión</button>
        </form>

        <div class="enlace-secundario"><a href="<?php echo BASE_URL; ?>/comerciante/recuperar.php">¿Olvidaste tu contraseña?</a></div>
        <div class="enlace-secundario">¿Aún no te registras? <a href="<?php echo BASE_URL; ?>/comerciante/registro.php">Crea tu cuenta</a></div>
        <div class="enlace-secundario"><a href="<?php echo BASE_URL; ?>/cliente/login.php">Soy cliente</a></div>
    </div>
    <?php botonesNavegacion(); ?>
</main>

</body>
</html>
