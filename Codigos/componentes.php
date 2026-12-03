<?php
// =====================================================
// COMPONENTES VISUALES: iconos y barra de estado
// =====================================================

/** Icono de línea en SVG (se ve igual en todos los dispositivos). */
function icono($nombre) {
    $trazos = [
        "inicio" => '<path d="M3 11l9-8 9 8M5 10v10h14V10"/>',
        "tienda" => '<path d="M4 9l2-5h12l2 5zM5 9v11h14V9M10 20v-6h4v6"/>',
        "carrito" => '<path d="M3 4h2l2 11h11l2-8H6"/><circle cx="9" cy="19" r="1.5"/><circle cx="17" cy="19" r="1.5"/>',
        "pedidos" => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2zM9 8h6M9 12h6"/>',
        "usuario" => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1-5 15-5 16 0"/>',
        "grafica" => '<path d="M4 20h16M7 20v-8M12 20V5M17 20v-11"/>',
        "caja" => '<path d="M3 7l9-4 9 4v10l-9 4-9-4zM3 7l9 4 9-4M12 11v10"/>',
        "mas" => '<path d="M12 5v14M5 12h14"/>',
        "subir" => '<path d="M12 16V4M7 9l5-5 5 5M4 20h16"/>',
        "cupon" => '<path d="M3 7h18v4a2 2 0 000 4v3H3v-3a2 2 0 000-4zM10 8v10"/>',
        "qr" => '<path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h2v2h-2zM18 18h2v2h-2z"/>',
        "clientes" => '<circle cx="9" cy="8" r="3.5"/><path d="M2 20c1-5 13-5 14 0M16 5a3.5 3.5 0 010 7M18 15c2 1 3 3 4 5"/>',
        "mundo" => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c4 5 4 13 0 18-4-5-4-13 0-18"/>',
        "ajustes" => '<path d="M4 7h10M18 7h2M4 17h2M10 17h10"/><circle cx="16" cy="7" r="2"/><circle cx="8" cy="17" r="2"/>',
        "megafono" => '<path d="M4 10v4h3l8 5V5L7 10zM18 9a4 4 0 010 6M8 14l1 6h3"/>',
        "salir" => '<path d="M14 4h5v16h-5M4 12h11M11 8l4 4-4 4"/>',
    ];
    return '<svg class="icono" viewBox="0 0 24 24" aria-hidden="true">' . ($trazos[$nombre] ?? "") . '</svg>';
}

/** Barra de pasos del estado de un pedido. */
function barraEstado($estado, $tipoEntrega) {
    if ($estado === "cancelado" || $estado === "no_recogido") {
        return '<span class="pill pill-' . $estado . '">' . ($estado === "cancelado" ? "Cancelado" : "No recogido") . '</span>';
    }
    $pasos = ["pendiente" => "Pendiente", "aceptado" => "Aceptado", "listo" => "Listo"];
    if ($tipoEntrega === "domicilio") $pasos["en_camino"] = "En camino";
    $pasos["entregado"] = "Entregado";

    $actual = (int)array_search($estado, array_keys($pasos), true);
    $html = '<ol class="pasos" aria-label="Estado del pedido">';
    foreach (array_values($pasos) as $i => $texto) {
        $html .= '<li class="' . ($i <= $actual ? "hecho" : "") . '"' . ($i === $actual ? ' aria-current="step"' : "") . '>' . $texto . '</li>';
    }
    return $html . '</ol>';
}
