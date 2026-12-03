<?php
require_once __DIR__ . "/../includes/sesion.php";

require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../includes/funciones.php";
require_once __DIR__ . "/../includes/funciones_panel.php";

requiereComercianteSesion();

$consulta = $conexion->prepare("SELECT * FROM negocios WHERE id_comerciante = ?");
$consulta->execute([$_SESSION["comerciante"]["id_comerciante"]]);
$negocio = $consulta->fetch();

if (!$negocio) {
    avisarYRedirigir("Primero crea tu negocio para poder crear promociones.", "/comerciante/negocio.php");
}
$id = $negocio["id_negocio"];
$error = $exito = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $accion = $_POST["accion"] ?? "";
    $idCupon = filter_input(INPUT_POST, "id_cupon", FILTER_VALIDATE_INT);

    if (!validarCSRF($_POST["token"] ?? "")) {
        $error = "La sesión del formulario expiró.";
    } elseif ($accion === "crear") {
        $codigo = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $_POST["codigo"] ?? ""));
        $tipo = ($_POST["tipo"] ?? "") === "monto" ? "monto" : "porcentaje";
        $valor = (float)($_POST["valor"] ?? 0);
        $minimo = max(0, (float)($_POST["compra_minima"] ?? 0));
        $vence = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_POST["vence"] ?? "") ? $_POST["vence"] : null;

        if (strlen($codigo) < 3 || strlen($codigo) > 20) $error = "El código debe tener de 3 a 20 letras o números.";
        elseif ($valor <= 0 || ($tipo === "porcentaje" && $valor > 90)) $error = "Escribe un descuento válido (máximo 90%).";
        else {
            try {
                $conexion->prepare("INSERT INTO cupones (id_negocio, codigo, tipo, valor, compra_minima, vence) VALUES (?,?,?,?,?,?)")
                    ->execute([$id, $codigo, $tipo, $valor, $minimo, $vence]);
                $exito = "Cupón $codigo publicado.";
            } catch (PDOException $e) {
                $error = "Ya tienes un cupón con ese código.";
            }
        }
    } elseif ($accion === "alternar" && $idCupon) {
        $conexion->prepare("UPDATE cupones SET activo = 1 - activo WHERE id_cupon = ? AND id_negocio = ?")->execute([$idCupon, $id]);
        $exito = "Cupón actualizado.";
    } elseif ($accion === "lealtad") {
        $meta = max(0, min(20, (int)($_POST["lealtad_meta"] ?? 0)));
        $premio = mb_substr(trim($_POST["lealtad_premio"] ?? ""), 0, 150);
        if ($meta > 0 && ($meta < 2 || $premio === "")) $error = "Indica al menos 2 pedidos y describe el premio.";
        else {
            $conexion->prepare("UPDATE negocios SET lealtad_meta = ?, lealtad_premio = ? WHERE id_negocio = ?")->execute([$meta, $premio, $id]);
            $negocio["lealtad_meta"] = $meta;
            $negocio["lealtad_premio"] = $premio;
            $exito = "Programa de cliente frecuente guardado.";
        }
    }
}

$consulta = $conexion->prepare("SELECT * FROM cupones WHERE id_negocio = ? ORDER BY id_cupon DESC");
$consulta->execute([$id]);
$cupones = $consulta->fetchAll();
$csrf = tokenCSRF();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Promociones | Conecta Almoloya</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/estilos.css">
</head>
<body>
<div class="panel-shell">
    <?php imprimirMenuComerciante("promociones.php", $_SESSION["comerciante"]["nombre"]); ?>
    <div class="panel-contenido" style="max-width:720px;">
        <div class="panel-encabezado"><h1>Promociones</h1></div>
        <?php if ($exito): ?><div class="alerta alerta-exito"><?php echo escapar($exito); ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alerta alerta-error"><?php echo escapar($error); ?></div><?php endif; ?>

        <form method="POST" class="form-tarjeta">
            <h3>Nuevo cupón</h3>
            <input type="hidden" name="token" value="<?php echo escapar($csrf); ?>">
            <input type="hidden" name="accion" value="crear">
            <div class="fila-campos">
                <div class="campo"><label for="codigo">Código</label><input id="codigo" name="codigo" maxlength="20" placeholder="Ej: BIENVENIDO10" required></div>
                <div class="campo"><label for="tipo">Tipo de descuento</label><select id="tipo" name="tipo"><option value="porcentaje">Porcentaje (%)</option><option value="monto">Pesos ($)</option></select></div>
                <div class="campo"><label for="valor">¿Cuánto descuenta?</label><input type="number" id="valor" name="valor" min="1" step="0.01" required></div>
                <div class="campo"><label for="compra_minima">Compra mínima ($)</label><input type="number" id="compra_minima" name="compra_minima" min="0" step="0.01" value="0"></div>
                <div class="campo"><label for="vence">Válido hasta (opcional)</label><input type="date" id="vence" name="vence"></div>
            </div>
            <button type="submit" class="btn-enviar">Publicar cupón</button>
        </form>

        <?php if ($cupones): ?>
            <h3>Mis cupones</h3>
            <table class="tabla-panel">
                <tr><th>Código</th><th>Descuento</th><th>Vence</th><th>Estado</th><th></th></tr>
                <?php foreach ($cupones as $c): ?>
                    <tr>
                        <td><strong><?php echo escapar($c["codigo"]); ?></strong></td>
                        <td><?php echo $c["tipo"] === "porcentaje" ? (float)$c["valor"] . "%" : "$" . number_format($c["valor"], 2); ?></td>
                        <td><?php echo $c["vence"] ? date("d/m/Y", strtotime($c["vence"])) : "—"; ?></td>
                        <td><span class="pill pill-<?php echo $c["activo"] ? "activo" : "baja"; ?>"><?php echo $c["activo"] ? "Activo" : "Pausado"; ?></span></td>
                        <td><form method="POST">
                            <input type="hidden" name="token" value="<?php echo escapar($csrf); ?>">
                            <input type="hidden" name="id_cupon" value="<?php echo (int)$c["id_cupon"]; ?>">
                            <button name="accion" value="alternar" class="btn-mini btn-mini-gris"><?php echo $c["activo"] ? "Pausar" : "Activar"; ?></button>
                        </form></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>

        <form method="POST" class="form-tarjeta" style="margin-top:24px;">
            <h3>Programa de cliente frecuente</h3>
            <input type="hidden" name="token" value="<?php echo escapar($csrf); ?>">
            <input type="hidden" name="accion" value="lealtad">
            <div class="campo"><label for="lealtad_meta">Pedidos para ganar el premio (0 = desactivado)</label>
                <input type="number" id="lealtad_meta" name="lealtad_meta" min="0" max="20" value="<?php echo (int)$negocio["lealtad_meta"]; ?>"></div>
            <div class="campo"><label for="lealtad_premio">Premio</label>
                <input id="lealtad_premio" name="lealtad_premio" maxlength="150" value="<?php echo escapar($negocio["lealtad_premio"]); ?>" placeholder="Ej: un refresco gratis"></div>
            <button type="submit" class="btn-enviar">Guardar</button>
        </form>
    </div>
</div>
</body>
</html>
