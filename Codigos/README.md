# Conecta Almoloya

Plataforma web para que los pequeños negocios de **Almoloya de Alquisiras** tengan presencia en internet sin saber programar. Los clientes encuentran negocios, ven sus productos y hacen pedidos; cada dueño administra su tienda desde el celular.

## Funciones

**Clientes**
- Directorio de negocios con filtros y búsqueda tolerante a errores ("¿Quisiste decir…?").
- Catálogo por tienda, favoritos, carrito y pedidos para recoger o a domicilio.
- Cupones, membresía, calificaciones anónimas y contacto por WhatsApp.

**Dueños de negocio**
- Productos (alta, edición, agotados e importación por CSV).
- Pedidos con aviso sonoro, pausa de pedidos y reportes.
- Promociones, publicidad dentro del sitio y código QR de la tienda.

## Tecnologías

PHP 8, MySQL o MariaDB (PDO), HTML, CSS y JavaScript. No requiere Composer.

## Instalación (WAMP o XAMPP)

1. Instala WAMP o XAMPP con PHP 8 y la extensión `mbstring`.
2. Copia el proyecto en `C:\wamp64\www\hacka` (WAMP) o `C:\xampp\htdocs\hacka` (XAMPP).
3. Enciende Apache y MySQL.
4. En `http://localhost/phpmyadmin`, crea una base **vacía** llamada `minegocio_digital` con cotejamiento `utf8mb4_unicode_ci`.
5. Importa **solo** `database/base_actual.sql`.
6. Revisa `config/conexion.php` (por defecto: usuario `root`, sin contraseña).
7. Abre `http://localhost/hacka/`.

## Ejemplos de uso

### Un cliente hace un pedido
1. Crea su cuenta en **Ingresar** y la verifica con el código (en `localhost` aparece en pantalla).
2. Busca un producto, por ejemplo `coca`.
3. Entra a la tienda y agrega productos al carrito.
4. Elige recoger o domicilio, deja una nota ("sin cebolla") y confirma.
5. Revisa el estado en **Pedidos**.

### Un dueño administra su tienda
1. Entra en **Soy comerciante**. Las tiendas incluidas no tienen contraseña: usa "recuperar contraseña" con su correo, por ejemplo `donguero@minegocio.local`.
2. En **Mi negocio** pone logo, horario, WhatsApp y envío.
3. En **Nuevo producto** agrega nombre, precio y foto.
4. En **Pedidos** acepta y avanza cada pedido.
5. Comparte su tienda con el enlace o el código QR.

## Reglas de negocio

Se cambian en `config/constantes.php`.

| Regla | Valor |
|---|---|
| Comisión al cliente sin membresía en pedidos por tienda menores a $100 | 10% |
| Membresía | $250 MXN por 30 días |
| Vigencia de los códigos | 15 minutos |
| Pedidos no recogidos para bloquear a un cliente | 3 |

## Estructura

```
carrito/         Carrito, confirmación y tickets
cliente/         Cuenta y pedidos del cliente
comerciante/     Panel del dueño
calificaciones/  Estrellas y comentarios
anuncios/        Clics de publicidad
config/          Conexión y reglas
includes/        Funciones compartidas y sesión
css/  js/        Diseño e interacción
database/        Base de datos
uploads/         Imágenes subidas
```

## Seguridad

Contraseñas cifradas (`password_hash`), consultas preparadas, tokens CSRF, límite de intentos de acceso, cierre de sesión por inactividad y carpetas privadas protegidas con `.htaccess` (requiere Apache).

## Limitaciones actuales

- El pago de la membresía es **simulado**; no se cobra dinero.
- Los correos usan `mail()` de PHP. Para publicar en internet hay que configurar el envío (por ejemplo, SMTP).
- El código QR usa una librería externa y WhatsApp requiere conexión a internet.
- Los teléfonos de las tiendas incluidas pueden ser de relleno.
- No hay verificación de edad para productos con alcohol, solo un aviso.

## Licencia

Código bajo licencia [MIT](LICENSE).

- Librería de terceros: [qrcode.js](https://github.com/davidshimjs/qrcodejs) (MIT), cargada desde cdnjs.
- Los nombres, logotipos, fotos y datos de los negocios pertenecen a sus propietarios y no están cubiertos por la licencia.
