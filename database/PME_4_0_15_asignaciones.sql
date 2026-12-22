USE pme_katoki;
-- Ejecutar una sola vez. No cambia asignaciones previas.
ALTER TABLE pme_asignaciones ADD COLUMN activo BOOLEAN NOT NULL DEFAULT TRUE;
SHOW COLUMNS FROM pme_asignaciones LIKE 'activo';
