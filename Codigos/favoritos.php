<?php
require_once __DIR__ . "/includes/sesion.php";

require_once __DIR__ . "/config/conexion.php";
require_once __DIR__ . "/includes/funciones.php";

// Los favoritos se guardan en este dispositivo; aquí se muestran solo los marcados.
$negocios = $conexion->query(SQL_NEGOCIOS . " ORDER BY n.nombre")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis favoritos | Conecta Almoloya</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/estilos.css">
</head>
<body>
<?php require __DIR__ . "/includes/header_publico.php"; ?>

<main class="contenedor">
    <h1>Mis favoritos</h1>
    <p class="gris">Se guardan en este dispositivo.</p>

    <div class="negocios-grid" id="listaFavoritos"><?php foreach ($negocios as $n) tarjetaNegocio($n); ?></div>

    <div class="sin-productos" id="sinFavoritos" hidden>
        <h3>Todavía no tienes favoritos</h3>
        <p>Entra a un negocio y toca “Guardar en favoritos”.</p>
        <a href="<?php echo BASE_URL; ?>/directorio.php" class="btn-principal">Ver negocios</a>
    </div>
</main>

<?php require __DIR__ . "/includes/footer_publico.php"; ?>
<script>
(function () {
    var favoritos = leerFavoritos(), visibles = 0;
    document.querySelectorAll("#listaFavoritos .negocio-card").forEach(function (tarjeta) {
        var slug = new URL(tarjeta.href).searchParams.get("slug");
        if (favoritos.indexOf(slug) >= 0) visibles++;
        else tarjeta.remove();
    });
    document.getElementById("sinFavoritos").hidden = visibles > 0;
})();
</script>
</body>
</html>
