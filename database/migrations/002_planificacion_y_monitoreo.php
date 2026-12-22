<?php
declare(strict_types=1);

return static function (PDO $db, string $dbName): void {
    $statements = [
        "CREATE TABLE IF NOT EXISTS pme_planes (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            unidad_id BIGINT UNSIGNED NOT NULL,
            anio SMALLINT UNSIGNED NOT NULL CHECK (anio BETWEEN 2000 AND 2100),
            objetivo_general TEXT NOT NULL,
            presupuesto DECIMAL(18,2) NOT NULL DEFAULT 0 CHECK (presupuesto >= 0),
            revision BIGINT UNSIGNED NOT NULL DEFAULT 0,
            UNIQUE (unidad_id,anio),
            FOREIGN KEY (unidad_id) REFERENCES pme_unidades(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS pme_objetivos (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            plan_id BIGINT UNSIGNED NOT NULL,
            clave_origen VARCHAR(100) NULL,
            nombre TEXT NOT NULL,
            orden INT UNSIGNED NOT NULL DEFAULT 0,
            UNIQUE (plan_id,clave_origen),
            FOREIGN KEY (plan_id) REFERENCES pme_planes(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS pme_resultados (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            objetivo_id BIGINT UNSIGNED NOT NULL,
            clave_origen VARCHAR(100) NULL,
            nombre TEXT NOT NULL,
            orden INT UNSIGNED NOT NULL DEFAULT 0,
            UNIQUE (objetivo_id,clave_origen),
            FOREIGN KEY (objetivo_id) REFERENCES pme_objetivos(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS pme_actividades (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            resultado_id BIGINT UNSIGNED NOT NULL,
            clave_origen VARCHAR(100) NULL,
            nombre TEXT NOT NULL,
            metodo ENUM('average','weighted') NOT NULL DEFAULT 'average',
            orden INT UNSIGNED NOT NULL DEFAULT 0,
            UNIQUE (resultado_id,clave_origen),
            FOREIGN KEY (resultado_id) REFERENCES pme_resultados(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS pme_hitos (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            actividad_id BIGINT UNSIGNED NOT NULL,
            clave_origen VARCHAR(100) NULL,
            nombre TEXT NOT NULL,
            peso DECIMAL(7,4) NOT NULL DEFAULT 100 CHECK (peso BETWEEN 0 AND 100),
            orden INT UNSIGNED NOT NULL DEFAULT 0,
            UNIQUE (actividad_id,clave_origen),
            FOREIGN KEY (actividad_id) REFERENCES pme_actividades(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS pme_avances_hito (
            hito_id BIGINT UNSIGNED NOT NULL,
            mes TINYINT UNSIGNED NOT NULL CHECK (mes BETWEEN 1 AND 12),
            nota DECIMAL(7,4) NULL CHECK (nota BETWEEN 0 AND 100),
            completado BOOLEAN NOT NULL DEFAULT FALSE,
            observacion TEXT NULL,
            usuario_id BIGINT UNSIGNED NULL,
            actualizado_en TIMESTAMP(6) DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
            PRIMARY KEY (hito_id,mes),
            FOREIGN KEY (hito_id) REFERENCES pme_hitos(id),
            FOREIGN KEY (usuario_id) REFERENCES pme_usuarios(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS pme_cortes (
            plan_id BIGINT UNSIGNED NOT NULL,
            corte ENUM('q1','semester','q3','annual') NOT NULL,
            peso DECIMAL(7,4) NOT NULL CHECK (peso BETWEEN 0 AND 100),
            PRIMARY KEY (plan_id,corte),
            FOREIGN KEY (plan_id) REFERENCES pme_planes(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS pme_indicadores (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            codigo VARCHAR(100) NOT NULL UNIQUE,
            nombre VARCHAR(255) NOT NULL,
            categoria ENUM('estrategico','impacto','efectividad','resultado','objetivo') NOT NULL,
            tipo ENUM('vinculo','cuantitativo','cualitativo') NOT NULL,
            unidad_medida VARCHAR(100) NULL,
            regla JSON NULL,
            activo BOOLEAN NOT NULL DEFAULT TRUE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS pme_indicadores_vinculos (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            indicador_id BIGINT UNSIGNED NOT NULL,
            objetivo_id BIGINT UNSIGNED NULL,
            resultado_id BIGINT UNSIGNED NULL,
            actividad_id BIGINT UNSIGNED NULL,
            parametros JSON NULL,
            CHECK ((objetivo_id IS NOT NULL)+(resultado_id IS NOT NULL)+(actividad_id IS NOT NULL)=1),
            UNIQUE (indicador_id,objetivo_id),
            UNIQUE (indicador_id,resultado_id),
            UNIQUE (indicador_id,actividad_id),
            FOREIGN KEY (indicador_id) REFERENCES pme_indicadores(id),
            FOREIGN KEY (objetivo_id) REFERENCES pme_objetivos(id),
            FOREIGN KEY (resultado_id) REFERENCES pme_resultados(id),
            FOREIGN KEY (actividad_id) REFERENCES pme_actividades(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS pme_mediciones (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            vinculo_id BIGINT UNSIGNED NOT NULL,
            periodo ENUM('mensual','q1','semester','q3','annual') NOT NULL,
            mes TINYINT UNSIGNED NOT NULL DEFAULT 0,
            valor_numerico DECIMAL(24,8) NULL,
            valor_cualitativo TEXT NULL,
            meta JSON NULL,
            observacion TEXT NULL,
            usuario_id BIGINT UNSIGNED NULL,
            CHECK ((periodo='mensual' AND mes BETWEEN 1 AND 12) OR (periodo<>'mensual' AND mes=0)),
            UNIQUE (vinculo_id,periodo,mes),
            FOREIGN KEY (vinculo_id) REFERENCES pme_indicadores_vinculos(id),
            FOREIGN KEY (usuario_id) REFERENCES pme_usuarios(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS pme_revisiones (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            plan_id BIGINT UNSIGNED NOT NULL,
            corte ENUM('q1','semester','q3','annual') NOT NULL,
            evaluador_id BIGINT UNSIGNED NOT NULL,
            nota DECIMAL(7,4) NOT NULL CHECK (nota BETWEEN 0 AND 100),
            justificacion TEXT NOT NULL,
            creado_en TIMESTAMP(6) DEFAULT CURRENT_TIMESTAMP(6),
            FOREIGN KEY (plan_id) REFERENCES pme_planes(id),
            FOREIGN KEY (evaluador_id) REFERENCES pme_usuarios(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS pme_consolidacion (
            plan_id BIGINT UNSIGNED NOT NULL,
            componente_plan_id BIGINT UNSIGNED NOT NULL,
            peso DECIMAL(7,4) NOT NULL CHECK (peso BETWEEN 0 AND 100),
            PRIMARY KEY (plan_id,componente_plan_id),
            FOREIGN KEY (plan_id) REFERENCES pme_planes(id),
            FOREIGN KEY (componente_plan_id) REFERENCES pme_planes(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS pme_evidencias (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            resultado_id BIGINT UNSIGNED NOT NULL,
            usuario_id BIGINT UNSIGNED NULL,
            nombre VARCHAR(255) NOT NULL,
            tipo ENUM('archivo','link') NOT NULL,
            ruta_privada VARCHAR(255) NULL,
            url TEXT NULL,
            mime VARCHAR(150) NULL,
            bytes BIGINT UNSIGNED NULL,
            sha256 CHAR(64) NULL,
            creado_en TIMESTAMP(6) DEFAULT CURRENT_TIMESTAMP(6),
            CHECK ((tipo='archivo' AND ruta_privada IS NOT NULL AND url IS NULL) OR (tipo='link' AND url IS NOT NULL AND ruta_privada IS NULL)),
            FOREIGN KEY (resultado_id) REFERENCES pme_resultados(id),
            FOREIGN KEY (usuario_id) REFERENCES pme_usuarios(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS pme_configuracion (
            clave VARCHAR(100) PRIMARY KEY,
            valor JSON NOT NULL,
            actualizado_en TIMESTAMP(6) DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    ];

    foreach ($statements as $sql) {
        $db->exec($sql);
    }
};
