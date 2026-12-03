-- =====================================================
-- DATOS REALES: Don Guero, Tía Cris y La Tía
-- ATENCIÓN: al importarlo se BORRAN los negocios, dueños, productos,
-- pedidos, carritos, cupones, calificaciones y anuncios actuales.
-- Las cuentas de clientes se conservan.
-- Haz antes un respaldo (phpMyAdmin > Exportar).
-- =====================================================
SET NAMES utf8mb4;
USE minegocio_digital;

-- -----------------------------------------------------
-- Estructura: categorías de productos
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS categorias_productos (
    id_categoria_producto INT AUTO_INCREMENT PRIMARY KEY,
    nombre      VARCHAR(80) NOT NULL UNIQUE,
    descripcion VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET @falta := (SELECT COUNT(*) = 0 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'productos' AND COLUMN_NAME = 'id_categoria_producto');
SET @cambio := IF(@falta,
    'ALTER TABLE productos ADD COLUMN id_categoria_producto INT NULL AFTER id_negocio, ADD CONSTRAINT fk_producto_categoria FOREIGN KEY (id_categoria_producto) REFERENCES categorias_productos(id_categoria_producto) ON DELETE SET NULL',
    'DO 0');
PREPARE sentencia FROM @cambio;
EXECUTE sentencia;
DEALLOCATE PREPARE sentencia;

START TRANSACTION;

-- -----------------------------------------------------
-- Quitar los datos anteriores
-- -----------------------------------------------------
DELETE FROM calificaciones;
DELETE FROM detalle_pedido;
DELETE FROM pedidos;
DELETE FROM carrito;
DELETE FROM cupones;
DELETE FROM anuncios;
DELETE FROM productos;
DELETE FROM negocios;
DELETE FROM codigos_comerciante;
DELETE FROM comerciantes;

INSERT INTO categorias_productos (id_categoria_producto, nombre, descripcion) VALUES
(8,  'Botanas y papas',     'Papas fritas, frituras y botanas'),
(9,  'Dulces y chocolates', 'Dulces, caramelos y chocolates'),
(10, 'Refrescos',           'Bebidas gaseosas'),
(11, 'Aguas y jugos',       'Agua natural, saborizada y jugos'),
(12, 'Alcohol y cervezas',  'Bebidas alcohólicas'),
(13, 'Abarrotes',           'Productos básicos de despensa'),
(14, 'Comida preparada',    'Alimentos preparados para consumo'),
(15, 'Cafetería',           'Cafés y bebidas calientes'),
(16, 'Panadería y postres', 'Pan, galletas y postres'),
(17, 'Lácteos',             'Leche, yogur y derivados')
ON DUPLICATE KEY UPDATE nombre = VALUES(nombre), descripcion = VALUES(descripcion);

-- -----------------------------------------------------
-- Dueños (uno por tienda). CAMBIA los correos y teléfonos por los reales.
-- No tienen contraseña utilizable: cada dueño la crea con
-- "¿Olvidaste tu contraseña?" en el ingreso de dueño.
-- -----------------------------------------------------
INSERT INTO comerciantes (id_comerciante, nombre, correo, contrasena_hash, telefono, estado) VALUES
(1, 'Dueño de Don Guero', 'donguero@minegocio.local', '$2y$10$vNIaIj18II8ys8pwLUcz2O8fJ0QAytUnXgL2QV1BV/9QIj4A7v62K', '7220000001', 'aprobado'),
(2, 'Dueña de Tía Cris',  'tiacris@minegocio.local',  '$2y$10$vNIaIj18II8ys8pwLUcz2O8fJ0QAytUnXgL2QV1BV/9QIj4A7v62K', '7220000002', 'aprobado'),
(3, 'Dueña de La Tía',    'latia@minegocio.local',    '$2y$10$vNIaIj18II8ys8pwLUcz2O8fJ0QAytUnXgL2QV1BV/9QIj4A7v62K', '7220000003', 'aprobado');

-- -----------------------------------------------------
-- Tiendas
-- -----------------------------------------------------
INSERT INTO negocios
(id_negocio, id_comerciante, id_categoria_negocio, nombre, slug,
 descripcion, telefono_whatsapp, direccion, municipio, estado)
VALUES
(2, 1, 1, 'Don Guero', 'don-guero',
 'Tienda de abarrotes con botanas, bebidas, dulces y bebidas alcohólicas.',
 '7220000001', 'Centro', 'Almoloya de Alquisiras', 'activo'),
(3, 2, 1, 'Tía Cris', 'tia-cris',
 'Tienda de abarrotes con productos básicos, bebidas, dulces y botanas.',
 '7220000002', 'Centro', 'Almoloya de Alquisiras', 'activo'),
(4, 3, 2, 'La Tía', 'la-tia',
 'Tienda escolar con comida preparada, bebidas, botanas y cafetería.',
 '7220000003', 'Zona escolar', 'Almoloya de Alquisiras', 'activo');

-- -----------------------------------------------------
-- Productos de Don Guero
-- -----------------------------------------------------
INSERT INTO productos
(id_negocio, id_categoria_producto, nombre, descripcion, precio, stock, controla_inventario, estado)
VALUES
(2,8,'Sabritas clásicas','Bolsa individual de papas originales',18,25,1,'disponible'),
(2,8,'Sabritas adobadas','Papas fritas sabor adobado',18,20,1,'disponible'),
(2,8,'Doritos Nacho','Frituras de maíz sabor queso',18,20,1,'disponible'),
(2,8,'Doritos Dinamita','Frituras enchiladas',18,20,1,'disponible'),
(2,8,'Ruffles queso','Papas onduladas sabor queso',19,15,1,'disponible'),
(2,8,'Cheetos torciditos','Botana de maíz con chile',17,20,1,'disponible'),
(2,8,'Takis Fuego','Botana de maíz sabor fuego',18,20,1,'disponible'),
(2,8,'Churrumais','Botana de harina de maíz',15,15,1,'disponible'),
(2,10,'Coca-Cola 600 ml','Refresco sabor cola',20,30,1,'disponible'),
(2,10,'Coca-Cola 1.5 L','Refresco familiar sabor cola',32,15,1,'disponible'),
(2,10,'Pepsi 600 ml','Refresco sabor cola',18,15,1,'disponible'),
(2,10,'Sprite 600 ml','Refresco sabor limón',19,12,1,'disponible'),
(2,10,'Fanta naranja 600 ml','Refresco sabor naranja',19,12,1,'disponible'),
(2,10,'Sidral Mundet 600 ml','Refresco sabor manzana',20,12,1,'disponible'),
(2,11,'Agua Bonafont 1 L','Agua natural embotellada',15,20,1,'disponible'),
(2,11,'Agua Ciel 1 L','Agua natural embotellada',14,20,1,'disponible'),
(2,11,'Jugo Jumex mango','Néctar de mango individual',16,12,1,'disponible'),
(2,11,'Boing guayaba','Bebida de guayaba',15,12,1,'disponible'),
(2,9,'Pulparindo','Dulce de tamarindo enchilado',8,30,1,'disponible'),
(2,9,'Pelón Pelo Rico','Dulce de tamarindo',12,20,1,'disponible'),
(2,9,'Mazapán','Dulce de cacahuate',7,30,1,'disponible'),
(2,9,'Carlos V','Chocolate individual',12,20,1,'disponible'),
(2,9,'Paleta Vero','Paleta de caramelo',5,30,1,'disponible'),
(2,9,'Duvalín','Dulce cremoso de chocolate y avellana',8,20,1,'disponible'),
(2,13,'Azúcar 1 kg','Azúcar estándar',28,10,1,'disponible'),
(2,13,'Arroz 1 kg','Arroz blanco',30,10,1,'disponible'),
(2,13,'Frijol negro 1 kg','Frijol negro de primera',38,10,1,'disponible'),
(2,13,'Aceite vegetal 1 L','Aceite para cocinar',42,10,1,'disponible'),
(2,13,'Atún en lata','Atún en agua',22,15,1,'disponible'),
(2,13,'Sopa de pasta','Paquete de sopa de pasta',12,20,1,'disponible'),
(2,12,'Tequila José Cuervo Especial 750 ml','Botella de tequila',260,5,1,'disponible'),
(2,12,'Tequila Don Julio Blanco 700 ml','Botella de tequila blanco',520,3,1,'disponible'),
(2,12,'Tequila Centenario Plata 700 ml','Botella de tequila plata',290,4,1,'disponible'),
(2,12,'Vodka Smirnoff 750 ml','Botella de vodka',220,5,1,'disponible'),
(2,12,'Vodka Absolut 750 ml','Botella de vodka',350,3,1,'disponible'),
(2,12,'Cerveza Corona 355 ml','Cerveza individual',22,24,1,'disponible'),
(2,12,'Cerveza Victoria 355 ml','Cerveza individual',22,24,1,'disponible'),
(2,12,'Cerveza Modelo Especial 355 ml','Cerveza individual',24,20,1,'disponible'),
(2,12,'Cerveza Tecate 355 ml','Cerveza individual',20,24,1,'disponible'),
(2,12,'Cerveza Indio 355 ml','Cerveza individual',21,20,1,'disponible');

-- -----------------------------------------------------
-- Productos de Tía Cris
-- -----------------------------------------------------
INSERT INTO productos
(id_negocio, id_categoria_producto, nombre, descripcion, precio, stock, controla_inventario, estado)
VALUES
(3,8,'Sabritas limón','Papas sabor limón',18,20,1,'disponible'),
(3,8,'Rancheritos','Botana de maíz enchilada',17,20,1,'disponible'),
(3,8,'Chips jalapeño','Papas sabor jalapeño',19,15,1,'disponible'),
(3,8,'Tostitos salsa verde','Totopos de maíz',20,15,1,'disponible'),
(3,8,'Cheetos Poffs','Botana de queso',17,20,1,'disponible'),
(3,8,'Papas a granel','Papas fritas preparadas',15,15,1,'disponible'),
(3,10,'Coca-Cola lata','Refresco de cola en lata',18,20,1,'disponible'),
(3,10,'Pepsi 1.5 L','Refresco familiar',29,12,1,'disponible'),
(3,10,'Manzanita Sol 600 ml','Refresco de manzana',18,15,1,'disponible'),
(3,10,'7Up 600 ml','Refresco de limón',18,15,1,'disponible'),
(3,10,'Fresca toronja 600 ml','Refresco de toronja',18,15,1,'disponible'),
(3,10,'Boing mango','Bebida sabor mango',15,15,1,'disponible'),
(3,11,'Agua Bonafont 600 ml','Agua natural individual',12,25,1,'disponible'),
(3,11,'Agua Ciel 1.5 L','Agua natural familiar',19,15,1,'disponible'),
(3,11,'Electrolit fresa','Bebida hidratante',35,10,1,'disponible'),
(3,11,'Jugo Del Valle durazno','Bebida de durazno',16,12,1,'disponible'),
(3,9,'Paleta Payaso','Malvavisco cubierto de chocolate',18,15,1,'disponible'),
(3,9,'Bubbaloo','Goma de mascar rellena',3,30,1,'disponible'),
(3,9,'Gomitas enchiladas','Bolsa de gomitas',15,20,1,'disponible'),
(3,9,'Chicles Trident','Paquete de chicles',18,15,1,'disponible'),
(3,9,'Kinder Chocolate','Chocolate con leche',18,15,1,'disponible'),
(3,9,'Obleas con cajeta','Dulce tradicional mexicano',12,15,1,'disponible'),
(3,13,'Sal de mesa 1 kg','Sal refinada',18,10,1,'disponible'),
(3,13,'Mayonesa 390 g','Mayonesa tradicional',38,8,1,'disponible'),
(3,13,'Catsup 397 g','Salsa de tomate',28,8,1,'disponible'),
(3,13,'Galletas Marías','Paquete de galletas',18,15,1,'disponible'),
(3,13,'Galletas Emperador','Galletas rellenas',20,15,1,'disponible'),
(3,13,'Leche Lala 1 L','Leche entera',29,10,1,'disponible'),
(3,13,'Pan de caja','Paquete de pan blanco',48,6,1,'disponible'),
(3,13,'Sopa Maruchan','Sopa instantánea',18,15,1,'disponible'),
(3,16,'Conchas empaquetadas','Pan dulce individual',15,10,1,'disponible'),
(3,17,'Yogur bebible','Yogur de fresa individual',16,12,1,'disponible'),
(3,13,'Café soluble pequeño','Frasco de café soluble',45,5,1,'disponible'),
(3,13,'Papel higiénico','Paquete de cuatro rollos',32,8,1,'disponible'),
(3,13,'Servilletas','Paquete de servilletas',18,10,1,'disponible'),
(3,13,'Detergente en polvo','Bolsa de detergente',25,8,1,'disponible'),
(3,13,'Sardinas en lata','Lata de sardinas en tomate',28,8,1,'disponible'),
(3,13,'Chiles jalapeños','Lata de chiles en escabeche',22,8,1,'disponible');

-- -----------------------------------------------------
-- Productos de La Tía (tienda escolar)
-- -----------------------------------------------------
INSERT INTO productos
(id_negocio, id_categoria_producto, nombre, descripcion, precio, stock, controla_inventario, estado)
VALUES
(4,14,'Torta de jamón','Torta preparada con jamón, queso y verduras',35,10,1,'disponible'),
(4,14,'Torta de milanesa','Torta con milanesa y verduras',45,8,1,'disponible'),
(4,14,'Quesadilla de queso','Tortilla con queso fundido',20,15,1,'disponible'),
(4,14,'Quesadilla de pollo','Tortilla con pollo y queso',28,10,1,'disponible'),
(4,14,'Sincronizada','Tortillas de harina con jamón y queso',30,10,1,'disponible'),
(4,14,'Tacos dorados','Orden de tacos dorados',35,8,1,'disponible'),
(4,14,'Enchiladas verdes','Orden de enchiladas verdes',45,8,1,'disponible'),
(4,14,'Chilaquiles rojos','Plato de chilaquiles con crema y queso',45,8,1,'disponible'),
(4,14,'Molletes','Pan con frijoles y queso gratinado',30,10,1,'disponible'),
(4,14,'Hot dog','Salchicha con pan y aderezos',25,10,1,'disponible'),
(4,14,'Hamburguesa','Hamburguesa con queso y verduras',50,8,1,'disponible'),
(4,14,'Sándwich de pollo','Sándwich preparado con pollo',35,8,1,'disponible'),
(4,14,'Arroz con pollo','Porción de arroz acompañado de pollo',55,6,1,'disponible'),
(4,14,'Milanesa con arroz','Milanesa acompañada de arroz',65,6,1,'disponible'),
(4,14,'Enfrijoladas','Orden de tortillas bañadas en frijol',45,6,1,'disponible'),
(4,14,'Pasta a la crema','Porción de pasta preparada',45,6,1,'disponible'),
(4,14,'Tostadas de tinga','Orden de tostadas con tinga de pollo',40,8,1,'disponible'),
(4,8,'Sabritas pequeñas','Bolsa individual',15,20,1,'disponible'),
(4,8,'Doritos pequeños','Bolsa individual',15,20,1,'disponible'),
(4,8,'Takis pequeños','Bolsa individual',15,20,1,'disponible'),
(4,8,'Palomitas','Bolsa de palomitas',15,15,1,'disponible'),
(4,8,'Cacahuates japoneses','Bolsa individual',12,15,1,'disponible'),
(4,9,'Mazapán','Dulce de cacahuate',7,25,1,'disponible'),
(4,9,'Paleta de caramelo','Paleta individual',5,30,1,'disponible'),
(4,9,'Chocolate Carlos V','Chocolate individual',12,15,1,'disponible'),
(4,9,'Gomitas','Bolsa pequeña de gomitas',12,20,1,'disponible'),
(4,9,'Pulparindo','Dulce de tamarindo',8,20,1,'disponible'),
(4,10,'Coca-Cola 355 ml','Refresco individual',17,20,1,'disponible'),
(4,10,'Sprite 355 ml','Refresco de limón',16,15,1,'disponible'),
(4,10,'Fanta naranja 355 ml','Refresco de naranja',16,15,1,'disponible'),
(4,11,'Agua natural 600 ml','Botella de agua natural',12,25,1,'disponible'),
(4,11,'Agua de jamaica','Agua fresca preparada',15,15,1,'disponible'),
(4,11,'Agua de horchata','Agua fresca preparada',15,15,1,'disponible'),
(4,11,'Jugo de naranja','Jugo individual',18,10,1,'disponible'),
(4,15,'Café americano chico','Café americano tamaño chico',20,15,1,'disponible'),
(4,15,'Café americano grande','Café americano tamaño grande',28,15,1,'disponible'),
(4,15,'Café con leche','Café preparado con leche',25,12,1,'disponible'),
(4,15,'Capuchino','Café con leche espumada',30,10,1,'disponible'),
(4,15,'Chocolate caliente','Bebida caliente de chocolate',25,10,1,'disponible');

COMMIT;

-- Resumen: productos por tienda
SELECT n.nombre AS tienda, COUNT(p.id_producto) AS total_productos
FROM negocios n
LEFT JOIN productos p ON p.id_negocio = n.id_negocio
GROUP BY n.id_negocio, n.nombre
ORDER BY n.id_negocio;
