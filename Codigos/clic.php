<?php
// Registra un clic y redirige al destino guardado por el administrador.
require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../includes/funciones.php";

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
$destino = BASE_URL . "/index.php";

$c = $conexion->prepare("SELECT a.url_destino, n.slug FROM anuncios a
    LEFT JOIN negocios n ON n.id_negocio = a.id_negocio_destacado WHERE a.id_anuncio = ?");
$c->execute([$id]);
if ($a = $c->fetch()) {
    $conexion->prepare("UPDATE anuncios SET clics = clics + 1 WHERE id_anuncio = ?")->execute([$id]);
    if ($a["slug"]) {
        $destino = BASE_URL . "/negocio.php?slug=" . urlencode($a["slug"]);
    } elseif (preg_match('#^https?://#i', (string)$a["url_destino"])) {
        $destino = $a["url_destino"];
    }
}
header("Location: " . $destino);
exit;
