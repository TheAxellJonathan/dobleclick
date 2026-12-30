-- =====================================================================
-- DobleClick.exe - Esquema de base de datos (MySQL 8 / MariaDB 10.5+)
-- 24 tablas, 3FN, InnoDB, utf8mb4. Datos ficticios y pagos simulados.
-- =====================================================================
CREATE DATABASE dobleclick
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE dobleclick;
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP VIEW  IF EXISTS v_contratos;
DROP TABLE IF EXISTS documentos, verificaciones_registro, intentos_login, tokens_recuperacion, notificaciones, mensajes_contrato, disponibilidad_profesional,
  solicitudes_unicas, bitacora, cancelaciones, inconformidades, calificaciones, pagos,
  contrato_etapas, contratos, cotizacion_etapas, cotizaciones, solicitudes_cotizacion,
  servicios, categorias, perfil_habilidades, habilidades, perfiles_profesionales, usuarios, roles;

CREATE TABLE roles (
  id_rol TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre VARCHAR(30) NOT NULL,
  descripcion VARCHAR(120) NULL,
  PRIMARY KEY (id_rol),
  UNIQUE KEY uq_roles_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE usuarios (
  id_usuario INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_rol TINYINT UNSIGNED NOT NULL,
  nombre VARCHAR(60) NOT NULL,
  apellidos VARCHAR(80) NOT NULL,
  correo VARCHAR(120) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  telefono VARCHAR(15) NULL,
  avatar_archivo VARCHAR(40) NULL,
  estado ENUM('activo','suspendido','baja') NOT NULL DEFAULT 'activo',
  fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ultimo_acceso DATETIME NULL,
  PRIMARY KEY (id_usuario),
  UNIQUE KEY uq_usuarios_correo (correo),
  KEY idx_usuarios_rol (id_rol),
  CONSTRAINT fk_usuarios_rol FOREIGN KEY (id_rol) REFERENCES roles (id_rol)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE perfiles_profesionales (
  id_perfil INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_usuario INT UNSIGNED NOT NULL,
  titular VARCHAR(100) NOT NULL,
  biografia TEXT NOT NULL,
  anios_experiencia TINYINT UNSIGNED NOT NULL DEFAULT 0,
  portafolio_url VARCHAR(200) NULL,
  avatar_archivo VARCHAR(40) NULL,
  verificado TINYINT(1) NOT NULL DEFAULT 0,
  destacado TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (id_perfil),
  UNIQUE KEY uq_perfil_usuario (id_usuario),
  CONSTRAINT fk_perfil_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios (id_usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

CREATE TABLE habilidades (
  id_habilidad INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre VARCHAR(50) NOT NULL,
  PRIMARY KEY (id_habilidad),
  UNIQUE KEY uq_habilidad_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE perfil_habilidades (
  id_perfil INT UNSIGNED NOT NULL,
  id_habilidad INT UNSIGNED NOT NULL,
  PRIMARY KEY (id_perfil, id_habilidad),
  CONSTRAINT fk_ph_perfil FOREIGN KEY (id_perfil) REFERENCES perfiles_profesionales (id_perfil) ON DELETE CASCADE,
  CONSTRAINT fk_ph_habilidad FOREIGN KEY (id_habilidad) REFERENCES habilidades (id_habilidad) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categorias (
  id_categoria INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_padre INT UNSIGNED NULL,
  nombre VARCHAR(80) NOT NULL,
  descripcion VARCHAR(200) NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id_categoria),
  UNIQUE KEY uq_categoria_padre_nombre (id_padre, nombre),
  CONSTRAINT fk_categoria_padre FOREIGN KEY (id_padre) REFERENCES categorias (id_categoria)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE servicios (
  id_servicio INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_perfil INT UNSIGNED NOT NULL,
  id_categoria INT UNSIGNED NOT NULL,
  titulo VARCHAR(120) NOT NULL,
  descripcion TEXT NOT NULL,
  precio_base DECIMAL(10,2) NOT NULL,
  dias_estimados SMALLINT UNSIGNED NOT NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  fecha_publicacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_servicio),
  KEY idx_servicios_perfil (id_perfil),
  KEY idx_servicios_categoria (id_categoria),
  CONSTRAINT ck_servicios_precio CHECK (precio_base > 0),
  CONSTRAINT fk_servicios_perfil FOREIGN KEY (id_perfil) REFERENCES perfiles_profesionales (id_perfil),
  CONSTRAINT fk_servicios_categoria FOREIGN KEY (id_categoria) REFERENCES categorias (id_categoria)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE solicitudes_cotizacion (
  id_solicitud INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_cliente INT UNSIGNED NOT NULL,
  id_servicio INT UNSIGNED NOT NULL,
  descripcion TEXT NOT NULL,
  presupuesto_estimado DECIMAL(10,2) NULL,
  estado ENUM('abierta','cotizada','cerrada','cancelada') NOT NULL DEFAULT 'abierta',
  fecha_solicitud DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_solicitud),
  KEY idx_sol_cliente (id_cliente),
  KEY idx_sol_servicio (id_servicio),
  CONSTRAINT fk_sol_cliente FOREIGN KEY (id_cliente) REFERENCES usuarios (id_usuario),
  CONSTRAINT fk_sol_servicio FOREIGN KEY (id_servicio) REFERENCES servicios (id_servicio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cotizaciones (
  id_cotizacion INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_solicitud INT UNSIGNED NOT NULL,
  id_perfil INT UNSIGNED NOT NULL,
  vigencia_hasta DATE NOT NULL,
  notas TEXT NULL,
  estado ENUM('enviada','aceptada','rechazada','vencida') NOT NULL DEFAULT 'enviada',
  fecha_envio DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_cotizacion),
  UNIQUE KEY uq_cot_solicitud_perfil (id_solicitud, id_perfil),
  KEY idx_cot_perfil (id_perfil),
  CONSTRAINT fk_cot_solicitud FOREIGN KEY (id_solicitud) REFERENCES solicitudes_cotizacion (id_solicitud),
  CONSTRAINT fk_cot_perfil FOREIGN KEY (id_perfil) REFERENCES perfiles_profesionales (id_perfil)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cotizacion_etapas (
  id_cot_etapa INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_cotizacion INT UNSIGNED NOT NULL,
  numero TINYINT UNSIGNED NOT NULL,
  titulo VARCHAR(100) NOT NULL,
  descripcion VARCHAR(300) NOT NULL,
  monto DECIMAL(10,2) NOT NULL,
  dias SMALLINT UNSIGNED NOT NULL,
  PRIMARY KEY (id_cot_etapa),
  UNIQUE KEY uq_cotetapa_numero (id_cotizacion, numero),
  CONSTRAINT ck_cotetapa_monto CHECK (monto > 0),
  CONSTRAINT fk_cotetapa_cot FOREIGN KEY (id_cotizacion) REFERENCES cotizaciones (id_cotizacion) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE contratos (
  id_contrato INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_cotizacion INT UNSIGNED NOT NULL,
  comision_pct DECIMAL(5,2) NOT NULL DEFAULT 12.00,
  estado ENUM('activo','completado','cancelado','en_disputa') NOT NULL DEFAULT 'activo',
  fecha_inicio DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fecha_fin DATETIME NULL,
  version INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id_contrato),
  UNIQUE KEY uq_contrato_cotizacion (id_cotizacion),
  CONSTRAINT fk_contrato_cot FOREIGN KEY (id_cotizacion) REFERENCES cotizaciones (id_cotizacion)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE contrato_etapas (
  id_etapa INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_contrato INT UNSIGNED NOT NULL,
  numero TINYINT UNSIGNED NOT NULL,
  titulo VARCHAR(100) NOT NULL,
  monto DECIMAL(10,2) NOT NULL,
  fecha_limite DATE NOT NULL,
  estado ENUM('pendiente','entregada','aprobada','rechazada','en_disputa') NOT NULL DEFAULT 'pendiente',
  enlace_entrega VARCHAR(255) NULL,
  fecha_entrega DATETIME NULL,
  fecha_aprobacion DATETIME NULL,
  version INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id_etapa),
  UNIQUE KEY uq_etapa_numero (id_contrato, numero),
  CONSTRAINT ck_etapa_monto CHECK (monto > 0),
  CONSTRAINT fk_etapa_contrato FOREIGN KEY (id_contrato) REFERENCES contratos (id_contrato)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pagos (
  id_pago INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_contrato INT UNSIGNED NOT NULL,
  id_etapa INT UNSIGNED NULL,
  tipo ENUM('retencion','liberacion','reembolso') NOT NULL,
  monto DECIMAL(10,2) NOT NULL,
  comision DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  metodo_pago ENUM('tarjeta_simulada','paypal_sandbox') NOT NULL DEFAULT 'tarjeta_simulada',
  tarjeta_ultimos4 CHAR(4) NULL,
  paypal_order_id VARCHAR(64) NULL,
  paypal_capture_id VARCHAR(64) NULL,
  paypal_payer_email VARCHAR(120) NULL,
  estado ENUM('aprobado','rechazado','revertido') NOT NULL,
  referencia VARCHAR(40) NOT NULL,
  fecha_pago DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_pago),
  UNIQUE KEY uq_pago_referencia (referencia),
  UNIQUE KEY uq_pago_etapa_tipo (id_etapa, tipo),
  UNIQUE KEY uq_pago_paypal_order (paypal_order_id),
  UNIQUE KEY uq_pago_paypal_capture (paypal_capture_id),
  KEY idx_pago_contrato (id_contrato),
  CONSTRAINT ck_pago_monto CHECK (monto > 0),
  CONSTRAINT fk_pago_contrato FOREIGN KEY (id_contrato) REFERENCES contratos (id_contrato),
  CONSTRAINT fk_pago_etapa FOREIGN KEY (id_etapa) REFERENCES contrato_etapas (id_etapa)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE calificaciones (
  id_calificacion INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_contrato INT UNSIGNED NOT NULL,
  id_autor INT UNSIGNED NOT NULL,
  id_destinatario INT UNSIGNED NOT NULL,
  puntuacion TINYINT UNSIGNED NOT NULL,
  comentario VARCHAR(500) NULL,
  fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_calificacion),
  UNIQUE KEY uq_calif_contrato_autor (id_contrato, id_autor),
  KEY idx_calif_destinatario (id_destinatario),
  CONSTRAINT ck_calif_puntuacion CHECK (puntuacion BETWEEN 1 AND 5),
  CONSTRAINT fk_calif_contrato FOREIGN KEY (id_contrato) REFERENCES contratos (id_contrato),
  CONSTRAINT fk_calif_autor FOREIGN KEY (id_autor) REFERENCES usuarios (id_usuario),
  CONSTRAINT fk_calif_dest FOREIGN KEY (id_destinatario) REFERENCES usuarios (id_usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE inconformidades (
  id_inconformidad INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_contrato INT UNSIGNED NOT NULL,
  id_etapa INT UNSIGNED NULL,
  id_reclamante INT UNSIGNED NOT NULL,
  motivo ENUM('incumplimiento','calidad','retraso','cobro','otro') NOT NULL,
  descripcion TEXT NOT NULL,
  estado ENUM('abierta','en_revision','resuelta','rechazada') NOT NULL DEFAULT 'abierta',
  decision ENUM('a_favor_cliente','a_favor_profesional','acuerdo_parcial') NULL,
  resolucion TEXT NULL,
  id_admin INT UNSIGNED NULL,
  fecha_apertura DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fecha_resolucion DATETIME NULL,
  PRIMARY KEY (id_inconformidad),
  KEY idx_inc_contrato (id_contrato),
  CONSTRAINT fk_inc_contrato FOREIGN KEY (id_contrato) REFERENCES contratos (id_contrato),
  CONSTRAINT fk_inc_etapa FOREIGN KEY (id_etapa) REFERENCES contrato_etapas (id_etapa),
  CONSTRAINT fk_inc_reclamante FOREIGN KEY (id_reclamante) REFERENCES usuarios (id_usuario),
  CONSTRAINT fk_inc_admin FOREIGN KEY (id_admin) REFERENCES usuarios (id_usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cancelaciones (
  id_cancelacion INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_contrato INT UNSIGNED NOT NULL,
  id_usuario INT UNSIGNED NOT NULL,
  motivo VARCHAR(300) NOT NULL,
  monto_reembolsado DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  fecha_cancelacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_cancelacion),
  KEY idx_canc_contrato (id_contrato),
  CONSTRAINT fk_canc_contrato FOREIGN KEY (id_contrato) REFERENCES contratos (id_contrato),
  CONSTRAINT fk_canc_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios (id_usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE bitacora (
  id_bitacora BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_usuario INT UNSIGNED NULL,
  accion VARCHAR(50) NOT NULL,
  tabla_afectada VARCHAR(50) NOT NULL,
  id_registro INT UNSIGNED NULL,
  datos_anteriores JSON NULL,
  datos_nuevos JSON NULL,
  ip VARCHAR(45) NULL,
  fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_bitacora),
  KEY idx_bit_usuario (id_usuario),
  KEY idx_bit_fecha (fecha),
  CONSTRAINT fk_bit_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios (id_usuario) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE solicitudes_unicas (
  id_uid BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  uid CHAR(36) NOT NULL,
  id_usuario INT UNSIGNED NULL,
  operacion VARCHAR(50) NOT NULL,
  fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_uid),
  UNIQUE KEY uq_uid (uid),
  CONSTRAINT fk_uid_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios (id_usuario) ON DELETE SET NULL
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

CREATE TABLE verificaciones_registro (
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
  contenido_pdf LONGBLOB NULL,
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

-- Vista de apoyo: une el contrato con cliente, profesional, servicio y monto total.
CREATE VIEW v_contratos AS
SELECT c.id_contrato, c.id_cotizacion, c.comision_pct, c.estado, c.fecha_inicio, c.fecha_fin, c.version,
       s.id_cliente, uc.nombre AS cliente_nombre, uc.apellidos AS cliente_apellidos,
       p.id_perfil, p.id_usuario AS id_usuario_prof, up.nombre AS prof_nombre, up.apellidos AS prof_apellidos,
       sv.id_servicio, sv.titulo AS servicio,
       (SELECT SUM(e.monto) FROM contrato_etapas e WHERE e.id_contrato = c.id_contrato) AS monto_total
FROM contratos c
JOIN cotizaciones q ON q.id_cotizacion = c.id_cotizacion
JOIN solicitudes_cotizacion s ON s.id_solicitud = q.id_solicitud
JOIN servicios sv ON sv.id_servicio = s.id_servicio
JOIN perfiles_profesionales p ON p.id_perfil = q.id_perfil
JOIN usuarios uc ON uc.id_usuario = s.id_cliente
JOIN usuarios up ON up.id_usuario = p.id_usuario;

SET FOREIGN_KEY_CHECKS = 1;
