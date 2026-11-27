-- MySQL dump 10.13  Distrib 8.4.3, for Win64 (x86_64)
--
-- Host: localhost    Database: bienes_informaticos1
-- ------------------------------------------------------
-- Server version	8.4.3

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
-- Table structure for table `activo_especifico`
--

DROP TABLE IF EXISTS `activo_especifico`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `activo_especifico` (
  `id_activo_especifico` int NOT NULL AUTO_INCREMENT,
  `id_grupo_activo` int NOT NULL,
  `nombre` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id_activo_especifico`),
  KEY `FK_activo_especifico_grupo` (`id_grupo_activo`),
  CONSTRAINT `FK_activo_especifico_grupo` FOREIGN KEY (`id_grupo_activo`) REFERENCES `grupo_activo` (`id_grupo_activo`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=38 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activo_especifico`
--

LOCK TABLES `activo_especifico` WRITE;
/*!40000 ALTER TABLE `activo_especifico` DISABLE KEYS */;
/*!40000 ALTER TABLE `activo_especifico` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `activo_generico`
--

DROP TABLE IF EXISTS `activo_generico`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `activo_generico` (
  `id_activo_generico` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id_activo_generico`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activo_generico`
--

LOCK TABLES `activo_generico` WRITE;
/*!40000 ALTER TABLE `activo_generico` DISABLE KEYS */;
/*!40000 ALTER TABLE `activo_generico` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `audit_log`
--

DROP TABLE IF EXISTS `audit_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_log` (
  `id_auditoria` bigint unsigned NOT NULL AUTO_INCREMENT,
  `occurred_at_utc` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `id_usuario` int DEFAULT NULL,
  `usuario_snapshot` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `accion` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `modulo` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `tabla_seccion` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_registro` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `resultado` enum('SUCCESS','FAILED','DENIED') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'SUCCESS',
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mac_address` char(17) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mac_source` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mac_observed_at_utc` datetime(6) DEFAULT NULL,
  `mac_confidence` enum('OBSERVADA_LOCAL','LOCAL_VERIFICADA','NO_DISPONIBLE','VERIFICADA_INSTITUCIONAL') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `session_id_hash` char(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `operation_id` char(36) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `observaciones` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `valores_antes` json DEFAULT NULL,
  `valores_despues` json DEFAULT NULL,
  `schema_version` smallint unsigned NOT NULL DEFAULT '1',
  PRIMARY KEY (`id_auditoria`),
  KEY `idx_audit_fecha` (`occurred_at_utc`),
  KEY `idx_audit_usuario` (`id_usuario`,`occurred_at_utc`),
  KEY `idx_audit_accion` (`accion`,`occurred_at_utc`),
  KEY `idx_audit_entidad` (`tabla_seccion`,`id_registro`),
  KEY `idx_audit_resultado` (`resultado`,`occurred_at_utc`),
  KEY `idx_audit_mac_observed` (`mac_observed_at_utc`),
  CONSTRAINT `fk_audit_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `bee_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=1337 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_log`
--

LOCK TABLES `audit_log` WRITE;
/*!40000 ALTER TABLE `audit_log` DISABLE KEYS */;
INSERT INTO `audit_log` VALUES (1336,'2026-11-27 09:03:31.779428',1,'bee','LOGIN','autenticacion','bee_users','1','SUCCESS','::1',NULL,'NO_DISPONIBLE',NULL,'NO_DISPONIBLE','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','327556ba87c0df143cc8ddef66cbef288bf62896d1176925c19147c47e0e6eaf',NULL,'Inicio de sesión exitoso.',NULL,NULL,1);
/*!40000 ALTER TABLE `audit_log` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `baja_resguardo`
--

DROP TABLE IF EXISTS `baja_resguardo`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `baja_resguardo` (
  `id_baja` int NOT NULL AUTO_INCREMENT,
  `id_resguardo` int NOT NULL,
  `id_bien` int NOT NULL,
  `fecha_baja` date NOT NULL,
  `numero_monitor` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `numero_serie_cpu` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `numero_serie_teclado` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `numero_serie_mouse` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `numero_serie_ups_cargador` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `observaciones` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id_baja`),
  KEY `FK_baja_resguardo` (`id_resguardo`),
  KEY `FK_baja_bien` (`id_bien`),
  CONSTRAINT `FK_baja_bien` FOREIGN KEY (`id_bien`) REFERENCES `bien` (`id_bien`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `FK_baja_resguardo` FOREIGN KEY (`id_resguardo`) REFERENCES `resguardo` (`id_resguardo`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=36 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `baja_resguardo`
--

LOCK TABLES `baja_resguardo` WRITE;
/*!40000 ALTER TABLE `baja_resguardo` DISABLE KEYS */;
/*!40000 ALTER TABLE `baja_resguardo` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bee_permisos`
--

DROP TABLE IF EXISTS `bee_permisos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bee_permisos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) DEFAULT NULL,
  `slug` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `creado` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bee_permisos_slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=161 DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bee_permisos`
--

LOCK TABLES `bee_permisos` WRITE;
/*!40000 ALTER TABLE `bee_permisos` DISABLE KEYS */;
INSERT INTO `bee_permisos` VALUES (4,'Guardar bienes','bienes-guardar','Registrar y editar bienes.','2026-09-22 11:43:25'),(5,'Inactivar bienes','bienes-inactivar','Cambiar el estado activo de bienes.','2026-09-22 11:43:25'),(7,'Exportar reportes','reportes-exportar','Exportar el inventario a PDF.','2026-09-22 11:43:25'),(8,'Generar documentos','documentos-generar','Generar tarjetas, resguardos y bajas.','2026-09-22 11:43:25'),(9,'Acceso de administrador','admin-access','Acceso total a la administración.','2026-09-22 11:43:45'),(10,'Consultar inventario','inventario-consultar','Acceso de consulta a los módulos del inventario.','2026-09-25 13:16:33'),(11,'Capturar catálogos','catalogos-guardar','Crear y editar información de catálogos.','2026-09-25 14:27:37'),(12,'Activar o desactivar catálogos','catalogos-inactivar','Cambiar el estado de catálogos.','2026-09-25 14:27:37'),(13,'Eliminar unidades administrativas','catalogos-eliminar','Eliminar unidades administrativas sin dependencias.','2026-09-25 14:27:37'),(107,'Consultar inicio','inicio-consultar','Acceso al panel principal.','2026-09-30 17:06:46'),(108,'Consultar bienes','bienes-consultar','Consultar inventario, detalle e identificación de bienes.','2026-09-30 17:06:46'),(109,'Crear bienes','bienes-crear','Registrar bienes nuevos.','2026-09-30 17:06:46'),(110,'Actualizar bienes','bienes-actualizar','Editar bienes existentes.','2026-09-30 17:06:46'),(111,'Activar bienes','bienes-activar','Reactivar bienes inactivos.','2026-09-30 17:06:46'),(112,'Desactivar bienes','bienes-desactivar','Inactivar bienes activos.','2026-09-30 17:06:46'),(113,'Imprimir bienes','bienes-imprimir','Imprimir la etiqueta/código QR de un bien.','2026-09-30 17:06:46'),(114,'Consultar catálogos','catalogos-consultar','Consultar los catálogos del sistema.','2026-09-30 17:06:46'),(115,'Crear catálogos','catalogos-crear','Crear registros de catálogo.','2026-09-30 17:06:46'),(116,'Actualizar catálogos','catalogos-actualizar','Editar registros y asignaciones de catálogo.','2026-09-30 17:06:46'),(117,'Activar catálogos','catalogos-activar','Reactivar registros de catálogo.','2026-09-30 17:06:46'),(118,'Desactivar catálogos','catalogos-desactivar','Inactivar registros de catálogo.','2026-09-30 17:06:46'),(119,'Consultar resguardos','resguardos-consultar','Consultar resguardos y sus detalles.','2026-09-30 17:06:46'),(120,'Consultar movimientos','movimientos-consultar','Consultar el histórico de movimientos.','2026-09-30 17:06:46'),(121,'Consultar documentos','documentos-consultar','Acceder a formularios y datos previos de documentos.','2026-09-30 17:06:46'),(122,'Consultar usuarios','usuarios-consultar','Consultar la lista y los datos administrativos de usuarios.','2026-09-30 17:06:46'),(123,'Crear usuarios','usuarios-crear','Registrar cuentas de usuario.','2026-09-30 17:06:46'),(124,'Actualizar usuarios','usuarios-actualizar','Modificar datos y asignar roles a usuarios.','2026-09-30 17:06:46'),(125,'Eliminar usuarios','usuarios-eliminar','Eliminar físicamente cuentas de usuario.','2026-09-30 17:06:46'),(126,'Activar usuarios','usuarios-activar','Activar cuentas de usuario.','2026-09-30 17:06:46'),(127,'Desactivar usuarios','usuarios-desactivar','Desactivar cuentas de usuario.','2026-09-30 17:06:46'),(128,'Cerrar sesiones de usuarios','usuarios-cerrar-sesion','Invalidar la sesión activa de otro usuario.','2026-09-30 17:06:46'),(129,'Consultar roles y permisos','roles-consultar','Consultar la matriz y el acceso efectivo de usuarios.','2026-09-30 17:06:46'),(130,'Modificar permisos de roles','permisos-actualizar','Cambiar los permisos asignados a roles.','2026-09-30 17:06:46'),(138,'Consultar traspasos','traspasos-consultar','Consultar expedientes de traspaso.','2026-10-02 16:24:58'),(139,'Crear traspaso','traspasos-crear','Crear expedientes de traspaso.','2026-10-02 16:24:58'),(140,'Modificar traspaso','traspasos-modificar','Modificar expedientes en estados permitidos.','2026-10-02 16:24:58'),(141,'Cancelar traspaso','traspasos-cancelar','Cancelar expedientes antes de autorización.','2026-10-02 16:24:58'),(142,'Subir documentos de traspaso','traspasos-subir-documento','Cargar oficio y documentos en el expediente.','2026-10-02 16:24:58'),(143,'Autorizar traspaso','traspasos-autorizar','Autorizar traspasos entre unidades.','2026-10-02 16:24:58'),(144,'Rechazar traspaso','traspasos-rechazar','Rechazar traspasos entre unidades.','2026-10-02 16:24:58'),(145,'Ejecutar traspaso','traspasos-ejecutar','Completar el cambio patrimonial.','2026-10-02 16:24:58'),(146,'Confirmar entrega','traspasos-confirmar-entrega','Registrar la confirmación de entrega.','2026-10-02 16:24:58'),(147,'Confirmar recepción','traspasos-confirmar-recepcion','Registrar la confirmación de recepción.','2026-10-02 16:24:58'),(148,'Generar Tarjeta de Resguardo','traspasos-generar-tarjeta','Generar tarjeta posterior al traspaso.','2026-10-02 16:24:58'),(149,'Generar Resguardo del Equipo','traspasos-generar-resguardo','Generar resguardo del equipo posterior al traspaso.','2026-10-02 16:24:58'),(150,'Descargar documentos de traspaso','traspasos-descargar-documentos','Descargar documentos autorizados del expediente.','2026-10-02 16:24:58'),(151,'Consultar auditor├¡a del sistema','auditoria-consultar','Consultar el Registro de Auditor├¡a del Sistema.','2026-10-22 10:47:00'),(152,'Consultar revisiones','revisiones-consultar','Consultar campañas, revisiones e historial de revisión.','2026-11-26 17:14:50'),(153,'Registrar revisiones','revisiones-registrar','Registrar una revisión física sin modificar automáticamente los datos patrimoniales.','2026-11-26 17:14:50'),(154,'Administrar campa├▒as de revisi├│n','revisiones-campanas-administrar','Gestionar campañas de revisión y cancelarlas.','2026-11-26 17:14:50'),(155,'Anular revisiones','revisiones-anular','Anular una revisión conservando su historial y motivo.','2026-11-26 17:14:50'),(156,'Exportar reportes de revisi├│n','revisiones-exportar','Exportar el seguimiento de campañas y revisiones.','2026-11-26 17:14:50'),(159,'Crear campa├▒as de revisi├│n','revisiones-campanas-crear','Crear campañas y asignar sus bienes participantes.','2026-11-27 02:32:18'),(160,'Cancelar campa├▒as de revisi├│n','revisiones-campanas-cancelar','Cancelar campañas de revisión vigentes.','2026-11-27 02:32:18');
/*!40000 ALTER TABLE `bee_permisos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bee_profile_security_attempts`
--

DROP TABLE IF EXISTS `bee_profile_security_attempts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bee_profile_security_attempts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `action` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `session_fingerprint` char(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip_fingerprint` char(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `succeeded` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  KEY `idx_profile_security_user_action_time` (`user_id`,`action`,`created_at`),
  KEY `idx_profile_security_session_action_time` (`session_fingerprint`,`action`,`created_at`),
  KEY `idx_profile_security_ip_action_time` (`ip_fingerprint`,`action`,`created_at`),
  CONSTRAINT `fk_profile_security_user` FOREIGN KEY (`user_id`) REFERENCES `bee_users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=39 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bee_profile_security_attempts`
--

LOCK TABLES `bee_profile_security_attempts` WRITE;
/*!40000 ALTER TABLE `bee_profile_security_attempts` DISABLE KEYS */;
/*!40000 ALTER TABLE `bee_profile_security_attempts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bee_roles`
--

DROP TABLE IF EXISTS `bee_roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bee_roles` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) DEFAULT NULL,
  `slug` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL,
  `creado` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bee_roles_slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bee_roles`
--

LOCK TABLES `bee_roles` WRITE;
/*!40000 ALTER TABLE `bee_roles` DISABLE KEYS */;
INSERT INTO `bee_roles` VALUES (4,'Administrador','admin','2026-09-22 11:43:25'),(6,'Consultor','consultor','2026-09-25 13:16:33'),(7,'Capturista','capturista','2026-09-25 13:29:21');
/*!40000 ALTER TABLE `bee_roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bee_roles_permisos`
--

DROP TABLE IF EXISTS `bee_roles_permisos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bee_roles_permisos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_role` int NOT NULL,
  `id_permiso` int NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bee_roles_permisos` (`id_role`,`id_permiso`),
  KEY `fk_bee_roles_permisos_permission` (`id_permiso`),
  CONSTRAINT `fk_bee_roles_permisos_permission` FOREIGN KEY (`id_permiso`) REFERENCES `bee_permisos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bee_roles_permisos_role` FOREIGN KEY (`id_role`) REFERENCES `bee_roles` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=387 DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bee_roles_permisos`
--

LOCK TABLES `bee_roles_permisos` WRITE;
/*!40000 ALTER TABLE `bee_roles_permisos` DISABLE KEYS */;
INSERT INTO `bee_roles_permisos` VALUES (22,4,9),(144,4,122),(145,4,123),(146,4,124),(147,4,125),(148,4,126),(149,4,127),(150,4,128),(151,4,129),(152,4,130),(261,4,151),(293,6,7),(32,6,8),(31,6,10),(382,6,107),(315,6,108),(312,6,114),(123,6,119),(125,6,120),(132,6,121),(180,6,138),(255,6,150),(386,6,152),(26,7,4),(368,7,7),(27,7,8),(25,7,10),(28,7,11),(340,7,107),(341,7,108),(379,7,109),(363,7,110),(364,7,111),(365,7,112),(366,7,113),(361,7,114),(360,7,115),(359,7,116),(356,7,119),(358,7,120),(357,7,121),(352,7,138),(228,7,139),(229,7,140),(169,7,142),(170,7,145),(171,7,146),(172,7,147),(173,7,148),(174,7,149),(175,7,150),(383,7,152),(384,7,153);
/*!40000 ALTER TABLE `bee_roles_permisos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bee_user_sessions`
--

DROP TABLE IF EXISTS `bee_user_sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bee_user_sessions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` int NOT NULL,
  `token_hash` char(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `auth_generation` char(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `session_id_hash` char(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `last_access_at` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `expires_at` datetime(6) NOT NULL,
  `revoked_at` datetime(6) DEFAULT NULL,
  `revoke_reason` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `replaced_by_session_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bee_user_sessions_public_id` (`public_id`),
  UNIQUE KEY `uq_bee_user_sessions_token_hash` (`token_hash`),
  KEY `idx_bee_user_sessions_user_active` (`user_id`,`revoked_at`,`expires_at`),
  KEY `idx_bee_user_sessions_last_access` (`user_id`,`last_access_at`),
  KEY `fk_bee_user_sessions_replaced_by` (`replaced_by_session_id`),
  CONSTRAINT `fk_bee_user_sessions_replaced_by` FOREIGN KEY (`replaced_by_session_id`) REFERENCES `bee_user_sessions` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_bee_user_sessions_user` FOREIGN KEY (`user_id`) REFERENCES `bee_users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=38 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bee_user_sessions`
--

LOCK TABLES `bee_user_sessions` WRITE;
/*!40000 ALTER TABLE `bee_user_sessions` DISABLE KEYS */;
INSERT INTO `bee_user_sessions` VALUES (37,'ec6bfee5a5eb992d53c213950eef73b68f1d526109ed33f169357ac9c9438193',1,'88978b4391aa9444daba44bab4523f37fa74555e6e2a1790d738fd0e792f4f76','fdab1123dbf6fe9e6e69d10e2dc1bbbe66426bb87a82e9de0d194adbbf562426','b3e149208f861d280de76468a649ff5fa8bc0f11e61d3f265538315ef7a0c673','2026-11-27 03:03:10.120124','2026-11-27 09:03:40.008082','2026-12-04 09:03:10.000000',NULL,NULL,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36');
/*!40000 ALTER TABLE `bee_user_sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bee_users`
--

DROP TABLE IF EXISTS `bee_users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bee_users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `auth_token` varchar(255) DEFAULT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(100) NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `apellido_paterno` varchar(80) NOT NULL DEFAULT '',
  `apellido_materno` varchar(80) NOT NULL DEFAULT '',
  `telefono` varchar(15) NOT NULL DEFAULT '',
  `rol` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL DEFAULT 'consultor',
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_bee_users_rol` (`rol`),
  CONSTRAINT `fk_bee_users_rol` FOREIGN KEY (`rol`) REFERENCES `bee_roles` (`slug`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bee_users`
--

LOCK TABLES `bee_users` WRITE;
/*!40000 ALTER TABLE `bee_users` DISABLE KEYS */;
INSERT INTO `bee_users` VALUES (1,'$2y$10$AWM1ugpKqSTk3yw7tMIoIOUt6VjAhyAQ9eZ0J9FqRgU6aLJJrhhFa','bee','$2y$10$xHEI5cJ3q7rBJaL.M9qBRe909ahHvIZVTfRRxlLqfnWwAYwWQE/Wu','jslocal@localhost.com','bee','','','','admin',1,'2021-12-05 15:52:17');
/*!40000 ALTER TABLE `bee_users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bien`
--

DROP TABLE IF EXISTS `bien`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bien` (
  `id_bien` int NOT NULL AUTO_INCREMENT,
  `numero_inventario` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `clave_interna` varchar(18) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nic_cea` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `id_unidad` int NOT NULL,
  `id_activo_especifico` int DEFAULT NULL,
  `nombre_bien` varchar(250) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_material` int DEFAULT NULL,
  `id_marca` int DEFAULT NULL,
  `id_modelo` int DEFAULT NULL,
  `id_color` int DEFAULT NULL,
  `id_estado_uso` int DEFAULT NULL,
  `numero_serie` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `caracteristicas` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `observaciones` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_alta` date DEFAULT NULL,
  `fecha_adquisicion` date DEFAULT NULL,
  `fecha_elaboracion` date DEFAULT NULL,
  `fecha_asignacion` date DEFAULT NULL,
  `valor` decimal(18,2) DEFAULT NULL,
  `id_ubicacion` int DEFAULT NULL,
  `piso` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `seccion_ala` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cubiculo` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_registro` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id_bien`),
  UNIQUE KEY `numero_inventario` (`numero_inventario`),
  UNIQUE KEY `uq_bien_clave_interna` (`clave_interna`),
  KEY `FK_bien_unidad` (`id_unidad`),
  KEY `FK_bien_activo_especifico` (`id_activo_especifico`),
  KEY `FK_bien_marca` (`id_marca`),
  KEY `FK_bien_modelo` (`id_modelo`),
  KEY `FK_bien_estado` (`id_estado_uso`),
  KEY `FK_bien_ubicacion` (`id_ubicacion`),
  KEY `idx_bien_inventario` (`numero_inventario`),
  KEY `idx_bien_serie` (`numero_serie`),
  KEY `idx_bien_activo` (`activo`),
  KEY `idx_bien_clave_interna` (`clave_interna`),
  KEY `FK_bien_material` (`id_material`),
  KEY `FK_bien_color` (`id_color`),
  CONSTRAINT `FK_bien_activo_especifico` FOREIGN KEY (`id_activo_especifico`) REFERENCES `activo_especifico` (`id_activo_especifico`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `FK_bien_color` FOREIGN KEY (`id_color`) REFERENCES `color` (`id_color`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `FK_bien_estado` FOREIGN KEY (`id_estado_uso`) REFERENCES `estado_uso` (`id_estado_uso`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `FK_bien_marca` FOREIGN KEY (`id_marca`) REFERENCES `marca` (`id_marca`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `FK_bien_material` FOREIGN KEY (`id_material`) REFERENCES `material` (`id_material`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `FK_bien_modelo` FOREIGN KEY (`id_modelo`) REFERENCES `modelo` (`id_modelo`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `FK_bien_ubicacion` FOREIGN KEY (`id_ubicacion`) REFERENCES `ubicacion` (`id_ubicacion`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `FK_bien_unidad` FOREIGN KEY (`id_unidad`) REFERENCES `unidad_administrativa` (`id_unidad`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=38 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bien`
--

LOCK TABLES `bien` WRITE;
/*!40000 ALTER TABLE `bien` DISABLE KEYS */;
/*!40000 ALTER TABLE `bien` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `codigo_barra`
--

DROP TABLE IF EXISTS `codigo_barra`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `codigo_barra` (
  `id_codigo_barra` int NOT NULL AUTO_INCREMENT,
  `id_bien` int NOT NULL,
  `codigo` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipo_codigo` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'CODE128',
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `fecha_generacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_codigo_barra`),
  UNIQUE KEY `codigo` (`codigo`),
  KEY `FK_codigo_barra_bien` (`id_bien`),
  CONSTRAINT `FK_codigo_barra_bien` FOREIGN KEY (`id_bien`) REFERENCES `bien` (`id_bien`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `codigo_barra`
--

LOCK TABLES `codigo_barra` WRITE;
/*!40000 ALTER TABLE `codigo_barra` DISABLE KEYS */;
/*!40000 ALTER TABLE `codigo_barra` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `color`
--

DROP TABLE IF EXISTS `color`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `color` (
  `id_color` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombre_normalizado` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id_color`),
  UNIQUE KEY `uq_color_nombre_normalizado` (`nombre_normalizado`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `color`
--

LOCK TABLES `color` WRITE;
/*!40000 ALTER TABLE `color` DISABLE KEYS */;
/*!40000 ALTER TABLE `color` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `componente`
--

DROP TABLE IF EXISTS `componente`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `componente` (
  `id_componente` int NOT NULL AUTO_INCREMENT,
  `id_bien` int NOT NULL,
  `tipo_componente` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `modelo` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `marca` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `numero_serie` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `numero_inventario` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id_componente`),
  KEY `FK_componente_bien` (`id_bien`),
  CONSTRAINT `FK_componente_bien` FOREIGN KEY (`id_bien`) REFERENCES `bien` (`id_bien`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `componente`
--

LOCK TABLES `componente` WRITE;
/*!40000 ALTER TABLE `componente` DISABLE KEYS */;
/*!40000 ALTER TABLE `componente` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `estado_uso`
--

DROP TABLE IF EXISTS `estado_uso`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `estado_uso` (
  `id_estado_uso` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id_estado_uso`),
  UNIQUE KEY `nombre` (`nombre`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `estado_uso`
--

LOCK TABLES `estado_uso` WRITE;
/*!40000 ALTER TABLE `estado_uso` DISABLE KEYS */;
INSERT INTO `estado_uso` VALUES (1,'Bueno',1),(2,'Regular',1),(3,'Malo',1);
/*!40000 ALTER TABLE `estado_uso` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `grupo_activo`
--

DROP TABLE IF EXISTS `grupo_activo`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `grupo_activo` (
  `id_grupo_activo` int NOT NULL AUTO_INCREMENT,
  `id_activo_generico` int NOT NULL,
  `nombre` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id_grupo_activo`),
  KEY `FK_grupo_activo_generico` (`id_activo_generico`),
  CONSTRAINT `FK_grupo_activo_generico` FOREIGN KEY (`id_activo_generico`) REFERENCES `activo_generico` (`id_activo_generico`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=32 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `grupo_activo`
--

LOCK TABLES `grupo_activo` WRITE;
/*!40000 ALTER TABLE `grupo_activo` DISABLE KEYS */;
/*!40000 ALTER TABLE `grupo_activo` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `marca`
--

DROP TABLE IF EXISTS `marca`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `marca` (
  `id_marca` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id_marca`),
  UNIQUE KEY `nombre` (`nombre`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `marca`
--

LOCK TABLES `marca` WRITE;
/*!40000 ALTER TABLE `marca` DISABLE KEYS */;
/*!40000 ALTER TABLE `marca` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `material`
--

DROP TABLE IF EXISTS `material`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `material` (
  `id_material` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombre_normalizado` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id_material`),
  UNIQUE KEY `uq_material_nombre_normalizado` (`nombre_normalizado`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `material`
--

LOCK TABLES `material` WRITE;
/*!40000 ALTER TABLE `material` DISABLE KEYS */;
/*!40000 ALTER TABLE `material` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `modelo`
--

DROP TABLE IF EXISTS `modelo`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `modelo` (
  `id_modelo` int NOT NULL AUTO_INCREMENT,
  `id_marca` int NOT NULL,
  `nombre` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id_modelo`),
  KEY `FK_modelo_marca` (`id_marca`),
  CONSTRAINT `FK_modelo_marca` FOREIGN KEY (`id_marca`) REFERENCES `marca` (`id_marca`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=34 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `modelo`
--

LOCK TABLES `modelo` WRITE;
/*!40000 ALTER TABLE `modelo` DISABLE KEYS */;
/*!40000 ALTER TABLE `modelo` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `movimiento_bien`
--

DROP TABLE IF EXISTS `movimiento_bien`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `movimiento_bien` (
  `id_movimiento` int NOT NULL AUTO_INCREMENT,
  `id_bien` int NOT NULL,
  `id_usuario` int DEFAULT NULL,
  `usuario_nombre` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unidad_anterior` varchar(250) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `codigo_ua_anterior` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unidad_nueva` varchar(250) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `codigo_ua_nueva` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ubicacion_anterior_detalle` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ubicacion_nueva_detalle` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `csp_anterior` varchar(9) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nombre_resguardante_anterior` varchar(305) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `csp_nuevo` varchar(9) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nombre_resguardante_nuevo` varchar(305) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unidad_resguardante_anterior` varchar(250) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `codigo_ua_resguardante_anterior` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unidad_resguardante_nueva` varchar(250) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `codigo_ua_resguardante_nueva` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado_anterior` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado_nuevo` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tipo_movimiento` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ubicacion_anterior` int DEFAULT NULL,
  `ubicacion_nueva` int DEFAULT NULL,
  `resguardante_anterior` int DEFAULT NULL,
  `resguardante_nuevo` int DEFAULT NULL,
  `id_resguardo_anterior` int DEFAULT NULL,
  `id_resguardo_nuevo` int DEFAULT NULL,
  `fecha_movimiento` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `motivo` varchar(250) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `observaciones` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id_movimiento`),
  KEY `FK_movimiento_ubicacion_anterior` (`ubicacion_anterior`),
  KEY `FK_movimiento_ubicacion_nueva` (`ubicacion_nueva`),
  KEY `FK_movimiento_resguardante_anterior` (`resguardante_anterior`),
  KEY `FK_movimiento_resguardante_nuevo` (`resguardante_nuevo`),
  KEY `FK_movimiento_resguardo_anterior` (`id_resguardo_anterior`),
  KEY `FK_movimiento_resguardo_nuevo` (`id_resguardo_nuevo`),
  KEY `idx_movimiento_bien_fecha` (`id_bien`,`fecha_movimiento`),
  KEY `idx_movimiento_usuario` (`id_usuario`),
  CONSTRAINT `FK_movimiento_bien` FOREIGN KEY (`id_bien`) REFERENCES `bien` (`id_bien`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `FK_movimiento_resguardante_anterior` FOREIGN KEY (`resguardante_anterior`) REFERENCES `resguardante` (`id_resguardante`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `FK_movimiento_resguardante_nuevo` FOREIGN KEY (`resguardante_nuevo`) REFERENCES `resguardante` (`id_resguardante`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `FK_movimiento_resguardo_anterior` FOREIGN KEY (`id_resguardo_anterior`) REFERENCES `resguardo` (`id_resguardo`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `FK_movimiento_resguardo_nuevo` FOREIGN KEY (`id_resguardo_nuevo`) REFERENCES `resguardo` (`id_resguardo`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `FK_movimiento_ubicacion_anterior` FOREIGN KEY (`ubicacion_anterior`) REFERENCES `ubicacion` (`id_ubicacion`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `FK_movimiento_ubicacion_nueva` FOREIGN KEY (`ubicacion_nueva`) REFERENCES `ubicacion` (`id_ubicacion`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `FK_movimiento_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `bee_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=166 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `movimiento_bien`
--

LOCK TABLES `movimiento_bien` WRITE;
/*!40000 ALTER TABLE `movimiento_bien` DISABLE KEYS */;
/*!40000 ALTER TABLE `movimiento_bien` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `options`
--

DROP TABLE IF EXISTS `options`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `options` (
  `id` int NOT NULL AUTO_INCREMENT,
  `option` varchar(255) DEFAULT NULL,
  `val` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `options`
--

LOCK TABLES `options` WRITE;
/*!40000 ALTER TABLE `options` DISABLE KEYS */;
/*!40000 ALTER TABLE `options` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_requests`
--

DROP TABLE IF EXISTS `password_reset_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `method` enum('email','whatsapp') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `lookup_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `request_ip_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `code_hash` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL,
  `attempts` tinyint unsigned NOT NULL DEFAULT '0',
  `verified_at` datetime DEFAULT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_password_reset_lookup_created` (`lookup_hash`,`created_at`),
  KEY `idx_password_reset_ip_created` (`request_ip_hash`,`created_at`),
  KEY `idx_password_reset_user_state` (`user_id`,`used_at`,`expires_at`),
  CONSTRAINT `fk_password_reset_user` FOREIGN KEY (`user_id`) REFERENCES `bee_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_requests`
--

LOCK TABLES `password_reset_requests` WRITE;
/*!40000 ALTER TABLE `password_reset_requests` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `resguardante`
--

DROP TABLE IF EXISTS `resguardante`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `resguardante` (
  `id_resguardante` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `apellido_paterno` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `apellido_materno` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `csp` varchar(9) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_unidad` int DEFAULT NULL,
  `notas` varchar(250) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id_resguardante`),
  UNIQUE KEY `uq_resguardante_csp` (`csp`),
  KEY `idx_resguardante_unidad` (`id_unidad`),
  CONSTRAINT `FK_resguardante_unidad` FOREIGN KEY (`id_unidad`) REFERENCES `unidad_administrativa` (`id_unidad`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `resguardante`
--

LOCK TABLES `resguardante` WRITE;
/*!40000 ALTER TABLE `resguardante` DISABLE KEYS */;
/*!40000 ALTER TABLE `resguardante` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `resguardo`
--

DROP TABLE IF EXISTS `resguardo`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `resguardo` (
  `id_resguardo` int NOT NULL AUTO_INCREMENT,
  `id_bien` int NOT NULL,
  `id_resguardante` int NOT NULL,
  `csp` varchar(9) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipo_equipo` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado_equipo` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `observaciones` varchar(250) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `candado` char(2) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_asignacion` date DEFAULT NULL,
  `fecha_devolucion` date DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id_resguardo`),
  KEY `FK_resguardo_resguardante` (`id_resguardante`),
  KEY `idx_resguardo_vigente` (`id_bien`,`activo`),
  KEY `idx_resguardo_csp` (`csp`),
  CONSTRAINT `FK_resguardo_bien` FOREIGN KEY (`id_bien`) REFERENCES `bien` (`id_bien`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `FK_resguardo_csp` FOREIGN KEY (`csp`) REFERENCES `resguardante` (`csp`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `FK_resguardo_resguardante` FOREIGN KEY (`id_resguardante`) REFERENCES `resguardante` (`id_resguardante`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=103 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `resguardo`
--

LOCK TABLES `resguardo` WRITE;
/*!40000 ALTER TABLE `resguardo` DISABLE KEYS */;
/*!40000 ALTER TABLE `resguardo` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `revision_bien`
--

DROP TABLE IF EXISTS `revision_bien`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `revision_bien` (
  `id_revision` int NOT NULL AUTO_INCREMENT,
  `id_bien` int NOT NULL,
  `id_campana` int DEFAULT NULL,
  `id_usuario_revisor` int DEFAULT NULL,
  `fecha_revision` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `resultado` enum('CONFORME','CON_OBSERVACIONES','NO_LOCALIZADO') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_estado_uso` int DEFAULT NULL,
  `ubicacion_esperada` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `resguardante_esperado` varchar(305) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ubicacion_verificada` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `observaciones` varchar(1500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `anulada` tinyint(1) NOT NULL DEFAULT '0',
  `motivo_anulacion` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `id_usuario_anula` int DEFAULT NULL,
  `fecha_anulacion` datetime DEFAULT NULL,
  PRIMARY KEY (`id_revision`),
  KEY `idx_revision_bien_fecha` (`id_bien`,`fecha_revision`),
  KEY `idx_revision_campana_bien` (`id_campana`,`id_bien`),
  KEY `fk_revision_bien_revisor` (`id_usuario_revisor`),
  KEY `fk_revision_bien_anula` (`id_usuario_anula`),
  KEY `fk_revision_bien_estado` (`id_estado_uso`),
  CONSTRAINT `fk_revision_bien_anula` FOREIGN KEY (`id_usuario_anula`) REFERENCES `bee_users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_revision_bien_bien` FOREIGN KEY (`id_bien`) REFERENCES `bien` (`id_bien`) ON DELETE RESTRICT,
  CONSTRAINT `fk_revision_bien_campana` FOREIGN KEY (`id_campana`) REFERENCES `revision_campana` (`id_campana`) ON DELETE RESTRICT,
  CONSTRAINT `fk_revision_bien_estado` FOREIGN KEY (`id_estado_uso`) REFERENCES `estado_uso` (`id_estado_uso`) ON DELETE SET NULL,
  CONSTRAINT `fk_revision_bien_revisor` FOREIGN KEY (`id_usuario_revisor`) REFERENCES `bee_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `revision_bien`
--

LOCK TABLES `revision_bien` WRITE;
/*!40000 ALTER TABLE `revision_bien` DISABLE KEYS */;
/*!40000 ALTER TABLE `revision_bien` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `revision_campana`
--

DROP TABLE IF EXISTS `revision_campana`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `revision_campana` (
  `id_campana` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `alcance` enum('UNIDAD','RESGUARDANTE','SELECCION') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_unidad` int DEFAULT NULL,
  `id_resguardante` int DEFAULT NULL,
  `fecha_inicio` date NOT NULL,
  `fecha_limite` date NOT NULL,
  `estado` enum('BORRADOR','VIGENTE','CERRADA','CANCELADA') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'BORRADOR',
  `id_usuario_creador` int DEFAULT NULL,
  `fecha_creacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_actualizacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_campana`),
  KEY `idx_revision_campana_estado_fechas` (`estado`,`fecha_inicio`,`fecha_limite`),
  KEY `fk_revision_campana_usuario` (`id_usuario_creador`),
  KEY `idx_revision_campana_unidad` (`id_unidad`),
  KEY `idx_revision_campana_resguardante` (`id_resguardante`),
  CONSTRAINT `fk_revision_campana_usuario` FOREIGN KEY (`id_usuario_creador`) REFERENCES `bee_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `revision_campana`
--

LOCK TABLES `revision_campana` WRITE;
/*!40000 ALTER TABLE `revision_campana` DISABLE KEYS */;
/*!40000 ALTER TABLE `revision_campana` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `revision_campana_bien`
--

DROP TABLE IF EXISTS `revision_campana_bien`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `revision_campana_bien` (
  `id_campana_bien` int NOT NULL AUTO_INCREMENT,
  `id_campana` int NOT NULL,
  `id_bien` int NOT NULL,
  `estado` enum('PENDIENTE','REVISADO','FUERA_ALCANCE') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'PENDIENTE',
  `motivo_fuera_alcance` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_asignacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_campana_bien`),
  UNIQUE KEY `uq_revision_campana_bien` (`id_campana`,`id_bien`),
  KEY `idx_revision_campana_bien_estado` (`id_campana`,`estado`),
  KEY `fk_revision_campana_bien_bien` (`id_bien`),
  CONSTRAINT `fk_revision_campana_bien_bien` FOREIGN KEY (`id_bien`) REFERENCES `bien` (`id_bien`) ON DELETE RESTRICT,
  CONSTRAINT `fk_revision_campana_bien_campana` FOREIGN KEY (`id_campana`) REFERENCES `revision_campana` (`id_campana`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `revision_campana_bien`
--

LOCK TABLES `revision_campana_bien` WRITE;
/*!40000 ALTER TABLE `revision_campana_bien` DISABLE KEYS */;
/*!40000 ALTER TABLE `revision_campana_bien` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tipo_unidad_administrativa`
--

DROP TABLE IF EXISTS `tipo_unidad_administrativa`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tipo_unidad_administrativa` (
  `clave_tipo` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombre` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `campo_visual` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `orden` smallint unsigned NOT NULL DEFAULT '0',
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`clave_tipo`),
  UNIQUE KEY `uq_tipo_unidad_nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tipo_unidad_administrativa`
--

LOCK TABLES `tipo_unidad_administrativa` WRITE;
/*!40000 ALTER TABLE `tipo_unidad_administrativa` DISABLE KEYS */;
INSERT INTO `tipo_unidad_administrativa` VALUES ('AREA','Área',NULL,110,0),('COORDINACION','Coordinación',NULL,100,0),('DELEGACION_ADMINISTRATIVA','Delegación Administrativa','delegacion_administrativa',50,0),('DEPARTAMENTO','Departamento','departamento',60,1),('DIRECCION','Dirección','direccion_secretaria',30,1),('DIRECCION_AREA','Dirección de área','direccion_area',40,1),('OFICINA','Oficina','oficina',70,1),('OTRO','Otro',NULL,999,0),('PENDIENTE','Pendiente de asignar',NULL,999,1),('SECRETARIA','Secretaría','secretaria',10,1),('STAFF','STAFF','subsecretaria',25,1),('SUBDIRECCION','Subdirección','subsecretaria',50,1),('SUBSECRETARIA','Subsecretaría','subsecretaria',20,1),('UNIDAD','Unidad',NULL,120,0);
/*!40000 ALTER TABLE `tipo_unidad_administrativa` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `traspaso`
--

DROP TABLE IF EXISTS `traspaso`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `traspaso` (
  `id_traspaso` int NOT NULL AUTO_INCREMENT,
  `folio` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipo` enum('ENTRE_UNIDADES','MISMA_UNIDAD') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `estado` enum('CREADO','PENDIENTE_AUTORIZACION','AUTORIZADO','PENDIENTE_ENTREGA','ENTREGA_CONFIRMADA','PENDIENTE_RECEPCION','DOCUMENTOS','FIRMA','PENDIENTE_VALIDACION','VALIDADO','COMPLETADO','RECHAZADO','CANCELADO') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'CREADO',
  `id_unidad_origen` int NOT NULL,
  `id_unidad_destino` int NOT NULL,
  `id_resguardante_destino` int NOT NULL,
  `id_usuario_creador` int DEFAULT NULL,
  `id_usuario_autoriza` int DEFAULT NULL,
  `fecha_autorizacion` datetime DEFAULT NULL,
  `id_usuario_rechaza` int DEFAULT NULL,
  `fecha_rechazo` datetime DEFAULT NULL,
  `motivo_rechazo` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tipo_entrega` enum('RESGUARDANTE_ACTUAL','ADMINISTRADOR') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `id_resguardante_entrega` int DEFAULT NULL,
  `id_usuario_entrega_persona` int DEFAULT NULL,
  `id_usuario_confirma_entrega` int DEFAULT NULL,
  `fecha_entrega` datetime DEFAULT NULL,
  `id_usuario_confirma_recepcion` int DEFAULT NULL,
  `fecha_recepcion` datetime DEFAULT NULL,
  `id_usuario_cancela` int DEFAULT NULL,
  `fecha_cancelacion` datetime DEFAULT NULL,
  `motivo_cancelacion` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `id_traspaso_revertido` int DEFAULT NULL,
  `id_usuario_reversion` int DEFAULT NULL,
  `fecha_reversion` datetime DEFAULT NULL,
  `motivo_reversion` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `motivo` varchar(250) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `observaciones` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_creacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_actualizacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `fecha_completado` datetime DEFAULT NULL,
  PRIMARY KEY (`id_traspaso`),
  UNIQUE KEY `uq_traspaso_folio` (`folio`),
  KEY `idx_traspaso_reversion` (`id_traspaso_revertido`),
  KEY `idx_traspaso_estado_fecha` (`estado`,`fecha_creacion`),
  KEY `idx_traspaso_unidades` (`id_unidad_origen`,`id_unidad_destino`),
  KEY `idx_traspaso_resguardantes` (`id_resguardante_entrega`,`id_resguardante_destino`),
  KEY `fk_traspaso_unidad_destino` (`id_unidad_destino`),
  KEY `fk_traspaso_resguardante_destino` (`id_resguardante_destino`),
  KEY `fk_traspaso_creador` (`id_usuario_creador`),
  KEY `fk_traspaso_autoriza` (`id_usuario_autoriza`),
  KEY `fk_traspaso_rechaza` (`id_usuario_rechaza`),
  KEY `fk_traspaso_entrega_persona` (`id_usuario_entrega_persona`),
  KEY `fk_traspaso_confirma_entrega` (`id_usuario_confirma_entrega`),
  KEY `fk_traspaso_confirma_recepcion` (`id_usuario_confirma_recepcion`),
  KEY `fk_traspaso_cancela` (`id_usuario_cancela`),
  KEY `fk_traspaso_usuario_reversion` (`id_usuario_reversion`),
  CONSTRAINT `fk_traspaso_autoriza` FOREIGN KEY (`id_usuario_autoriza`) REFERENCES `bee_users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_traspaso_cancela` FOREIGN KEY (`id_usuario_cancela`) REFERENCES `bee_users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_traspaso_confirma_entrega` FOREIGN KEY (`id_usuario_confirma_entrega`) REFERENCES `bee_users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_traspaso_confirma_recepcion` FOREIGN KEY (`id_usuario_confirma_recepcion`) REFERENCES `bee_users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_traspaso_creador` FOREIGN KEY (`id_usuario_creador`) REFERENCES `bee_users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_traspaso_entrega_persona` FOREIGN KEY (`id_usuario_entrega_persona`) REFERENCES `bee_users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_traspaso_rechaza` FOREIGN KEY (`id_usuario_rechaza`) REFERENCES `bee_users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_traspaso_resguardante_destino` FOREIGN KEY (`id_resguardante_destino`) REFERENCES `resguardante` (`id_resguardante`),
  CONSTRAINT `fk_traspaso_resguardante_entrega` FOREIGN KEY (`id_resguardante_entrega`) REFERENCES `resguardante` (`id_resguardante`) ON DELETE SET NULL,
  CONSTRAINT `fk_traspaso_reversion` FOREIGN KEY (`id_traspaso_revertido`) REFERENCES `traspaso` (`id_traspaso`),
  CONSTRAINT `fk_traspaso_unidad_destino` FOREIGN KEY (`id_unidad_destino`) REFERENCES `unidad_administrativa` (`id_unidad`),
  CONSTRAINT `fk_traspaso_unidad_origen` FOREIGN KEY (`id_unidad_origen`) REFERENCES `unidad_administrativa` (`id_unidad`),
  CONSTRAINT `fk_traspaso_usuario_reversion` FOREIGN KEY (`id_usuario_reversion`) REFERENCES `bee_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=61 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `traspaso`
--

LOCK TABLES `traspaso` WRITE;
/*!40000 ALTER TABLE `traspaso` DISABLE KEYS */;
/*!40000 ALTER TABLE `traspaso` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `traspaso_bien`
--

DROP TABLE IF EXISTS `traspaso_bien`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `traspaso_bien` (
  `id_traspaso_bien` int NOT NULL AUTO_INCREMENT,
  `id_traspaso` int NOT NULL,
  `id_bien` int NOT NULL,
  `id_resguardante_origen` int NOT NULL,
  `id_resguardo_origen` int NOT NULL,
  `id_resguardo_destino` int DEFAULT NULL,
  `id_movimiento` int DEFAULT NULL,
  `id_ubicacion_destino` int DEFAULT NULL,
  `ubicacion_sin_cambio` tinyint(1) NOT NULL DEFAULT '1',
  `origen_snapshot` json DEFAULT NULL,
  `fecha_creacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_traspaso_bien`),
  UNIQUE KEY `uq_traspaso_bien` (`id_traspaso`,`id_bien`),
  UNIQUE KEY `uq_traspaso_movimiento` (`id_movimiento`),
  KEY `idx_traspaso_bien_bien` (`id_bien`),
  KEY `idx_traspaso_bien_resguardo` (`id_resguardo_origen`,`id_resguardo_destino`),
  KEY `idx_traspaso_bien_origen` (`id_resguardante_origen`),
  KEY `fk_traspaso_bien_resguardo_destino` (`id_resguardo_destino`),
  KEY `fk_traspaso_bien_ubicacion` (`id_ubicacion_destino`),
  CONSTRAINT `fk_traspaso_bien_bien` FOREIGN KEY (`id_bien`) REFERENCES `bien` (`id_bien`),
  CONSTRAINT `fk_traspaso_bien_expediente` FOREIGN KEY (`id_traspaso`) REFERENCES `traspaso` (`id_traspaso`),
  CONSTRAINT `fk_traspaso_bien_movimiento` FOREIGN KEY (`id_movimiento`) REFERENCES `movimiento_bien` (`id_movimiento`),
  CONSTRAINT `fk_traspaso_bien_resguardante_origen` FOREIGN KEY (`id_resguardante_origen`) REFERENCES `resguardante` (`id_resguardante`),
  CONSTRAINT `fk_traspaso_bien_resguardo_destino` FOREIGN KEY (`id_resguardo_destino`) REFERENCES `resguardo` (`id_resguardo`),
  CONSTRAINT `fk_traspaso_bien_resguardo_origen` FOREIGN KEY (`id_resguardo_origen`) REFERENCES `resguardo` (`id_resguardo`),
  CONSTRAINT `fk_traspaso_bien_ubicacion` FOREIGN KEY (`id_ubicacion_destino`) REFERENCES `ubicacion` (`id_ubicacion`)
) ENGINE=InnoDB AUTO_INCREMENT=59 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `traspaso_bien`
--

LOCK TABLES `traspaso_bien` WRITE;
/*!40000 ALTER TABLE `traspaso_bien` DISABLE KEYS */;
/*!40000 ALTER TABLE `traspaso_bien` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `traspaso_documento`
--

DROP TABLE IF EXISTS `traspaso_documento`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `traspaso_documento` (
  `id_traspaso_documento` int NOT NULL AUTO_INCREMENT,
  `id_traspaso` int NOT NULL,
  `id_bien` int DEFAULT NULL,
  `tipo_documento` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ruta_interna` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombre_original` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `mime_type` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `tamano_bytes` bigint unsigned NOT NULL,
  `sha256` char(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `version` smallint unsigned NOT NULL DEFAULT '1',
  `id_documento_anterior` int DEFAULT NULL,
  `id_usuario_carga` int DEFAULT NULL,
  `fecha_carga` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_traspaso_documento`),
  KEY `idx_traspaso_doc_expediente` (`id_traspaso`,`tipo_documento`,`fecha_carga`),
  KEY `idx_traspaso_doc_hash` (`sha256`),
  KEY `fk_traspaso_doc_anterior` (`id_documento_anterior`),
  KEY `fk_traspaso_doc_usuario` (`id_usuario_carga`),
  KEY `idx_traspaso_doc_bien` (`id_bien`,`id_traspaso`,`tipo_documento`),
  CONSTRAINT `fk_traspaso_doc_anterior` FOREIGN KEY (`id_documento_anterior`) REFERENCES `traspaso_documento` (`id_traspaso_documento`),
  CONSTRAINT `fk_traspaso_doc_bien` FOREIGN KEY (`id_bien`) REFERENCES `bien` (`id_bien`) ON DELETE SET NULL,
  CONSTRAINT `fk_traspaso_doc_expediente` FOREIGN KEY (`id_traspaso`) REFERENCES `traspaso` (`id_traspaso`),
  CONSTRAINT `fk_traspaso_doc_usuario` FOREIGN KEY (`id_usuario_carga`) REFERENCES `bee_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=488 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `traspaso_documento`
--

LOCK TABLES `traspaso_documento` WRITE;
/*!40000 ALTER TABLE `traspaso_documento` DISABLE KEYS */;
/*!40000 ALTER TABLE `traspaso_documento` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `traspaso_evento`
--

DROP TABLE IF EXISTS `traspaso_evento`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `traspaso_evento` (
  `id_traspaso_evento` int NOT NULL AUTO_INCREMENT,
  `id_traspaso` int NOT NULL,
  `id_usuario` int DEFAULT NULL,
  `tipo_evento` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `estado_anterior` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado_nuevo` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `motivo` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `metadatos` json DEFAULT NULL,
  `fecha_evento` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_traspaso_evento`),
  KEY `idx_traspaso_evento_fecha` (`id_traspaso`,`fecha_evento`),
  KEY `fk_traspaso_evento_usuario` (`id_usuario`),
  CONSTRAINT `fk_traspaso_evento_expediente` FOREIGN KEY (`id_traspaso`) REFERENCES `traspaso` (`id_traspaso`),
  CONSTRAINT `fk_traspaso_evento_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `bee_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=818 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `traspaso_evento`
--

LOCK TABLES `traspaso_evento` WRITE;
/*!40000 ALTER TABLE `traspaso_evento` DISABLE KEYS */;
/*!40000 ALTER TABLE `traspaso_evento` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ubicacion`
--

DROP TABLE IF EXISTS `ubicacion`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ubicacion` (
  `id_ubicacion` int NOT NULL AUTO_INCREMENT,
  `municipio` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `localidad` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ubicacion_fisica` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `municipio_activo` tinyint(1) NOT NULL DEFAULT '1' COMMENT 'Estado independiente del municipio; no modifica el estado de sus localidades',
  PRIMARY KEY (`id_ubicacion`),
  KEY `idx_ubicacion_municipio_estado` (`municipio`,`municipio_activo`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ubicacion`
--

LOCK TABLES `ubicacion` WRITE;
/*!40000 ALTER TABLE `ubicacion` DISABLE KEYS */;
/*!40000 ALTER TABLE `ubicacion` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `unidad_administrativa`
--

DROP TABLE IF EXISTS `unidad_administrativa`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `unidad_administrativa` (
  `id_unidad` int NOT NULL AUTO_INCREMENT,
  `codigo_ua` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tipo` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nombre` varchar(250) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_padre` int DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id_unidad`),
  KEY `FK_ua_padre` (`id_padre`),
  KEY `idx_unidad_tipo` (`tipo`),
  CONSTRAINT `FK_ua_padre` FOREIGN KEY (`id_padre`) REFERENCES `unidad_administrativa` (`id_unidad`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_unidad_tipo` FOREIGN KEY (`tipo`) REFERENCES `tipo_unidad_administrativa` (`clave_tipo`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=158 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `unidad_administrativa`
--

LOCK TABLES `unidad_administrativa` WRITE;
/*!40000 ALTER TABLE `unidad_administrativa` DISABLE KEYS */;
INSERT INTO `unidad_administrativa` VALUES (1,'22600000000000L','SECRETARIA','Secretaría de Cultura y Turismo',NULL,1),(2,'22600001000000S','SUBSECRETARIA','Secretaría Particular',1,1),(3,'22600002000000S','STAFF','Órgano Interno de Control',1,1),(4,'22600002000001S','DEPARTAMENTO','Área de Auditoría',3,1),(5,'22600002000002S','DEPARTAMENTO','Área de Quejas',3,1),(6,'22600002000003S','OFICINA','Área de Responsabilidades',3,1),(7,'22600004000000S','SUBSECRETARIA','Unidad de Información, Planeación, Programación y Evaluación',1,1),(8,'22600004000001S','DEPARTAMENTO','Departamento de Información y Planeación',7,1),(9,'22600004000002S','DEPARTAMENTO','Departamento de Programación y Evaluación',7,1),(10,'22600004000003S','DEPARTAMENTO','Departamento de Tecnologías de la Información',7,1),(11,'22600004000004S','DEPARTAMENTO','Departamento de Mejora Regulatoria',7,1),(12,'22600007000000S','SUBSECRETARIA','Coordinación Jurídica, de Igualdad de Género y Erradicación de la Violencia',1,1),(13,'22600007000100S','SUBDIRECCION','Subdirección Jurídica de Cultura',12,1),(14,'22600007000200S','SUBDIRECCION','Subdirección Jurídica de Turismo',12,1),(15,'22600007000300S','SUBDIRECCION','Subdirección de Normatividad y Consulta',12,1),(16,'22600003000000S','SUBSECRETARIA','Coordinación Administrativa',1,1),(17,'22600003010000S','DIRECCION','Dirección de Finanzas',16,1),(18,'22600003010001S','DEPARTAMENTO','Departamento de Control de Ingresos',17,1),(19,'22600003010002S','DEPARTAMENTO','Departamento de Contabilidad',17,1),(20,'22600003010003S','DEPARTAMENTO','Departamento de Control Presupuestal',17,1),(21,'22600003020000S','DIRECCION','Dirección de Administración',16,1),(22,'22600003020001S','DEPARTAMENTO','Departamento de Recursos Humanos',21,1),(23,'22600003020002S','DEPARTAMENTO','Departamento de Recursos Materiales',21,1),(24,'22600003020003S','DEPARTAMENTO','Departamento de Servicios Generales',21,1),(25,'22600003030000S','DIRECCION','Dirección de Infraestructura',16,1),(26,'22600003030001S','DEPARTAMENTO','Departamento de Proyectos de Inversión y Control de Estimaciones',25,1),(27,'22600003030004S','DEPARTAMENTO','Departamento de Mantenimiento',25,1),(28,'22600003030005S','DEPARTAMENTO','Departamento de Arquitectura y Diseño',25,1),(29,'22600003000001S','DEPARTAMENTO','Departamento de Gestión Documental y Control de Archivos',16,1),(30,'22600200000000L','SUBSECRETARIA','Subsecretaría de Cultura',1,1),(31,'22600201000000L','DIRECCION','Dirección General de Patrimonio y Servicios Culturales del Valle de los Volcanes',30,1),(32,'22600201000100S','DIRECCION_AREA','Delegación Administrativa de la Dirección General de Patrimonio y Servicios Culturales del Valle de los Volcanes',31,1),(33,'22600201000101L','DEPARTAMENTO','Departamento de Supervisión de la Calidad de los Servicios y Validación de Pagos (PPS)',32,1),(34,'22600201010000L','DIRECCION_AREA','Dirección de Patrimonio Cultural',31,1),(35,'22600201010001L','DEPARTAMENTO','Departamento de Bibliotecas',34,1),(36,NULL,'PENDIENTE','Bibliotecas',35,1),(37,'22600201010002L','DEPARTAMENTO','Departamento de Museos',34,1),(38,NULL,'OFICINA','Museos',37,1),(39,'22600201020000L','DIRECCION_AREA','Dirección de Servicios Culturales',31,1),(40,'22600201020001L','DEPARTAMENTO','Departamento de Enseñanza Artística, Centros Regionales y Capacitación Cultural',39,1),(41,'22600201020002L','DEPARTAMENTO','Departamento de Actividades Culturales y Artísticas',39,1),(42,NULL,'OFICINA','Centros Regionales de Cultura',41,1),(43,'22600202000000L','DIRECCION','Dirección General de Patrimonio y Servicios Culturales del Valle de Toluca',30,1),(44,'22600202010000S','DIRECCION_AREA','Unidad de Desarrollo de Proyectos Culturales',43,1),(45,'22600202000100S','DIRECCION_AREA','Delegación Administrativa de la Dirección General de Patrimonio y Servicios Culturales del Valle de Toluca',43,1),(46,'22600202010000L','DIRECCION_AREA','Dirección de Patrimonio Cultural',43,1),(47,'22600202010100L','SUBDIRECCION','Subdirección de Bibliotecas y Documentación',46,1),(48,'22600202010101L','DEPARTAMENTO','Archivo Histórico del Estado De México',47,1),(49,'22600202010102L','DEPARTAMENTO','Departamento de Fomento a la Lectura',47,1),(50,'22600202010103L','DEPARTAMENTO','Departamento de Bibliotecas',47,1),(51,NULL,'PENDIENTE','Bibliotecas',50,1),(52,'22600202010200L','SUBDIRECCION','Subdirección de Acervo Cultural',46,1),(53,'22600202010201L','DEPARTAMENTO','Departamento de Restauración',52,1),(54,'22600202010202L','DEPARTAMENTO','Departamento de Museos',52,1),(55,NULL,'OFICINA','Cosmovitral Jardín Botánico',54,1),(56,'22600202020000L','DIRECCION_AREA','Dirección de Servicios Culturales',43,1),(57,'22600202020001L','PENDIENTE','Coordinación de Artes Escénicas',56,1),(58,'22600202020100L','SUBDIRECCION','Subdirección de Promoción Cultural',56,1),(59,'22600202020101L','DEPARTAMENTO','Departamento de Capacitación Cultural y Vinculación',58,1),(60,'22600202020102L','DEPARTAMENTO','Departamento de Artes Plásticas y Visuales',58,1),(61,NULL,'PENDIENTE','Centros Regionales de Cultura',60,1),(62,'22600202030000L','DIRECCION_AREA','Dirección de la Cineteca Mexiquense',43,1),(63,'22600202030100L','SUBDIRECCION','Subdirección de Acervos',62,1),(64,'22600202030101L','DEPARTAMENTO','Departamento de Investigación y Preservación de Acervos',63,1),(65,'22600202030102L','DEPARTAMENTO','Departamento de Operación de Salas y Apoyo Técnico',63,1),(66,'22600202030200L','SUBDIRECCION','Subdirección de Programación',62,1),(67,'22600202030201L','DEPARTAMENTO','Departamento de Contenidos Audiovisuales',66,1),(68,'22600202030202L','DEPARTAMENTO','Departamento de Relaciones Públicas',66,1),(69,'22600200010000L','DIRECCION_AREA','Dirección de Desarrollo de Proyectos Culturales',30,1),(70,'22600200020000L','DIRECCION_AREA','Dirección del Conservatorio de Música del Estado de México',30,1),(71,'22600200020100S','DIRECCION_AREA','Delegación Administrativa de la Dirección del Conservatorio de Música del Estado de México',70,1),(72,'22600200020200L','SUBDIRECCION','Subdirección Académica',70,1),(73,NULL,'PENDIENTE','Coordinación de Licenciatura',72,1),(74,NULL,'PENDIENTE','Control Escolar de Licenciatura',73,1),(75,NULL,'PENDIENTE','Coordinación de Carreras Técnicas',72,1),(76,NULL,'PENDIENTE','Control Escolar de Carreras Técnicas',75,1),(77,NULL,'OFICINA','Informática',72,1),(78,NULL,'PENDIENTE','Biblioteca',72,1),(79,NULL,'PENDIENTE','Fonoteca',72,1),(80,NULL,'OFICINA','Relaciones Públicas y Vinculación',70,1),(81,'22600200030000L','DIRECCION_AREA','Dirección de la Orquesta Sinfónica del Estado de México',30,1),(82,'22600200030100S','DIRECCION_AREA','Delegación Administrativa de la Dirección de la Orquesta Sinfónica del Estado de México',81,1),(83,'22600200030200L','SUBDIRECCION','Subdirección Artística de la Orquesta Filarmónica Mexiquense',81,1),(84,'22600200030300L','SUBDIRECCION','Subdirección Artística del Coro Polifónico del Estado de México',81,1),(85,'22600200030400L','SUBDIRECCION','Subdirección Operativa',81,1),(86,'22600200030500L','SUBDIRECCION','Subdirección de Relaciones Públicas',81,1),(87,'22600200030600L','SUBDIRECCION','Subdirección de Promoción y Ventas',81,1),(88,'22600008000000L','DIRECCION','Secretaría Ejecutiva del Consejo Editorial de la Administración Pública Estatal',1,1),(89,'22600008000100S','DIRECCION_AREA','Delegación Administrativa de ka Secretaría Ejecutiva del Consejo Editorial de la Administración Pública Estatal',88,1),(90,'22600008000200L','SUBDIRECCION','Subdirección de Producción Editorial',88,1),(91,'22600008000201L','DEPARTAMENTO','Departamento de Ediciones, Publicidad y Diseño Gráfico',90,1),(92,'22600008000300L','SUBDIRECCION','Subdirección de Difusión y Distribución',88,1),(93,'22600009000000L','DIRECCION','Dirección General de Planeación y Desarrollo Turístico Sostenible',1,1),(94,'22600009000100S','DIRECCION_AREA','Delegación Administrativa de la Dirección General de Planeación y Desarrollo Turístico Sostenible',93,1),(95,'22600009010000L','DIRECCION_AREA','Dirección de Fomento y Desarrollo Turístico Sostenible',93,1),(96,'22600009010001L','DEPARTAMENTO','Departamento de Planeación en Materia Turística',95,1),(97,'22600009010002L','DEPARTAMENTO','Departamento de Desarrollo Turístico Sostenible',95,1),(98,'22600009000200L','SUBDIRECCION','Subdirección de Vinculación y Evaluación Turística',93,1),(99,'22600010000000L','DIRECCION','Dirección General de Promoción Turística',1,1),(100,'22600010010000L','DIRECCION','Dirección de Atracción de Reuniones, Congresos y Convenciones',16,1),(101,'22600010010001L','DEPARTAMENTO','Departamento de Vinculación Empresarial y Reuniones de Negocios',100,1),(102,'22600010010002L','DEPARTAMENTO','Departamento de Promoción Turística',100,1),(103,'22600010020000L','DIRECCION','Dirección de Proyectos Turísticos',99,1),(104,'22600010020001L','DEPARTAMENTO','Departamento de Seguimiento y Evaluación de Proyectos Turísticos',103,1),(105,'22600011000000L','DIRECCION','Dirección General de Calidad y Servicios Turísticos',1,1),(106,'22600011000100L','SUBDIRECCION','Subdirección de Capacitación Turística',105,1),(107,'22600011000001L','DEPARTAMENTO','Departamento de Calidad, Certificación y Regulación Turística',105,1),(109,NULL,'OFICINA','Museo Arqueológico Colonial de Ocuilan',54,1),(110,NULL,'OFICINA','Museo Arqueológico de Apaxco',54,1),(111,NULL,'OFICINA','Museo Arqueológico de Valle de Bravo',54,1),(112,NULL,'OFICINA','Museo de Antropología e Historia',54,1),(113,NULL,'OFICINA','Museo de Arte Moderno',54,1),(114,NULL,'OFICINA','Museo de Bellas Artes',54,1),(115,NULL,'OFICINA','Museo de Ciencias Naturales',54,1),(116,NULL,'OFICINA','Museo Hacienda la Pila',54,1),(117,NULL,'OFICINA','Museo de la Acuarela',54,1),(118,NULL,'OFICINA','Museo de la Estampa',54,1),(119,NULL,'OFICINA','Museo Estatal de Minería',54,1),(120,NULL,'PENDIENTE','Museo de Sitio de San Miguel Ixtapan, Tejupilco',54,1),(121,NULL,'OFICINA','Museo de Numismática',54,1),(122,NULL,'OFICINA','Museo Dr. Román Piña Chan',54,1),(123,NULL,'OFICINA','Museo del Retrato Felipe Santiago Gutiérrez',54,1),(124,NULL,'OFICINA','Museo Joaquín Arcadio Pagaza',54,1),(125,NULL,'OFICINA','Museo José María Velasco',54,1),(126,NULL,'OFICINA','Museo Lic Adolfo López Mateos',54,1),(127,NULL,'OFICINA','Museo Prof. Antonio Ruíz Pérez Acambay',54,1),(128,NULL,'OFICINA','Museo Taller Nishizawa',54,1),(129,NULL,'OFICINA','Museo Galería de Arte Mexiquense Torres Bicentenario',54,1),(130,NULL,'OFICINA','Museo Virreinal de Zinacantepec',54,1),(131,NULL,'OFICINA','Museo Plaza Estado de México',54,1),(132,NULL,'OFICINA','Museo Casa Toluca',54,1),(133,NULL,'OFICINA','Museo Lic. Isidro Fabela Atlacomulco.',54,1),(134,NULL,'OFICINA','Centro Regional de Cultura de Acambay',61,1),(135,NULL,'OFICINA','Biblioteca Pública Central Estatal',35,1),(136,NULL,'OFICINA','Biblioteca Pública Central de Toluca \"Leona Vicario\"',35,1),(137,NULL,'OFICINA','Centro Regional de Cultura de Apaxco',61,1),(138,NULL,'OFICINA','Centro Regional de Cultura de Atizapán De Zaragoza',61,1),(139,NULL,'OFICINA','Centro Regional de Cultura de Atlacomulco',61,1),(140,NULL,'OFICINA','Centro Regional de Cultura de Cuautitlán Izcalli',61,1),(141,NULL,'OFICINA','Centro Regional de Cultura de Ocoyoacac',61,1),(142,NULL,'OFICINA','Biblioteca Pública Centenario de la Revolución',35,1),(143,NULL,'OFICINA','Centro Regional de Cultura de Tejupilco',61,1),(144,NULL,'OFICINA','Centro Regional de Cultura de Temascalcingo',61,1),(145,NULL,'OFICINA','Biblioteca Marcela González Salas y Petricioli Texcoco',35,1),(146,NULL,'OFICINA','Centro Regional de Cultura de Tenancingo',61,1),(147,NULL,'OFICINA','Centro Regional de Cultura Casa del Constituyente Texcoco',42,1),(148,NULL,'OFICINA','Centro Regional de Cultura de Chalco “Chimalpahin”',42,1),(149,NULL,'OFICINA','Biblioteca Pública Sor Juana Inés de la Cruz Nepantla',35,1),(150,NULL,'OFICINA','Centro Regional de Cultura de Ecatepec “José María Morelos y Pavón”',42,1),(151,NULL,'OFICINA','Centro Cultural y Recreativo de Ecatepec',42,1),(152,NULL,'OFICINA','Archivo Histórico del Estado de México',35,1),(153,NULL,'OFICINA','Centro Regional de Cultura de Nepantla',42,1),(154,NULL,'OFICINA','Centro Regional de Cultura de Nezahualcóyotl',42,1),(155,NULL,'OFICINA','Centro Regional de Cultura de Otumba',42,1),(156,NULL,'OFICINA','Joaquín Arcadio Pagaza',35,1);
/*!40000 ALTER TABLE `unidad_administrativa` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping events for database 'bienes_informaticos1'
--

--
-- Dumping routines for database 'bienes_informaticos1'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-27  3:10:00
