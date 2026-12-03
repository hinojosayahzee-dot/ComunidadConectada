<?php
// =====================================================
// SESIÓN SEGURA: se carga al inicio de cada página
// =====================================================

const MINUTOS_INACTIVIDAD = 120;
const MAXIMO_INTENTOS = 5;
const MINUTOS_ESPERA = 10;

ini_set("session.use_strict_mode", "1");
ini_set("session.use_only_cookies", "1");
ini_set("session.gc_maxlifetime", (string)(MINUTOS_INACTIVIDAD * 60));
session_set_cookie_params([
    "lifetime" => 0,
    "path" => "/",
    "httponly" => true,
    "samesite" => "Lax",
    "secure" => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off",
]);
session_start();

// Ningún formulario usa listas: se descartan para que datos alterados no rompan la página
$_GET = array_filter($_GET, "is_string");
$_POST = array_filter($_POST, "is_string");

// El navegador no debe guardar copias: al regresar atrás se vuelve a pedir la página
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("X-Frame-Options: SAMEORIGIN");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: strict-origin-when-cross-origin");

// Cierre automático por inactividad
if ((!empty($_SESSION["cliente"]) || !empty($_SESSION["comerciante"]))
    && time() - ($_SESSION["actividad"] ?? time()) > MINUTOS_INACTIVIDAD * 60) {
    $_SESSION = ["aviso" => "Tu sesión se cerró por inactividad. Vuelve a iniciar sesión."];
    session_regenerate_id(true);
}
// La revisión automática de pedidos nuevos no cuenta como actividad
if (basename($_SERVER["SCRIPT_NAME"] ?? "") !== "avisos.php") {
    $_SESSION["actividad"] = time();
}

/** Borra la sesión por completo, incluida la cookie. */
function cerrarSesion() {
    $_SESSION = [];
    $c = session_get_cookie_params();
    setcookie(session_name(), "", ["expires" => time() - 3600, "path" => $c["path"],
        "secure" => $c["secure"], "httponly" => $c["httponly"], "samesite" => "Lax"]);
    session_destroy();
}

/**
 * Límite de intentos de inicio de sesión por correo y equipo.
 * $accion: "revisar" (¿está bloqueado?), "fallo" o "exito".
 */
function intentosAcceso($correo, $accion) {
    $archivo = @fopen(__DIR__ . "/intentos.json", "c+"); // carpeta protegida por .htaccess
    if (!$archivo) return false;
    flock($archivo, LOCK_EX);
    $datos = json_decode(stream_get_contents($archivo), true) ?: [];
    $datos = array_filter($datos, fn($d) => time() - $d["hora"] < MINUTOS_ESPERA * 60);

    $clave = hash("sha256", mb_strtolower($correo) . "|" . ($_SERVER["REMOTE_ADDR"] ?? ""));
    if ($accion === "fallo") {
        $datos[$clave] = ["n" => ($datos[$clave]["n"] ?? 0) + 1, "hora" => time()];
    } elseif ($accion === "exito") {
        unset($datos[$clave]);
    }
    $bloqueado = ($datos[$clave]["n"] ?? 0) >= MAXIMO_INTENTOS;

    ftruncate($archivo, 0);
    rewind($archivo);
    fwrite($archivo, json_encode($datos));
    fclose($archivo);
    return $bloqueado;
}
