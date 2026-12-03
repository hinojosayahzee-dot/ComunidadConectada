<?php
// =====================================================
// RUTAS, WHATSAPP, HORARIOS, CUPONES Y LEALTAD
// =====================================================

// BASE_URL: carpeta donde está instalado el proyecto ("" o "/minegocio_digital").
if (!defined("BASE_URL")) {
    $raizApp = str_replace("\\", "/", realpath(__DIR__ . "/.."));
    $archivo = str_replace("\\", "/", realpath($_SERVER["SCRIPT_FILENAME"] ?? "") ?: "");
    $script  = $_SERVER["SCRIPT_NAME"] ?? "";
    $base = "";
    if ($archivo !== "" && stripos($archivo, $raizApp . "/") === 0) {
        $relativa = substr($archivo, strlen($raizApp)); // /carrito/ver.php
        if (strcasecmp(substr($script, -strlen($relativa)), $relativa) === 0) {
            $base = substr($script, 0, -strlen($relativa));
        }
    }
    define("BASE_URL", rtrim($base, "/"));
}

/** Convierte una ruta guardada ("/uploads/...") en una URL válida en cualquier carpeta. */
function urlRecurso($ruta) {
    $ruta = (string)$ruta;
    if ($ruta === "" || preg_match('#^https?://#i', $ruta)) return $ruta;
    return BASE_URL . "/" . ltrim($ruta, "/");
}

/** URL completa (para compartir por WhatsApp). */
function urlAbsoluta($ruta) {
    $esquema = (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off") ? "https" : "http";
    $host = preg_replace('/[^A-Za-z0-9.\-:\[\]]/', '', $_SERVER["HTTP_HOST"] ?? "localhost");
    return $esquema . "://" . $host . urlRecurso($ruta);
}

/** Enlace de WhatsApp. A los números de 10 dígitos se les antepone 52 (México). */
function enlaceWhatsApp($telefono, $mensaje = "") {
    $numero = preg_replace('/\D/', '', (string)$telefono);
    if (strlen($numero) === 10) $numero = "52" . $numero;
    return "https://wa.me/" . $numero . ($mensaje !== "" ? "?text=" . rawurlencode($mensaje) : "");
}

/** true / false según el horario; null si no hay horario. Soporta cierres después de medianoche. */
function estaAbierto($apertura, $cierre) {
    if (!$apertura || !$cierre) return null;
    $ahora = date("H:i:s");
    if ($apertura <= $cierre) return $ahora >= $apertura && $ahora <= $cierre;
    return $ahora >= $apertura || $ahora <= $cierre;
}

function esPeticionLocal() {
    // Por un túnel o proxy la visita parece local, pero no lo es: no mostrar códigos
    if (!empty($_SERVER["HTTP_X_FORWARDED_FOR"]) || !empty($_SERVER["HTTP_X_FORWARDED_HOST"])) return false;
    returnin_array($_SERVER["REMOTE_ADDR"] ?? "", ["127.0.0.1", "::1"], true)
        && preg_match('/^(localhost|127\.0\.0\.1|\[::1\])(:\d+)?$/', $_SERVER["HTTP_HOST"] ?? "");
}

/** Minúsculas, sin acentos ni signos, para comparar búsquedas. */
function normalizarBusqueda($texto) {
    $texto = mb_strtolower((string)$texto, "UTF-8");
    $texto = strtr($texto, ["á"=>"a","é"=>"e","í"=>"i","ó"=>"o","ú"=>"u","ü"=>"u","ñ"=>"n"]);
    return trim(preg_replace('/[^a-z0-9]+/', ' ', $texto));
}

/**
 * Relevancia de un texto frente a la búsqueda: 0 = no coincide; mayor = mejor.
 * Ignora acentos y mayúsculas, acepta plurales y errores de dedo
 * (1 letra en palabras de 4 a 6 letras, 2 en palabras más largas).
 * Todas las palabras buscadas deben aparecer.
 */
function puntajeBusqueda($busqueda, $texto) {
    $buscadas = array_filter(explode(" ", normalizarBusqueda($busqueda)), "strlen");
    $utiles = array_diff($buscadas, ["de", "del", "la", "las", "el", "los", "y", "en", "con", "para"]);
    $buscadas = $utiles ?: $buscadas;
    $palabras = array_unique(explode(" ", normalizarBusqueda($texto)));

    $total = 0;
    foreach ($buscadas as $b) {
        $b = (string)$b;
        // Singular: "tacos" -> "taco", "panes" -> "pan"
        $formas = [$b];
        if (strlen($b) > 3 && substr($b, -1) === "s") $formas[] = substr($b, 0, -1);
        if (strlen($b) > 4 && substr($b, -2) === "es") $formas[] = substr($b, 0, -2);

        $tolerancia = strlen($b) >= 7 ? 2 : (strlen($b) >= 4 ? 1 : 0);
        $mejor = 0;
        foreach ($palabras as $p) {
            foreach ($formas as $f) {
                if (strpos($p, $f) === 0) { $mejor = 3; break 2; }
                if (strlen($f) >= 3 && strpos($p, $f) !== false) $mejor = max($mejor, 2);
            }
            if ($tolerancia && strlen($p) <= 100 && levenshtein($b, $p) <= $tolerancia) $mejor = max($mejor, 1);
        }
        if ($mejor === 0) return 0;
        $total += $mejor;
    }
    return $total;
}

/** Deja solo las filas que coinciden, las más relevantes primero. El nombre pesa más. */
function filtrarPorBusqueda(array $filas, $busqueda, array $campos) {
    $puntos = [];
    foreach ($filas as $i => $fila) {
        $texto = implode(" ", array_map(fn($c) => $fila[$c] ?? "", $campos));
        $puntaje = puntajeBusqueda($busqueda, $texto);
        if ($puntaje > 0) $puntos[$i] = $puntaje + 2 * puntajeBusqueda($busqueda, $fila["nombre"] ?? "");
    }
    arsort($puntos); // orden estable: a igual puntaje se respeta el orden original
    return array_map(fn($i) => $filas[$i], array_keys($puntos));
}

/**
 * Corrige las palabras mal escritas de una búsqueda usando las que existen en el catálogo.
 * Devuelve la frase corregida para "¿Quisiste decir...?" o null si no hay qué corregir.
 */
function corregirBusqueda($busqueda, array $textos) {
    $vocabulario = []; // sin acentos => como está escrita en el catálogo
    foreach ($textos as $texto) {
        foreach (preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower((string)$texto, "UTF-8"), -1, PREG_SPLIT_NO_EMPTY) as $palabra) {
            $vocabulario[normalizarBusqueda($palabra)] = $palabra;
        }
    }

    $resultado = [];
    $cambio = false;
    foreach (array_filter(explode(" ", normalizarBusqueda($busqueda)), "strlen") as $b) {
        $formas = [$b];
        if (strlen($b) > 3 && substr($b, -1) === "s") $formas[] = substr($b, 0, -1);
        if (strlen($b) > 4 && substr($b, -2) === "es") $formas[] = substr($b, 0, -2);

        // Bien escrita si alguna palabra del catálogo la contiene
        $existe = strlen($b) < 3;
        foreach ($vocabulario as $normal => $original) {
            foreach ($formas as $f) {
                if (strpos((string)$normal, $f) !== false) { $existe = true; break 2; }
            }
        }

        $palabra = $b;
        if (!$existe) {
            $mejor = (strlen($b) >= 7 ? 3 : (strlen($b) >= 4 ? 2 : 1)) + 1; // distancia máxima + 1
            foreach ($vocabulario as $normal => $original) {
                if (strlen((string)$normal) < 3 || strlen((string)$normal) > 100) continue;
                $distancia = levenshtein($b, (string)$normal);
                if ($distancia < $mejor) { $mejor = $distancia; $palabra = $original; $cambio = true; }
            }
        }
        $resultado[] = $palabra;
    }

    return $cambio ? implode(" ", $resultado) : null;
}

/** Cupones vigentes de un negocio. */
function cuponesVigentes($conexion, $idNegocio) {
    $c = $conexion->prepare("SELECT * FROM cupones WHERE id_negocio = ? AND activo = 1
        AND (vence IS NULL OR vence >= CURDATE()) ORDER BY id_cupon DESC");
    $c->execute([$idNegocio]);
    return $c->fetchAll();
}

/** Devuelve [descuento, código aplicado|null, mensaje de error|null]. */
function aplicarCupon($conexion, $idNegocio, $codigo, $subtotal) {
    $codigo = strtoupper(trim((string)$codigo));
    if ($codigo === "") return [0.0, null, null];
    foreach (cuponesVigentes($conexion, $idNegocio) as $cupon) {
        if (strtoupper($cupon["codigo"]) !== $codigo) continue;
        if ($subtotal < (float)$cupon["compra_minima"]) {
            return [0.0, null, "El cupón $codigo requiere una compra mínima de $" . number_format($cupon["compra_minima"], 2) . "."];
        }
        $descuento = $cupon["tipo"] === "porcentaje" ? $subtotal * $cupon["valor"] / 100 : (float)$cupon["valor"];
        return [round(min($descuento, $subtotal), 2), $codigo, null];
    }
    return [0.0, null, "El cupón $codigo no es válido en esta tienda."];
}

/** Tarjeta de lealtad: pedidos entregados de un cliente en un negocio. */
function progresoLealtad($conexion, $idNegocio, $idCliente, $meta) {
    $c = $conexion->prepare("SELECT COUNT(*) FROM pedidos WHERE id_negocio = ? AND id_cliente = ? AND estado = 'entregado'");
    $c->execute([$idNegocio, $idCliente]);
    $total = (int)$c->fetchColumn();
    $sellos = $total % $meta;
    return ["sellos" => ($total > 0 && $sellos === 0) ? $meta : $sellos, "completa" => $total > 0 && $sellos === 0];
}

/** Guarda una imagen subida. Devuelve [ruta|null, error|null]. */
function guardarImagen($campo, $carpeta, $prefijo, $maxMB = 5) {
    if (empty($_FILES[$campo]["name"])) return [null, null];
    $f = $_FILES[$campo];
    $info = $f["error"] === UPLOAD_ERR_OK ? @getimagesize($f["tmp_name"]) : false;
    $tipos = [IMAGETYPE_JPEG => "jpg", IMAGETYPE_PNG => "png", IMAGETYPE_WEBP => "webp"];
    if (!$info || !isset($tipos[$info[2]]) || $f["size"] > $maxMB * 1024 * 1024) {
        return [null, "La imagen debe ser JPG, PNG o WEBP y pesar menos de {$maxMB}MB."];
    }
    $dir = __DIR__ . "/../uploads/" . $carpeta;
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    $nombre = $prefijo . "_" . time() . "_" . random_int(100, 999) . "." . $tipos[$info[2]];
    if (!move_uploaded_file($f["tmp_name"], "$dir/$nombre")) {
        return [null, "No se pudo guardar la imagen. Revisa los permisos de la carpeta uploads."];
    }
    return ["/uploads/$carpeta/$nombre", null];
}

/** Tarjeta de negocio (portada y directorio). */
function tarjetaNegocio(array $n) {
    $abierto = estaAbierto($n["hora_apertura"], $n["hora_cierre"]);
    $prom = round((float)$n["promedio_estrellas"]);
    ?>
    <a href="<?php echo BASE_URL; ?>/negocio.php?slug=<?php echo urlencode($n["slug"]); ?>" class="negocio-card">
        <div class="negocio-imagen">
            <?php if ($n["logo"]): ?><img src="<?php echo escapar(urlRecurso($n["logo"])); ?>" alt="" loading="lazy">
            <?php else: ?><span><?php echo iconoCategoria($n["categoria"]); ?></span><?php endif; ?>
            <?php if ($abierto !== null): ?>
                <span class="negocio-etiqueta <?php echo $abierto ? "" : "cerrado"; ?>"><?php echo $abierto ? "Abierto" : "Cerrado"; ?></span>
            <?php endif; ?>
        </div>
        <div class="negocio-info">
            <span class="negocio-categoria"><?php echo escapar($n["categoria"]); ?></span>
            <h3><?php echo escapar($n["nombre"]); ?></h3>
            <div class="estrellas-negocio"><?php echo str_repeat("★", $prom) . str_repeat("☆", 5 - $prom); ?>
                <span class="num">(<?php echo (int)$n["total_calificaciones"]; ?>)</span></div>
            <p><?php echo escapar($n["descripcion"]); ?></p>
            <div class="negocio-pie">
                <span>📍 <?php echo escapar($n["municipio"]); ?></span>
                <?php if ($n["ofrece_domicilio"]): ?><span class="envio">🚚 Envíos</span><?php endif; ?>
            </div>
        </div>
    </a>
    <?php
}

function iconoCategoria($nombre) {
    $iconos = ["Abarrotes" => "🛒", "Alimentos y bebidas" => "🌮", "Ropa y calzado" => "👕", "Belleza" => "💇",
        "Tecnología" => "💻", "Servicios" => "🔧", "Artesanías" => "🏺", "Otros" => "🏪"];
    return $iconos[$nombre] ?? "🏪";
}

const SQL_NEGOCIOS = "SELECT n.*, c.nombre AS categoria,
        (SELECT COALESCE(AVG(estrellas),0) FROM calificaciones WHERE id_negocio = n.id_negocio) AS promedio_estrellas,
        (SELECT COUNT(*) FROM calificaciones WHERE id_negocio = n.id_negocio) AS total_calificaciones
    FROM negocios n
    INNER JOIN categorias_negocio c ON c.id_categoria_negocio = n.id_categoria_negocio
    WHERE n.estado = 'activo'";
