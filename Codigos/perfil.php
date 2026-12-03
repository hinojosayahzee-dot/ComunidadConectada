<?php
require_once __DIR__ . "/../includes/sesion.php";

require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../includes/funciones.php";

requiereClienteSesion();

$idCliente = $_SESSION["cliente"]["id_cliente"];
$mensaje = "";
$error = "";

$consulta = $conexion->prepare("SELECT * FROM clientes WHERE id_cliente = ?");
$consulta->execute([$idCliente]);
$cliente = $consulta->fetch();

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["token"] ?? "";
    $nombre = trim($_POST["nombre"] ?? "");
    $telefono = trim($_POST["telefono"] ?? "");

    if (!validarCSRF($token)) {
        $error = "La sesión del formulario expiró.";
    } elseif ($nombre === "" || !preg_match('/^[0-9+\s()-]{10,20}$/', $telefono)) {
        $error = "Revisa el nombre y el teléfono.";
    } else {
        $conexion->prepare("UPDATE clientes SET nombre = ?, telefono = ? WHERE id_cliente = ?")
            ->execute([$nombre, $telefono, $idCliente]);

        $_SESSION["cliente"]["nombre"] = $nombre;
        $cliente["nombre"] = $nombre;
        $cliente["telefono"] = $telefono;
        $mensaje = "Tus datos se actualizaron correctamente.";
    }
}

$csrf = tokenCSRF();
sincronizarMembresia($conexion, $idCliente);

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi perfil | Conecta Almoloya</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/estilos.css">
</head>
<body>
<?php require_once __DIR__ . "/../includes/header_publico.php"; ?>

<main class="form-contenedor">
    <a href="<?php echo BASE_URL; ?>/index.php" class="volver">← Volver al inicio</a>

    <div class="form-tarjeta">
        <h1>Mi perfil</h1>

        <?php if ($mensaje !== ""): ?><div class="alerta alerta-exito"><?php echo escapar($mensaje); ?></div><?php endif; ?>
        <?php if ($error !== ""): ?><div class="alerta alerta-error"><?php echo escapar($error); ?></div><?php endif; ?>

        <?php if ((int)$cliente["faltas"] > 0): ?>
            <div class="alerta alerta-info">
                Tienes <?php echo (int)$cliente["faltas"]; ?> falta(s) por no recoger pedidos a tiempo.
                Con <?php echo FALTAS_PARA_BLOQUEO; ?> faltas tu cuenta se bloquea temporalmente.
            </div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="token" value="<?php echo escapar($csrf); ?>">

            <div class="campo">
                <label>Correo electrónico</label>
                <input type="email" value="<?php echo escapar($cliente["correo"]); ?>" disabled>
            </div>

            <div class="campo">
                <label for="nombre">Nombre completo</label>
                <input type="text" id="nombre" name="nombre" value="<?php echo escapar($cliente["nombre"]); ?>" required>
            </div>

            <div class="campo">
                <label for="telefono">Teléfono</label>
                <input type="tel" id="telefono" name="telefono" value="<?php echo escapar($cliente["telefono"]); ?>" required>
            </div>

            <button type="submit" class="btn-enviar">Guardar cambios</button>
        </form>

        <div class="enlace-secundario" style="margin-top:20px;">
            <a href="<?php echo BASE_URL; ?>/cliente/membresia.php">Administrar mi membresía →</a>
        </div>
    </div>
</main>

<?php require_once __DIR__ . "/../includes/footer_publico.php"; ?>
</body>
</html>
