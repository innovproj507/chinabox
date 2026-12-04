-- ChinaBox: tablas para la API que consume la web (paquetes, sucursales, tarifas,
-- casillero y cotizaciones) + contraseña de clientes para el portal.
-- Aplicar UNA sola vez por base de datos (ALTER TABLE no es idempotente en MySQL 8.0.30).
-- En producción: hacer mysqldump antes.

SET NAMES utf8mb4;

ALTER TABLE tbl_clientes
    ADD COLUMN password_hash VARCHAR(255) NULL AFTER email;

CREATE TABLE tbl_sucursales (
    id_sucursal INT NOT NULL AUTO_INCREMENT,
    nombre      VARCHAR(150) NOT NULL,
    pais        VARCHAR(100) NOT NULL,
    ciudad      VARCHAR(100) NOT NULL,
    direccion   VARCHAR(300) NOT NULL,
    telefono    VARCHAR(50)  NOT NULL DEFAULT '',
    email       VARCHAR(180) NOT NULL DEFAULT '',
    encargado   VARCHAR(150) NULL,
    horario     VARCHAR(150) NULL,
    latitud     DECIMAL(10,8) NULL,
    longitud    DECIMAL(11,8) NULL,
    estado      VARCHAR(10)  NOT NULL DEFAULT 'activo',
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id_sucursal),
    KEY idx_sucursales_estado (estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE tbl_tarifas (
    id_tarifa           INT NOT NULL AUTO_INCREMENT,
    nombre              VARCHAR(150) NOT NULL,
    pais_origen         VARCHAR(10)  NOT NULL,            -- china | usa
    transporte          VARCHAR(10)  NOT NULL,            -- maritimo | aereo
    precio_kg           DECIMAL(10,4) NOT NULL DEFAULT 0,
    precio_cbm          DECIMAL(10,4) NOT NULL DEFAULT 0,
    peso_minimo         DECIMAL(8,2)  NOT NULL DEFAULT 0,
    transito_min        SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    transito_max        SMALLINT UNSIGNED NOT NULL DEFAULT 30,
    recargo_combustible DECIMAL(6,2)  NOT NULL DEFAULT 0,  -- %
    cargo_manejo        DECIMAL(10,2) NOT NULL DEFAULT 0,
    tasa_aduana         DECIMAL(6,2)  NOT NULL DEFAULT 0,  -- %
    tasa_seguro         DECIMAL(6,3)  NOT NULL DEFAULT 0,  -- %
    estado              VARCHAR(10)   NOT NULL DEFAULT 'activo',
    created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id_tarifa),
    KEY idx_tarifas_origen_transporte (pais_origen, transporte),
    KEY idx_tarifas_estado (estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE tbl_paquetes (
    id_paquete             INT NOT NULL AUTO_INCREMENT,
    codigo_tracking        VARCHAR(30) NOT NULL,
    id_cliente             INT NOT NULL,
    id_sucursal            INT NULL,
    pais_origen            VARCHAR(10) NOT NULL,           -- china | usa
    tipo_transporte        VARCHAR(10) NOT NULL,           -- maritimo | aereo
    peso                   DECIMAL(10,3) NOT NULL DEFAULT 0,
    volumen                DECIMAL(10,4) NOT NULL DEFAULT 0, -- m3
    tipo_mercancia         VARCHAR(150) NOT NULL DEFAULT '',
    descripcion            TEXT NULL,
    estado                 VARCHAR(20) NOT NULL DEFAULT 'recibido',
    valor_declarado        DECIMAL(12,2) NOT NULL DEFAULT 0,
    seguro                 TINYINT(1) NOT NULL DEFAULT 0,
    notas                  TEXT NULL,
    fecha_estimada_llegada DATE NULL,
    fecha_llegada          DATETIME NULL,
    created_at             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id_paquete),
    UNIQUE KEY uq_paquetes_tracking (codigo_tracking),
    KEY idx_paquetes_cliente (id_cliente),
    KEY idx_paquetes_estado (estado),
    CONSTRAINT fk_paquetes_cliente  FOREIGN KEY (id_cliente)  REFERENCES tbl_clientes (id_cliente),
    CONSTRAINT fk_paquetes_sucursal FOREIGN KEY (id_sucursal) REFERENCES tbl_sucursales (id_sucursal) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE tbl_paquete_historial (
    id         INT NOT NULL AUTO_INCREMENT,
    id_paquete INT NOT NULL,
    estado     VARCHAR(20) NOT NULL,
    ubicacion  VARCHAR(255) NULL,
    notas      TEXT NULL,
    operador   VARCHAR(150) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_historial_paquete (id_paquete),
    CONSTRAINT fk_historial_paquete FOREIGN KEY (id_paquete) REFERENCES tbl_paquetes (id_paquete) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE tbl_casillero_solicitudes (
    id         INT NOT NULL AUTO_INCREMENT,
    codigo     VARCHAR(20) NOT NULL,
    nombre     VARCHAR(150) NOT NULL,
    cedula     VARCHAR(50)  NOT NULL,
    celular    VARCHAR(50)  NOT NULL,
    correo     VARCHAR(180) NOT NULL,
    direccion  VARCHAR(300) NULL,
    cedula_url VARCHAR(255) NULL,
    pdf_url    VARCHAR(255) NULL,
    estado     VARCHAR(15)  NOT NULL DEFAULT 'pendiente',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_casillero_codigo (codigo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE tbl_cotizaciones (
    id              INT NOT NULL AUTO_INCREMENT,
    codigo          VARCHAR(20) NOT NULL,
    pais_origen     VARCHAR(10) NOT NULL,
    tipo_transporte VARCHAR(10) NOT NULL,
    largo           DECIMAL(10,2) NULL,
    ancho           DECIMAL(10,2) NULL,
    alto            DECIMAL(10,2) NULL,
    tipo_mercancia  VARCHAR(150) NULL,
    valor_declarado DECIMAL(12,2) NULL,
    nombre          VARCHAR(150) NOT NULL,
    correo          VARCHAR(180) NOT NULL,
    estado          VARCHAR(15)  NOT NULL DEFAULT 'pendiente',
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_cotizaciones_codigo (codigo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
