> **Nota:** el rol de administrador se eliminó. Solo existen dueños (comerciantes) y clientes; las cuentas de dueño se activan al registrarse. Ignora las instrucciones sobre `admin/` que aparecen más abajo.

# Conecta Almoloya — versión actualizada

## Instalación nueva (WAMP o XAMPP)
1. Copia la carpeta `minegocio_digital` a `www` (WAMP) o `htdocs` (XAMPP).
2. Si ya tenías la base `minegocio_digital`:
   - para conservar tus datos, importa **solo** `database/actualizar.sql` (una vez);
   - para empezar de cero con los negocios de demostración, bórrala e importa `database/minegocio.sql`.
3. Si no la tenías, importa `database/minegocio.sql` en phpMyAdmin.
4. Entra a `http://localhost/minegocio_digital/admin/crear_admin.php`, crea tu administrador y **borra ese archivo**.
5. Abre `http://localhost/minegocio_digital/`.

## Cuentas de demostración (contraseña: Demo1234*)
Cliente: cliente@demo.local · Comerciantes: lupita@demo.local, chema@demo.local, rosa@demo.local
(Los teléfonos y negocios son ficticios. **Borra estas cuentas antes de publicar el sitio en internet.**)

## Cómo administra su tienda el dueño (sin programar)
1. "Vender" → registra su cuenta; el administrador la aprueba.
2. "Mi negocio": nombre, foto, WhatsApp, horario y envío.
3. "Nuevo producto": nombre, precio y foto desde el celular.
4. "Promociones": cupones y premio de cliente frecuente.
5. "Pedidos": avanza el estado y escribe al cliente por WhatsApp.
6. "Resumen": comparte el enlace de su tienda por WhatsApp.

## Qué se corrigió
- Rutas que se rompían al instalar en una subcarpeta.
- Faltaban las carpetas para subir fotos.
- El carrito tenía formularios anidados (cantidad y eliminar).
- El HTML se imprimía antes del `<!DOCTYPE>`.
- Anuncios permitían redirigir a cualquier dirección.
- El archivo con códigos de correo era visible en el navegador.
- Suspender un comerciante no ocultaba su negocio.
- Sin correo configurado no se podía verificar la cuenta (ahora el código se muestra solo en tu computadora).

## Qué se agregó
Diseño nuevo adaptado a celular, directorio con filtros, búsqueda por producto, pedidos y contacto por WhatsApp, cupones y programa de cliente frecuente.

## Pendiente antes de usarlo con negocios reales
- Publicarlo en un hosting con PHP y MySQL (cambia `config/conexion.php`).
- Configurar el envío de correos (en internet el código ya no se muestra en pantalla).
- El pago de membresía es **simulado**. La membresía y la comisión a clientes se conservaron; revisa si cumplen la regla "sin costo inicial para el negocio".

---

# Documentación original

# Conecta Almoloya — Almoloya de Alquisiras

Plataforma tipo "Mercado Libre" para los negocios de la comunidad: clientes
hacen pedidos (recoger o a domicilio), dueños administran su catálogo, y un
administrador aprueba comerciantes y supervisa la plataforma.

## 1. Instalación en WAMP

1. Copia toda la carpeta `minegocio_digital` dentro de `C:\wamp64\www\`
   (o la ruta de tu `www` en WAMP).
2. Abre WAMP y entra a **phpMyAdmin**.
3. Crea la base de datos importando el archivo `database/minegocio.sql`
   (en phpMyAdmin: pestaña *Importar* → selecciona el archivo → Ejecutar).
   Esto crea la base `minegocio_digital` con todas las tablas y las
   categorías iniciales.
4. Revisa `config/conexion.php`: por defecto usa usuario `root` sin
   contraseña (la configuración típica de WAMP). Ajusta si tu WAMP es
   distinto.
5. Abre `http://localhost/minegocio_digital/admin/crear_admin.php` en tu
   navegador y crea tu cuenta de administrador (correo + contraseña).
   **Después de usarlo, borra o renombra ese archivo** para que nadie más
   pueda crear administradores desde ahí.
6. Abre `http://localhost/minegocio_digital/index.php` — ¡listo!

## 2. Flujo general

- **Clientes**: `cliente/registro.php` → reciben un código por correo en
  `cliente/verificar.php` → ya pueden comprar.
- **Comerciantes**: `comerciante/registro.php` (queda "pendiente") → el
  administrador lo aprueba en `admin/comerciantes.php` → el comerciante
  inicia sesión y crea su negocio en `comerciante/negocio.php` → agrega
  productos uno por uno (`comerciante/producto_nuevo.php`) o en lote
  (`comerciante/importar.php`, con plantilla descargable en
  `comerciante/plantilla.php`).
- **Administrador**: `admin/login.php` (correo + contraseña, cuenta creada
  directamente en la base de datos, nunca desde un formulario público).

## 3. Reglas de negocio (editables en `config/constantes.php`)

| Regla | Valor actual |
|---|---|
| Comisión por pedido menor al mínimo | 10% |
| Monto mínimo sin comisión | $100.00 MXN |
| Costo de envío a domicilio | Lo define cada tienda (en `comerciante/negocio.php`) |
| Costo de la membresía | $250.00 MXN cada 30 días |
| Tiempo límite para recoger pedido | Lo define cada tienda (horas) |
| Faltas para bloquear cliente | 3 pedidos no recogidos a tiempo |

## 4. Cosas simplificadas a propósito (para que funcione ya en WAMP)

Estas son decisiones deliberadas para que el sistema funcione sin
dependencias externas. Puedes mejorarlas después:

- **Correos**: se intentan enviar con la función `mail()` de PHP. La
  mayoría de instalaciones de WAMP no tienen un servidor SMTP configurado,
  así que **todo correo también se registra en**
  `includes/correos_log.txt` — ábrelo para ver los códigos de verificación
  mientras pruebas. Para correos reales, configura `sendmail` en tu
  `php.ini` o integra PHPMailer con SMTP (Gmail, etc.).
- **Carga masiva de productos**: se usa un archivo **CSV** (no `.xlsx`)
  porque no requiere instalar Composer ni librerías. Excel abre y guarda
  CSV sin problema. Si más adelante quieres `.xlsx` real, instala
  `phpoffice/phpspreadsheet` vía Composer y cambia `plantilla.php` /
  `importar.php`.
- **Pago de membresía**: `cliente/membresia.php` activa la membresía de
  inmediato al dar clic en "Pagar" (simulado), para poder probar el flujo
  completo. Cuando integres una pasarela real (Mercado Pago, Stripe, etc.),
  activa la membresía solo después de que esa pasarela confirme el pago
  (vía su webhook/callback), no antes.
- **Calificaciones anónimas**: se guarda el `id_cliente` en la tabla
  `calificaciones` únicamente para impedir que la misma persona califique
  dos veces el mismo pedido. Ninguna pantalla pública muestra qué cliente
  calificó qué.

## 5. Seguridad incluida

- Contraseñas con `password_hash()` / `password_verify()`.
- Todas las consultas usan PDO con parámetros preparados (sin concatenar
  datos del usuario en SQL).
- Tokens CSRF en todos los formularios que modifican datos.
- Carpeta `uploads/` bloqueada para ejecutar PHP (`.htaccess`).
- Las imágenes subidas se validan por extensión y tamaño.
- Bloqueos por transacciones (`FOR UPDATE`) al descontar inventario, para
  evitar que dos pedidos simultáneos vendan el mismo producto agotado.

## 6. Estructura de carpetas

```
minegocio_digital/
├── admin/              Panel de administrador
├── comerciante/        Panel de comerciante (dueño de negocio)
├── cliente/             Registro, login, membresía, pedidos del cliente
├── carrito/             Carrito multi-tienda, checkout y tickets
├── calificaciones/      Calificación anónima por estrellas
├── anuncios/            Registro de clics de anuncios
├── config/              Conexión a BD y reglas de negocio
├── includes/            Funciones compartidas (seguridad, correo, etc.)
├── css/ js/              Estilos y JavaScript del sitio
├── uploads/              Logos, imágenes de producto y anuncios
├── database/             minegocio.sql (esquema completo)
├── index.php             Página principal pública
├── negocio.php           Catálogo público de un negocio
└── buscar.php            Sugerencias de búsqueda ("¿Quisiste decir...?")
```

## 7. Pendientes sugeridos (no incluidos todavía)

- Pasarela de pago real para membresía y/o pedidos en línea.
- Notificaciones por correo con diseño HTML más elaborado (plantillas).
- Panel de administrador para editar manualmente categorías.
- Exportar reportes a Excel/PDF.

Cualquiera de estos se puede agregar sobre esta misma base sin romper lo
que ya existe.
