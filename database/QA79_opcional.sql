-- Ejecutar únicamente sobre QA, tras respaldo verificado.
USE pme_katoki;
SET @qa118 = IF(DATABASE()='pme_katoki' AND NOT EXISTS(SELECT 1 FROM information_schema.columns WHERE table_schema='pme_katoki' AND table_name='pme_evidencias' AND column_name='actividad_id'),'ALTER TABLE pme_katoki.pme_evidencias ADD COLUMN actividad_id BIGINT UNSIGNED NULL, ADD INDEX ix_evidencia_actividad118 (actividad_id), ADD CONSTRAINT fk_evidencia_actividad118 FOREIGN KEY (actividad_id) REFERENCES pme_katoki.pme_actividades(id)','SELECT 1');
PREPARE qa118_stmt FROM @qa118;
EXECUTE qa118_stmt;
DEALLOCATE PREPARE qa118_stmt;
