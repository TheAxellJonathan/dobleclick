-- Respaldo de DobleClick.exe
-- Base: dobleclick
-- Fecha: 2026-12-06 19:12:37

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `bitacora`;
CREATE TABLE `bitacora` (
  `id_bitacora` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_usuario` int(10) unsigned DEFAULT NULL,
  `accion` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tabla_afectada` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_registro` int(10) unsigned DEFAULT NULL,
  `datos_anteriores` json DEFAULT NULL,
  `datos_nuevos` json DEFAULT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_bitacora`),
  KEY `idx_bit_usuario` (`id_usuario`),
  KEY `idx_bit_fecha` (`fecha`),
  CONSTRAINT `fk_bit_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=32 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `bitacora` (`id_bitacora`,`id_usuario`,`accion`,`tabla_afectada`,`id_registro`,`datos_anteriores`,`datos_nuevos`,`ip`,`fecha`) VALUES
('1','2','LOGIN','usuarios','2',NULL,NULL,'127.0.0.1','2026-11-11 14:21:36'),
('2','4','CREAR','cotizaciones','1',NULL,'{\"estado\": \"enviada\"}','127.0.0.1','2026-11-12 14:21:36'),
('3','2','CONTRATAR','contratos','1',NULL,'{\"estado\": \"activo\"}','127.0.0.1','2026-11-13 14:21:36'),
('4','1','RESOLVER','inconformidades','1','{\"estado\": \"abierta\"}','{\"estado\": \"resuelta\"}','127.0.0.1','2026-11-06 14:21:36'),
('5','2','LOGIN','usuarios','2',NULL,NULL,'::1','2026-12-01 14:38:33'),
('6','2','LOGIN','usuarios','2',NULL,NULL,'::1','2026-12-02 15:28:31'),
('7','6','CREAR','cotizaciones','5',NULL,'{\"etapas\": 2, \"solicitud\": 4}','0.0.0.0','2026-12-06 19:11:42'),
('8','3','PAGO_RECHAZADO','cotizaciones','5',NULL,'{\"motivo\": \"tarjeta de prueba rechazada\"}','0.0.0.0','2026-12-06 19:11:42'),
('9','3','CONTRATAR','contratos','5',NULL,'{\"total\": 1200.5, \"cotizacion\": 5, \"comision_pct\": 12}','0.0.0.0','2026-12-06 19:11:42'),
('10','6','ENTREGAR','contrato_etapas','9','{\"estado\": \"pendiente\"}','{\"estado\": \"entregada\"}','0.0.0.0','2026-12-06 19:11:42'),
('11','3','APROBAR','contrato_etapas','9','{\"estado\": \"entregada\"}','{\"estado\": \"aprobada\", \"contrato_completado\": false}','0.0.0.0','2026-12-06 19:11:42'),
('12','6','ENTREGAR','contrato_etapas','10','{\"estado\": \"pendiente\"}','{\"estado\": \"entregada\"}','0.0.0.0','2026-12-06 19:11:42'),
('13','3','ABRIR','inconformidades','2',NULL,'{\"motivo\": \"calidad\", \"contrato\": 5}','0.0.0.0','2026-12-06 19:11:42'),
('14','1','CANCELAR','contratos','5','{\"estado\": \"en_disputa\"}','{\"estado\": \"cancelado\", \"reembolso\": 400.5}','0.0.0.0','2026-12-06 19:11:42'),
('15','1','RESOLVER','inconformidades','2','{\"estado\": \"abierta\"}','{\"estado\": \"resuelta\", \"decision\": \"a_favor_cliente\"}','0.0.0.0','2026-12-06 19:11:42'),
('16','7','REGISTRO','usuarios','7',NULL,'{\"rol\": \"cliente\", \"correo\": \"prueba_cb4ed9b9@dobleclick.test\"}','::1','2026-12-06 19:12:31'),
('17','9','REGISTRO','usuarios','9',NULL,'{\"rol\": \"cliente\", \"correo\": \"d_f1d1e0@dobleclick.test\"}','::1','2026-12-06 19:12:31'),
('18','2','LOGIN_FALLIDO','usuarios','2',NULL,'{\"correo\": \"carla@dobleclick.test\"}','::1','2026-12-06 19:12:32'),
('19',NULL,'LOGIN_FALLIDO','usuarios',NULL,NULL,'{\"correo\": \"no_existe@dobleclick.test\"}','::1','2026-12-06 19:12:32'),
('20','2','LOGIN','usuarios','2',NULL,NULL,'::1','2026-12-06 19:12:32'),
('21','2','LOGIN','usuarios','2',NULL,NULL,'::1','2026-12-06 19:12:32'),
('22','4','LOGIN','usuarios','4',NULL,NULL,'::1','2026-12-06 19:12:33'),
('23','1','LOGIN','usuarios','1',NULL,NULL,'::1','2026-12-06 19:12:33'),
('24','2','ENVIAR_MENSAJE','mensajes_contrato','1',NULL,'{\"contrato\": 1, \"longitud\": 26}','::1','2026-12-06 19:12:34'),
('25','4','MARCAR_LEIDAS','notificaciones',NULL,NULL,'{\"cantidad\": 1}','::1','2026-12-06 19:12:34'),
('26','4','ACTUALIZAR_DISPONIBILIDAD','disponibilidad_profesional','1',NULL,'{\"horarios\": 1}','::1','2026-12-06 19:12:34'),
('27','4','ACTUALIZAR','perfiles_profesionales','1','{\"titular\": \"Desarrolladora web full stack\"}','{\"titular\": \"Desarrolladora web full stack\", \"habilidades\": 0, \"avatar_actualizado\": true}','::1','2026-12-06 19:12:34'),
('28','2','PAGO_RECHAZADO','cotizaciones','3',NULL,'{\"motivo\": \"tarjeta de prueba rechazada\"}','::1','2026-12-06 19:12:35'),
('29','2','CONTRATAR','contratos','6',NULL,'{\"total\": 600, \"cotizacion\": 3, \"comision_pct\": 12}','::1','2026-12-06 19:12:36'),
('30','1','IMPORTAR_XML','categorias',NULL,NULL,'{\"creadas\": 6, \"omitidas\": 0}','::1','2026-12-06 19:12:37'),
('31','1','EXPORTAR_XML','categorias',NULL,NULL,'{\"bytes\": 2670}','::1','2026-12-06 19:12:37');

DROP TABLE IF EXISTS `calificaciones`;
CREATE TABLE `calificaciones` (
  `id_calificacion` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_contrato` int(10) unsigned NOT NULL,
  `id_autor` int(10) unsigned NOT NULL,
  `id_destinatario` int(10) unsigned NOT NULL,
  `puntuacion` tinyint(3) unsigned NOT NULL,
  `comentario` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_calificacion`),
  UNIQUE KEY `uq_calif_contrato_autor` (`id_contrato`,`id_autor`),
  KEY `idx_calif_destinatario` (`id_destinatario`),
  KEY `fk_calif_autor` (`id_autor`),
  CONSTRAINT `fk_calif_autor` FOREIGN KEY (`id_autor`) REFERENCES `usuarios` (`id_usuario`),
  CONSTRAINT `fk_calif_contrato` FOREIGN KEY (`id_contrato`) REFERENCES `contratos` (`id_contrato`),
  CONSTRAINT `fk_calif_dest` FOREIGN KEY (`id_destinatario`) REFERENCES `usuarios` (`id_usuario`),
  CONSTRAINT `ck_calif_puntuacion` CHECK ((`puntuacion` between 1 and 5))
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `calificaciones` (`id_calificacion`,`id_contrato`,`id_autor`,`id_destinatario`,`puntuacion`,`comentario`,`fecha`) VALUES
('1','2','3','5','5','Excelente trabajo, entendió muy bien la idea de mi cafetería y entregó a tiempo.','2026-11-17 14:21:36'),
('2','2','5','3','5','Cliente claro en sus indicaciones y pago puntual.','2026-11-17 14:21:36');

DROP TABLE IF EXISTS `cancelaciones`;
CREATE TABLE `cancelaciones` (
  `id_cancelacion` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_contrato` int(10) unsigned NOT NULL,
  `id_usuario` int(10) unsigned NOT NULL,
  `motivo` varchar(300) COLLATE utf8mb4_unicode_ci NOT NULL,
  `monto_reembolsado` decimal(10,2) NOT NULL DEFAULT '0.00',
  `fecha_cancelacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_cancelacion`),
  KEY `idx_canc_contrato` (`id_contrato`),
  KEY `fk_canc_usuario` (`id_usuario`),
  CONSTRAINT `fk_canc_contrato` FOREIGN KEY (`id_contrato`) REFERENCES `contratos` (`id_contrato`),
  CONSTRAINT `fk_canc_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cancelaciones` (`id_cancelacion`,`id_contrato`,`id_usuario`,`motivo`,`monto_reembolsado`,`fecha_cancelacion`) VALUES
('1','3','2','Cambié el enfoque del proyecto antes de iniciar.','1500.00','2026-11-10 14:21:36'),
('2','5','1','Resolución de inconformidad #2 a favor del cliente','400.50','2026-12-06 19:11:42');

DROP TABLE IF EXISTS `categorias`;
CREATE TABLE `categorias` (
  `id_categoria` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_padre` int(10) unsigned DEFAULT NULL,
  `nombre` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id_categoria`),
  UNIQUE KEY `uq_categoria_padre_nombre` (`id_padre`,`nombre`),
  CONSTRAINT `fk_categoria_padre` FOREIGN KEY (`id_padre`) REFERENCES `categorias` (`id_categoria`)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `categorias` (`id_categoria`,`id_padre`,`nombre`,`descripcion`,`activo`) VALUES
('1',NULL,'Programación','Desarrollo de software y sitios web','1'),
('2',NULL,'Diseño','Identidad visual, interfaces y gráfico','1'),
('3',NULL,'Soporte técnico','Equipos, redes y software','1'),
('4','1','Desarrollo web','Sitios y aplicaciones web','1'),
('5','4','Sitios web','Sitios institucionales y de contenido','1'),
('6','4','Tiendas en línea','Comercio electrónico','1'),
('7','1','Aplicaciones móviles','Apps para Android y iOS','1'),
('8','1','Automatización de tareas','Scripts y flujos automáticos','1'),
('9','2','Identidad visual','Marca y logotipos','1'),
('10','9','Logotipos','Diseño de logotipos','1'),
('11','2','Diseño de interfaces (UI/UX)','Prototipos y experiencia de usuario','1'),
('12','2','Diseño gráfico','Piezas para redes y medios','1'),
('13','3','Reparación y mantenimiento','Equipos de cómputo','1'),
('14','3','Redes y conectividad','Configuración de redes','1'),
('15','3','Instalación de software','Instalación y configuración','1'),
('16',NULL,'Ciberseguridad','Protección de sistemas y datos','1'),
('17','16','Auditoría de seguridad web','Revisión de vulnerabilidades en sitios propios y autorizados','1'),
('18','16','Capacitación en buenas prácticas',NULL,'1'),
('19',NULL,'Datos y análisis',NULL,'1'),
('20','19','Tableros e informes',NULL,'1'),
('21','19','Limpieza de datos',NULL,'1');

DROP TABLE IF EXISTS `contrato_etapas`;
CREATE TABLE `contrato_etapas` (
  `id_etapa` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_contrato` int(10) unsigned NOT NULL,
  `numero` tinyint(3) unsigned NOT NULL,
  `titulo` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `monto` decimal(10,2) NOT NULL,
  `fecha_limite` date NOT NULL,
  `estado` enum('pendiente','entregada','aprobada','rechazada','en_disputa') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pendiente',
  `enlace_entrega` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_entrega` datetime DEFAULT NULL,
  `fecha_aprobacion` datetime DEFAULT NULL,
  `version` int(10) unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`id_etapa`),
  UNIQUE KEY `uq_etapa_numero` (`id_contrato`,`numero`),
  CONSTRAINT `fk_etapa_contrato` FOREIGN KEY (`id_contrato`) REFERENCES `contratos` (`id_contrato`),
  CONSTRAINT `ck_etapa_monto` CHECK ((`monto` > 0))
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `contrato_etapas` (`id_etapa`,`id_contrato`,`numero`,`titulo`,`monto`,`fecha_limite`,`estado`,`enlace_entrega`,`fecha_entrega`,`fecha_aprobacion`,`version`) VALUES
('1','1','1','Diseño y estructura','1500.00','2026-11-23','aprobada','https://entregas.ejemplo.test/despacho/maqueta','2026-11-20 14:21:36','2026-11-21 14:21:36','0'),
('2','1','2','Desarrollo','1200.00','2026-12-03','entregada','https://entregas.ejemplo.test/despacho/sitio-beta','2026-11-30 14:21:36',NULL,'0'),
('3','1','3','Pruebas y publicación','800.00','2026-12-08','pendiente',NULL,NULL,NULL,'0'),
('4','2','1','Propuestas','500.00','2026-11-11','aprobada','https://entregas.ejemplo.test/cafe/propuestas','2026-11-07 14:21:36','2026-11-08 14:21:36','0'),
('5','2','2','Versión final','1000.00','2026-11-14','aprobada','https://entregas.ejemplo.test/cafe/final','2026-11-15 14:21:36','2026-11-16 14:21:36','0'),
('6','3','1','Logotipo completo','1500.00','2026-11-16','pendiente',NULL,NULL,NULL,'0'),
('9','5','1','Visita y configuración','800.00','2026-12-08','aprobada','https://entregas.test/e1','2026-12-06 19:11:42','2026-12-06 19:11:42','2'),
('10','5','2','Pruebas','400.50','2026-12-09','en_disputa','https://entregas.test/e2','2026-12-06 19:11:42',NULL,'2'),
('11','6','1','Mantenimiento completo','600.00','2026-12-08','pendiente',NULL,NULL,NULL,'0');

DROP TABLE IF EXISTS `contratos`;
CREATE TABLE `contratos` (
  `id_contrato` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_cotizacion` int(10) unsigned NOT NULL,
  `comision_pct` decimal(5,2) NOT NULL DEFAULT '12.00',
  `estado` enum('activo','completado','cancelado','en_disputa') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'activo',
  `fecha_inicio` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_fin` datetime DEFAULT NULL,
  `version` int(10) unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`id_contrato`),
  UNIQUE KEY `uq_contrato_cotizacion` (`id_cotizacion`),
  CONSTRAINT `fk_contrato_cot` FOREIGN KEY (`id_cotizacion`) REFERENCES `cotizaciones` (`id_cotizacion`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `contratos` (`id_contrato`,`id_cotizacion`,`comision_pct`,`estado`,`fecha_inicio`,`fecha_fin`,`version`) VALUES
('1','1','12.00','activo','2026-11-13 14:21:36',NULL,'0'),
('2','2','12.00','completado','2026-11-03 14:21:36','2026-11-16 14:21:36','0'),
('3','4','12.00','cancelado','2026-11-08 14:21:36','2026-11-10 14:21:36','0'),
('5','5','12.00','cancelado','2026-12-06 19:11:42','2026-12-06 19:11:42','2'),
('6','3','12.00','activo','2026-12-06 19:12:35',NULL,'0');

DROP TABLE IF EXISTS `cotizacion_etapas`;
CREATE TABLE `cotizacion_etapas` (
  `id_cot_etapa` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_cotizacion` int(10) unsigned NOT NULL,
  `numero` tinyint(3) unsigned NOT NULL,
  `titulo` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` varchar(300) COLLATE utf8mb4_unicode_ci NOT NULL,
  `monto` decimal(10,2) NOT NULL,
  `dias` smallint(5) unsigned NOT NULL,
  PRIMARY KEY (`id_cot_etapa`),
  UNIQUE KEY `uq_cotetapa_numero` (`id_cotizacion`,`numero`),
  CONSTRAINT `fk_cotetapa_cot` FOREIGN KEY (`id_cotizacion`) REFERENCES `cotizaciones` (`id_cotizacion`) ON DELETE CASCADE,
  CONSTRAINT `ck_cotetapa_monto` CHECK ((`monto` > 0))
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cotizacion_etapas` (`id_cot_etapa`,`id_cotizacion`,`numero`,`titulo`,`descripcion`,`monto`,`dias`) VALUES
('1','1','1','Diseño y estructura','Maqueta y estructura de secciones aprobadas','1500.00','5'),
('2','1','2','Desarrollo','Programación del sitio y formulario de contacto','1200.00','5'),
('3','1','3','Pruebas y publicación','Ajustes finales y puesta en línea','800.00','5'),
('4','2','1','Propuestas','Tres propuestas de logotipo','500.00','3'),
('5','2','2','Versión final','Logotipo final y manual básico','1000.00','4'),
('6','3','1','Mantenimiento completo','Limpieza, revisión y optimización','600.00','2'),
('7','4','1','Logotipo completo','Propuestas, ajustes y entrega final','1500.00','7'),
('8','5','1','Visita y configuración','Instalación del router y Wi-Fi','800.00','2'),
('9','5','2','Pruebas','Verificación de cobertura y seguridad','400.50','1');

DROP TABLE IF EXISTS `cotizaciones`;
CREATE TABLE `cotizaciones` (
  `id_cotizacion` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_solicitud` int(10) unsigned NOT NULL,
  `id_perfil` int(10) unsigned NOT NULL,
  `vigencia_hasta` date NOT NULL,
  `notas` text COLLATE utf8mb4_unicode_ci,
  `estado` enum('enviada','aceptada','rechazada','vencida') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'enviada',
  `fecha_envio` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_cotizacion`),
  UNIQUE KEY `uq_cot_solicitud_perfil` (`id_solicitud`,`id_perfil`),
  KEY `idx_cot_perfil` (`id_perfil`),
  CONSTRAINT `fk_cot_perfil` FOREIGN KEY (`id_perfil`) REFERENCES `perfiles_profesionales` (`id_perfil`),
  CONSTRAINT `fk_cot_solicitud` FOREIGN KEY (`id_solicitud`) REFERENCES `solicitudes_cotizacion` (`id_solicitud`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cotizaciones` (`id_cotizacion`,`id_solicitud`,`id_perfil`,`vigencia_hasta`,`notas`,`estado`,`fecha_envio`) VALUES
('1','1','1','2026-12-06','Incluye capacitación breve para actualizar contenido.','aceptada','2026-11-12 14:21:36'),
('2','2','2','2026-12-06','Se entregan archivos vectoriales y en PNG.','aceptada','2026-11-02 14:21:36'),
('3','3','3','2026-12-08','Incluye revisión de ventilación y pasta térmica.','aceptada','2026-11-30 14:21:36'),
('4','5','2','2026-12-06','Dos propuestas iniciales.','aceptada','2026-11-07 14:21:36'),
('5','4','3','2026-12-11','Prueba','aceptada','2026-12-06 19:11:42');

DROP TABLE IF EXISTS `disponibilidad_profesional`;
CREATE TABLE `disponibilidad_profesional` (
  `id_disponibilidad` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_perfil` int(10) unsigned NOT NULL,
  `dia_semana` tinyint(3) unsigned NOT NULL,
  `hora_inicio` time NOT NULL,
  `hora_fin` time NOT NULL,
  PRIMARY KEY (`id_disponibilidad`),
  UNIQUE KEY `uq_disponibilidad_dia` (`id_perfil`,`dia_semana`),
  CONSTRAINT `fk_disponibilidad_perfil` FOREIGN KEY (`id_perfil`) REFERENCES `perfiles_profesionales` (`id_perfil`) ON DELETE CASCADE,
  CONSTRAINT `ck_disponibilidad_dia` CHECK ((`dia_semana` between 0 and 6)),
  CONSTRAINT `ck_disponibilidad_horas` CHECK ((`hora_inicio` < `hora_fin`))
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `disponibilidad_profesional` (`id_disponibilidad`,`id_perfil`,`dia_semana`,`hora_inicio`,`hora_fin`) VALUES
('1','1','1','09:00:00','17:00:00');

DROP TABLE IF EXISTS `habilidades`;
CREATE TABLE `habilidades` (
  `id_habilidad` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id_habilidad`),
  UNIQUE KEY `uq_habilidad_nombre` (`nombre`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `habilidades` (`id_habilidad`,`nombre`) VALUES
('8','Adobe Illustrator'),
('5','Bootstrap'),
('7','Figma'),
('3','HTML y CSS'),
('4','JavaScript'),
('11','Mantenimiento de hardware'),
('2','MySQL'),
('1','PHP'),
('6','Python'),
('9','Redes y cableado'),
('12','Seguridad informática'),
('10','Windows y Linux');

DROP TABLE IF EXISTS `inconformidades`;
CREATE TABLE `inconformidades` (
  `id_inconformidad` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_contrato` int(10) unsigned NOT NULL,
  `id_etapa` int(10) unsigned DEFAULT NULL,
  `id_reclamante` int(10) unsigned NOT NULL,
  `motivo` enum('incumplimiento','calidad','retraso','cobro','otro') COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `estado` enum('abierta','en_revision','resuelta','rechazada') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'abierta',
  `decision` enum('a_favor_cliente','a_favor_profesional','acuerdo_parcial') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `resolucion` text COLLATE utf8mb4_unicode_ci,
  `id_admin` int(10) unsigned DEFAULT NULL,
  `fecha_apertura` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_resolucion` datetime DEFAULT NULL,
  PRIMARY KEY (`id_inconformidad`),
  KEY `idx_inc_contrato` (`id_contrato`),
  KEY `fk_inc_etapa` (`id_etapa`),
  KEY `fk_inc_reclamante` (`id_reclamante`),
  KEY `fk_inc_admin` (`id_admin`),
  CONSTRAINT `fk_inc_admin` FOREIGN KEY (`id_admin`) REFERENCES `usuarios` (`id_usuario`),
  CONSTRAINT `fk_inc_contrato` FOREIGN KEY (`id_contrato`) REFERENCES `contratos` (`id_contrato`),
  CONSTRAINT `fk_inc_etapa` FOREIGN KEY (`id_etapa`) REFERENCES `contrato_etapas` (`id_etapa`),
  CONSTRAINT `fk_inc_reclamante` FOREIGN KEY (`id_reclamante`) REFERENCES `usuarios` (`id_usuario`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `inconformidades` (`id_inconformidad`,`id_contrato`,`id_etapa`,`id_reclamante`,`motivo`,`descripcion`,`estado`,`decision`,`resolucion`,`id_admin`,`fecha_apertura`,`fecha_resolucion`) VALUES
('1','2','4','3','retraso','La primera entrega llegó un día después de la fecha acordada, solicito que se registre.','resuelta','acuerdo_parcial','Se registró el retraso y ambas partes acordaron continuar sin ajuste de precio.','1','2026-11-05 14:21:36','2026-11-06 14:21:36'),
('2','5','10','3','calidad','La entrega no cumple con lo acordado en la cotización original.','resuelta','a_favor_cliente','Se revisó la entrega y no cumple con el alcance pactado; se reembolsa lo retenido.','1','2026-12-06 19:11:42','2026-12-06 19:11:42');

DROP TABLE IF EXISTS `mensajes_contrato`;
CREATE TABLE `mensajes_contrato` (
  `id_mensaje` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_contrato` int(10) unsigned NOT NULL,
  `id_usuario` int(10) unsigned NOT NULL,
  `mensaje` varchar(2000) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_mensaje`),
  KEY `idx_mensaje_contrato_fecha` (`id_contrato`,`fecha`),
  KEY `fk_mensaje_usuario` (`id_usuario`),
  CONSTRAINT `fk_mensaje_contrato` FOREIGN KEY (`id_contrato`) REFERENCES `contratos` (`id_contrato`),
  CONSTRAINT `fk_mensaje_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `mensajes_contrato` (`id_mensaje`,`id_contrato`,`id_usuario`,`mensaje`,`fecha`) VALUES
('1','1','2','Mensaje de prueba 22418f00','2026-12-06 19:12:34');

DROP TABLE IF EXISTS `notificaciones`;
CREATE TABLE `notificaciones` (
  `id_notificacion` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_usuario` int(10) unsigned NOT NULL,
  `titulo` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mensaje` varchar(300) COLLATE utf8mb4_unicode_ci NOT NULL,
  `enlace` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `leida_en` datetime DEFAULT NULL,
  `fecha` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_notificacion`),
  KEY `idx_notificacion_usuario_fecha` (`id_usuario`,`fecha`),
  KEY `idx_notificacion_no_leida` (`id_usuario`,`leida_en`,`fecha`),
  CONSTRAINT `fk_notificacion_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `notificaciones` (`id_notificacion`,`id_usuario`,`titulo`,`mensaje`,`enlace`,`leida_en`,`fecha`) VALUES
('1','3','Recibiste una cotización','Un profesional respondió a tu solicitud.','cliente/solicitudes.php',NULL,'2026-12-06 19:11:42'),
('2','6','Cotización aceptada','El cliente aceptó tu cotización y se creó el contrato.','contrato.php?id=5',NULL,'2026-12-06 19:11:42'),
('3','3','Nueva entrega de etapa','El profesional entregó una etapa para revisión.','contrato.php?id=5',NULL,'2026-12-06 19:11:42'),
('4','6','Etapa aprobada','El cliente aprobó una etapa y liberó el pago.','contrato.php?id=5',NULL,'2026-12-06 19:11:42'),
('5','3','Nueva entrega de etapa','El profesional entregó una etapa para revisión.','contrato.php?id=5',NULL,'2026-12-06 19:11:42'),
('6','6','Inconformidad registrada','Se abrió una inconformidad para este contrato.','contrato.php?id=5',NULL,'2026-12-06 19:11:42'),
('7','1','Inconformidad por revisar','Se abrió una inconformidad que requiere revisión.','admin/inconformidades.php',NULL,'2026-12-06 19:11:42'),
('8','3','Contrato cancelado','El contrato se canceló. Consulta el detalle para revisar el historial y el reembolso simulado.','contrato.php?id=5',NULL,'2026-12-06 19:11:42'),
('9','6','Contrato cancelado','El contrato se canceló. Consulta el detalle para revisar el historial y el reembolso simulado.','contrato.php?id=5',NULL,'2026-12-06 19:11:42'),
('10','3','Inconformidad resuelta','El administrador publicó una resolución para el contrato.','contrato.php?id=5',NULL,'2026-12-06 19:11:42'),
('11','6','Inconformidad resuelta','El administrador publicó una resolución para el contrato.','contrato.php?id=5',NULL,'2026-12-06 19:11:42'),
('12','4','Nuevo mensaje en un contrato','Tu contraparte envió un mensaje.','contrato.php?id=1','2026-12-06 19:12:34','2026-12-06 19:12:34'),
('13','6','Cotización aceptada','El cliente aceptó tu cotización y se creó el contrato.','contrato.php?id=6',NULL,'2026-12-06 19:12:36');

DROP TABLE IF EXISTS `pagos`;
CREATE TABLE `pagos` (
  `id_pago` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_contrato` int(10) unsigned NOT NULL,
  `id_etapa` int(10) unsigned DEFAULT NULL,
  `tipo` enum('retencion','liberacion','reembolso') COLLATE utf8mb4_unicode_ci NOT NULL,
  `monto` decimal(10,2) NOT NULL,
  `comision` decimal(10,2) NOT NULL DEFAULT '0.00',
  `tarjeta_ultimos4` char(4) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado` enum('aprobado','rechazado','revertido') COLLATE utf8mb4_unicode_ci NOT NULL,
  `referencia` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha_pago` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_pago`),
  UNIQUE KEY `uq_pago_referencia` (`referencia`),
  UNIQUE KEY `uq_pago_etapa_tipo` (`id_etapa`,`tipo`),
  KEY `idx_pago_contrato` (`id_contrato`),
  CONSTRAINT `fk_pago_contrato` FOREIGN KEY (`id_contrato`) REFERENCES `contratos` (`id_contrato`),
  CONSTRAINT `fk_pago_etapa` FOREIGN KEY (`id_etapa`) REFERENCES `contrato_etapas` (`id_etapa`),
  CONSTRAINT `ck_pago_monto` CHECK ((`monto` > 0))
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `pagos` (`id_pago`,`id_contrato`,`id_etapa`,`tipo`,`monto`,`comision`,`tarjeta_ultimos4`,`estado`,`referencia`,`fecha_pago`) VALUES
('1','1',NULL,'retencion','3500.00','0.00','4242','aprobado','PAY-DEMO0001','2026-11-13 14:21:36'),
('2','1','1','liberacion','1500.00','180.00',NULL,'aprobado','PAY-DEMO0002','2026-11-21 14:21:36'),
('3','2',NULL,'retencion','1500.00','0.00','4242','aprobado','PAY-DEMO0003','2026-11-03 14:21:36'),
('4','2','4','liberacion','500.00','60.00',NULL,'aprobado','PAY-DEMO0004','2026-11-08 14:21:36'),
('5','2','5','liberacion','1000.00','120.00',NULL,'aprobado','PAY-DEMO0005','2026-11-16 14:21:36'),
('6','3',NULL,'retencion','1500.00','0.00','4242','aprobado','PAY-DEMO0006','2026-11-08 14:21:36'),
('7','3',NULL,'reembolso','1500.00','0.00','4242','aprobado','PAY-DEMO0007','2026-11-10 14:21:36'),
('8','5',NULL,'retencion','1200.50','0.00','4242','aprobado','PAY-F2381074C5D5','2026-12-06 19:11:42'),
('9','5','9','liberacion','800.00','96.00',NULL,'aprobado','PAY-98CD4EF1E210','2026-12-06 19:11:42'),
('10','5',NULL,'reembolso','400.50','0.00','4242','aprobado','PAY-30E603490648','2026-12-06 19:11:42'),
('11','6',NULL,'retencion','600.00','0.00','4242','aprobado','PAY-BF06736ACD1F','2026-12-06 19:12:36');

DROP TABLE IF EXISTS `perfil_habilidades`;
CREATE TABLE `perfil_habilidades` (
  `id_perfil` int(10) unsigned NOT NULL,
  `id_habilidad` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id_perfil`,`id_habilidad`),
  KEY `fk_ph_habilidad` (`id_habilidad`),
  CONSTRAINT `fk_ph_habilidad` FOREIGN KEY (`id_habilidad`) REFERENCES `habilidades` (`id_habilidad`) ON DELETE CASCADE,
  CONSTRAINT `fk_ph_perfil` FOREIGN KEY (`id_perfil`) REFERENCES `perfiles_profesionales` (`id_perfil`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `perfil_habilidades` (`id_perfil`,`id_habilidad`) VALUES
('2','3'),
('2','7'),
('2','8'),
('3','9'),
('3','10'),
('3','11'),
('3','12');

DROP TABLE IF EXISTS `perfiles_profesionales`;
CREATE TABLE `perfiles_profesionales` (
  `id_perfil` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_usuario` int(10) unsigned NOT NULL,
  `titular` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `biografia` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `anios_experiencia` tinyint(3) unsigned NOT NULL DEFAULT '0',
  `portafolio_url` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `avatar_archivo` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `verificado` tinyint(1) NOT NULL DEFAULT '0',
  `destacado` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id_perfil`),
  UNIQUE KEY `uq_perfil_usuario` (`id_usuario`),
  CONSTRAINT `fk_perfil_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `perfiles_profesionales` (`id_perfil`,`id_usuario`,`titular`,`biografia`,`anios_experiencia`,`portafolio_url`,`avatar_archivo`,`verificado`,`destacado`) VALUES
('1','4','Desarrolladora web full stack','Desarrollo sitios y sistemas web con PHP, MySQL y Bootstrap. He trabajado con pequeños negocios y emprendedores en México, cuidando la seguridad y el diseño responsivo.','6','https://portafolio.ejemplo.test/ana','06a6d2bb592ccfe589c59e8faf6b0e16.png','1','1'),
('2','5','Diseñador gráfico y de interfaces','Creo identidades visuales y prototipos de interfaces claros y funcionales. Me enfoco en marcas pequeñas que quieren verse profesionales.','4','https://portafolio.ejemplo.test/diego',NULL,'1','0'),
('3','6','Técnica en soporte y redes','Brindo mantenimiento de equipos, configuración de redes y asesoría de software para hogares y oficinas pequeñas.','8',NULL,NULL,'0','0');

DROP TABLE IF EXISTS `roles`;
CREATE TABLE `roles` (
  `id_rol` tinyint(3) unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id_rol`),
  UNIQUE KEY `uq_roles_nombre` (`nombre`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `roles` (`id_rol`,`nombre`,`descripcion`) VALUES
('1','cliente','Busca, cotiza, contrata y califica servicios'),
('2','profesional','Publica servicios, cotiza y entrega por etapas'),
('3','administrador','Gestiona usuarios, resuelve inconformidades y consulta reportes');

DROP TABLE IF EXISTS `servicios`;
CREATE TABLE `servicios` (
  `id_servicio` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_perfil` int(10) unsigned NOT NULL,
  `id_categoria` int(10) unsigned NOT NULL,
  `titulo` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `precio_base` decimal(10,2) NOT NULL,
  `dias_estimados` smallint(5) unsigned NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `fecha_publicacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_servicio`),
  KEY `idx_servicios_perfil` (`id_perfil`),
  KEY `idx_servicios_categoria` (`id_categoria`),
  CONSTRAINT `fk_servicios_categoria` FOREIGN KEY (`id_categoria`) REFERENCES `categorias` (`id_categoria`),
  CONSTRAINT `fk_servicios_perfil` FOREIGN KEY (`id_perfil`) REFERENCES `perfiles_profesionales` (`id_perfil`),
  CONSTRAINT `ck_servicios_precio` CHECK ((`precio_base` > 0))
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `servicios` (`id_servicio`,`id_perfil`,`id_categoria`,`titulo`,`descripcion`,`precio_base`,`dias_estimados`,`activo`,`fecha_publicacion`) VALUES
('1','1','5','Sitio web corporativo en PHP y MySQL','Sitio institucional dinámico con panel de administración, formulario de contacto y diseño responsivo.','3500.00','15','1','2026-10-22 14:21:36'),
('2','1','6','Tienda en línea con carrito de compras','Catálogo, carrito, pago simulado o integración y panel de pedidos.','8500.00','30','1','2026-10-23 14:21:36'),
('3','1','8','Automatización de tareas con scripts','Automatización de reportes y procesos repetitivos con Python o PHP.','1800.00','7','1','2026-10-24 14:21:36'),
('4','2','10','Logotipo y manual básico de marca','Propuesta de logotipo, paleta de colores, tipografías y archivos finales.','1500.00','7','1','2026-10-25 14:21:36'),
('5','2','11','Diseño UI/UX de aplicación','Prototipo navegable en Figma con flujos principales y guía de estilo.','4200.00','14','1','2026-10-26 14:21:36'),
('6','3','13','Mantenimiento preventivo de laptop','Limpieza, revisión de componentes, actualización y optimización del sistema.','600.00','2','1','2026-10-27 14:21:36'),
('7','3','14','Configuración de red para oficina','Instalación y configuración de router, Wi-Fi y segmentación básica.','1200.00','3','1','2026-10-28 14:21:36'),
('8','3','15','Instalación y configuración de software','Instalación de sistema operativo, paquetería y respaldo inicial.','450.00','1','1','2026-10-29 14:21:36');

DROP TABLE IF EXISTS `solicitudes_cotizacion`;
CREATE TABLE `solicitudes_cotizacion` (
  `id_solicitud` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_cliente` int(10) unsigned NOT NULL,
  `id_servicio` int(10) unsigned NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `presupuesto_estimado` decimal(10,2) DEFAULT NULL,
  `estado` enum('abierta','cotizada','cerrada','cancelada') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'abierta',
  `fecha_solicitud` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_solicitud`),
  KEY `idx_sol_cliente` (`id_cliente`),
  KEY `idx_sol_servicio` (`id_servicio`),
  CONSTRAINT `fk_sol_cliente` FOREIGN KEY (`id_cliente`) REFERENCES `usuarios` (`id_usuario`),
  CONSTRAINT `fk_sol_servicio` FOREIGN KEY (`id_servicio`) REFERENCES `servicios` (`id_servicio`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `solicitudes_cotizacion` (`id_solicitud`,`id_cliente`,`id_servicio`,`descripcion`,`presupuesto_estimado`,`estado`,`fecha_solicitud`) VALUES
('1','2','1','Necesito un sitio web para mi despacho contable con secciones de servicios, equipo y contacto.','4000.00','cerrada','2026-11-11 14:21:36'),
('2','3','4','Quiero un logotipo para mi cafetería de especialidad.','1800.00','cerrada','2026-11-01 14:21:36'),
('3','2','6','Mi laptop está lenta y se calienta; requiero mantenimiento.','700.00','cerrada','2026-11-29 14:21:36'),
('4','3','7','Necesito configurar la red de mi oficina de 6 personas.','1500.00','cerrada','2026-11-30 14:21:36'),
('5','2','4','Logotipo para un proyecto de ropa deportiva.','1500.00','cerrada','2026-11-06 14:21:36');

DROP TABLE IF EXISTS `solicitudes_unicas`;
CREATE TABLE `solicitudes_unicas` (
  `id_uid` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uid` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_usuario` int(10) unsigned DEFAULT NULL,
  `operacion` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_uid`),
  UNIQUE KEY `uq_uid` (`uid`),
  KEY `fk_uid_usuario` (`id_usuario`),
  CONSTRAINT `fk_uid_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `solicitudes_unicas` (`id_uid`,`uid`,`id_usuario`,`operacion`,`fecha`) VALUES
('1','d7f9294c-d0b4-4253-96f1-933c0630b5a5','6','cotizar','2026-12-06 19:11:42'),
('5','70108c4b-f3e4-4690-99a4-3d3f3db3c9d3','3','contratar','2026-12-06 19:11:42'),
('6','086f63ee-40d8-4c36-b276-10af80fd5dd1','6','entregar_etapa','2026-12-06 19:11:42'),
('7','2ed8cd04-e303-4263-be69-6efe17b1f4c3','3','aprobar_etapa','2026-12-06 19:11:42'),
('8','ee75e2ec-bd1d-4616-b9c6-67584489ed17','6','entregar_etapa','2026-12-06 19:11:42'),
('9','d0a742bd-8c28-4599-b527-d44dbf1e6b79','3','inconformidad','2026-12-06 19:11:42'),
('11','104894f6-c323-44ef-9e72-a4222dc8adca',NULL,'registro','2026-12-06 19:12:31'),
('13','d9c13fcb-3bd8-4104-9409-2fca827c4905',NULL,'registro','2026-12-06 19:12:31'),
('15','3186a52e-7a78-461a-b432-bf0105972acc','2','mensaje_contrato','2026-12-06 19:12:34'),
('16','8bdd7ce6-78ec-443c-a650-81490f26acd5','2','contratar','2026-12-06 19:12:35'),
('17','2750f08a-9349-4a2b-961c-1608fab8125a','1','importar_xml','2026-12-06 19:12:37');

DROP TABLE IF EXISTS `tokens_recuperacion`;
CREATE TABLE `tokens_recuperacion` (
  `id_token` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_usuario` int(10) unsigned NOT NULL,
  `token_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `vence_en` datetime NOT NULL,
  `usado_en` datetime DEFAULT NULL,
  `creado_en` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_token`),
  UNIQUE KEY `uq_token_hash` (`token_hash`),
  KEY `idx_token_usuario_vence` (`id_usuario`,`vence_en`,`usado_en`),
  CONSTRAINT `fk_token_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `usuarios`;
CREATE TABLE `usuarios` (
  `id_usuario` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_rol` tinyint(3) unsigned NOT NULL,
  `nombre` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `apellidos` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `correo` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `telefono` varchar(15) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado` enum('activo','suspendido','baja') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'activo',
  `fecha_registro` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ultimo_acceso` datetime DEFAULT NULL,
  PRIMARY KEY (`id_usuario`),
  UNIQUE KEY `uq_usuarios_correo` (`correo`),
  KEY `idx_usuarios_rol` (`id_rol`),
  CONSTRAINT `fk_usuarios_rol` FOREIGN KEY (`id_rol`) REFERENCES `roles` (`id_rol`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `usuarios` (`id_usuario`,`id_rol`,`nombre`,`apellidos`,`correo`,`password_hash`,`telefono`,`estado`,`fecha_registro`,`ultimo_acceso`) VALUES
('1','3','Admin','DobleClick','admin@dobleclick.test','$2y$10$qDNC3JuQPYoeG4xYZ7rt7ejdX.qMIdXyLJnhFA/zyK6EQmrAdGWR2','5500000001','activo','2026-10-02 14:21:35','2026-12-06 19:12:33'),
('2','1','Carla','Méndez Soto','carla@dobleclick.test','$2y$10$Ls0ddlW6PTYPUhbQdouDpus9M6MI1TLkbe0P.lRhrDgTciQGJMUZa','5500000002','activo','2026-10-12 14:21:35','2026-12-06 19:12:32'),
('3','1','Luis','Ortega Pérez','luis@dobleclick.test','$2y$10$Ls0ddlW6PTYPUhbQdouDpus9M6MI1TLkbe0P.lRhrDgTciQGJMUZa','5500000003','activo','2026-10-14 14:21:35',NULL),
('4','2','Ana','Ruiz Campos','ana@dobleclick.test','$2y$10$Ls0ddlW6PTYPUhbQdouDpus9M6MI1TLkbe0P.lRhrDgTciQGJMUZa','5500000004','activo','2026-10-07 14:21:35','2026-12-06 19:12:33'),
('5','2','Diego','Vargas León','diego@dobleclick.test','$2y$10$Ls0ddlW6PTYPUhbQdouDpus9M6MI1TLkbe0P.lRhrDgTciQGJMUZa','5500000005','activo','2026-10-08 14:21:35',NULL),
('6','2','Sofía','Herrera Díaz','sofia@dobleclick.test','$2y$10$Ls0ddlW6PTYPUhbQdouDpus9M6MI1TLkbe0P.lRhrDgTciQGJMUZa','5500000006','activo','2026-10-10 14:21:35',NULL),
('7','1','Prueba','Automática','prueba_cb4ed9b9@dobleclick.test','$2y$10$.LicXnId4CVwap6VeXXAo.Uuk8bUw/ySRWjvz6Dpr4CBjGy5IX6vK','5512345678','activo','2026-12-06 19:12:31',NULL),
('9','1','Prueba','Automática','d_f1d1e0@dobleclick.test','$2y$10$eW.8ZlEtUXrgzJixpDjzweeC0NJBbxF7SHV97SZvDsvb4ITYU8BS2','5512345678','activo','2026-12-06 19:12:31',NULL);

DROP VIEW IF EXISTS `v_contratos`;
CREATE VIEW `v_contratos` AS select `c`.`id_contrato` AS `id_contrato`,`c`.`id_cotizacion` AS `id_cotizacion`,`c`.`comision_pct` AS `comision_pct`,`c`.`estado` AS `estado`,`c`.`fecha_inicio` AS `fecha_inicio`,`c`.`fecha_fin` AS `fecha_fin`,`c`.`version` AS `version`,`s`.`id_cliente` AS `id_cliente`,`uc`.`nombre` AS `cliente_nombre`,`uc`.`apellidos` AS `cliente_apellidos`,`p`.`id_perfil` AS `id_perfil`,`p`.`id_usuario` AS `id_usuario_prof`,`up`.`nombre` AS `prof_nombre`,`up`.`apellidos` AS `prof_apellidos`,`sv`.`id_servicio` AS `id_servicio`,`sv`.`titulo` AS `servicio`,(select sum(`e`.`monto`) from `contrato_etapas` `e` where (`e`.`id_contrato` = `c`.`id_contrato`)) AS `monto_total` from ((((((`contratos` `c` join `cotizaciones` `q` on((`q`.`id_cotizacion` = `c`.`id_cotizacion`))) join `solicitudes_cotizacion` `s` on((`s`.`id_solicitud` = `q`.`id_solicitud`))) join `servicios` `sv` on((`sv`.`id_servicio` = `s`.`id_servicio`))) join `perfiles_profesionales` `p` on((`p`.`id_perfil` = `q`.`id_perfil`))) join `usuarios` `uc` on((`uc`.`id_usuario` = `s`.`id_cliente`))) join `usuarios` `up` on((`up`.`id_usuario` = `p`.`id_usuario`)));

SET FOREIGN_KEY_CHECKS = 1;
