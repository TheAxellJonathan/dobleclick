-- MySQL dump 10.13  Distrib 8.0.17, for Win64 (x86_64)
--
-- Host: localhost    Database: dobleclick
-- ------------------------------------------------------
-- Server version	8.0.17

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `bitacora`
--

DROP TABLE IF EXISTS `bitacora`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=76 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bitacora`
--

LOCK TABLES `bitacora` WRITE;
/*!40000 ALTER TABLE `bitacora` DISABLE KEYS */;
INSERT INTO `bitacora` VALUES (1,2,'LOGIN','usuarios',2,NULL,NULL,'127.0.0.1','2026-11-16 19:56:47'),(2,4,'CREAR','cotizaciones',1,NULL,'{\"estado\": \"enviada\"}','127.0.0.1','2026-11-17 19:56:47'),(3,2,'CONTRATAR','contratos',1,NULL,'{\"estado\": \"activo\"}','127.0.0.1','2026-11-18 19:56:47'),(4,1,'RESOLVER','inconformidades',1,'{\"estado\": \"abierta\"}','{\"estado\": \"resuelta\"}','127.0.0.1','2026-11-11 19:56:47'),(5,7,'REGISTRO','usuarios',7,NULL,'{\"rol\": \"cliente\", \"correo\": \"prueba_8ad79fc3@dobleclick.test\"}','::1','2026-12-06 19:56:48'),(6,9,'REGISTRO','usuarios',9,NULL,'{\"rol\": \"cliente\", \"correo\": \"d_ff2e6d@dobleclick.test\"}','::1','2026-12-06 19:56:48'),(7,2,'LOGIN_FALLIDO','usuarios',2,NULL,'{\"correo\": \"carla@dobleclick.test\"}','::1','2026-12-06 19:56:48'),(8,NULL,'LOGIN_FALLIDO','usuarios',NULL,NULL,'{\"correo\": \"no_existe@dobleclick.test\"}','::1','2026-12-06 19:56:49'),(9,2,'LOGIN','usuarios',2,NULL,NULL,'::1','2026-12-06 19:56:49'),(10,2,'LOGIN','usuarios',2,NULL,NULL,'::1','2026-12-06 19:56:49'),(11,4,'LOGIN','usuarios',4,NULL,NULL,'::1','2026-12-06 19:56:49'),(12,1,'LOGIN','usuarios',1,NULL,NULL,'::1','2026-12-06 19:56:50'),(13,2,'ENVIAR_MENSAJE','mensajes_contrato',3,NULL,'{\"contrato\": 1, \"longitud\": 26}','::1','2026-12-06 19:56:51'),(14,4,'MARCAR_LEIDAS','notificaciones',NULL,NULL,'{\"cantidad\": 2}','::1','2026-12-06 19:56:51'),(15,4,'ACTUALIZAR_DISPONIBILIDAD','disponibilidad_profesional',1,NULL,'{\"horarios\": 1}','::1','2026-12-06 19:56:51'),(16,4,'ACTUALIZAR','perfiles_profesionales',1,'{\"titular\": \"Desarrolladora web full stack\"}','{\"titular\": \"Desarrolladora web full stack\", \"habilidades\": 0, \"avatar_actualizado\": true}','::1','2026-12-06 19:56:51'),(17,2,'ACTUALIZAR_AVATAR','usuarios',2,NULL,'{\"avatar\": \"7c3a63dc096da591c5fd3617bd8ef396.png\"}','::1','2026-12-06 19:56:51'),(18,2,'ELIMINAR_AVATAR','usuarios',2,'{\"avatar\": \"7c3a63dc096da591c5fd3617bd8ef396.png\"}',NULL,'::1','2026-12-06 19:56:51'),(19,2,'DESCARGAR_PDF','documentos',15,NULL,'{\"tipo\": \"cancelacion\", \"folio\": \"DC-CANC-20261206-86C374\"}','::1','2026-12-06 19:56:52'),(20,1,'DESCARGAR_PDF','documentos',16,NULL,'{\"tipo\": \"inconformidad\", \"folio\": \"DC-INC-20261206-276A0F\"}','::1','2026-12-06 19:56:52'),(21,2,'PAGO_RECHAZADO','cotizaciones',3,NULL,'{\"motivo\": \"tarjeta de prueba rechazada\"}','::1','2026-12-06 19:56:52'),(22,2,'CONTRATAR','contratos',4,NULL,'{\"total\": 600, \"cotizacion\": 3, \"comision_pct\": 12}','::1','2026-12-06 19:56:52'),(23,1,'IMPORTAR_XML','categorias',NULL,NULL,'{\"creadas\": 6, \"omitidas\": 0}','::1','2026-12-06 19:56:52'),(24,1,'EXPORTAR_XML','categorias',NULL,NULL,'{\"bytes\": 2670}','::1','2026-12-06 19:56:52'),(25,1,'RESPALDO','bd',NULL,NULL,'{\"bytes\": 41535, \"archivo\": \"respaldo_20261206_195653.sql\"}','::1','2026-12-06 19:56:53'),(26,2,'LOGOUT','usuarios',2,NULL,NULL,'::1','2026-12-06 19:56:53'),(27,7,'SOLICITAR_RECUPERACION','tokens_recuperacion',1,NULL,'{\"vigencia_minutos\": 30}','::1','2026-12-06 19:56:53'),(28,7,'RESTABLECER_PASSWORD','usuarios',7,NULL,NULL,'::1','2026-12-06 19:56:53'),(29,7,'LOGIN','usuarios',7,NULL,NULL,'::1','2026-12-06 19:56:53'),(30,2,'APROBAR','contrato_etapas',2,'{\"estado\": \"entregada\"}','{\"estado\": \"aprobada\", \"contrato_completado\": false}','0.0.0.0','2026-12-06 19:56:54'),(31,2,'LOGIN','usuarios',2,NULL,NULL,'::1','2026-12-08 11:09:42'),(32,2,'LOGOUT','usuarios',2,NULL,NULL,'::1','2026-12-08 11:10:51'),(33,10,'REGISTRO','usuarios',10,NULL,'{\"rol\": \"cliente\", \"correo\": \"axell@mail.com\"}','::1','2026-12-08 13:35:03'),(34,NULL,'LOGIN_FALLIDO','usuarios',NULL,NULL,'{\"correo\": \"axellmdz@mail.com\"}','::1','2026-12-08 13:35:21'),(35,10,'LOGIN','usuarios',10,NULL,NULL,'::1','2026-12-08 13:35:31'),(36,10,'ACTUALIZAR_AVATAR','usuarios',10,NULL,'{\"avatar\": \"5e6031cb39b1f71f8e5c93955ea9b7cc.jpg\"}','::1','2026-12-08 13:40:29'),(37,10,'LOGIN','usuarios',10,NULL,NULL,'::1','2026-12-08 14:08:43'),(38,4,'LOGIN_FALLIDO','usuarios',4,NULL,'{\"correo\": \"ana@dobleclick.test\"}','::1','2026-12-08 16:05:37'),(39,10,'LOGIN','usuarios',10,NULL,NULL,'::1','2026-12-08 16:06:04'),(40,10,'LOGOUT','usuarios',10,NULL,NULL,'::1','2026-12-08 16:07:18'),(41,4,'LOGIN','usuarios',4,NULL,NULL,'::1','2026-12-08 16:07:43'),(42,4,'ACTUALIZAR_AVATAR','usuarios',4,NULL,'{\"avatar\": \"73b370ac7af91138d24821125d96d5aa.jpg\"}','::1','2026-12-08 16:07:57'),(43,4,'DESCARGAR_PDF','documentos',1,NULL,'{\"tipo\": \"presupuesto\", \"folio\": \"DC-PRES-20261206-1CDE1B\"}','::1','2026-12-08 16:08:12'),(44,4,'MARCAR_LEIDA','notificaciones',5,NULL,NULL,'::1','2026-12-08 16:31:34'),(45,2,'LOGIN_FALLIDO','usuarios',2,NULL,'{\"correo\": \"carla@dobleclick.test\"}','::1','2026-12-10 15:49:03'),(46,2,'LOGIN_FALLIDO','usuarios',2,NULL,'{\"correo\": \"carla@dobleclick.test\"}','::1','2026-12-10 15:49:08'),(47,2,'LOGIN_FALLIDO','usuarios',2,NULL,'{\"correo\": \"carla@dobleclick.test\"}','::1','2026-12-10 15:49:13'),(48,2,'LOGIN_FALLIDO','usuarios',2,NULL,'{\"correo\": \"carla@dobleclick.test\"}','::1','2026-12-10 15:49:19'),(49,2,'LOGIN','usuarios',2,NULL,NULL,'::1','2026-12-10 15:49:23'),(50,6,'CREAR','cotizaciones',5,NULL,'{\"etapas\": 2, \"solicitud\": 4}','0.0.0.0','2026-12-10 15:49:50'),(51,3,'PAGO_RECHAZADO','cotizaciones',5,NULL,'{\"motivo\": \"tarjeta de prueba rechazada\"}','0.0.0.0','2026-12-10 15:49:50'),(52,3,'CONTRATAR','contratos',6,NULL,'{\"total\": 1200.5, \"cotizacion\": 5, \"comision_pct\": 12}','0.0.0.0','2026-12-10 15:49:50'),(53,6,'ENTREGAR','contrato_etapas',10,'{\"estado\": \"pendiente\"}','{\"estado\": \"entregada\"}','0.0.0.0','2026-12-10 15:49:50'),(54,3,'APROBAR','contrato_etapas',10,'{\"estado\": \"entregada\"}','{\"estado\": \"aprobada\", \"contrato_completado\": false}','0.0.0.0','2026-12-10 15:49:50'),(55,6,'ENTREGAR','contrato_etapas',11,'{\"estado\": \"pendiente\"}','{\"estado\": \"entregada\"}','0.0.0.0','2026-12-10 15:49:50'),(56,3,'ABRIR','inconformidades',2,NULL,'{\"motivo\": \"calidad\", \"contrato\": 6}','0.0.0.0','2026-12-10 15:49:50'),(57,1,'CANCELAR','contratos',6,'{\"estado\": \"en_disputa\"}','{\"estado\": \"cancelado\", \"reembolso\": 400.5}','0.0.0.0','2026-12-10 15:49:50'),(58,1,'RESOLVER','inconformidades',2,'{\"estado\": \"abierta\"}','{\"estado\": \"resuelta\", \"decision\": \"a_favor_cliente\"}','0.0.0.0','2026-12-10 15:49:50'),(59,4,'CREAR','cotizaciones',7,NULL,'{\"etapas\": 2, \"solicitud\": 6}','0.0.0.0','2026-12-10 15:49:50'),(60,2,'CANCELAR','solicitudes_cotizacion',6,'{\"estado\": \"cotizada\"}','{\"estado\": \"cancelada\", \"cotizaciones_rechazadas\": 1}','0.0.0.0','2026-12-10 15:49:50'),(61,2,'CAMBIAR_PASSWORD','usuarios',2,NULL,NULL,'0.0.0.0','2026-12-10 15:49:50'),(62,2,'MARCAR_LEIDA','notificaciones',17,NULL,NULL,'::1','2026-12-10 15:50:02'),(63,2,'MARCAR_LEIDA','notificaciones',1,NULL,NULL,'::1','2026-12-10 15:50:24'),(64,10,'LOGIN_FALLIDO','usuarios',10,NULL,'{\"correo\": \"axell@mail.com\"}','::1','2026-12-15 13:21:54'),(65,10,'LOGIN_FALLIDO','usuarios',10,NULL,'{\"correo\": \"axell@mail.com\"}','::1','2026-12-15 13:22:24'),(66,10,'LOGIN_FALLIDO','usuarios',10,NULL,'{\"correo\": \"axell@mail.com\"}','::1','2026-12-15 13:57:00'),(67,10,'LOGIN_FALLIDO','usuarios',10,NULL,'{\"correo\": \"axell@mail.com\"}','::1','2026-12-15 13:59:25'),(68,10,'LOGIN_FALLIDO','usuarios',10,NULL,'{\"correo\": \"axell@mail.com\"}','::1','2026-12-15 13:59:30'),(69,10,'LOGIN_FALLIDO','usuarios',10,NULL,'{\"correo\": \"axell@mail.com\"}','::1','2026-12-15 13:59:35'),(70,4,'LOGIN_FALLIDO','usuarios',4,NULL,'{\"correo\": \"ana@dobleclick.test\"}','::1','2026-12-15 14:15:49'),(71,4,'LOGIN_FALLIDO','usuarios',4,NULL,'{\"correo\": \"ana@dobleclick.test\"}','::1','2026-12-15 14:15:55'),(72,4,'LOGIN_FALLIDO','usuarios',4,NULL,'{\"correo\": \"ana@dobleclick.test\"}','::1','2026-12-15 14:16:02'),(73,4,'LOGIN','usuarios',4,NULL,NULL,'::1','2026-12-15 14:16:12'),(74,4,'LOGIN','usuarios',4,NULL,NULL,'127.0.0.1','2026-12-15 15:09:11'),(75,4,'LOGIN','usuarios',4,NULL,NULL,'::1','2026-12-15 15:51:16');
/*!40000 ALTER TABLE `bitacora` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `calificaciones`
--

DROP TABLE IF EXISTS `calificaciones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `calificaciones`
--

LOCK TABLES `calificaciones` WRITE;
/*!40000 ALTER TABLE `calificaciones` DISABLE KEYS */;
INSERT INTO `calificaciones` VALUES (1,2,3,5,5,'Excelente trabajo, entendió muy bien la idea de mi cafetería y entregó a tiempo.','2026-11-22 19:56:47'),(2,2,5,3,5,'Cliente claro en sus indicaciones y pago puntual.','2026-11-22 19:56:47');
/*!40000 ALTER TABLE `calificaciones` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cancelaciones`
--

DROP TABLE IF EXISTS `cancelaciones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cancelaciones`
--

LOCK TABLES `cancelaciones` WRITE;
/*!40000 ALTER TABLE `cancelaciones` DISABLE KEYS */;
INSERT INTO `cancelaciones` VALUES (1,3,2,'Cambié el enfoque del proyecto antes de iniciar.',1500.00,'2026-11-15 19:56:47'),(2,6,1,'Resolución de inconformidad #2 a favor del cliente',400.50,'2026-12-10 15:49:50');
/*!40000 ALTER TABLE `cancelaciones` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `categorias`
--

DROP TABLE IF EXISTS `categorias`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categorias`
--

LOCK TABLES `categorias` WRITE;
/*!40000 ALTER TABLE `categorias` DISABLE KEYS */;
INSERT INTO `categorias` VALUES (1,NULL,'Programación','Desarrollo de software y sitios web',1),(2,NULL,'Diseño','Identidad visual, interfaces y gráfico',1),(3,NULL,'Soporte técnico','Equipos, redes y software',1),(4,1,'Desarrollo web','Sitios y aplicaciones web',1),(5,4,'Sitios web','Sitios institucionales y de contenido',1),(6,4,'Tiendas en línea','Comercio electrónico',1),(7,1,'Aplicaciones móviles','Apps para Android y iOS',1),(8,1,'Automatización de tareas','Scripts y flujos automáticos',1),(9,2,'Identidad visual','Marca y logotipos',1),(10,9,'Logotipos','Diseño de logotipos',1),(11,2,'Diseño de interfaces (UI/UX)','Prototipos y experiencia de usuario',1),(12,2,'Diseño gráfico','Piezas para redes y medios',1),(13,3,'Reparación y mantenimiento','Equipos de cómputo',1),(14,3,'Redes y conectividad','Configuración de redes',1),(15,3,'Instalación de software','Instalación y configuración',1),(16,NULL,'Ciberseguridad','Protección de sistemas y datos',1),(17,16,'Auditoría de seguridad web','Revisión de vulnerabilidades en sitios propios y autorizados',1),(18,16,'Capacitación en buenas prácticas',NULL,1),(19,NULL,'Datos y análisis',NULL,1),(20,19,'Tableros e informes',NULL,1),(21,19,'Limpieza de datos',NULL,1);
/*!40000 ALTER TABLE `categorias` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `contrato_etapas`
--

DROP TABLE IF EXISTS `contrato_etapas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `contrato_etapas`
--

LOCK TABLES `contrato_etapas` WRITE;
/*!40000 ALTER TABLE `contrato_etapas` DISABLE KEYS */;
INSERT INTO `contrato_etapas` VALUES (1,1,1,'Diseño y estructura',1500.00,'2026-11-28','aprobada','https://entregas.ejemplo.test/despacho/maqueta','2026-11-25 19:56:47','2026-11-26 19:56:47',0),(2,1,2,'Desarrollo',1200.00,'2026-12-08','aprobada','https://entregas.ejemplo.test/despacho/sitio-beta','2026-12-05 19:56:47','2026-12-06 19:56:54',1),(3,1,3,'Pruebas y publicación',800.00,'2026-12-13','pendiente',NULL,NULL,NULL,0),(4,2,1,'Propuestas',500.00,'2026-11-16','aprobada','https://entregas.ejemplo.test/cafe/propuestas','2026-11-12 19:56:47','2026-11-13 19:56:47',0),(5,2,2,'Versión final',1000.00,'2026-11-19','aprobada','https://entregas.ejemplo.test/cafe/final','2026-11-20 19:56:47','2026-11-21 19:56:47',0),(6,3,1,'Logotipo completo',1500.00,'2026-11-21','pendiente',NULL,NULL,NULL,0),(7,4,1,'Mantenimiento completo',600.00,'2026-12-08','pendiente',NULL,NULL,NULL,0),(10,6,1,'Visita y configuración',800.00,'2026-12-12','aprobada','https://entregas.test/e1','2026-12-10 15:49:50','2026-12-10 15:49:50',2),(11,6,2,'Pruebas',400.50,'2026-12-13','en_disputa','https://entregas.test/e2','2026-12-10 15:49:50',NULL,2);
/*!40000 ALTER TABLE `contrato_etapas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `contratos`
--

DROP TABLE IF EXISTS `contratos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `contratos`
--

LOCK TABLES `contratos` WRITE;
/*!40000 ALTER TABLE `contratos` DISABLE KEYS */;
INSERT INTO `contratos` VALUES (1,1,12.00,'activo','2026-11-18 19:56:47',NULL,0),(2,2,12.00,'completado','2026-11-08 19:56:47','2026-11-21 19:56:47',0),(3,4,12.00,'cancelado','2026-11-13 19:56:47','2026-11-15 19:56:47',0),(4,3,12.00,'activo','2026-12-06 19:56:52',NULL,0),(6,5,12.00,'cancelado','2026-12-10 15:49:50','2026-12-10 15:49:50',2);
/*!40000 ALTER TABLE `contratos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cotizacion_etapas`
--

DROP TABLE IF EXISTS `cotizacion_etapas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cotizacion_etapas`
--

LOCK TABLES `cotizacion_etapas` WRITE;
/*!40000 ALTER TABLE `cotizacion_etapas` DISABLE KEYS */;
INSERT INTO `cotizacion_etapas` VALUES (1,1,1,'Diseño y estructura','Maqueta y estructura de secciones aprobadas',1500.00,5),(2,1,2,'Desarrollo','Programación del sitio y formulario de contacto',1200.00,5),(3,1,3,'Pruebas y publicación','Ajustes finales y puesta en línea',800.00,5),(4,2,1,'Propuestas','Tres propuestas de logotipo',500.00,3),(5,2,2,'Versión final','Logotipo final y manual básico',1000.00,4),(6,3,1,'Mantenimiento completo','Limpieza, revisión y optimización',600.00,2),(7,4,1,'Logotipo completo','Propuestas, ajustes y entrega final',1500.00,7),(8,5,1,'Visita y configuración','Instalación del router y Wi-Fi',800.00,2),(9,5,2,'Pruebas','Verificación de cobertura y seguridad',400.50,1),(10,7,1,'Visita y configuración','Instalación del router y Wi-Fi',800.00,2),(11,7,2,'Pruebas','Verificación de cobertura y seguridad',400.50,1);
/*!40000 ALTER TABLE `cotizacion_etapas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cotizaciones`
--

DROP TABLE IF EXISTS `cotizaciones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cotizaciones`
--

LOCK TABLES `cotizaciones` WRITE;
/*!40000 ALTER TABLE `cotizaciones` DISABLE KEYS */;
INSERT INTO `cotizaciones` VALUES (1,1,1,'2026-12-11','Incluye capacitación breve para actualizar contenido.','aceptada','2026-11-17 19:56:47'),(2,2,2,'2026-12-11','Se entregan archivos vectoriales y en PNG.','aceptada','2026-11-07 19:56:47'),(3,3,3,'2026-12-13','Incluye revisión de ventilación y pasta térmica.','aceptada','2026-12-05 19:56:47'),(4,5,2,'2026-12-11','Dos propuestas iniciales.','aceptada','2026-11-12 19:56:47'),(5,4,3,'2026-12-15','Prueba','aceptada','2026-12-10 15:49:50'),(7,6,1,'2026-12-15','Cot temporal','rechazada','2026-12-10 15:49:50'),(8,7,1,'2026-12-08','Expirada','vencida','2026-12-10 15:49:50');
/*!40000 ALTER TABLE `cotizaciones` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `disponibilidad_profesional`
--

DROP TABLE IF EXISTS `disponibilidad_profesional`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `disponibilidad_profesional`
--

LOCK TABLES `disponibilidad_profesional` WRITE;
/*!40000 ALTER TABLE `disponibilidad_profesional` DISABLE KEYS */;
INSERT INTO `disponibilidad_profesional` VALUES (6,2,1,'10:00:00','18:00:00'),(7,2,2,'10:00:00','18:00:00'),(8,2,3,'10:00:00','18:00:00'),(9,2,4,'10:00:00','18:00:00'),(10,2,5,'10:00:00','16:00:00'),(11,1,1,'09:00:00','17:00:00');
/*!40000 ALTER TABLE `disponibilidad_profesional` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `documentos`
--

DROP TABLE IF EXISTS `documentos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
  `contenido_pdf` longblob,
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
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `documentos`
--

LOCK TABLES `documentos` WRITE;
/*!40000 ALTER TABLE `documentos` DISABLE KEYS */;
INSERT INTO `documentos` VALUES (1,'DC-PRES-20261206-1CDE1B','presupuesto',2,4,1,NULL,NULL,NULL,NULL,'2026-12-06 19:56:50',NULL),(2,'DC-PRES-20261206-B24B54','presupuesto',3,5,2,NULL,NULL,NULL,NULL,'2026-12-06 19:56:50',NULL),(3,'DC-PRES-20261206-94E1BF','presupuesto',2,5,4,NULL,NULL,NULL,NULL,'2026-12-06 19:56:50',NULL),(4,'DC-PRES-20261206-BBEC39','presupuesto',2,6,3,NULL,NULL,NULL,NULL,'2026-12-06 19:56:50',NULL),(5,'DC-ORD-20261206-E4EAAC','orden_servicio',2,4,1,1,NULL,NULL,NULL,'2026-12-06 19:56:50',_binary '%PDF-1.3\n3 0 obj\n<</Type /Page\n/Parent 1 0 R\n/Resources 2 0 R\n/Contents 4 0 R>>\nendobj\n4 0 obj\n<</Filter /FlateDecode /Length 1507>>\nstream\nx��XKr\�F\��]�*��F\�\�O;��l�DR&iW�0�\'\n\0\�\�\�Q|���\�,�H\�\�����LQ\r	\�罞\�\�\�\�J>\�\�(\�\�Qz\�w�OJ���p\'܇3O�B�\�\\�o���\�\�9\�G�\�����\�z\��kޚ\�B\�\�>\�֘\��)9q8x.%܃Y?\���Du�N\�\�g���\0\�΢r�\0*\"\�\n���**\�yV@���,�@&*-�-;\�==\�\�	\�\�}AdPY�\��]@�{6�\�\�8\�\�u\���\�\�tO\\�ˍ�\�	����\\��\��{\����,�p\�ڀ@\���O�\�m[\�ɛ\������xT\�+\�Ng, �4���*z$І�\�	�#�u�7\�\�G�1L\�\�W�\��į#�й\ZO\�r0\�v�vٗMb\�\�m-�kbGV\�\�y�R�*��#ݐ1|Çt=&\�\�\�B]GFa�ǉK\�\�	L_Px�wk��jU�W[�-��6\�z\��f�\�l��~;\�p�b\�\�\�\�\�\�Y�\���0ե\�೺�@\�Y��S��\�\�\�\0Ç\�]Z�\�_�Ȃ\�\\@:C\�Nt\rW�\�\�\��\�D�\��$�\�ս\Z`t\��ŭ\�I�\�*�0OB��\�\�L�=�\�81/~\�\�\�\���?�G;\�~4�+\�\�\�N\Z\�d��@7�/�\�Y�J���f�~\�mz}�\��\�\��km1�����\�bkw�\�\�`:�k\�W�Y\�r<v�Ip\�gS\�^�\�pB�oT\�\�w\�\�\�	K>�\�fGUD�^D�\�1m%{\�֦P8\�r.}A�\�i6I\�(u�D\�4L \�鷹���\0.\��b\�\�NuQ\�\�\�\�f�|��9N\�_\�\�2�\�K�\�o�u�Xdi�9�<����[Es�i��+h�\�0\�,\�	D�\�\Z��8�\�ff�\"Uh\\\�2�b�Ea\�\\\�j�E}\�욱�x*Td\�SE���@\�/\�\�вf��*\�n�u�\�J\�\���Ƿj\����\�� ��u��m�(��\��\�đMԾ	�\ZY0�H\r\�;;�㐅$h9|�������릸�ZŬ/ ئgAr\�tHM\�G\rl�\�v`2\�\�lc\�5��\�n\�\�\�(�}�d;\�N\�pȮ��(�m*َ�tG\�\�PW\�֨=��@\�_F\�2ߣ�5��\�cv��3kC|��wU��\�*?�o$h\�.\�즕�\�:[\�m�\�b�&�K\�ʡUJ�:jT�+ל�����,\�\"��\�]���nKK�\�Y�d;��\�O��O�\�\�cG\��	�6\���B?A\�:�\���dz�Q]iNƀ\�Ղ�\"j�z�/\�MX\�],o�LV\�zW_k\�}kSL\�\�\�?M_Ndk)�\�[e}-����x`\�Z\�/�=\�\�iP\�H,�\�\�\�\�*�\n\�%>&2\��XU\�xu�\���v0hL\�F�M��2+�\�\�\�bo=ZYZ��(C&%\�1�a\�؛�\�\�4<\�+	�\r���7��\�|.���������Ct�T���6\�4�!\�T�sğL\�־\���-Ԫ�\�G�\�b/V\��\�A��jo\�\�=�9�\�[\�\r�G 2.خ�ru�ϭ\�\�w��܌�;n\�\�}��6r\�\�\0�hn**TZT���\��t}e�E\�Wx\�\�\�aK�3�Y���v�\�dȌ$�\�\�>೯\nendstream\nendobj\n1 0 obj\n<</Type /Pages\n/Kids [3 0 R ]\n/Count 1\n/MediaBox [0 0 612.00 792.00]\n>>\nendobj\n5 0 obj\n<</Filter /FlateDecode /Length 364>>\nstream\nx�]R\�n�0�\�>��L\Z�%�DI�8\�\�~\0�%E*r\�ﻻvҪHX\�gvVk?/��\�Ῑ��`]�[\�x5\r�3\\z\�\�P�}���\�PO��\�j�Jݍ^��\�x6/f��\�\�\����\�\�\�|\�\�\�4}\�\0z�����}�\�\�@�,ۖ-�\�˺E\�u\�^\�,\�\�\�<\�\r�Z_�K� IQ�\�\�\�Yd\�\�\�\�C�K�_\�%q�8>\�!J\"V!2&bGģ%r\"H��D\�\�\\}2EL1n��h�j�\��e\��\"a*H��\�\�:\�\�d\�\�9c\���[\�X1~��\"�3�g\�\�Ñ\�;O\�\�<r_\�)-\�<%a\�I9�󤶕󤜪�8v\�s�4z0\�97Wcp\���x�4\�^\��\�M\�D*�\0\r��\nendstream\nendobj\n6 0 obj\n<</Type /Font\n/BaseFont /Helvetica-Bold\n/Subtype /Type1\n/Encoding /WinAnsiEncoding\n/ToUnicode 5 0 R\n>>\nendobj\n7 0 obj\n<</Type /Font\n/BaseFont /Helvetica\n/Subtype /Type1\n/Encoding /WinAnsiEncoding\n/ToUnicode 5 0 R\n>>\nendobj\n8 0 obj\n<</Type /Font\n/BaseFont /Helvetica-Oblique\n/Subtype /Type1\n/Encoding /WinAnsiEncoding\n/ToUnicode 5 0 R\n>>\nendobj\n2 0 obj\n<<\n/ProcSet [/PDF /Text /ImageB /ImageC /ImageI]\n/Font <<\n/F1 6 0 R\n/F2 7 0 R\n/F3 8 0 R\n>>\n/XObject <<\n>>\n>>\nendobj\n9 0 obj\n<<\n/Producer (FPDF 1.86)\n/CreationDate (D:20261210154951-06\'00\')\n>>\nendobj\n10 0 obj\n<<\n/Type /Catalog\n/Pages 1 0 R\n>>\nendobj\nxref\n0 11\n0000000000 65535 f \n0000001665 00000 n \n0000002538 00000 n \n0000000009 00000 n \n0000000087 00000 n \n0000001752 00000 n \n0000002186 00000 n \n0000002304 00000 n \n0000002417 00000 n \n0000002662 00000 n \n0000002745 00000 n \ntrailer\n<<\n/Size 11\n/Root 10 0 R\n/Info 9 0 R\n>>\nstartxref\n2795\n%%EOF\n'),(6,'DC-ORD-20261206-94CC6C','orden_servicio',3,5,2,2,NULL,NULL,NULL,'2026-12-06 19:56:50',NULL),(7,'DC-ORD-20261206-8246BE','orden_servicio',2,5,4,3,NULL,NULL,NULL,'2026-12-06 19:56:50',NULL),(8,'DC-RET-20261206-8F6900','comprobante_retencion',2,4,NULL,1,1,NULL,NULL,'2026-12-06 19:56:50',NULL),(9,'DC-LIB-20261206-254E89','comprobante_liberacion',2,4,NULL,1,2,NULL,NULL,'2026-12-06 19:56:50',NULL),(10,'DC-RET-20261206-E264DF','comprobante_retencion',3,5,NULL,2,3,NULL,NULL,'2026-12-06 19:56:50',NULL),(11,'DC-LIB-20261206-15B6F5','comprobante_liberacion',3,5,NULL,2,4,NULL,NULL,'2026-12-06 19:56:50',NULL),(12,'DC-LIB-20261206-7CB942','comprobante_liberacion',3,5,NULL,2,5,NULL,NULL,'2026-12-06 19:56:50',NULL),(13,'DC-RET-20261206-BD1768','comprobante_retencion',2,5,NULL,3,6,NULL,NULL,'2026-12-06 19:56:50',NULL),(14,'DC-REEM-20261206-1EB296','comprobante_reembolso',2,5,NULL,3,7,NULL,NULL,'2026-12-06 19:56:50',NULL),(15,'DC-CANC-20261206-86C374','cancelacion',2,5,NULL,3,NULL,1,NULL,'2026-12-06 19:56:50',NULL),(16,'DC-INC-20261206-276A0F','inconformidad',3,5,NULL,2,NULL,NULL,1,'2026-12-06 19:56:50',NULL),(17,'DC-ORD-20261206-276DE0','orden_servicio',2,6,3,4,NULL,NULL,NULL,'2026-12-06 19:56:52',NULL),(18,'DC-RET-20261206-9FFCF1','comprobante_retencion',2,6,NULL,4,8,NULL,NULL,'2026-12-06 19:56:52',NULL),(19,'DC-LIB-20261206-8D5784','comprobante_liberacion',2,4,NULL,1,9,NULL,NULL,'2026-12-06 19:56:54',NULL),(20,'DC-PRES-20261210-E599F0','presupuesto',3,6,5,NULL,NULL,NULL,NULL,'2026-12-10 15:49:50',NULL),(21,'DC-ORD-20261210-6AD9E0','orden_servicio',3,6,5,6,NULL,NULL,NULL,'2026-12-10 15:49:50',NULL),(22,'DC-RET-20261210-079F1F','comprobante_retencion',3,6,NULL,6,10,NULL,NULL,'2026-12-10 15:49:50',NULL),(23,'DC-LIB-20261210-4050BE','comprobante_liberacion',3,6,NULL,6,11,NULL,NULL,'2026-12-10 15:49:50',NULL),(24,'DC-INC-20261210-EAF008','inconformidad',3,6,NULL,6,NULL,NULL,2,'2026-12-10 15:49:50',NULL),(25,'DC-CANC-20261210-C1F912','cancelacion',3,6,NULL,6,NULL,2,NULL,'2026-12-10 15:49:50',NULL),(26,'DC-REEM-20261210-EF0923','comprobante_reembolso',3,6,NULL,6,12,NULL,NULL,'2026-12-10 15:49:50',NULL),(27,'DC-PRES-20261210-448D7C','presupuesto',2,4,7,NULL,NULL,NULL,NULL,'2026-12-10 15:49:50',NULL),(28,'DC-PRES-20261210-B9B1D4','presupuesto',2,4,8,NULL,NULL,NULL,NULL,'2026-12-10 15:49:51',NULL);
/*!40000 ALTER TABLE `documentos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `habilidades`
--

DROP TABLE IF EXISTS `habilidades`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `habilidades` (
  `id_habilidad` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id_habilidad`),
  UNIQUE KEY `uq_habilidad_nombre` (`nombre`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `habilidades`
--

LOCK TABLES `habilidades` WRITE;
/*!40000 ALTER TABLE `habilidades` DISABLE KEYS */;
INSERT INTO `habilidades` VALUES (8,'Adobe Illustrator'),(5,'Bootstrap'),(7,'Figma'),(3,'HTML y CSS'),(4,'JavaScript'),(11,'Mantenimiento de hardware'),(2,'MySQL'),(1,'PHP'),(6,'Python'),(9,'Redes y cableado'),(12,'Seguridad informática'),(10,'Windows y Linux');
/*!40000 ALTER TABLE `habilidades` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inconformidades`
--

DROP TABLE IF EXISTS `inconformidades`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inconformidades`
--

LOCK TABLES `inconformidades` WRITE;
/*!40000 ALTER TABLE `inconformidades` DISABLE KEYS */;
INSERT INTO `inconformidades` VALUES (1,2,4,3,'retraso','La primera entrega llegó un día después de la fecha acordada, solicito que se registre.','resuelta','acuerdo_parcial','Se registró el retraso y ambas partes acordaron continuar sin ajuste de precio.',1,'2026-11-10 19:56:47','2026-11-11 19:56:47'),(2,6,11,3,'calidad','La entrega no cumple con lo acordado en la cotización original.','resuelta','a_favor_cliente','Se revisó la entrega y no cumple con el alcance pactado; se reembolsa lo retenido.',1,'2026-12-10 15:49:50','2026-12-10 15:49:50');
/*!40000 ALTER TABLE `inconformidades` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `intentos_login`
--

DROP TABLE IF EXISTS `intentos_login`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `intentos_login`
--

LOCK TABLES `intentos_login` WRITE;
/*!40000 ALTER TABLE `intentos_login` DISABLE KEYS */;
INSERT INTO `intentos_login` VALUES (2,'no_existe@dobleclick.test','::1',1,NULL,'2026-12-06 19:56:49'),(3,'axellmdz@mail.com','::1',1,NULL,'2026-12-08 13:35:21'),(7,'axell@mail.com','::1',4,NULL,'2026-12-15 13:59:35');
/*!40000 ALTER TABLE `intentos_login` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `mensajes_contrato`
--

DROP TABLE IF EXISTS `mensajes_contrato`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `mensajes_contrato`
--

LOCK TABLES `mensajes_contrato` WRITE;
/*!40000 ALTER TABLE `mensajes_contrato` DISABLE KEYS */;
INSERT INTO `mensajes_contrato` VALUES (1,1,2,'Gracias por la primera entrega. Revisaré los cambios y te envío comentarios por aquí.','2026-12-05 19:56:47'),(2,1,4,'Quedo atenta a tus comentarios para continuar con la siguiente etapa.','2026-12-05 23:56:47'),(3,1,2,'Mensaje de prueba 29741892','2026-12-06 19:56:51');
/*!40000 ALTER TABLE `mensajes_contrato` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notificaciones`
--

DROP TABLE IF EXISTS `notificaciones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notificaciones`
--

LOCK TABLES `notificaciones` WRITE;
/*!40000 ALTER TABLE `notificaciones` DISABLE KEYS */;
INSERT INTO `notificaciones` VALUES (1,2,'Contrato en curso','Tu proyecto tiene una nueva actualización.','contrato.php?id=1','2026-12-10 15:50:24','2026-12-05 19:56:47'),(2,4,'Proyecto en curso','Tienes mensajes pendientes en un contrato.','contrato.php?id=1','2026-12-06 19:56:51','2026-12-05 23:56:47'),(3,4,'Nuevo mensaje en un contrato','Tu contraparte envió un mensaje.','contrato.php?id=1','2026-12-06 19:56:51','2026-12-06 19:56:51'),(4,6,'Cotización aceptada','El cliente aceptó tu cotización y se creó el contrato.','contrato.php?id=4',NULL,'2026-12-06 19:56:52'),(5,4,'Etapa aprobada','El cliente aprobó una etapa y liberó el pago.','contrato.php?id=1','2026-12-08 16:31:34','2026-12-06 19:56:54'),(6,3,'Recibiste una cotización','Un profesional respondió a tu solicitud.','cliente/solicitudes.php',NULL,'2026-12-10 15:49:50'),(7,6,'Cotización aceptada','El cliente aceptó tu cotización y se creó el contrato.','contrato.php?id=6',NULL,'2026-12-10 15:49:50'),(8,3,'Nueva entrega de etapa','El profesional entregó una etapa para revisión.','contrato.php?id=6',NULL,'2026-12-10 15:49:50'),(9,6,'Etapa aprobada','El cliente aprobó una etapa y liberó el pago.','contrato.php?id=6',NULL,'2026-12-10 15:49:50'),(10,3,'Nueva entrega de etapa','El profesional entregó una etapa para revisión.','contrato.php?id=6',NULL,'2026-12-10 15:49:50'),(11,6,'Inconformidad registrada','Se abrió una inconformidad para este contrato.','contrato.php?id=6',NULL,'2026-12-10 15:49:50'),(12,1,'Inconformidad por revisar','Se abrió una inconformidad que requiere revisión.','admin/inconformidades.php',NULL,'2026-12-10 15:49:50'),(13,3,'Contrato cancelado','El contrato se canceló. Consulta el detalle para revisar el historial y el reembolso simulado.','contrato.php?id=6',NULL,'2026-12-10 15:49:50'),(14,6,'Contrato cancelado','El contrato se canceló. Consulta el detalle para revisar el historial y el reembolso simulado.','contrato.php?id=6',NULL,'2026-12-10 15:49:50'),(15,3,'Inconformidad resuelta','El administrador publicó una resolución para el contrato.','contrato.php?id=6',NULL,'2026-12-10 15:49:50'),(16,6,'Inconformidad resuelta','El administrador publicó una resolución para el contrato.','contrato.php?id=6',NULL,'2026-12-10 15:49:50'),(17,2,'Recibiste una cotización','Un profesional respondió a tu solicitud.','cliente/solicitudes.php','2026-12-10 15:50:02','2026-12-10 15:49:50'),(18,4,'Solicitud cancelada','El cliente canceló una solicitud en la que habías cotizado.','profesional/solicitudes.php',NULL,'2026-12-10 15:49:50');
/*!40000 ALTER TABLE `notificaciones` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pagos`
--

DROP TABLE IF EXISTS `pagos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pagos`
--

LOCK TABLES `pagos` WRITE;
/*!40000 ALTER TABLE `pagos` DISABLE KEYS */;
INSERT INTO `pagos` VALUES (1,1,NULL,'retencion',3500.00,0.00,'4242','aprobado','PAY-DEMO0001','2026-11-18 19:56:47'),(2,1,1,'liberacion',1500.00,180.00,NULL,'aprobado','PAY-DEMO0002','2026-11-26 19:56:47'),(3,2,NULL,'retencion',1500.00,0.00,'4242','aprobado','PAY-DEMO0003','2026-11-08 19:56:47'),(4,2,4,'liberacion',500.00,60.00,NULL,'aprobado','PAY-DEMO0004','2026-11-13 19:56:47'),(5,2,5,'liberacion',1000.00,120.00,NULL,'aprobado','PAY-DEMO0005','2026-11-21 19:56:47'),(6,3,NULL,'retencion',1500.00,0.00,'4242','aprobado','PAY-DEMO0006','2026-11-13 19:56:47'),(7,3,NULL,'reembolso',1500.00,0.00,'4242','aprobado','PAY-DEMO0007','2026-11-15 19:56:47'),(8,4,NULL,'retencion',600.00,0.00,'4242','aprobado','PAY-76120C1D17AF','2026-12-06 19:56:52'),(9,1,2,'liberacion',1200.00,144.00,NULL,'aprobado','PAY-282CB11A9E69','2026-12-06 19:56:54'),(10,6,NULL,'retencion',1200.50,0.00,'4242','aprobado','PAY-017B46A620D7','2026-12-10 15:49:50'),(11,6,10,'liberacion',800.00,96.00,NULL,'aprobado','PAY-58069102C2E6','2026-12-10 15:49:50'),(12,6,NULL,'reembolso',400.50,0.00,'4242','aprobado','PAY-827EC9A2E8E9','2026-12-10 15:49:50');
/*!40000 ALTER TABLE `pagos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `perfil_habilidades`
--

DROP TABLE IF EXISTS `perfil_habilidades`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `perfil_habilidades` (
  `id_perfil` int(10) unsigned NOT NULL,
  `id_habilidad` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id_perfil`,`id_habilidad`),
  KEY `fk_ph_habilidad` (`id_habilidad`),
  CONSTRAINT `fk_ph_habilidad` FOREIGN KEY (`id_habilidad`) REFERENCES `habilidades` (`id_habilidad`) ON DELETE CASCADE,
  CONSTRAINT `fk_ph_perfil` FOREIGN KEY (`id_perfil`) REFERENCES `perfiles_profesionales` (`id_perfil`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `perfil_habilidades`
--

LOCK TABLES `perfil_habilidades` WRITE;
/*!40000 ALTER TABLE `perfil_habilidades` DISABLE KEYS */;
INSERT INTO `perfil_habilidades` VALUES (2,3),(2,7),(2,8),(3,9),(3,10),(3,11),(3,12);
/*!40000 ALTER TABLE `perfil_habilidades` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `perfiles_profesionales`
--

DROP TABLE IF EXISTS `perfiles_profesionales`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `perfiles_profesionales`
--

LOCK TABLES `perfiles_profesionales` WRITE;
/*!40000 ALTER TABLE `perfiles_profesionales` DISABLE KEYS */;
INSERT INTO `perfiles_profesionales` VALUES (1,4,'Desarrolladora web full stack','Desarrollo sitios y sistemas web con PHP, MySQL y Bootstrap. He trabajado con pequeños negocios y emprendedores en México, cuidando la seguridad y el diseño responsivo.',6,'https://portafolio.ejemplo.test/ana','73b370ac7af91138d24821125d96d5aa.jpg',1,1),(2,5,'Diseñador gráfico y de interfaces','Creo identidades visuales y prototipos de interfaces claros y funcionales. Me enfoco en marcas pequeñas que quieren verse profesionales.',4,'https://portafolio.ejemplo.test/diego',NULL,1,0),(3,6,'Técnica en soporte y redes','Brindo mantenimiento de equipos, configuración de redes y asesoría de software para hogares y oficinas pequeñas.',8,NULL,NULL,0,0);
/*!40000 ALTER TABLE `perfiles_profesionales` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `roles` (
  `id_rol` tinyint(3) unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id_rol`),
  UNIQUE KEY `uq_roles_nombre` (`nombre`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `roles`
--

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES (1,'cliente','Busca, cotiza, contrata y califica servicios'),(2,'profesional','Publica servicios, cotiza y entrega por etapas'),(3,'administrador','Gestiona usuarios, resuelve inconformidades y consulta reportes');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `servicios`
--

DROP TABLE IF EXISTS `servicios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `servicios`
--

LOCK TABLES `servicios` WRITE;
/*!40000 ALTER TABLE `servicios` DISABLE KEYS */;
INSERT INTO `servicios` VALUES (1,1,5,'Sitio web corporativo en PHP y MySQL','Sitio institucional dinámico con panel de administración, formulario de contacto y diseño responsivo.',3500.00,15,1,'2026-10-27 19:56:47'),(2,1,6,'Tienda en línea con carrito de compras','Catálogo, carrito, pago simulado o integración y panel de pedidos.',8500.00,30,1,'2026-10-28 19:56:47'),(3,1,8,'Automatización de tareas con scripts','Automatización de reportes y procesos repetitivos con Python o PHP.',1800.00,7,1,'2026-10-29 19:56:47'),(4,2,10,'Logotipo y manual básico de marca','Propuesta de logotipo, paleta de colores, tipografías y archivos finales.',1500.00,7,1,'2026-10-30 19:56:47'),(5,2,11,'Diseño UI/UX de aplicación','Prototipo navegable en Figma con flujos principales y guía de estilo.',4200.00,14,1,'2026-10-31 19:56:47'),(6,3,13,'Mantenimiento preventivo de laptop','Limpieza, revisión de componentes, actualización y optimización del sistema.',600.00,2,1,'2026-11-01 19:56:47'),(7,3,14,'Configuración de red para oficina','Instalación y configuración de router, Wi-Fi y segmentación básica.',1200.00,3,1,'2026-11-02 19:56:47'),(8,3,15,'Instalación y configuración de software','Instalación de sistema operativo, paquetería y respaldo inicial.',450.00,1,1,'2026-11-03 19:56:47');
/*!40000 ALTER TABLE `servicios` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `solicitudes_cotizacion`
--

DROP TABLE IF EXISTS `solicitudes_cotizacion`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `solicitudes_cotizacion`
--

LOCK TABLES `solicitudes_cotizacion` WRITE;
/*!40000 ALTER TABLE `solicitudes_cotizacion` DISABLE KEYS */;
INSERT INTO `solicitudes_cotizacion` VALUES (1,2,1,'Necesito un sitio web para mi despacho contable con secciones de servicios, equipo y contacto.',4000.00,'cerrada','2026-11-16 19:56:47'),(2,3,4,'Quiero un logotipo para mi cafetería de especialidad.',1800.00,'cerrada','2026-11-06 19:56:47'),(3,2,6,'Mi laptop está lenta y se calienta; requiero mantenimiento.',700.00,'cerrada','2026-12-04 19:56:47'),(4,3,7,'Necesito configurar la red de mi oficina de 6 personas.',1500.00,'cerrada','2026-12-05 19:56:47'),(5,2,4,'Logotipo para un proyecto de ropa deportiva.',1500.00,'cerrada','2026-11-11 19:56:47'),(6,2,1,'Solicitud temporal para probar cancelación automática',NULL,'cancelada','2026-12-10 15:49:50'),(7,2,1,'Solicitud temporal para cotización vencida',NULL,'cotizada','2026-12-10 15:49:50');
/*!40000 ALTER TABLE `solicitudes_cotizacion` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `solicitudes_unicas`
--

DROP TABLE IF EXISTS `solicitudes_unicas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `solicitudes_unicas`
--

LOCK TABLES `solicitudes_unicas` WRITE;
/*!40000 ALTER TABLE `solicitudes_unicas` DISABLE KEYS */;
INSERT INTO `solicitudes_unicas` VALUES (1,'0ca11735-70c4-4ad8-8604-7cf02719bccd',NULL,'registro','2026-12-06 19:56:48'),(3,'de296480-bce2-4c82-917e-03a8ff0f0910',NULL,'registro','2026-12-06 19:56:48'),(5,'5fe52b74-f250-4ad8-98e9-36520cdcff3c',2,'mensaje_contrato','2026-12-06 19:56:51'),(6,'783d8fac-d69b-4922-b047-98c17de4b480',2,'contratar','2026-12-06 19:56:52'),(7,'35374cbd-5d6c-4393-924c-442d0d461247',1,'importar_xml','2026-12-06 19:56:52'),(8,'d77ec28a-ef27-4f6d-8cfc-804a29437e1f',7,'restablecer_password','2026-12-06 19:56:53'),(9,'976be722-f84b-47d9-a987-c942b65c36b0',2,'aprobar_etapa','2026-12-06 19:56:54'),(10,'4da3208d-823b-4c10-ba00-5eff2f339120',NULL,'registro','2026-12-08 13:35:03'),(11,'02080ad2-ec76-4a00-b63c-d6f1b0b22775',6,'cotizar','2026-12-10 15:49:50'),(15,'d9cd9918-938c-45ad-b38c-c39e7f781182',3,'contratar','2026-12-10 15:49:50'),(16,'c34d534c-c105-4a49-b976-ad841fee2490',6,'entregar_etapa','2026-12-10 15:49:50'),(17,'f26dc4cd-cec3-4c43-8d03-63b1961c0dbb',3,'aprobar_etapa','2026-12-10 15:49:50'),(18,'8a64281f-06cf-4a03-adae-4b13e6efa814',6,'entregar_etapa','2026-12-10 15:49:50'),(19,'e60196d3-2195-4b8b-873a-a46779b10bf7',3,'inconformidad','2026-12-10 15:49:50'),(21,'0d1fdfcf-0385-42f6-937b-ffb5f116b40a',4,'cotizar','2026-12-10 15:49:50'),(22,'467b5d79-8f96-400c-9ada-1e3584b728bd',2,'cancelar_solicitud','2026-12-10 15:49:50'),(23,'1f438530-6923-4ab8-843b-4d14bc12efb0',2,'cambiar_password','2026-12-10 15:49:50');
/*!40000 ALTER TABLE `solicitudes_unicas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tokens_recuperacion`
--

DROP TABLE IF EXISTS `tokens_recuperacion`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tokens_recuperacion`
--

LOCK TABLES `tokens_recuperacion` WRITE;
/*!40000 ALTER TABLE `tokens_recuperacion` DISABLE KEYS */;
INSERT INTO `tokens_recuperacion` VALUES (1,7,'5f35a5e8b4863c48550872e9c9e6ff0a05f8765c56ff43b978f2f4d047bde098','2026-12-06 20:26:53','2026-12-06 19:56:53','2026-12-06 19:56:53');
/*!40000 ALTER TABLE `tokens_recuperacion` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `usuarios`
--

DROP TABLE IF EXISTS `usuarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `usuarios`
--

LOCK TABLES `usuarios` WRITE;
/*!40000 ALTER TABLE `usuarios` DISABLE KEYS */;
INSERT INTO `usuarios` VALUES (1,3,'Admin','DobleClick','admin@dobleclick.test','$2y$10$qDNC3JuQPYoeG4xYZ7rt7ejdX.qMIdXyLJnhFA/zyK6EQmrAdGWR2','5500000001',NULL,'activo','2026-10-07 19:56:47','2026-12-06 19:56:50'),(2,1,'Carla','Méndez Soto','carla@dobleclick.test','$2y$10$zXvNk7ZBerne1/qnlDcd3ucIgQtEK0xPkLErnpx4a0zKi3LBsZU9K','5500000002',NULL,'activo','2026-10-17 19:56:47','2026-12-10 15:49:23'),(3,1,'Luis','Ortega Pérez','luis@dobleclick.test','$2y$10$Ls0ddlW6PTYPUhbQdouDpus9M6MI1TLkbe0P.lRhrDgTciQGJMUZa','5500000003',NULL,'activo','2026-10-19 19:56:47',NULL),(4,2,'Ana','Ruiz Campos','ana@dobleclick.test','$2y$10$Ls0ddlW6PTYPUhbQdouDpus9M6MI1TLkbe0P.lRhrDgTciQGJMUZa','5500000004','73b370ac7af91138d24821125d96d5aa.jpg','activo','2026-10-12 19:56:47','2026-12-15 15:51:16'),(5,2,'Diego','Vargas León','diego@dobleclick.test','$2y$10$Ls0ddlW6PTYPUhbQdouDpus9M6MI1TLkbe0P.lRhrDgTciQGJMUZa','5500000005',NULL,'activo','2026-10-13 19:56:47',NULL),(6,2,'Sofía','Herrera Díaz','sofia@dobleclick.test','$2y$10$Ls0ddlW6PTYPUhbQdouDpus9M6MI1TLkbe0P.lRhrDgTciQGJMUZa','5500000006',NULL,'activo','2026-10-15 19:56:47',NULL),(7,1,'Prueba','Automática','prueba_8ad79fc3@dobleclick.test','$2y$10$USTb7MP8MSLDvxcfaledeuDbKHUNCMd/YVuaXOQ87AiVdW7uAJteK','5512345678',NULL,'activo','2026-12-06 19:56:48','2026-12-06 19:56:53'),(9,1,'Prueba','Automática','d_ff2e6d@dobleclick.test','$2y$10$dJf3p7UAObGCyS9YDxQPmOJsLECxnJjVuwDtIYE0bJrXxPox.JB.i','5512345678',NULL,'activo','2026-12-06 19:56:48',NULL),(10,1,'Axell','Mendez','axell@mail.com','$2y$10$6GnZEUbutzbjYFqgeKFVMupy32RR0sxRtZ5ITHi82jU3AoJ9drYHa','5522123402','5e6031cb39b1f71f8e5c93955ea9b7cc.jpg','activo','2026-12-08 13:35:03','2026-12-08 16:06:04');
/*!40000 ALTER TABLE `usuarios` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Temporary view structure for view `v_contratos`
--

DROP TABLE IF EXISTS `v_contratos`;
/*!50001 DROP VIEW IF EXISTS `v_contratos`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `v_contratos` AS SELECT 
 1 AS `id_contrato`,
 1 AS `id_cotizacion`,
 1 AS `comision_pct`,
 1 AS `estado`,
 1 AS `fecha_inicio`,
 1 AS `fecha_fin`,
 1 AS `version`,
 1 AS `id_cliente`,
 1 AS `cliente_nombre`,
 1 AS `cliente_apellidos`,
 1 AS `id_perfil`,
 1 AS `id_usuario_prof`,
 1 AS `prof_nombre`,
 1 AS `prof_apellidos`,
 1 AS `id_servicio`,
 1 AS `servicio`,
 1 AS `monto_total`*/;
SET character_set_client = @saved_cs_client;

--
-- Final view structure for view `v_contratos`
--

/*!50001 DROP VIEW IF EXISTS `v_contratos`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_contratos` AS select `c`.`id_contrato` AS `id_contrato`,`c`.`id_cotizacion` AS `id_cotizacion`,`c`.`comision_pct` AS `comision_pct`,`c`.`estado` AS `estado`,`c`.`fecha_inicio` AS `fecha_inicio`,`c`.`fecha_fin` AS `fecha_fin`,`c`.`version` AS `version`,`s`.`id_cliente` AS `id_cliente`,`uc`.`nombre` AS `cliente_nombre`,`uc`.`apellidos` AS `cliente_apellidos`,`p`.`id_perfil` AS `id_perfil`,`p`.`id_usuario` AS `id_usuario_prof`,`up`.`nombre` AS `prof_nombre`,`up`.`apellidos` AS `prof_apellidos`,`sv`.`id_servicio` AS `id_servicio`,`sv`.`titulo` AS `servicio`,(select sum(`e`.`monto`) from `contrato_etapas` `e` where (`e`.`id_contrato` = `c`.`id_contrato`)) AS `monto_total` from ((((((`contratos` `c` join `cotizaciones` `q` on((`q`.`id_cotizacion` = `c`.`id_cotizacion`))) join `solicitudes_cotizacion` `s` on((`s`.`id_solicitud` = `q`.`id_solicitud`))) join `servicios` `sv` on((`sv`.`id_servicio` = `s`.`id_servicio`))) join `perfiles_profesionales` `p` on((`p`.`id_perfil` = `q`.`id_perfil`))) join `usuarios` `uc` on((`uc`.`id_usuario` = `s`.`id_cliente`))) join `usuarios` `up` on((`up`.`id_usuario` = `p`.`id_usuario`))) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-28 23:08:15
