-- Respaldo de DobleClick.exe
-- Base: dobleclick
-- Fecha: 2026-12-06 19:56:53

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
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `bitacora` (`id_bitacora`,`id_usuario`,`accion`,`tabla_afectada`,`id_registro`,`datos_anteriores`,`datos_nuevos`,`ip`,`fecha`) VALUES
('1','2','LOGIN','usuarios','2',NULL,NULL,'127.0.0.1','2026-11-16 19:56:47'),
('2','4','CREAR','cotizaciones','1',NULL,'{\"estado\": \"enviada\"}','127.0.0.1','2026-11-17 19:56:47'),
('3','2','CONTRATAR','contratos','1',NULL,'{\"estado\": \"activo\"}','127.0.0.1','2026-11-18 19:56:47'),
('4','1','RESOLVER','inconformidades','1','{\"estado\": \"abierta\"}','{\"estado\": \"resuelta\"}','127.0.0.1','2026-11-11 19:56:47'),
('5','7','REGISTRO','usuarios','7',NULL,'{\"rol\": \"cliente\", \"correo\": \"prueba_8ad79fc3@dobleclick.test\"}','::1','2026-12-06 19:56:48'),
('6','9','REGISTRO','usuarios','9',NULL,'{\"rol\": \"cliente\", \"correo\": \"d_ff2e6d@dobleclick.test\"}','::1','2026-12-06 19:56:48'),
('7','2','LOGIN_FALLIDO','usuarios','2',NULL,'{\"correo\": \"carla@dobleclick.test\"}','::1','2026-12-06 19:56:48'),
('8',NULL,'LOGIN_FALLIDO','usuarios',NULL,NULL,'{\"correo\": \"no_existe@dobleclick.test\"}','::1','2026-12-06 19:56:49'),
('9','2','LOGIN','usuarios','2',NULL,NULL,'::1','2026-12-06 19:56:49'),
('10','2','LOGIN','usuarios','2',NULL,NULL,'::1','2026-12-06 19:56:49'),
('11','4','LOGIN','usuarios','4',NULL,NULL,'::1','2026-12-06 19:56:49'),
('12','1','LOGIN','usuarios','1',NULL,NULL,'::1','2026-12-06 19:56:50'),
('13','2','ENVIAR_MENSAJE','mensajes_contrato','3',NULL,'{\"contrato\": 1, \"longitud\": 26}','::1','2026-12-06 19:56:51'),
('14','4','MARCAR_LEIDAS','notificaciones',NULL,NULL,'{\"cantidad\": 2}','::1','2026-12-06 19:56:51'),
('15','4','ACTUALIZAR_DISPONIBILIDAD','disponibilidad_profesional','1',NULL,'{\"horarios\": 1}','::1','2026-12-06 19:56:51'),
('16','4','ACTUALIZAR','perfiles_profesionales','1','{\"titular\": \"Desarrolladora web full stack\"}','{\"titular\": \"Desarrolladora web full stack\", \"habilidades\": 0, \"avatar_actualizado\": true}','::1','2026-12-06 19:56:51'),
('17','2','ACTUALIZAR_AVATAR','usuarios','2',NULL,'{\"avatar\": \"7c3a63dc096da591c5fd3617bd8ef396.png\"}','::1','2026-12-06 19:56:51'),
('18','2','ELIMINAR_AVATAR','usuarios','2','{\"avatar\": \"7c3a63dc096da591c5fd3617bd8ef396.png\"}',NULL,'::1','2026-12-06 19:56:51'),
('19','2','DESCARGAR_PDF','documentos','15',NULL,'{\"tipo\": \"cancelacion\", \"folio\": \"DC-CANC-20261206-86C374\"}','::1','2026-12-06 19:56:52'),
('20','1','DESCARGAR_PDF','documentos','16',NULL,'{\"tipo\": \"inconformidad\", \"folio\": \"DC-INC-20261206-276A0F\"}','::1','2026-12-06 19:56:52'),
('21','2','PAGO_RECHAZADO','cotizaciones','3',NULL,'{\"motivo\": \"tarjeta de prueba rechazada\"}','::1','2026-12-06 19:56:52'),
('22','2','CONTRATAR','contratos','4',NULL,'{\"total\": 600, \"cotizacion\": 3, \"comision_pct\": 12}','::1','2026-12-06 19:56:52'),
('23','1','IMPORTAR_XML','categorias',NULL,NULL,'{\"creadas\": 6, \"omitidas\": 0}','::1','2026-12-06 19:56:52'),
('24','1','EXPORTAR_XML','categorias',NULL,NULL,'{\"bytes\": 2670}','::1','2026-12-06 19:56:52');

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
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `calificaciones` (`id_calificacion`,`id_contrato`,`id_autor`,`id_destinatario`,`puntuacion`,`comentario`,`fecha`) VALUES
('1','2','3','5','5','Excelente trabajo, entendió muy bien la idea de mi cafetería y entregó a tiempo.','2026-11-22 19:56:47'),
('2','2','5','3','5','Cliente claro en sus indicaciones y pago puntual.','2026-11-22 19:56:47');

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
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cancelaciones` (`id_cancelacion`,`id_contrato`,`id_usuario`,`motivo`,`monto_reembolsado`,`fecha_cancelacion`) VALUES
('1','3','2','Cambié el enfoque del proyecto antes de iniciar.','1500.00','2026-11-15 19:56:47');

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
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `contrato_etapas` (`id_etapa`,`id_contrato`,`numero`,`titulo`,`monto`,`fecha_limite`,`estado`,`enlace_entrega`,`fecha_entrega`,`fecha_aprobacion`,`version`) VALUES
('1','1','1','Diseño y estructura','1500.00','2026-11-28','aprobada','https://entregas.ejemplo.test/despacho/maqueta','2026-11-25 19:56:47','2026-11-26 19:56:47','0'),
('2','1','2','Desarrollo','1200.00','2026-12-08','entregada','https://entregas.ejemplo.test/despacho/sitio-beta','2026-12-05 19:56:47',NULL,'0'),
('3','1','3','Pruebas y publicación','800.00','2026-12-13','pendiente',NULL,NULL,NULL,'0'),
('4','2','1','Propuestas','500.00','2026-11-16','aprobada','https://entregas.ejemplo.test/cafe/propuestas','2026-11-12 19:56:47','2026-11-13 19:56:47','0'),
('5','2','2','Versión final','1000.00','2026-11-19','aprobada','https://entregas.ejemplo.test/cafe/final','2026-11-20 19:56:47','2026-11-21 19:56:47','0'),
('6','3','1','Logotipo completo','1500.00','2026-11-21','pendiente',NULL,NULL,NULL,'0'),
('7','4','1','Mantenimiento completo','600.00','2026-12-08','pendiente',NULL,NULL,NULL,'0');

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
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `contratos` (`id_contrato`,`id_cotizacion`,`comision_pct`,`estado`,`fecha_inicio`,`fecha_fin`,`version`) VALUES
('1','1','12.00','activo','2026-11-18 19:56:47',NULL,'0'),
('2','2','12.00','completado','2026-11-08 19:56:47','2026-11-21 19:56:47','0'),
('3','4','12.00','cancelado','2026-11-13 19:56:47','2026-11-15 19:56:47','0'),
('4','3','12.00','activo','2026-12-06 19:56:52',NULL,'0');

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
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cotizacion_etapas` (`id_cot_etapa`,`id_cotizacion`,`numero`,`titulo`,`descripcion`,`monto`,`dias`) VALUES
('1','1','1','Diseño y estructura','Maqueta y estructura de secciones aprobadas','1500.00','5'),
('2','1','2','Desarrollo','Programación del sitio y formulario de contacto','1200.00','5'),
('3','1','3','Pruebas y publicación','Ajustes finales y puesta en línea','800.00','5'),
('4','2','1','Propuestas','Tres propuestas de logotipo','500.00','3'),
('5','2','2','Versión final','Logotipo final y manual básico','1000.00','4'),
('6','3','1','Mantenimiento completo','Limpieza, revisión y optimización','600.00','2'),
('7','4','1','Logotipo completo','Propuestas, ajustes y entrega final','1500.00','7');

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
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cotizaciones` (`id_cotizacion`,`id_solicitud`,`id_perfil`,`vigencia_hasta`,`notas`,`estado`,`fecha_envio`) VALUES
('1','1','1','2026-12-11','Incluye capacitación breve para actualizar contenido.','aceptada','2026-11-17 19:56:47'),
('2','2','2','2026-12-11','Se entregan archivos vectoriales y en PNG.','aceptada','2026-11-07 19:56:47'),
('3','3','3','2026-12-13','Incluye revisión de ventilación y pasta térmica.','aceptada','2026-12-05 19:56:47'),
('4','5','2','2026-12-11','Dos propuestas iniciales.','aceptada','2026-11-12 19:56:47');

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
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `disponibilidad_profesional` (`id_disponibilidad`,`id_perfil`,`dia_semana`,`hora_inicio`,`hora_fin`) VALUES
('6','2','1','10:00:00','18:00:00'),
('7','2','2','10:00:00','18:00:00'),
('8','2','3','10:00:00','18:00:00'),
('9','2','4','10:00:00','18:00:00'),
('10','2','5','10:00:00','16:00:00'),
('11','1','1','09:00:00','17:00:00');

DROP TABLE IF EXISTS `documentos`;
CREATE TABLE `documentos` (
  `id_documento` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `folio` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipo` enum('presupuesto','orden_servicio','comprobante_retencion','comprobante_liberacion','comprobante_reembolso','cancelacion','inconformidad') COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_cliente` int(10) unsigned DEFAULT NULL,
  `id_profesional` int(10) unsigned DEFAULT NULL,
  `id_cotizacion` int(10) unsigned DEFAULT NULL,
  `id_contrato` int(10) unsigned DEFAULT NULL,
  `id_pago` int(10) unsigned DEFAULT NULL,
  `id_cancelacion` int(10) unsigned DEFAULT NULL,
  `id_inconformidad` int(10) unsigned DEFAULT NULL,
  `creado_en` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_documento`),
  UNIQUE KEY `uq_doc_folio` (`folio`),
  UNIQUE KEY `uq_doc_tipo_cot` (`tipo`,`id_cotizacion`),
  UNIQUE KEY `uq_doc_tipo_pago` (`tipo`,`id_pago`),
  UNIQUE KEY `uq_doc_tipo_canc` (`tipo`,`id_cancelacion`),
  UNIQUE KEY `uq_doc_tipo_inc` (`tipo`,`id_inconformidad`),
  KEY `idx_doc_cliente` (`id_cliente`,`creado_en`),
  KEY `idx_doc_prof` (`id_profesional`,`creado_en`),
  KEY `idx_doc_contrato` (`id_contrato`),
  KEY `fk_doc_cot` (`id_cotizacion`),
  KEY `fk_doc_pago` (`id_pago`),
  KEY `fk_doc_canc` (`id_cancelacion`),
  KEY `fk_doc_inc` (`id_inconformidad`),
  CONSTRAINT `fk_doc_canc` FOREIGN KEY (`id_cancelacion`) REFERENCES `cancelaciones` (`id_cancelacion`),
  CONSTRAINT `fk_doc_cliente` FOREIGN KEY (`id_cliente`) REFERENCES `usuarios` (`id_usuario`),
  CONSTRAINT `fk_doc_contrato` FOREIGN KEY (`id_contrato`) REFERENCES `contratos` (`id_contrato`),
  CONSTRAINT `fk_doc_cot` FOREIGN KEY (`id_cotizacion`) REFERENCES `cotizaciones` (`id_cotizacion`),
  CONSTRAINT `fk_doc_inc` FOREIGN KEY (`id_inconformidad`) REFERENCES `inconformidades` (`id_inconformidad`),
  CONSTRAINT `fk_doc_pago` FOREIGN KEY (`id_pago`) REFERENCES `pagos` (`id_pago`),
  CONSTRAINT `fk_doc_prof` FOREIGN KEY (`id_profesional`) REFERENCES `usuarios` (`id_usuario`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `documentos` (`id_documento`,`folio`,`tipo`,`id_cliente`,`id_profesional`,`id_cotizacion`,`id_contrato`,`id_pago`,`id_cancelacion`,`id_inconformidad`,`creado_en`) VALUES
('1','DC-PRES-20261206-1CDE1B','presupuesto','2','4','1',NULL,NULL,NULL,NULL,'2026-12-06 19:56:50'),
('2','DC-PRES-20261206-B24B54','presupuesto','3','5','2',NULL,NULL,NULL,NULL,'2026-12-06 19:56:50'),
('3','DC-PRES-20261206-94E1BF','presupuesto','2','5','4',NULL,NULL,NULL,NULL,'2026-12-06 19:56:50'),
('4','DC-PRES-20261206-BBEC39','presupuesto','2','6','3',NULL,NULL,NULL,NULL,'2026-12-06 19:56:50'),
('5','DC-ORD-20261206-E4EAAC','orden_servicio','2','4','1','1',NULL,NULL,NULL,'2026-12-06 19:56:50'),
('6','DC-ORD-20261206-94CC6C','orden_servicio','3','5','2','2',NULL,NULL,NULL,'2026-12-06 19:56:50'),
('7','DC-ORD-20261206-8246BE','orden_servicio','2','5','4','3',NULL,NULL,NULL,'2026-12-06 19:56:50'),
('8','DC-RET-20261206-8F6900','comprobante_retencion','2','4',NULL,'1','1',NULL,NULL,'2026-12-06 19:56:50'),
('9','DC-LIB-20261206-254E89','comprobante_liberacion','2','4',NULL,'1','2',NULL,NULL,'2026-12-06 19:56:50'),
('10','DC-RET-20261206-E264DF','comprobante_retencion','3','5',NULL,'2','3',NULL,NULL,'2026-12-06 19:56:50'),
('11','DC-LIB-20261206-15B6F5','comprobante_liberacion','3','5',NULL,'2','4',NULL,NULL,'2026-12-06 19:56:50'),
('12','DC-LIB-20261206-7CB942','comprobante_liberacion','3','5',NULL,'2','5',NULL,NULL,'2026-12-06 19:56:50'),
('13','DC-RET-20261206-BD1768','comprobante_retencion','2','5',NULL,'3','6',NULL,NULL,'2026-12-06 19:56:50'),
('14','DC-REEM-20261206-1EB296','comprobante_reembolso','2','5',NULL,'3','7',NULL,NULL,'2026-12-06 19:56:50'),
('15','DC-CANC-20261206-86C374','cancelacion','2','5',NULL,'3',NULL,'1',NULL,'2026-12-06 19:56:50'),
('16','DC-INC-20261206-276A0F','inconformidad','3','5',NULL,'2',NULL,NULL,'1','2026-12-06 19:56:50'),
('17','DC-ORD-20261206-276DE0','orden_servicio','2','6','3','4',NULL,NULL,NULL,'2026-12-06 19:56:52'),
('18','DC-RET-20261206-9FFCF1','comprobante_retencion','2','6',NULL,'4','8',NULL,NULL,'2026-12-06 19:56:52');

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
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `inconformidades` (`id_inconformidad`,`id_contrato`,`id_etapa`,`id_reclamante`,`motivo`,`descripcion`,`estado`,`decision`,`resolucion`,`id_admin`,`fecha_apertura`,`fecha_resolucion`) VALUES
('1','2','4','3','retraso','La primera entrega llegó un día después de la fecha acordada, solicito que se registre.','resuelta','acuerdo_parcial','Se registró el retraso y ambas partes acordaron continuar sin ajuste de precio.','1','2026-11-10 19:56:47','2026-11-11 19:56:47');

DROP TABLE IF EXISTS `intentos_login`;
CREATE TABLE `intentos_login` (
  `id_intento` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `correo` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL,
  `intentos` tinyint(3) unsigned NOT NULL DEFAULT '0',
  `bloqueado_hasta` datetime DEFAULT NULL,
  `ultimo_intento` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_intento`),
  UNIQUE KEY `uq_intento_correo_ip` (`correo`,`ip`),
  KEY `idx_intento_bloqueo` (`bloqueado_hasta`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `intentos_login` (`id_intento`,`correo`,`ip`,`intentos`,`bloqueado_hasta`,`ultimo_intento`) VALUES
('2','no_existe@dobleclick.test','::1','1',NULL,'2026-12-06 19:56:49');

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
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `mensajes_contrato` (`id_mensaje`,`id_contrato`,`id_usuario`,`mensaje`,`fecha`) VALUES
('1','1','2','Gracias por la primera entrega. Revisaré los cambios y te envío comentarios por aquí.','2026-12-05 19:56:47'),
('2','1','4','Quedo atenta a tus comentarios para continuar con la siguiente etapa.','2026-12-05 23:56:47'),
('3','1','2','Mensaje de prueba 29741892','2026-12-06 19:56:51');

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
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `notificaciones` (`id_notificacion`,`id_usuario`,`titulo`,`mensaje`,`enlace`,`leida_en`,`fecha`) VALUES
('1','2','Contrato en curso','Tu proyecto tiene una nueva actualización.','contrato.php?id=1',NULL,'2026-12-05 19:56:47'),
('2','4','Proyecto en curso','Tienes mensajes pendientes en un contrato.','contrato.php?id=1','2026-12-06 19:56:51','2026-12-05 23:56:47'),
('3','4','Nuevo mensaje en un contrato','Tu contraparte envió un mensaje.','contrato.php?id=1','2026-12-06 19:56:51','2026-12-06 19:56:51'),
('4','6','Cotización aceptada','El cliente aceptó tu cotización y se creó el contrato.','contrato.php?id=4',NULL,'2026-12-06 19:56:52');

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
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `pagos` (`id_pago`,`id_contrato`,`id_etapa`,`tipo`,`monto`,`comision`,`tarjeta_ultimos4`,`estado`,`referencia`,`fecha_pago`) VALUES
('1','1',NULL,'retencion','3500.00','0.00','4242','aprobado','PAY-DEMO0001','2026-11-18 19:56:47'),
('2','1','1','liberacion','1500.00','180.00',NULL,'aprobado','PAY-DEMO0002','2026-11-26 19:56:47'),
('3','2',NULL,'retencion','1500.00','0.00','4242','aprobado','PAY-DEMO0003','2026-11-08 19:56:47'),
('4','2','4','liberacion','500.00','60.00',NULL,'aprobado','PAY-DEMO0004','2026-11-13 19:56:47'),
('5','2','5','liberacion','1000.00','120.00',NULL,'aprobado','PAY-DEMO0005','2026-11-21 19:56:47'),
('6','3',NULL,'retencion','1500.00','0.00','4242','aprobado','PAY-DEMO0006','2026-11-13 19:56:47'),
('7','3',NULL,'reembolso','1500.00','0.00','4242','aprobado','PAY-DEMO0007','2026-11-15 19:56:47'),
('8','4',NULL,'retencion','600.00','0.00','4242','aprobado','PAY-76120C1D17AF','2026-12-06 19:56:52');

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
('1','4','Desarrolladora web full stack','Desarrollo sitios y sistemas web con PHP, MySQL y Bootstrap. He trabajado con pequeños negocios y emprendedores en México, cuidando la seguridad y el diseño responsivo.','6','https://portafolio.ejemplo.test/ana','c77960dc30c0da6991be35c4ea9c7060.png','1','1'),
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
('1','1','5','Sitio web corporativo en PHP y MySQL','Sitio institucional dinámico con panel de administración, formulario de contacto y diseño responsivo.','3500.00','15','1','2026-10-27 19:56:47'),
('2','1','6','Tienda en línea con carrito de compras','Catálogo, carrito, pago simulado o integración y panel de pedidos.','8500.00','30','1','2026-10-28 19:56:47'),
('3','1','8','Automatización de tareas con scripts','Automatización de reportes y procesos repetitivos con Python o PHP.','1800.00','7','1','2026-10-29 19:56:47'),
('4','2','10','Logotipo y manual básico de marca','Propuesta de logotipo, paleta de colores, tipografías y archivos finales.','1500.00','7','1','2026-10-30 19:56:47'),
('5','2','11','Diseño UI/UX de aplicación','Prototipo navegable en Figma con flujos principales y guía de estilo.','4200.00','14','1','2026-10-31 19:56:47'),
('6','3','13','Mantenimiento preventivo de laptop','Limpieza, revisión de componentes, actualización y optimización del sistema.','600.00','2','1','2026-11-01 19:56:47'),
('7','3','14','Configuración de red para oficina','Instalación y configuración de router, Wi-Fi y segmentación básica.','1200.00','3','1','2026-11-02 19:56:47'),
('8','3','15','Instalación y configuración de software','Instalación de sistema operativo, paquetería y respaldo inicial.','450.00','1','1','2026-11-03 19:56:47');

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
('1','2','1','Necesito un sitio web para mi despacho contable con secciones de servicios, equipo y contacto.','4000.00','cerrada','2026-11-16 19:56:47'),
('2','3','4','Quiero un logotipo para mi cafetería de especialidad.','1800.00','cerrada','2026-11-06 19:56:47'),
('3','2','6','Mi laptop está lenta y se calienta; requiero mantenimiento.','700.00','cerrada','2026-12-04 19:56:47'),
('4','3','7','Necesito configurar la red de mi oficina de 6 personas.','1500.00','abierta','2026-12-05 19:56:47'),
('5','2','4','Logotipo para un proyecto de ropa deportiva.','1500.00','cerrada','2026-11-11 19:56:47');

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
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `solicitudes_unicas` (`id_uid`,`uid`,`id_usuario`,`operacion`,`fecha`) VALUES
('1','0ca11735-70c4-4ad8-8604-7cf02719bccd',NULL,'registro','2026-12-06 19:56:48'),
('3','de296480-bce2-4c82-917e-03a8ff0f0910',NULL,'registro','2026-12-06 19:56:48'),
('5','5fe52b74-f250-4ad8-98e9-36520cdcff3c','2','mensaje_contrato','2026-12-06 19:56:51'),
('6','783d8fac-d69b-4922-b047-98c17de4b480','2','contratar','2026-12-06 19:56:52'),
('7','35374cbd-5d6c-4393-924c-442d0d461247','1','importar_xml','2026-12-06 19:56:52');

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
  `avatar_archivo` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado` enum('activo','suspendido','baja') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'activo',
  `fecha_registro` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ultimo_acceso` datetime DEFAULT NULL,
  PRIMARY KEY (`id_usuario`),
  UNIQUE KEY `uq_usuarios_correo` (`correo`),
  KEY `idx_usuarios_rol` (`id_rol`),
  CONSTRAINT `fk_usuarios_rol` FOREIGN KEY (`id_rol`) REFERENCES `roles` (`id_rol`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `usuarios` (`id_usuario`,`id_rol`,`nombre`,`apellidos`,`correo`,`password_hash`,`telefono`,`avatar_archivo`,`estado`,`fecha_registro`,`ultimo_acceso`) VALUES
('1','3','Admin','DobleClick','admin@dobleclick.test','$2y$10$qDNC3JuQPYoeG4xYZ7rt7ejdX.qMIdXyLJnhFA/zyK6EQmrAdGWR2','5500000001',NULL,'activo','2026-10-07 19:56:47','2026-12-06 19:56:50'),
('2','1','Carla','Méndez Soto','carla@dobleclick.test','$2y$10$Ls0ddlW6PTYPUhbQdouDpus9M6MI1TLkbe0P.lRhrDgTciQGJMUZa','5500000002',NULL,'activo','2026-10-17 19:56:47','2026-12-06 19:56:49'),
('3','1','Luis','Ortega Pérez','luis@dobleclick.test','$2y$10$Ls0ddlW6PTYPUhbQdouDpus9M6MI1TLkbe0P.lRhrDgTciQGJMUZa','5500000003',NULL,'activo','2026-10-19 19:56:47',NULL),
('4','2','Ana','Ruiz Campos','ana@dobleclick.test','$2y$10$Ls0ddlW6PTYPUhbQdouDpus9M6MI1TLkbe0P.lRhrDgTciQGJMUZa','5500000004','c77960dc30c0da6991be35c4ea9c7060.png','activo','2026-10-12 19:56:47','2026-12-06 19:56:49'),
('5','2','Diego','Vargas León','diego@dobleclick.test','$2y$10$Ls0ddlW6PTYPUhbQdouDpus9M6MI1TLkbe0P.lRhrDgTciQGJMUZa','5500000005',NULL,'activo','2026-10-13 19:56:47',NULL),
('6','2','Sofía','Herrera Díaz','sofia@dobleclick.test','$2y$10$Ls0ddlW6PTYPUhbQdouDpus9M6MI1TLkbe0P.lRhrDgTciQGJMUZa','5500000006',NULL,'activo','2026-10-15 19:56:47',NULL),
('7','1','Prueba','Automática','prueba_8ad79fc3@dobleclick.test','$2y$10$jCG5nMdpA.Vf4AAgKP0np.zBX6CMRbMe2gKPFkfeoeYXK5.c8tjES','5512345678',NULL,'activo','2026-12-06 19:56:48',NULL),
('9','1','Prueba','Automática','d_ff2e6d@dobleclick.test','$2y$10$dJf3p7UAObGCyS9YDxQPmOJsLECxnJjVuwDtIYE0bJrXxPox.JB.i','5512345678',NULL,'activo','2026-12-06 19:56:48',NULL);

DROP VIEW IF EXISTS `v_contratos`;
CREATE VIEW `v_contratos` AS select `c`.`id_contrato` AS `id_contrato`,`c`.`id_cotizacion` AS `id_cotizacion`,`c`.`comision_pct` AS `comision_pct`,`c`.`estado` AS `estado`,`c`.`fecha_inicio` AS `fecha_inicio`,`c`.`fecha_fin` AS `fecha_fin`,`c`.`version` AS `version`,`s`.`id_cliente` AS `id_cliente`,`uc`.`nombre` AS `cliente_nombre`,`uc`.`apellidos` AS `cliente_apellidos`,`p`.`id_perfil` AS `id_perfil`,`p`.`id_usuario` AS `id_usuario_prof`,`up`.`nombre` AS `prof_nombre`,`up`.`apellidos` AS `prof_apellidos`,`sv`.`id_servicio` AS `id_servicio`,`sv`.`titulo` AS `servicio`,(select sum(`e`.`monto`) from `contrato_etapas` `e` where (`e`.`id_contrato` = `c`.`id_contrato`)) AS `monto_total` from ((((((`contratos` `c` join `cotizaciones` `q` on((`q`.`id_cotizacion` = `c`.`id_cotizacion`))) join `solicitudes_cotizacion` `s` on((`s`.`id_solicitud` = `q`.`id_solicitud`))) join `servicios` `sv` on((`sv`.`id_servicio` = `s`.`id_servicio`))) join `perfiles_profesionales` `p` on((`p`.`id_perfil` = `q`.`id_perfil`))) join `usuarios` `uc` on((`uc`.`id_usuario` = `s`.`id_cliente`))) join `usuarios` `up` on((`up`.`id_usuario` = `p`.`id_usuario`)));

SET FOREIGN_KEY_CHECKS = 1;
