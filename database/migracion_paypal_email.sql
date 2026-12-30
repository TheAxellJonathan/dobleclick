-- Migración aditiva: soporte para PayPal Sandbox oficial y verificación de correo en registro.
USE dobleclick;
SET NAMES utf8mb4;

ALTER TABLE pagos
  ADD COLUMN metodo_pago ENUM('tarjeta_simulada','paypal_sandbox') NOT NULL DEFAULT 'tarjeta_simulada' AFTER comision,
  ADD COLUMN paypal_order_id VARCHAR(64) NULL AFTER tarjeta_ultimos4,
  ADD COLUMN paypal_capture_id VARCHAR(64) NULL AFTER paypal_order_id,
  ADD COLUMN paypal_payer_email VARCHAR(120) NULL AFTER paypal_capture_id,
  ADD UNIQUE KEY uq_pago_paypal_order (paypal_order_id),
  ADD UNIQUE KEY uq_pago_paypal_capture (paypal_capture_id);

CREATE TABLE IF NOT EXISTS verificaciones_registro (
  id_verificacion BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  correo VARCHAR(120) NOT NULL,
  codigo_hash CHAR(64) NOT NULL,
  nombre VARCHAR(60) NOT NULL,
  apellidos VARCHAR(80) NOT NULL,
  telefono VARCHAR(15) NULL,
  rol VARCHAR(20) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  intentos TINYINT UNSIGNED NOT NULL DEFAULT 0,
  vence_en DATETIME NOT NULL,
  usado_en DATETIME NULL,
  ip VARCHAR(45) NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_verificacion),
  KEY idx_verif_correo_vence (correo, vence_en, usado_en)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
