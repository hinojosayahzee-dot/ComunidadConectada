<?php
require_once __DIR__ . "/../includes/sesion.php";

require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../includes/funciones.php";
require_once __DIR__ . "/../includes/funciones_panel.php";

requiereComercianteSesion();

$consulta = $conexion->prepare("SELECT id_negocio FROM negocios WHERE id_comerciante = ?");
$consulta->execute([$_SESSION["comerciante"]["id_comerciante"]]);
$idNegocio = $consulta->fetchColumn();
if (!$idNegocio) {
    avisarYRedirigir("Primero crea tu negocio para poder ver clientes bloqueados.", "/comerciante/negocio.php");
}

// Solo clientes bloqueados que dejaron sin recoger un pedido de ESTE negocio
$sql = "SELECT c.id_cliente, c.nombre, c.faltas, COUNT(p.id_pedido) AS no_recogidos
    FROM clientes c
    INNER JOIN pedidos p ON p.id_cliente = c.id_cliente AND p.estado = 'no_recogido' AND p.id_negocio = ?
    WHERE c.bloqueado = 1";

$exito = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!validarCSRF($_POST["token"] ?? "")) {
        avisarYRedirigir("La página expiró. Intenta de nuevo.", "/comerciante/clientes.php");
    }
    $permitido = $conexion->prepare($sql . " AND c.id_cliente = ? GROUP BY c.id_cliente");
    $permitido->execute([$idNegocio, (int)($_POST["id_cliente"] ?? 0)]);
    if ($cliente = $permitido->fetch()) {
        $conexion->prepare("UPDATE clientes SET bloqueado = 0, faltas = 0 WHERE id_cliente = ?")->execute([$cliente["id_cliente"]]);
        $exito = $cliente["nombre"] . " ya puede volver a pedir.";
    }
}

$consulta = $conexion->prepare($sql . " GROUP BY c.id_cliente ORDER BY c.nombre");
$consulta->execute([$idNegocio]);
$clientes = $consulta->fetchAll();
$csrf = tokenCSRF();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clientes bloqueados | Conecta Almoloya</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/estilos.css">
</head>
<body>
<div class="panel-shell">
    <?php imprimirMenuComerciante("clientes.php", $_SESSION["comerciante"]["nombre"]); ?>
    <div class="panel-contenido">
        <div class="panel-encabezado"><h1>Clientes bloqueados</h1></div>
        <p class="gris">Aparecen quienes no recogieron pedidos de tu negocio y quedaron bloqueados. Al desbloquearlos podrán volver a pedir en todo el sitio.</p>
        <?php if ($exito): ?><div class="alerta alerta-exito"><?php echo escapar($exito); ?></div><?php endif; ?>

        <?php if (!$clientes): ?>
            <div class="sin-productos">No tienes clientes bloqueados.</div>
        <?php else: ?>
            <table class="tabla-panel">
                <tr><th>Cliente</th><th>Sin recoger en tu negocio</th><th>Faltas totales</th><th></th></tr>
                <?php foreach ($clientes as $c): ?>
                    <tr>
                        <td><?php echo escapar($c["nombre"]); ?></td>
                        <td><?php echo (int)$c["no_recogidos"]; ?></td>
                        <td><?php echo (int)$c["faltas"]; ?></td>
                        <td>
                            <form method="POST" onsubmit="return confirm('¿Desbloquear a este cliente?')">
                                <input type="hidden" name="token" value="<?php echo escapar($csrf); ?>">
                                <input type="hidden" name="id_cliente" value="<?php echo (int)$c["id_cliente"]; ?>">
                                <button class="btn-mini btn-mini-verde">Desbloquear</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
