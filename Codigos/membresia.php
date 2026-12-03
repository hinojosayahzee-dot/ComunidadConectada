<?php
require_once __DIR__ . "/../includes/sesion.php";

require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../includes/funciones.php";

requiereClienteSesion();

$idCliente = $_SESSION["cliente"]["id_cliente"];
$mensaje = "";
$error = "";

sincronizarMembresia($conexion, $idCliente);

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["token"] ?? "";

    if (!validarCSRF($token)) {
        $error = "La sesión del formulario expiró.";
    } else {

        // =========================================================
        // NOTA PARA EL DESARROLLADOR:
        // Aquí se simula el pago para poder probar el flujo en WAMP.
        // Cuando integres una pasarela real (Mercado Pago, Stripe, etc.)
        // activa la membresía SOLO después de confirmar el pago
        // mediante el webhook/callback de esa pasarela.
        // =========================================================

        try {
            $conexion->beginTransaction();

            $consulta = $conexion->prepare("SELECT membresia_activa, membresia_vence FROM clientes WHERE id_cliente = ?");
            $consulta->execute([$idCliente]);
            $actual = $consulta->fetch();

            $fechaInicio = ($actual["membresia_activa"] && $actual["membresia_vence"] >= date("Y-m-d"))
                ? $actual["membresia_vence"]
                : date("Y-m-d");

            $fechaFin = date("Y-m-d", strtotime($fechaInicio . " + " . DIAS_MEMBRESIA . " days"));

            $conexion->prepare("
                INSERT INTO membresias (id_cliente, fecha_inicio, fecha_fin, monto, estado)
                VALUES (?, ?, ?, ?, 'activa')
            ")->execute([$idCliente, date("Y-m-d"), $fechaFin, COSTO_MEMBRESIA]);

            $conexion->prepare("
                UPDATE clientes SET membresia_activa = 1, membresia_vence = ? WHERE id_cliente = ?
            ")->execute([$fechaFin, $idCliente]);

            $conexion->commit();

            $mensaje = "¡Listo! Tu membresía está activa hasta el " . date("d/m/Y", strtotime($fechaFin)) . ".";

        } catch (Exception $e) {
            $conexion->rollBack();
            error_log("Error activando membresía: " . $e->getMessage());
            $error = "No fue posible procesar tu membresía. Intenta nuevamente.";
        }
    }
}

$cliente = $conexion->prepare("SELECT membresia_activa, membresia_vence FROM clientes WHERE id_cliente = ?");
$cliente->execute([$idCliente]);
$datosCliente = $cliente->fetch();

$historial = $conexion->prepare("SELECT * FROM membresias WHERE id_cliente = ? ORDER BY fecha_pago DESC");
$historial->execute([$idCliente]);
$pagos = $historial->fetchAll();

$csrf = tokenCSRF();

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Membresía | Conecta Almoloya</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/estilos.css">
</head>
<body>
<?php require_once __DIR__ . "/../includes/header_publico.php"; ?>

<main class="form-contenedor" style="max-width:650px;">
    <a href="<?php echo BASE_URL; ?>/index.php" class="volver">← Volver al inicio</a>

    <div class="form-tarjeta">
        <h1>Membresía Conecta Almoloya <span style="color:var(--amarillo);">★</span></h1>
        <p>Paga $<?php echo number_format(COSTO_MEMBRESIA, 2); ?> MXN cada <?php echo DIAS_MEMBRESIA; ?> días y no pagues comisión en pedidos menores a $<?php echo number_format(MONTO_MINIMO_SIN_COMISION,2); ?> MXN.</p>

        <?php if ($mensaje !== ""): ?><div class="alerta alerta-exito"><?php echo escapar($mensaje); ?></div><?php endif; ?>
        <?php if ($error !== ""): ?><div class="alerta alerta-error"><?php echo escapar($error); ?></div><?php endif; ?>

        <?php if ($datosCliente["membresia_activa"]): ?>
            <div class="alerta alerta-info">
                <span class="insignia-membresia">★ Socio</span>
                Tu membresía está activa hasta el <strong><?php echo date("d/m/Y", strtotime($datosCliente["membresia_vence"])); ?></strong>.
            </div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="token" value="<?php echo escapar($csrf); ?>">
            <button type="submit" class="btn-enviar">
                <?php echo $datosCliente["membresia_activa"] ? "Renovar membresía (+" . DIAS_MEMBRESIA . " días)" : "Activar membresía — $" . number_format(COSTO_MEMBRESIA,2) . " MXN"; ?>
            </button>
        </form>

        <?php if (!empty($pagos)): ?>
            <h3 style="margin-top:30px;">Historial de pagos</h3>
            <table class="tabla-panel">
                <tr><th>Inicio</th><th>Fin</th><th>Monto</th><th>Estado</th></tr>
                <?php foreach ($pagos as $p): ?>
                    <tr>
                        <td><?php echo date("d/m/Y", strtotime($p["fecha_inicio"])); ?></td>
                        <td><?php echo date("d/m/Y", strtotime($p["fecha_fin"])); ?></td>
                        <td>$<?php echo number_format($p["monto"],2); ?></td>
                        <td><span class="pill pill-<?php echo $p["estado"]==='activa'?'activo':'cancelado'; ?>"><?php echo escapar($p["estado"]); ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . "/../includes/footer_publico.php"; ?>
</body>
</html>
