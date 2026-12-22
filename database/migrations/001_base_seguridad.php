<?php
declare(strict_types=1);

return static function (PDO $db, string $dbName): void {
    $statements = [
        "CREATE TABLE IF NOT EXISTS pme_roles (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            codigo VARCHAR(64) NOT NULL,
            nombre VARCHAR(150) NOT NULL,
            activo BOOLEAN NOT NULL DEFAULT TRUE,
            PRIMARY KEY (id),
            UNIQUE KEY uq_rol_codigo (codigo)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci",

        "CREATE TABLE IF NOT EXISTS pme_unidades (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            padre_id BIGINT UNSIGNED NULL,
            codigo VARCHAR(100) NOT NULL,
            nombre VARCHAR(200) NOT NULL,
            modalidad ENUM('propio','consolidado','mixto') NOT NULL DEFAULT 'propio',
            activo BOOLEAN NOT NULL DEFAULT TRUE,
            PRIMARY KEY (id),
            UNIQUE KEY uq_unidad_codigo (codigo),
            CONSTRAINT fk_unidad_padre FOREIGN KEY (padre_id) REFERENCES pme_unidades(id) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci",

        "CREATE TABLE IF NOT EXISTS pme_usuarios (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            correo VARCHAR(254) NOT NULL,
            nombre VARCHAR(200) NOT NULL,
            password_hash VARCHAR(255) NULL,
            entra_tenant_id CHAR(36) NULL,
            entra_object_id CHAR(36) NULL,
            activo BOOLEAN NOT NULL DEFAULT TRUE,
            creado_en TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
            PRIMARY KEY (id),
            UNIQUE KEY uq_usuario_correo (correo),
            UNIQUE KEY uq_usuario_entra (entra_tenant_id, entra_object_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci",

        "CREATE TABLE IF NOT EXISTS pme_permisos_rol (
            rol_id BIGINT UNSIGNED NOT NULL,
            modulo VARCHAR(64) NOT NULL,
            accion VARCHAR(64) NOT NULL,
            PRIMARY KEY (rol_id, modulo, accion),
            CONSTRAINT fk_permiso_rol FOREIGN KEY (rol_id) REFERENCES pme_roles(id) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci",

        "CREATE TABLE IF NOT EXISTS pme_asignaciones (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            usuario_id BIGINT UNSIGNED NOT NULL,
            rol_id BIGINT UNSIGNED NOT NULL,
            unidad_id BIGINT UNSIGNED NULL,
            alcance ENUM('institucional','unidad','subarbol') NOT NULL,
            unidad_clave BIGINT UNSIGNED GENERATED ALWAYS AS (IFNULL(unidad_id,0)) STORED,
            PRIMARY KEY (id),
            UNIQUE KEY uq_asignacion (usuario_id,rol_id,alcance,unidad_clave),
            CONSTRAINT fk_asig_usuario FOREIGN KEY (usuario_id) REFERENCES pme_usuarios(id) ON DELETE RESTRICT,
            CONSTRAINT fk_asig_rol FOREIGN KEY (rol_id) REFERENCES pme_roles(id) ON DELETE RESTRICT,
            CONSTRAINT fk_asig_unidad FOREIGN KEY (unidad_id) REFERENCES pme_unidades(id) ON DELETE RESTRICT,
            CONSTRAINT chk_asig_alcance CHECK ((alcance='institucional' AND unidad_id IS NULL) OR (alcance IN ('unidad','subarbol') AND unidad_id IS NOT NULL))
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci",

        "CREATE TABLE IF NOT EXISTS pme_auditoria (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            usuario_id BIGINT UNSIGNED NULL,
            accion VARCHAR(100) NOT NULL,
            entidad VARCHAR(100) NOT NULL,
            entidad_id VARCHAR(100) NULL,
            detalle JSON NULL,
            creado_en TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
            PRIMARY KEY (id),
            KEY ix_auditoria_fecha (creado_en),
            CONSTRAINT fk_auditoria_usuario FOREIGN KEY (usuario_id) REFERENCES pme_usuarios(id) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci",
    ];

    foreach ($statements as $sql) {
        $db->exec($sql);
    }
};
