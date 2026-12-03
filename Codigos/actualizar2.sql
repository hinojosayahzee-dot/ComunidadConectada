-- Pausar negocio y recuperar contraseña del dueño. Impórtalo UNA vez.
ALTER TABLE negocios ADD COLUMN pausado TINYINT(1) NOT NULL DEFAULT 0;

CREATE TABLE IF NOT EXISTS codigos_comerciante (
    id_comerciante INT PRIMARY KEY,
    codigo_hash    VARCHAR(255) NOT NULL,
    expira_en      DATETIME NOT NULL,
    intentos       INT NOT NULL DEFAULT 0,
    FOREIGN KEY (id_comerciante) REFERENCES comerciantes(id_comerciante) ON DELETE CASCADE
) ENGINE=InnoDB;
