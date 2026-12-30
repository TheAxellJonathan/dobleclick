-- Guarda los PDF generados para conservar una copia consultable y descargable.
-- Ejecutar una sola vez en instalaciones existentes, después de respaldar la BD.
USE dobleclick;

ALTER TABLE documentos
  ADD COLUMN contenido_pdf LONGBLOB NULL AFTER creado_en;
