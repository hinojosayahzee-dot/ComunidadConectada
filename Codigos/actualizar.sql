-- SOLO si ya tenías la base de datos anterior y quieres conservar tus datos.
-- Impórtalo UNA vez en phpMyAdmin. (Instalación nueva: usa minegocio.sql)
USE minegocio_digital;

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
