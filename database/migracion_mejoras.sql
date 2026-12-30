-- Migración aditiva para conservar los datos de una instalación existente.
-- Haz un respaldo antes de ejecutarla y ejecútala una sola vez sobre la BD configurada.
USE dobleclick;

ALTER TABLE perfiles_profesionales
  ADD COLUMN avatar_archivo VARCHAR(40) NULL AFTER portafolio_url;

CREATE TABLE disponibilidad_profesional (
  id_disponibilidad INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_perfil INT UNSIGNED NOT NULL,
  dia_semana TINYINT UNSIGNED NOT NULL,
  hora_inicio TIME NOT NULL,
  hora_fin TIME NOT NULL,
  PRIMARY KEY (id_disponibilidad),
  UNIQUE KEY uq_disponibilidad_dia (id_perfil, dia_semana),
  CONSTRAINT ck_disponibilidad_dia CHECK (dia_semana BETWEEN 0 AND 6),
  CONSTRAINT ck_disponibilidad_horas CHECK (hora_inicio < hora_fin),
  CONSTRAINT fk_disponibilidad_perfil FOREIGN KEY (id_perfil) REFERENCES perfiles_profesionales (id_perfil) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE mensajes_contrato (
  id_mensaje BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_contrato INT UNSIGNED NOT NULL,
  id_usuario INT UNSIGNED NOT NULL,
  mensaje VARCHAR(2000) NOT NULL,
  fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_mensaje),
  KEY idx_mensaje_contrato_fecha (id_contrato, fecha),
  CONSTRAINT fk_mensaje_contrato FOREIGN KEY (id_contrato) REFERENCES contratos (id_contrato),
  CONSTRAINT fk_mensaje_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios (id_usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE notificaciones (
  id_notificacion BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_usuario INT UNSIGNED NOT NULL,
  titulo VARCHAR(120) NOT NULL,
  mensaje VARCHAR(300) NOT NULL,
  enlace VARCHAR(255) NOT NULL,
  leida_en DATETIME NULL,
  fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_notificacion),
  KEY idx_notificacion_usuario_fecha (id_usuario, fecha),
  KEY idx_notificacion_no_leida (id_usuario, leida_en, fecha),
  CONSTRAINT fk_notificacion_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios (id_usuario) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tokens_recuperacion (
  id_token BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_usuario INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  vence_en DATETIME NOT NULL,
  usado_en DATETIME NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_token),
  UNIQUE KEY uq_token_hash (token_hash),
  KEY idx_token_usuario_vence (id_usuario, vence_en, usado_en),
  CONSTRAINT fk_token_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios (id_usuario) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
