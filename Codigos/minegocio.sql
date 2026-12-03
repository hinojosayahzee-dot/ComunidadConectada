-- =====================================================
-- MINEGOCIO DIGITAL - ALMOLOYA DE ALQUISIRAS
-- Esquema completo de base de datos
-- Motor: MySQL 5.7+ / MariaDB  (compatible con WAMP)
-- =====================================================

CREATE DATABASE IF NOT EXISTS minegocio_digital
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE minegocio_digital;

-- =====================================================
-- ADMINISTRADORES
-- =====================================================
CREATE TABLE administradores (
    id_admin        INT AUTO_INCREMENT PRIMARY KEY,
    nombre          VARCHAR(100) NOT NULL,
    correo          VARCHAR(150) NOT NULL UNIQUE,
    contrasena_hash VARCHAR(255) NOT NULL,
    fecha_creacion  DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Cuenta inicial de administrador (correo: admin@minegocio.local / contraseña: Admin123*)
-- El hash se genera con password_hash(); corre crear_admin.php para generar la tuya.

-- =====================================================
-- COMERCIANTES (dueños de negocio)
-- =====================================================
CREATE TABLE comerciantes (
    id_comerciante  INT AUTO_INCREMENT PRIMARY KEY,
    nombre          VARCHAR(100) NOT NULL,
    correo          VARCHAR(150) NOT NULL UNIQUE,
    contrasena_hash VARCHAR(255) NOT NULL,
    telefono        VARCHAR(20)  NOT NULL,
    identificacion  VARCHAR(255) NULL COMMENT 'Ruta a documento opcional para validar identidad',
    estado          ENUM('pendiente','aprobado','rechazado') NOT NULL DEFAULT 'pendiente',
    motivo_rechazo  VARCHAR(255) NULL,
    fecha_registro  DATETIME DEFAULT CURRENT_TIMESTAMP,
    fecha_revision  DATETIME NULL
) ENGINE=InnoDB;

-- =====================================================
-- CATEGORÍAS DE NEGOCIO
-- =====================================================
CREATE TABLE categorias_negocio (
    id_categoria_negocio INT AUTO_INCREMENT PRIMARY KEY,
    nombre      VARCHAR(80) NOT NULL UNIQUE,
    descripcion VARCHAR(255) NULL
) ENGINE=InnoDB;

INSERT INTO categorias_negocio (nombre, descripcion) VALUES
('Abarrotes', 'Tiendas de abarrotes y productos básicos'),
('Alimentos y bebidas', 'Comida preparada, antojitos y bebidas'),
('Ropa y calzado', 'Ropa, zapatos y accesorios'),
('Belleza', 'Estética, cuidado personal y cosméticos'),
('Tecnología', 'Equipos y accesorios de tecnología'),
('Servicios', 'Servicios generales para el hogar y negocios'),
('Artesanías', 'Productos hechos a mano y artesanías locales'),
('Otros', 'Otros negocios de la comunidad');

-- =====================================================
-- NEGOCIOS
-- =====================================================
CREATE TABLE negocios (
    id_negocio          INT AUTO_INCREMENT PRIMARY KEY,
    id_comerciante      INT NOT NULL,
    id_categoria_negocio INT NOT NULL,
    nombre              VARCHAR(120) NOT NULL,
    slug                VARCHAR(140) NOT NULL UNIQUE,
    descripcion         TEXT NULL,
    telefono_whatsapp   VARCHAR(20) NOT NULL,
    direccion           VARCHAR(255) NULL,
    municipio           VARCHAR(100) DEFAULT 'Almoloya de Alquisiras',
    logo                VARCHAR(255) NULL,
    hora_apertura       TIME NULL,
    hora_cierre         TIME NULL,
    dias_atencion       VARCHAR(100) NULL COMMENT 'Ej: Lun-Sab',
    ofrece_domicilio    TINYINT(1) NOT NULL DEFAULT 0,
    costo_envio         DECIMAL(8,2) NOT NULL DEFAULT 0,
    zona_envio          VARCHAR(255) NULL COMMENT 'Colonias o zonas a las que entrega',
    tiempo_limite_recoleccion_horas INT NOT NULL DEFAULT 24 COMMENT 'Horas límite para recoger el pedido',
    estado              ENUM('activo','suspendido') NOT NULL DEFAULT 'activo',
    fecha_creacion      DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_comerciante) REFERENCES comerciantes(id_comerciante) ON DELETE CASCADE,
    FOREIGN KEY (id_categoria_negocio) REFERENCES categorias_negocio(id_categoria_negocio)
) ENGINE=InnoDB;

-- =====================================================
-- CLIENTES
-- =====================================================
CREATE TABLE clientes (
    id_cliente       INT AUTO_INCREMENT PRIMARY KEY,
    nombre           VARCHAR(100) NOT NULL,
    correo           VARCHAR(150) NOT NULL UNIQUE,
    contrasena_hash  VARCHAR(255) NOT NULL,
    telefono         VARCHAR(20) NULL,
    correo_verificado TINYINT(1) NOT NULL DEFAULT 0,
    membresia_activa TINYINT(1) NOT NULL DEFAULT 0,
    membresia_vence  DATE NULL,
    faltas           INT NOT NULL DEFAULT 0,
    bloqueado        TINYINT(1) NOT NULL DEFAULT 0,
    fecha_registro   DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================================
-- CÓDIGOS DE VERIFICACIÓN / RECUPERACIÓN
-- =====================================================
CREATE TABLE codigos_verificacion (
    id_codigo   INT AUTO_INCREMENT PRIMARY KEY,
    id_cliente  INT NOT NULL,
    codigo      VARCHAR(10) NOT NULL,
    tipo        ENUM('verificacion','recuperacion') NOT NULL,
    expira_en   DATETIME NOT NULL,
    usado       TINYINT(1) NOT NULL DEFAULT 0,
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_cliente) REFERENCES clientes(id_cliente) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- PRODUCTOS
-- =====================================================
CREATE TABLE productos (
    id_producto         INT AUTO_INCREMENT PRIMARY KEY,
    id_negocio          INT NOT NULL,
    sku                 VARCHAR(60) NULL COMMENT 'Código interno del comerciante, único por negocio',
    nombre              VARCHAR(150) NOT NULL,
    descripcion         TEXT NULL,
    precio              DECIMAL(10,2) NOT NULL,
    imagen              VARCHAR(255) NULL,
    stock               INT NOT NULL DEFAULT 0,
    controla_inventario TINYINT(1) NOT NULL DEFAULT 1,
    estado              ENUM('disponible','baja') NOT NULL DEFAULT 'disponible',
    fecha_publicacion   DATETIME DEFAULT CURRENT_TIMESTAMP,
    fecha_baja          DATETIME NULL,
    FOREIGN KEY (id_negocio) REFERENCES negocios(id_negocio) ON DELETE CASCADE,
    UNIQUE KEY uniq_sku_negocio (id_negocio, sku)
) ENGINE=InnoDB;

-- =====================================================
-- CARRITO (persistente, multi-tienda)
-- =====================================================
CREATE TABLE carrito (
    id_carrito     INT AUTO_INCREMENT PRIMARY KEY,
    id_cliente     INT NOT NULL,
    id_producto    INT NOT NULL,
    id_negocio     INT NOT NULL,
    cantidad       INT NOT NULL DEFAULT 1,
    fecha_agregado DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_cliente) REFERENCES clientes(id_cliente) ON DELETE CASCADE,
    FOREIGN KEY (id_producto) REFERENCES productos(id_producto) ON DELETE CASCADE,
    FOREIGN KEY (id_negocio) REFERENCES negocios(id_negocio) ON DELETE CASCADE,
    UNIQUE KEY uniq_cliente_producto (id_cliente, id_producto)
) ENGINE=InnoDB;

-- =====================================================
-- PEDIDOS (uno por negocio dentro de una misma compra)
-- =====================================================
CREATE TABLE pedidos (
    id_pedido        INT AUTO_INCREMENT PRIMARY KEY,
    folio            VARCHAR(20) NOT NULL UNIQUE,
    id_cliente       INT NOT NULL,
    id_negocio       INT NOT NULL,
    subtotal         DECIMAL(10,2) NOT NULL,
    comision         DECIMAL(10,2) NOT NULL DEFAULT 0,
    costo_envio      DECIMAL(10,2) NOT NULL DEFAULT 0,
    total            DECIMAL(10,2) NOT NULL,
    tipo_entrega     ENUM('recoger','domicilio') NOT NULL DEFAULT 'recoger',
    direccion_entrega VARCHAR(255) NULL,
    telefono_contacto VARCHAR(20) NOT NULL,
    notas            VARCHAR(500) NULL,
    estado           ENUM('pendiente','aceptado','listo','en_camino','entregado','cancelado','no_recogido') NOT NULL DEFAULT 'pendiente',
    fecha_limite     DATETIME NULL,
    fecha_creacion   DATETIME DEFAULT CURRENT_TIMESTAMP,
    fecha_entrega    DATETIME NULL,
    calificado       TINYINT(1) NOT NULL DEFAULT 0,
    FOREIGN KEY (id_cliente) REFERENCES clientes(id_cliente),
    FOREIGN KEY (id_negocio) REFERENCES negocios(id_negocio)
) ENGINE=InnoDB;

-- =====================================================
-- DETALLE DE PEDIDO
-- =====================================================
CREATE TABLE detalle_pedido (
    id_detalle      INT AUTO_INCREMENT PRIMARY KEY,
    id_pedido       INT NOT NULL,
    id_producto     INT NOT NULL,
    nombre_producto VARCHAR(150) NOT NULL,
    precio_unitario DECIMAL(10,2) NOT NULL,
    cantidad        INT NOT NULL,
    subtotal        DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (id_pedido) REFERENCES pedidos(id_pedido) ON DELETE CASCADE,
    FOREIGN KEY (id_producto) REFERENCES productos(id_producto)
) ENGINE=InnoDB;

-- =====================================================
-- MEMBRESÍAS (histórico de pagos/periodos)
-- =====================================================
CREATE TABLE membresias (
    id_membresia   INT AUTO_INCREMENT PRIMARY KEY,
    id_cliente     INT NOT NULL,
    fecha_inicio   DATE NOT NULL,
    fecha_fin      DATE NOT NULL,
    monto          DECIMAL(8,2) NOT NULL DEFAULT 250.00,
    estado         ENUM('activa','vencida','cancelada') NOT NULL DEFAULT 'activa',
    fecha_pago     DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_cliente) REFERENCES clientes(id_cliente) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- CALIFICACIONES (estrellas, anónimas en la vista pública)
-- =====================================================
CREATE TABLE calificaciones (
    id_calificacion INT AUTO_INCREMENT PRIMARY KEY,
    id_negocio      INT NOT NULL,
    id_pedido       INT NOT NULL UNIQUE COMMENT 'Un pedido entregado solo puede calificarse una vez',
    id_cliente      INT NOT NULL COMMENT 'Se guarda solo para evitar duplicados; nunca se muestra en público',
    estrellas       TINYINT NOT NULL CHECK (estrellas BETWEEN 1 AND 5),
    comentario      VARCHAR(500) NULL,
    fecha           DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_negocio) REFERENCES negocios(id_negocio) ON DELETE CASCADE,
    FOREIGN KEY (id_pedido) REFERENCES pedidos(id_pedido) ON DELETE CASCADE,
    FOREIGN KEY (id_cliente) REFERENCES clientes(id_cliente)
) ENGINE=InnoDB;

-- =====================================================
-- ANUNCIOS (publicidad pagada)
-- =====================================================
CREATE TABLE anuncios (
    id_anuncio        INT AUTO_INCREMENT PRIMARY KEY,
    titulo            VARCHAR(150) NOT NULL,
    imagen            VARCHAR(255) NOT NULL,
    url_destino       VARCHAR(255) NULL,
    id_negocio_destacado INT NULL,
    fecha_inicio      DATE NOT NULL,
    fecha_fin         DATE NOT NULL,
    activo            TINYINT(1) NOT NULL DEFAULT 1,
    vistas            INT NOT NULL DEFAULT 0,
    clics             INT NOT NULL DEFAULT 0,
    fecha_creacion    DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_negocio_destacado) REFERENCES negocios(id_negocio) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =====================================================
-- CUPONES, LEALTAD Y DESCUENTOS
-- =====================================================
ALTER TABLE negocios
    ADD COLUMN lealtad_meta INT NOT NULL DEFAULT 0,
    ADD COLUMN lealtad_premio VARCHAR(150) NULL;

ALTER TABLE pedidos
    ADD COLUMN descuento DECIMAL(10,2) NOT NULL DEFAULT 0,
    ADD COLUMN cupon VARCHAR(20) NULL;

CREATE TABLE cupones (
    id_cupon      INT AUTO_INCREMENT PRIMARY KEY,
    id_negocio    INT NOT NULL,
    codigo        VARCHAR(20) NOT NULL,
    tipo          ENUM('porcentaje','monto') NOT NULL DEFAULT 'porcentaje',
    valor         DECIMAL(8,2) NOT NULL,
    compra_minima DECIMAL(8,2) NOT NULL DEFAULT 0,
    vence         DATE NULL,
    activo        TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY uniq_cupon_negocio (id_negocio, codigo),
    FOREIGN KEY (id_negocio) REFERENCES negocios(id_negocio) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- ÍNDICES ÚTILES PARA BÚSQUEDA
-- =====================================================
CREATE INDEX idx_negocios_nombre ON negocios(nombre);
CREATE INDEX idx_productos_nombre ON productos(nombre);
CREATE INDEX idx_pedidos_estado ON pedidos(estado);
CREATE INDEX idx_pedidos_cliente ON pedidos(id_cliente);
CREATE INDEX idx_pedidos_negocio ON pedidos(id_negocio);

-- =====================================================
-- DATOS DE DEMOSTRACIÓN (negocios simulados)
-- Contraseña de todas las cuentas demo: Demo1234*
-- Para quitarlos antes de usar el sitio con negocios reales, borra este bloque
-- =====================================================
INSERT INTO comerciantes (id_comerciante, nombre, correo, contrasena_hash, telefono, estado) VALUES
(1,'Doña Lupita (demo)','lupita@demo.local','$2y$10$YAzYsW5MSLvJhRdFcgKlfuUZBt3hyf/B2JdGzPVzhXqsFDkAytuRK','7220000001','aprobado'),
(2,'Don Chema (demo)','chema@demo.local','$2y$10$YAzYsW5MSLvJhRdFcgKlfuUZBt3hyf/B2JdGzPVzhXqsFDkAytuRK','7220000002','aprobado'),
(3,'Rosa (demo)','rosa@demo.local','$2y$10$YAzYsW5MSLvJhRdFcgKlfuUZBt3hyf/B2JdGzPVzhXqsFDkAytuRK','7220000003','aprobado');

INSERT INTO clientes (nombre, correo, contrasena_hash, telefono, correo_verificado) VALUES
('Cliente de prueba','cliente@demo.local','$2y$10$YAzYsW5MSLvJhRdFcgKlfuUZBt3hyf/B2JdGzPVzhXqsFDkAytuRK','7220000009',1);

INSERT INTO negocios (id_negocio, id_comerciante, id_categoria_negocio, nombre, slug, descripcion, telefono_whatsapp, direccion, hora_apertura, hora_cierre, dias_atencion, ofrece_domicilio, costo_envio, zona_envio, lealtad_meta, lealtad_premio) VALUES
(1,1,2,'Antojitos Doña Lupita (demo)','antojitos-dona-lupita','Quesadillas, tlacoyos y aguas frescas hechas al momento.','527220000001','Centro, junto al mercado','08:00:00','21:00:00','Lunes a domingo',1,20,'Centro',5,'una orden de quesadillas gratis'),
(2,2,1,'Abarrotes El Buen Precio (demo)','abarrotes-el-buen-precio','Todo para la despensa de tu casa.','527220000002','Calle principal s/n','07:00:00','22:00:00','Lunes a sábado',1,15,'Centro y alrededores',0,NULL),
(3,3,7,'Artesanías La Sierra (demo)','artesanias-la-sierra','Piezas hechas a mano por artesanos de la región.','527220000003','Plaza central','10:00:00','18:00:00','Viernes a domingo',0,0,NULL,0,NULL);

INSERT INTO productos (id_negocio, nombre, descripcion, precio, stock, controla_inventario) VALUES
(1,'Orden de quesadillas (3)','De queso, flor de calabaza o champiñón',55,0,0),
(1,'Tlacoyos (2)','De haba o frijol con nopales',40,0,0),
(1,'Pozole grande','Con tostadas y guarnición',90,0,0),
(1,'Agua fresca 1 litro','Sabor del día',25,0,0),
(2,'Huevo 1 kg','Fresco',48,40,1),
(2,'Tortillas 1 kg','Recién hechas',24,30,1),
(2,'Leche 1 L','Entera',29,24,1),
(3,'Canasta tejida','Mediana, de fibra natural',180,6,1),
(3,'Jarro de barro','Para café de olla',75,15,1),
(3,'Servilleta bordada','Bordado a mano',120,10,1);

INSERT INTO cupones (id_negocio, codigo, tipo, valor, compra_minima) VALUES
(1,'BIENVENIDO10','porcentaje',10,50),
(2,'DESPENSA20','monto',20,150);

-- Pausar negocio y recuperar contraseña del dueño. Impórtalo UNA vez.
ALTER TABLE negocios ADD COLUMN pausado TINYINT(1) NOT NULL DEFAULT 0;

CREATE TABLE IF NOT EXISTS codigos_comerciante (
    id_comerciante INT PRIMARY KEY,
    codigo_hash    VARCHAR(255) NOT NULL,
    expira_en      DATETIME NOT NULL,
    intentos       INT NOT NULL DEFAULT 0,
    FOREIGN KEY (id_comerciante) REFERENCES comerciantes(id_comerciante) ON DELETE CASCADE
) ENGINE=InnoDB;
