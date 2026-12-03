<?php
require_once __DIR__ . "/../includes/sesion.php";

require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../includes/funciones.php";
require_once __DIR__ . "/../includes/funciones_panel.php";

requiereComercianteSesion();

$consulta = $conexion->prepare("SELECT nombre, slug FROM negocios WHERE id_comerciante = ?");
$consulta->execute([$_SESSION["comerciante"]["id_comerciante"]]);
$negocio = $consulta->fetch();
if (!$negocio) {
    avisarYRedirigir("Primero crea tu negocio para poder generar tu código QR.", "/comerciante/negocio.php");
}
$enlace = urlAbsoluta("/negocio.php?slug=" . urlencode($negocio["slug"]));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi código QR | Conecta Almoloya</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/estilos.css">
</head>
<body>
<div class="panel-shell">
    <?php imprimirMenuComerciante("qr.php", $_SESSION["comerciante"]["nombre"]); ?>
    <div class="panel-contenido">
        <div class="panel-encabezado"><h1>Mi código QR</h1></div>
        <?php if (esPeticionLocal()): ?>
            <div class="alerta alerta-info">Estás en tu computadora: este código apunta a “localhost” y no abrirá en otros celulares. Imprímelo cuando el sitio esté publicado.</div>
        <?php endif; ?>
        <div class="form-tarjeta tarjeta-qr">
            <h2><?php echo escapar($negocio["nombre"]); ?></h2>
            <p>Escanea y pide en línea</p>
            <div id="qr" data-enlace="<?php echo escapar($enlace); ?>">No se pudo generar el código. Revisa tu conexión a internet.</div>
            <p class="gris" style="word-break:break-all;"><?php echo escapar($enlace); ?></p>
            <button type="button" class="btn-principal no-imprimir" onclick="window.print()">Imprimir</button>
        </div>
    </div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
(function () {
    var caja = document.getElementById("qr");
    if (!window.QRCode) return;
    caja.textContent = "";
    new QRCode(caja, { text: caja.dataset.enlace, width: 240, height: 240, colorDark: "#0b3d91" });
})();
</script>
</body>
</html>
