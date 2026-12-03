<?php
// =====================================================
// ESPACIOS PUBLICITARIOS DE LAS TIENDAS
// =====================================================

const MAXIMO_ANUNCIOS_ACTIVOS = 3;

/** Franja de anuncios: hasta $limite, en orden aleatorio para que todas las tiendas aparezcan. */
function bloquePublicidad($conexion, $limite = 8) {
    $anuncios = $conexion->query("SELECT a.id_anuncio, a.titulo, a.imagen, n.nombre AS nombre_negocio
        FROM anuncios a INNER JOIN negocios n ON n.id_negocio = a.id_negocio_destacado AND n.estado = 'activo'
        WHERE a.activo = 1 AND CURDATE() BETWEEN a.fecha_inicio AND a.fecha_fin
        ORDER BY RAND() LIMIT " . (int)$limite)->fetchAll();
    if (!$anuncios) return;

    $sumar = $conexion->prepare("UPDATE anuncios SET vistas = vistas + 1 WHERE id_anuncio = ?");
    echo '<aside class="publicidad" aria-label="Publicidad"><span class="publicidad-titulo">Publicidad de tiendas locales</span><div class="publicidad-lista">';
    foreach ($anuncios as $a) {
        $sumar->execute([$a["id_anuncio"]]);
        echo '<a class="publicidad-item" href="' . BASE_URL . '/anuncios/clic.php?id=' . (int)$a["id_anuncio"] . '">';
        echo $a["imagen"] !== ""
            ? '<img src="' . escapar(urlRecurso($a["imagen"])) . '" alt="" loading="lazy">'
            : '<span class="publicidad-icono" aria-hidden="true">📣</span>';
        echo '<span><strong>' . escapar($a["titulo"]) . '</strong><small>' . escapar($a["nombre_negocio"]) . '</small></span></a>';
    }
    echo '</div></aside>';
}

/** Mensajes vigentes de una tienda, para mostrarlos en su propia página. */
function mensajesDeTienda($conexion, $idNegocio) {
    $c = $conexion->prepare("SELECT titulo FROM anuncios WHERE id_negocio_destacado = ? AND activo = 1
        AND CURDATE() BETWEEN fecha_inicio AND fecha_fin ORDER BY id_anuncio DESC");
    $c->execute([$idNegocio]);
    foreach ($c->fetchAll(PDO::FETCH_COLUMN) as $titulo) {
        echo '<div class="mensaje-tienda">📣 ' . escapar($titulo) . '</div>';
    }
}
