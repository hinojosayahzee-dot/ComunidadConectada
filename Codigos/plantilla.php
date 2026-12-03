<?php
require_once __DIR__ . "/../includes/sesion.php";

require_once __DIR__ . "/../config/conexion.php";
require_once __DIR__ . "/../includes/funciones.php";

requiereComercianteSesion();

// Genera y descarga la plantilla CSV para carga masiva de productos.
// Se usa CSV (en vez de .xlsx) porque no requiere librerías adicionales
// y Excel la abre sin problema. Si más adelante instalas Composer y
// PhpSpreadsheet, puedes generar un .xlsx real con el mismo formato.

header("Content-Type: text/csv; charset=UTF-8");
header("Content-Disposition: attachment; filename=plantilla_productos.csv");

$salida = fopen("php://output", "w");

// BOM para que Excel detecte UTF-8 correctamente (acentos, ñ)
fprintf($salida, chr(0xEF).chr(0xBB).chr(0xBF));

fputcsv($salida, ["sku", "nombre", "descripcion", "precio", "stock", "controla_inventario"]);
fputcsv($salida, ["REF-001", "Refresco de cola 600ml", "Botella individual", "18.50", "40", "1"]);
fputcsv($salida, ["REF-002", "Paquete de galletas", "Caja con 6 piezas", "35.00", "20", "1"]);
fputcsv($salida, ["SERV-001", "Corte de cabello", "Servicio, sin inventario", "60.00", "0", "0"]);

fclose($salida);
exit;
