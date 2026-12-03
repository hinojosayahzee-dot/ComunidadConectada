<?php
require_once __DIR__ . "/../includes/sesion.php";

require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../includes/funciones.php";

requiereClienteSesion();

$idCliente = $_SESSION["cliente"]["id_cliente"];
$idPedido = filter_input(INPUT_GET, "pedido", FILTER_VALIDATE_INT) ?: filter_input(INPUT_POST, "pedido", FILTER_VALIDATE_INT);

if (!$idPedido) {
    header("Location: " . BASE_URL . "/cliente/mis_pedidos.php");
    exit;
}

$consulta = $conexion->prepare("
    SELECT p.*, n.nombre AS nombre_negocio
    FROM pedidos p INNER JOIN negocios n ON n.id_negocio = p.id_negocio
    WHERE p.id_pedido = ? AND p.id_cliente = ?
");
$consulta->execute([$idPedido, $idCliente]);
$pedido = $consulta->fetch();

if (!$pedido) {
    avisarYRedirigir("No encontramos ese pedido.", "/cliente/mis_pedidos.php");
}

if ($pedido["estado"] !== "entregado") {
    avisarYRedirigir("Todavía no puedes calificar: el pedido debe estar entregado.", "/cliente/mis_pedidos.php");
}

if ($pedido["calificado"]) {
    avisarYRedirigir("Ya calificaste este pedido. ¡Gracias!", "/cliente/mis_pedidos.php");
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["token"] ?? "";
    $estrellas = filter_input(INPUT_POST, "estrellas", FILTER_VALIDATE_INT);
    $comentario = trim($_POST["comentario"] ?? "");

    if (!validarCSRF($token)) {
        $error = "La sesión del formulario expiró.";
    } elseif (!$estrellas || $estrellas < 1 || $estrellas > 5) {
        $error = "Selecciona de 1 a 5 estrellas.";
    } elseif (mb_strlen($comentario) > 500) {
        $error = "El comentario es demasiado largo.";
    } else {

        try {
            $conexion->beginTransaction();

            // La calificación se guarda SIN mostrar nunca el cliente en público;
            // id_cliente solo evita que se califique dos veces el mismo pedido.
            $conexion->prepare("
                INSERT INTO calificaciones (id_negocio, id_pedido, id_cliente, estrellas, comentario)
                VALUES (?, ?, ?, ?, ?)
            ")->execute([$pedido["id_negocio"], $idPedido, $idCliente, $estrellas, $comentario ?: null]);

            $conexion->prepare("UPDATE pedidos SET calificado = 1 WHERE id_pedido = ?")->execute([$idPedido]);

            $conexion->commit();

            header("Location: " . BASE_URL . "/negocio.php?slug=" . urlencode($conexion->query(
                "SELECT slug FROM negocios WHERE id_negocio = " . (int)$pedido["id_negocio"]
            )->fetchColumn()) . "&gracias=1");
            exit;

        } catch (Exception $e) {
            $conexion->rollBack();
            error_log("Error al calificar: " . $e->getMessage());
            $error = "No fue posible registrar tu calificación.";
        }
    }
}

$csrf = tokenCSRF();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calificar pedido | Conecta Almoloya</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/estilos.css">
</head>
<body>

<main class="form-contenedor">
    <a href="<?php echo BASE_URL; ?>/cliente/mis_pedidos.php" class="volver">← Volver a mis pedidos</a>

    <div class="form-tarjeta">
        <h1>Califica tu experiencia</h1>
        <p><?php echo escapar($pedido["nombre_negocio"]); ?> — Pedido <?php echo escapar($pedido["folio"]); ?></p>
        <p style="font-size:13px;color:var(--gris-texto);">Tu calificación es completamente anónima: el negocio nunca sabrá quién la dejó.</p>

        <?php if ($error !== ""): ?><div class="alerta alerta-error"><?php echo escapar($error); ?></div><?php endif; ?>

        <form method="POST">
            <input type="hidden" name="token" value="<?php echo escapar($csrf); ?>">
            <input type="hidden" name="pedido" value="<?php echo (int)$idPedido; ?>">
            <input type="hidden" id="estrellasValor" name="estrellas" value="0">

            <div class="campo">
                <label>¿Cuántas estrellas le das?</label>
                <div class="calificar-estrellas" data-input-id="estrellasValor">
                    <span>★</span><span>★</span><span>★</span><span>★</span><span>★</span>
                </div>
            </div>

            <div class="campo">
                <label for="comentario">Comentario (opcional)</label>
                <textarea id="comentario" name="comentario" maxlength="500" placeholder="Cuéntanos tu experiencia..."></textarea>
            </div>

            <button type="submit" class="btn-enviar">Enviar calificación</button>
        </form>
    </div>
</main>

<script src="<?php echo BASE_URL; ?>/js/funciones.js"></script>
</body>
</html>
