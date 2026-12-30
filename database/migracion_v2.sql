-- Migración aditiva v2 para conservar los datos de una instalación existente.
-- Agrega avatares para todos los usuarios, bloqueo persistente de login y tabla de documentos PDF.
USE dobleclick;

ALTER TABLE usuarios
  ADD COLUMN avatar_archivo VARCHAR(40) NULL AFTER telefono;

UPDATE usuarios u
JOIN perfiles_profesionales p ON p.id_usuario = u.id_usuario
SET u.avatar_archivo = p.avatar_archivo
WHERE p.avatar_archivo IS NOT NULL AND u.avatar_archivo IS NULL;

CREATE TABLE intentos_login (
  id_intento BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  correo VARCHAR(120) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  intentos TINYINT UNSIGNED NOT NULL DEFAULT 0,
  bloqueado_hasta DATETIME NULL,
  ultimo_intento DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_intento),
  UNIQUE KEY uq_intento_correo_ip (correo, ip),
  KEY idx_intento_bloqueo (bloqueado_hasta)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE documentos (
  id_documento BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  folio VARCHAR(40) NOT NULL,
  tipo ENUM('presupuesto','orden_servicio','comprobante_retencion','comprobante_liberacion','comprobante_reembolso','cancelacion','inconformidad') NOT NULL,
  id_cliente INT UNSIGNED NULL,
  id_profesional INT UNSIGNED NULL,
  id_cotizacion INT UNSIGNED NULL,
  id_contrato INT UNSIGNED NULL,
  id_pago INT UNSIGNED NULL,
  id_cancelacion INT UNSIGNED NULL,
  id_inconformidad INT UNSIGNED NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_documento),
  UNIQUE KEY uq_doc_folio (folio),
  UNIQUE KEY uq_doc_tipo_cot (tipo, id_cotizacion),
  UNIQUE KEY uq_doc_tipo_pago (tipo, id_pago),
  UNIQUE KEY uq_doc_tipo_canc (tipo, id_cancelacion),
  UNIQUE KEY uq_doc_tipo_inc (tipo, id_inconformidad),
  KEY idx_doc_cliente (id_cliente, creado_en),
  KEY idx_doc_prof (id_profesional, creado_en),
  KEY idx_doc_contrato (id_contrato),
  CONSTRAINT fk_doc_cliente FOREIGN KEY (id_cliente) REFERENCES usuarios (id_usuario),
  CONSTRAINT fk_doc_prof FOREIGN KEY (id_profesional) REFERENCES usuarios (id_usuario),
  CONSTRAINT fk_doc_cot FOREIGN KEY (id_cotizacion) REFERENCES cotizaciones (id_cotizacion),
  CONSTRAINT fk_doc_contrato FOREIGN KEY (id_contrato) REFERENCES contratos (id_contrato),
  CONSTRAINT fk_doc_pago FOREIGN KEY (id_pago) REFERENCES pagos (id_pago),
  CONSTRAINT fk_doc_canc FOREIGN KEY (id_cancelacion) REFERENCES cancelaciones (id_cancelacion),
  CONSTRAINT fk_doc_inc FOREIGN KEY (id_inconformidad) REFERENCES inconformidades (id_inconformidad)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
