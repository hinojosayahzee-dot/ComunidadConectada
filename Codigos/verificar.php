<?php
require_once __DIR__ . "/../includes/sesion.php";

require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../includes/funciones.php";

$idCliente = $_SESSION["verificar_id_cliente"] ?? null;

if (!$idCliente) {
    header("Location: " . BASE_URL . "/cliente/registro.php");
    exit;
}

$error = "";
$exito = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["token"] ?? "";
    $accion = $_POST["accion"] ?? "verificar";

    if (!validarCSRF($token)) {
        $error = "La sesión del formulario expiró. Recarga la página.";

    } elseif ($accion === "reenviar") {

        $codigo = generarCodigo();

        $conexion->prepare("
            INSERT INTO codigos_verificacion (id_cliente, codigo, tipo, expira_en)
            VALUES (?, ?, 'verificacion', DATE_ADD(NOW(), INTERVAL ? MINUTE))
        ")->execute([$idCliente, $codigo, MINUTOS_VIGENCIA_CODIGO]);

        $correoCliente = $conexion->prepare("SELECT correo, nombre FROM clientes WHERE id_cliente = ?");
        $correoCliente->execute([$idCliente]);
        $datos = $correoCliente->fetch();

        if ($datos) {
            enviarCorreo($datos["correo"], "Nuevo código de verificación", "<p>Hola {$datos['nombre']},</p><p>Tu nuevo código es:</p><h2>{$codigo}</h2>");
        }

        $exito = "Te enviamos un nuevo código a tu correo.";

    } else {

        $codigoIngresado = trim($_POST["codigo"] ?? "");

        $_SESSION["intentos_codigo"] = ($_SESSION["intentos_codigo"] ?? 0) + 1;
        if ($_SESSION["intentos_codigo"] > 5) {
            $conexion->prepare("UPDATE codigos_verificacion SET usado = 1 WHERE id_cliente = ?")->execute([$idCliente]);
            $_SESSION["intentos_codigo"] = 0;
        }

        $consulta = $conexion->prepare("
            SELECT id_codigo FROM codigos_verificacion
            WHERE id_cliente = ? AND tipo = 'verificacion' AND codigo = ? AND usado = 0 AND expira_en >= NOW()
            ORDER BY id_codigo DESC LIMIT 1
        ");
        $consulta->execute([$idCliente, $codigoIngresado]);
        $fila = $consulta->fetch();

        if (intentosAcceso("codigo:" . $idCliente, "revisar")) {
            $error = "Demasiados intentos. Espera " . MINUTOS_ESPERA . " minutos.";
        } elseif (!$fila) {
            intentosAcceso("codigo:" . $idCliente, "fallo");
            $error = "El código es incorrecto o ya expiró.";
        } else {

            $conexion->prepare("UPDATE codigos_verificacion SET usado = 1 WHERE id_codigo = ?")->execute([$fila["id_codigo"]]);
            $conexion->prepare("UPDATE clientes SET correo_verificado = 1 WHERE id_cliente = ?")->execute([$idCliente]);

            $cliente = $conexion->prepare("SELECT id_cliente, nombre, correo FROM clientes WHERE id_cliente = ?");
            $cliente->execute([$idCliente]);
            $datosCliente = $cliente->fetch();

            unset($_SESSION["verificar_id_cliente"]);

            session_regenerate_id(true);
            $_SESSION["cliente"] = [
                "id_cliente" => $datosCliente["id_cliente"],
                "nombre" => $datosCliente["nombre"],
                "correo" => $datosCliente["correo"],
            ];

            header("Location: " . BASE_URL . "/index.php");
            exit;
        }
    }
}

$csrf = tokenCSRF();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifica tu cuenta | Conecta Almoloya</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/estilos.css">
</head>
<body>

<main class="form-contenedor">
    <div class="form-tarjeta">
        <h1>Verifica tu correo</h1>
        <p>Te enviamos un código de 6 dígitos. Revisa tu bandeja (y spam) y escríbelo aquí.</p>

        <?php if ($error !== ""): ?><div class="alerta alerta-error"><?php echo escapar($error); ?></div><?php endif; ?>
        <?php if ($exito !== ""): ?><div class="alerta alerta-exito"><?php echo escapar($exito); ?></div><?php endif; ?>

        <?php if (esPeticionLocal() && !empty($_SESSION["codigo_local"])): ?>
            <div class="alerta alerta-info">Modo local (sin correo configurado). Tu código es <strong><?php echo escapar($_SESSION["codigo_local"]); ?></strong></div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="token" value="<?php echo escapar($csrf); ?>">
            <input type="hidden" name="accion" value="verificar">

            <div class="campo">
                <label for="codigo">Código de verificación</label>
                <input type="text" id="codigo" name="codigo" inputmode="numeric" maxlength="6" required autofocus>
            </div>

            <button type="submit" class="btn-enviar">Verificar cuenta</button>
        </form>

        <form method="POST" style="margin-top:12px;">
            <input type="hidden" name="token" value="<?php echo escapar($csrf); ?>">
            <input type="hidden" name="accion" value="reenviar">
            <button type="submit" class="btn-tenue" style="border:none;background:none;color:var(--verde-oscuro);font-weight:700;cursor:pointer;">
                Reenviar código
            </button>
        </form>
    </div>
    <?php botonesNavegacion(); ?>
</main>

</body>
</html>
