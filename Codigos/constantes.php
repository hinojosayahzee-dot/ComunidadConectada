<?php
// =====================================================
// REGLAS DE NEGOCIO (edita aquí los valores globales)
// =====================================================

// Monto mínimo de pedido sin comisión extra
define("MONTO_MINIMO_SIN_COMISION", 100.00);

// Porcentaje de comisión aplicado a pedidos menores al mínimo (clientes sin membresía)
define("PORCENTAJE_COMISION", 0.10); // 10%

// Costo y duración de la membresía
define("COSTO_MEMBRESIA", 250.00);
define("DIAS_MEMBRESIA", 30);

// Código de verificación / recuperación
define("MINUTOS_VIGENCIA_CODIGO", 15);

// Faltas antes de bloquear a un cliente por no recoger pedidos
define("FALTAS_PARA_BLOQUEO", 3);

// Correo remitente para notificaciones (ajusta según tu servidor SMTP real)
define("CORREO_REMITENTE", "no-responder@minegociodigital.local");
define("NOMBRE_REMITENTE", "Conecta Almoloya");
