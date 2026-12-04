-- Límite de intentos de login de la API (por usuario y por IP del visitante).
-- Aplicar UNA vez por base de datos. En producción: hacer mysqldump antes.
CREATE TABLE tbl_api_intentos (
    id         BIGINT NOT NULL AUTO_INCREMENT,
    tipo       VARCHAR(10) NOT NULL,        -- staff | cliente
    clave      CHAR(64)    NOT NULL,        -- sha256 del usuario/correo en minúsculas
    ip         VARCHAR(45) NOT NULL,
    created_at DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_intentos_clave (tipo, clave, created_at),
    KEY idx_intentos_ip (ip, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
