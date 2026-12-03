<?php
// =====================================================
// FUNCIONES COMUNES DE TODO EL SITIO
// =====================================================

require_once __DIR__ . "/../config/constantes.php";
require_once __DIR__ . "/extras.php";
require_once __DIR__ . "/componentes.php";
require_once __DIR__ . "/publicidad.php";

/**
 * Escapa texto para salida segura en HTML.
 */
function escapar($valor) {
    return htmlspecialchars((string)$valor, ENT_QUOTES, "UTF-8");
}

/**
 * Genera y valida un token CSRF guardado en sesión.
 */
function tokenCSRF($clave = "csrf") {
    if (empty($_SESSION[$clave])) {
        $_SESSION[$clave] = bin2hex(random_bytes(32));
    }
    return $_SESSION[$clave];
}

function validarCSRF($valor, $clave = "csrf") {
    return !empty($_SESSION[$clave]) && !empty($valor) && hash_equals($_SESSION[$clave], $valor);
}

/**
 * Genera un código numérico de verificación (6 dígitos).
 */
function generarCodigo() {
    return (string)random_int(100000, 999999);
}

/**
 * Genera un folio único legible para un pedido. Ej: PED-7F3K9A
 */
function generarFolio() {
    return "PED-" . strtoupper(bin2hex(random_bytes(4)));
}

/**
 * Envía un correo. En WAMP, mail() normalmente no está configurado,
 * así que además se registra el mensaje en un log para poder probar
 * el flujo sin un servidor SMTP real.
 * Para producción, configura sendmail/SMTP en php.ini o integra PHPMailer.
 */
function enviarCorreo($destinatario, $asunto, $mensajeHtml) {

    $cabeceras = "MIME-Version: 1.0" . "\r\n";
    $cabeceras .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $cabeceras .= "From: " . NOMBRE_REMITENTE . " <" . CORREO_REMITENTE . ">" . "\r\n";

    $enviado = @mail($destinatario, $asunto, $mensajeHtml, $cabeceras);

    // Registro local para pruebas en WAMP (revisa includes/correos_log.txt)
    $registro = "==== " . date("Y-m-d H:i:s") . " ====\n";
    $registro .= "Para: {$destinatario}\n";
    $registro .= "Asunto: {$asunto}\n";
    $registro .= "Enviado por mail(): " . ($enviado ? "sí" : "no (revisa configuración SMTP de WAMP)") . "\n";
    $registro .= "Contenido:\n" . strip_tags($mensajeHtml) . "\n\n";

    @file_put_contents(__DIR__ . "/correos_log.txt", $registro, FILE_APPEND);

    // Solo en tu propia computadora: guardar el mensaje para mostrarlo en pantalla
    if (!$enviado && esPeticionLocal() && session_status() === PHP_SESSION_ACTIVE
        && preg_match('/<h2>(\d{6})<\/h2>/', $mensajeHtml, $m)) {
        $_SESSION["codigo_local"] = $m[1];
    }

    return $enviado;
}

/**
 * Convierte un texto en slug url-friendly.
 */
function generarSlug($texto) {

    $texto = mb_strtolower(trim($texto), "UTF-8");

    $tabla = [
        "á"=>"a","é"=>"e","í"=>"i","ó"=>"o","ú"=>"u","ñ"=>"n","ü"=>"u"
    ];
    $texto = strtr($texto, $tabla);

    $texto = preg_replace('/[^a-z0-9\s-]/', '', $texto);
    $texto = preg_replace('/[\s-]+/', '-', $texto);

    return trim($texto, "-");
}

/**
 * Busca, entre una lista de nombres, la coincidencia más parecida
 * a la búsqueda del usuario usando distancia de Levenshtein.
 * Sirve para sugerir "¿Quisiste decir...?" cuando no hay resultados exactos.
 *
 * @return string|null nombre sugerido o null si nada se parece lo suficiente
 */
function sugerirCoincidencia($busqueda, array $nombres) {

    $busqueda = mb_strtolower(trim($busqueda), "UTF-8");

    if ($busqueda === "" || empty($nombres)) {
        return null;
    }

    $mejorNombre = null;
    $mejorDistancia = PHP_INT_MAX;

    foreach ($nombres as $nombre) {

        $nombreComparar = mb_strtolower($nombre, "UTF-8");
        $distancia = levenshtein($busqueda, $nombreComparar);

        // Tolerancia proporcional al largo de la palabra buscada
        $tolerancia = max(2, (int)round(strlen($busqueda) * 0.4));

        if ($distancia <= $tolerancia && $distancia < $mejorDistancia) {
            $mejorDistancia = $distancia;
            $mejorNombre = $nombre;
        }
    }

    return $mejorNombre;
}

/**
 * Calcula comisión, envío y total de un pedido.
 *
 * @param float $subtotal       Suma de productos de ese negocio
 * @param bool  $tieneMembresia Si el cliente tiene membresía activa
 * @param bool  $esDomicilio    Si el pedido es a domicilio
 * @param float $costoEnvioTienda Costo de envío definido por la tienda
 */
function calcularTotalesPedido($subtotal, $tieneMembresia, $esDomicilio, $costoEnvioTienda) {

    $comision = 0.0;

    if (!$tieneMembresia && $subtotal < MONTO_MINIMO_SIN_COMISION) {
        $comision = round($subtotal * PORCENTAJE_COMISION, 2);
    }

    $envio = $esDomicilio ? (float)$costoEnvioTienda : 0.0;

    $total = round($subtotal + $comision + $envio, 2);

    return [
        "subtotal" => round($subtotal, 2),
        "comision" => $comision,
        "envio"    => $envio,
        "total"    => $total,
    ];
}

/** Lista desplegable de categorías de producto. */
function campoCategoriaProducto($conexion, $actual) {
    echo '<div class="campo"><label for="id_categoria_producto">Categoría</label><select id="id_categoria_producto" name="id_categoria_producto"><option value="">Sin categoría</option>';
    foreach ($conexion->query("SELECT id_categoria_producto, nombre FROM categorias_productos ORDER BY nombre") as $c) {
        echo '<option value="' . (int)$c["id_categoria_producto"] . '"' . ((int)$actual === (int)$c["id_categoria_producto"] ? " selected" : "") . '>' . escapar($c["nombre"]) . '</option>';
    }
    echo '</select></div>';
}

/** Guarda la categoría elegida; solo acepta categorías que existan. */
function guardarCategoriaProducto($conexion, $idProducto) {
    $conexion->prepare("UPDATE productos SET id_categoria_producto =
        (SELECT id_categoria_producto FROM categorias_productos WHERE id_categoria_producto = ?) WHERE id_producto = ?")
        ->execute([(int)($_POST["id_categoria_producto"] ?? 0), $idProducto]);
}

/** Botones para ir a las secciones principales. */
function botonesNavegacion() {
    $botones = [
        "/index.php" => "🏠 Inicio",
        "/directorio.php" => "🏪 Negocios",
        "/cliente/login.php" => "👤 Soy cliente",
        "/comerciante/login.php" => "💼 Soy dueño",
    ];
    echo '<nav class="botones-nav" aria-label="Ir a">';
    foreach ($botones as $ruta => $texto) echo '<a href="' . BASE_URL . $ruta . '">' . $texto . '</a>';
    echo '</nav><script src="' . BASE_URL . '/js/funciones.js"></script>';
}

/** Guarda una advertencia y manda al usuario a una página donde se le muestra. */
function avisarYRedirigir($mensaje, $ruta) {
    $_SESSION["aviso"] = $mensaje;
    header("Location: " . BASE_URL . $ruta);
    exit;
}

/** Imprime (una sola vez) la advertencia pendiente. */
function mostrarAviso() {
    if (empty($_SESSION["aviso"])) return;
    echo '<div class="aviso-flotante" role="alert"><span>⚠️ ' . escapar($_SESSION["aviso"])
        . '</span><button type="button" aria-label="Cerrar aviso" onclick="this.parentNode.remove()">✕</button></div>';
    unset($_SESSION["aviso"]);
}

// =====================================================
// GUARDAS DE SESIÓN POR ROL
// =====================================================

function requiereClienteSesion() {
    if (empty($_SESSION["cliente"]["id_cliente"])) {
        avisarYRedirigir("Para continuar, inicia sesión como cliente.", "/cliente/login.php");
    }
}

function requiereComercianteSesion() {
    if (empty($_SESSION["comerciante"]["id_comerciante"])) {
        avisarYRedirigir("Para continuar, inicia sesión como dueño de negocio.", "/comerciante/login.php");
    }
}

/**
 * Revisa si la membresía de un cliente sigue vigente y, si venció,
 * la desactiva en la base de datos (quita la insignia automáticamente).
 */
function sincronizarMembresia($conexion, $idCliente) {

    $consulta = $conexion->prepare("
        SELECT membresia_activa, membresia_vence
        FROM clientes
        WHERE id_cliente = ?
    ");
    $consulta->execute([$idCliente]);
    $cliente = $consulta->fetch();

    if (!$cliente) {
        return false;
    }

    $sigueActiva = $cliente["membresia_activa"]
        && $cliente["membresia_vence"] !== null
        && strtotime($cliente["membresia_vence"]) >= strtotime(date("Y-m-d"));

    if (!$sigueActiva && $cliente["membresia_activa"]) {
        $conexion->prepare("UPDATE clientes SET membresia_activa = 0 WHERE id_cliente = ?")
            ->execute([$idCliente]);
    }

    return $sigueActiva;
}

/**
 * Cancela automáticamente pedidos vencidos (no recogidos a tiempo)
 * devuelve el inventario y suma una falta al cliente.
 * Llamar al cargar paneles de cliente/comerciante para mantenerlo al día.
 */
function liberarPedidosVencidos($conexion) {

    $consulta = $conexion->prepare("
        SELECT id_pedido, id_cliente
        FROM pedidos
        WHERE estado IN ('pendiente','aceptado','listo')
          AND tipo_entrega = 'recoger'
          AND fecha_limite IS NOT NULL
          AND fecha_limite < NOW()
    ");
    $consulta->execute();
    $vencidos = $consulta->fetchAll();

    foreach ($vencidos as $pedido) {

        $conexion->beginTransaction();

        try {
            // Primero se marca: si otra visita ya lo liberó, no se repite
            $marcar = $conexion->prepare("UPDATE pedidos SET estado = 'no_recogido' WHERE id_pedido = ? AND estado IN ('pendiente','aceptado','listo')");
            $marcar->execute([$pedido["id_pedido"]]);
            if ($marcar->rowCount() !== 1) {
                $conexion->rollBack();
                continue;
            }

            // Regresar stock de cada producto del pedido
            $detalles = $conexion->prepare("
                SELECT id_producto, cantidad FROM detalle_pedido WHERE id_pedido = ?
            ");
            $detalles->execute([$pedido["id_pedido"]]);

            foreach ($detalles->fetchAll() as $detalle) {
                $conexion->prepare("
                    UPDATE productos
                    SET stock = stock + ?
                    WHERE id_producto = ? AND controla_inventario = 1
                ")->execute([$detalle["cantidad"], $detalle["id_producto"]]);
            }

            $conexion->prepare("
                UPDATE clientes SET faltas = faltas + 1 WHERE id_cliente = ?
            ")->execute([$pedido["id_cliente"]]);

            // Bloquear si llegó al límite de faltas
            $conexion->prepare("
                UPDATE clientes SET bloqueado = 1
                WHERE id_cliente = ? AND faltas >= ?
            ")->execute([$pedido["id_cliente"], FALTAS_PARA_BLOQUEO]);

            $conexion->commit();

        } catch (Exception $e) {
            $conexion->rollBack();
            error_log("Error liberando pedido vencido: " . $e->getMessage());
        }
    }
}
