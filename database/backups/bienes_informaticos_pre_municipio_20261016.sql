-- MySQL dump 10.13  Distrib 8.4.3, for Win64 (x86_64)
--
-- Host: localhost    Database: bienes_informaticos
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
  `descripcion` varchar(250) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id_activo_especifico`),
  KEY `FK_activo_especifico_grupo` (`id_grupo_activo`),
  CONSTRAINT `FK_activo_especifico_grupo` FOREIGN KEY (`id_grupo_activo`) REFERENCES `grupo_activo` (`id_grupo_activo`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activo_especifico`
--

LOCK TABLES `activo_especifico` WRITE;
/*!40000 ALTER TABLE `activo_especifico` DISABLE KEYS */;
INSERT INTO `activo_especifico` VALUES (1,1,'1','jkl',0),(2,2,'LAPTOP','Computadora portátil de uso general',1),(3,2,'COMPUTADORA DE ESCRITORIO','Equipo de cómputo de escritorio',1),(4,3,'IMPRESORA LÁSER','Impresora láser para oficina',1),(5,2,'MONITOR','Monitor de computadora externo',1),(6,1,'COMPUTADORA DE ESCRITORIO 1',NULL,0),(7,1,'COMPUTADORA DE ESCRITORIO PRUEBA',NULL,0),(8,1,'COMPU',NULL,0),(9,2,'ACT ESP IMPRESORA LASER',NULL,1),(10,1,'LAPTOP ACT ESP',NULL,0),(11,2,'LAPTOP ACT ESP',NULL,0),(12,8,'CELULAR SAMSUNG','Smartphone Samsung',1),(13,8,'CELULAR MOTOROLA','Smartphone Motorola',1),(14,9,'Escritorio',NULL,0),(15,1,'Computadora de Escritorio Dell',NULL,1),(16,1,'LAPTOP LENOVO',NULL,1),(17,1,'CELULARES',NULL,1),(18,10,'Extensión 6',NULL,1),(19,11,'Rack',NULL,1),(20,12,'ServidorP',NULL,1),(21,13,'Escaner de Documentos',NULL,1),(22,14,'Proyector Multimedia',NULL,1),(23,15,'Switch Administrable',NULL,1),(24,16,'Computadora de escritorio',NULL,1),(25,16,'Computadora portátil',NULL,1),(26,17,'Impresora láser monocromática',NULL,1),(27,18,'Monitor LED',NULL,1);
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
  `descripcion` varchar(250) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id_activo_generico`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activo_generico`
--

LOCK TABLES `activo_generico` WRITE;
/*!40000 ALTER TABLE `activo_generico` DISABLE KEYS */;
INSERT INTO `activo_generico` VALUES (1,'Equipo de Cómputo','Laptop, pc, varios',1),(2,'Equipo de Limpieza','Equipos de limpieza',1),(3,'EQUIPO DE IMPRESIÓN','Equipos destinados a impresión de documentos',1),(4,'EQUIPO DE COMUNICACIÓN Y REDES','Equipos de conectividad y telefonía móvil',1),(5,'Equipo de Mantenimiento','telefono',0),(6,'Telefono','telefono',0),(7,'Inmueble',NULL,0),(8,'Infraestructura',NULL,1),(9,'Servidores',NULL,1),(10,'Escaner',NULL,1),(11,'Proyector',NULL,1),(12,'Redes y Telecomunicaciones',NULL,1);
/*!40000 ALTER TABLE `activo_generico` ENABLE KEYS */;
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
  `motivo` varchar(250) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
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
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `baja_resguardo`
--

LOCK TABLES `baja_resguardo` WRITE;
/*!40000 ALTER TABLE `baja_resguardo` DISABLE KEYS */;
INSERT INTO `baja_resguardo` VALUES (1,11,4,'2026-09-28',NULL,NULL,NULL,NULL,NULL,NULL,NULL),(2,5,5,'2026-09-28','mjbhvcgxt',NULL,NULL,NULL,NULL,NULL,NULL),(3,13,4,'2026-09-28',NULL,NULL,NULL,NULL,NULL,NULL,NULL),(6,10,3,'2026-10-13','asdf',NULL,NULL,NULL,NULL,NULL,'asdf'),(7,12,5,'2026-10-13','pa que si',NULL,NULL,NULL,NULL,NULL,'nada'),(8,28,1,'2026-10-13','No hay',NULL,NULL,NULL,NULL,NULL,'Estoy en?'),(9,33,2,'2026-10-14','No hay',NULL,NULL,NULL,NULL,NULL,'En que formato estoy?'),(10,31,8,'2026-10-15','Motivo de Prueba',NULL,NULL,NULL,NULL,NULL,'Observacion desde Crear traspaso');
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
  `slug` varchar(100) DEFAULT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `creado` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=151 DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bee_permisos`
--

LOCK TABLES `bee_permisos` WRITE;
/*!40000 ALTER TABLE `bee_permisos` DISABLE KEYS */;
INSERT INTO `bee_permisos` VALUES (4,'Guardar bienes','bienes-guardar','Registrar y editar bienes.','2026-09-22 11:43:25'),(5,'Inactivar bienes','bienes-inactivar','Cambiar el estado activo de bienes.','2026-09-22 11:43:25'),(7,'Exportar reportes','reportes-exportar','Exportar el inventario a PDF.','2026-09-22 11:43:25'),(8,'Generar documentos','documentos-generar','Generar tarjetas, resguardos y bajas.','2026-09-22 11:43:25'),(9,'Acceso de administrador','admin-access','Acceso total a la administración.','2026-09-22 11:43:45'),(10,'Consultar inventario','inventario-consultar','Acceso de consulta a los módulos del inventario.','2026-09-25 13:16:33'),(11,'Capturar catálogos','catalogos-guardar','Crear y editar información de catálogos.','2026-09-25 14:27:37'),(12,'Activar o desactivar catálogos','catalogos-inactivar','Cambiar el estado de catálogos.','2026-09-25 14:27:37'),(13,'Eliminar unidades administrativas','catalogos-eliminar','Eliminar unidades administrativas sin dependencias.','2026-09-25 14:27:37'),(107,'Consultar inicio','inicio-consultar','Acceso al panel principal.','2026-09-30 17:06:46'),(108,'Consultar bienes','bienes-consultar','Consultar inventario, detalle e identificación de bienes.','2026-09-30 17:06:46'),(109,'Crear bienes','bienes-crear','Registrar bienes nuevos.','2026-09-30 17:06:46'),(110,'Actualizar bienes','bienes-actualizar','Editar bienes existentes.','2026-09-30 17:06:46'),(111,'Activar bienes','bienes-activar','Reactivar bienes inactivos.','2026-09-30 17:06:46'),(112,'Desactivar bienes','bienes-desactivar','Inactivar bienes activos.','2026-09-30 17:06:46'),(113,'Imprimir bienes','bienes-imprimir','Imprimir la etiqueta/código QR de un bien.','2026-09-30 17:06:46'),(114,'Consultar catálogos','catalogos-consultar','Consultar los catálogos del sistema.','2026-09-30 17:06:46'),(115,'Crear catálogos','catalogos-crear','Crear registros de catálogo.','2026-09-30 17:06:46'),(116,'Actualizar catálogos','catalogos-actualizar','Editar registros y asignaciones de catálogo.','2026-09-30 17:06:46'),(117,'Activar catálogos','catalogos-activar','Reactivar registros de catálogo.','2026-09-30 17:06:46'),(118,'Desactivar catálogos','catalogos-desactivar','Inactivar registros de catálogo.','2026-09-30 17:06:46'),(119,'Consultar resguardos','resguardos-consultar','Consultar resguardos y sus detalles.','2026-09-30 17:06:46'),(120,'Consultar movimientos','movimientos-consultar','Consultar el histórico de movimientos.','2026-09-30 17:06:46'),(121,'Consultar documentos','documentos-consultar','Acceder a formularios y datos previos de documentos.','2026-09-30 17:06:46'),(122,'Consultar usuarios','usuarios-consultar','Consultar la lista y los datos administrativos de usuarios.','2026-09-30 17:06:46'),(123,'Crear usuarios','usuarios-crear','Registrar cuentas de usuario.','2026-09-30 17:06:46'),(124,'Actualizar usuarios','usuarios-actualizar','Modificar datos y asignar roles a usuarios.','2026-09-30 17:06:46'),(125,'Eliminar usuarios','usuarios-eliminar','Eliminar físicamente cuentas de usuario.','2026-09-30 17:06:46'),(126,'Activar usuarios','usuarios-activar','Activar cuentas de usuario.','2026-09-30 17:06:46'),(127,'Desactivar usuarios','usuarios-desactivar','Desactivar cuentas de usuario.','2026-09-30 17:06:46'),(128,'Cerrar sesiones de usuarios','usuarios-cerrar-sesion','Invalidar la sesión activa de otro usuario.','2026-09-30 17:06:46'),(129,'Consultar roles y permisos','roles-consultar','Consultar la matriz y el acceso efectivo de usuarios.','2026-09-30 17:06:46'),(130,'Modificar permisos de roles','permisos-actualizar','Cambiar los permisos asignados a roles.','2026-09-30 17:06:46'),(138,'Consultar traspasos','traspasos-consultar','Consultar expedientes de traspaso.','2026-10-02 16:24:58'),(139,'Crear traspaso','traspasos-crear','Crear expedientes de traspaso.','2026-10-02 16:24:58'),(140,'Modificar traspaso','traspasos-modificar','Modificar expedientes en estados permitidos.','2026-10-02 16:24:58'),(141,'Cancelar traspaso','traspasos-cancelar','Cancelar expedientes antes de autorización.','2026-10-02 16:24:58'),(142,'Subir documentos de traspaso','traspasos-subir-documento','Cargar oficio y documentos en el expediente.','2026-10-02 16:24:58'),(143,'Autorizar traspaso','traspasos-autorizar','Autorizar traspasos entre unidades.','2026-10-02 16:24:58'),(144,'Rechazar traspaso','traspasos-rechazar','Rechazar traspasos entre unidades.','2026-10-02 16:24:58'),(145,'Ejecutar traspaso','traspasos-ejecutar','Completar el cambio patrimonial.','2026-10-02 16:24:58'),(146,'Confirmar entrega','traspasos-confirmar-entrega','Registrar la confirmación de entrega.','2026-10-02 16:24:58'),(147,'Confirmar recepción','traspasos-confirmar-recepcion','Registrar la confirmación de recepción.','2026-10-02 16:24:58'),(148,'Generar Tarjeta de Resguardo','traspasos-generar-tarjeta','Generar tarjeta posterior al traspaso.','2026-10-02 16:24:58'),(149,'Generar Resguardo del Equipo','traspasos-generar-resguardo','Generar resguardo del equipo posterior al traspaso.','2026-10-02 16:24:58'),(150,'Descargar documentos de traspaso','traspasos-descargar-documentos','Descargar documentos autorizados del expediente.','2026-10-02 16:24:58');
/*!40000 ALTER TABLE `bee_permisos` ENABLE KEYS */;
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
  `slug` varchar(100) DEFAULT NULL,
  `creado` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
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
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=232 DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bee_roles_permisos`
--

LOCK TABLES `bee_roles_permisos` WRITE;
/*!40000 ALTER TABLE `bee_roles_permisos` DISABLE KEYS */;
INSERT INTO `bee_roles_permisos` VALUES (22,4,9),(25,7,10),(26,7,4),(27,7,8),(28,7,11),(31,6,10),(32,6,8),(117,6,107),(118,7,107),(121,6,114),(123,6,119),(125,6,120),(126,7,120),(132,6,121),(133,7,121),(144,4,122),(145,4,123),(146,4,124),(147,4,125),(148,4,126),(149,4,127),(150,4,128),(151,4,129),(152,4,130),(162,7,7),(163,6,7),(168,7,141),(169,7,142),(170,7,145),(171,7,146),(172,7,147),(173,7,148),(174,7,149),(175,7,150),(180,6,138),(181,6,150),(204,7,119),(209,6,108),(211,6,113),(213,7,108),(215,7,113),(217,7,110),(219,7,114),(222,7,116),(224,7,109),(226,7,115),(227,7,138),(228,7,139),(229,7,140),(230,6,110),(231,6,115);
/*!40000 ALTER TABLE `bee_roles_permisos` ENABLE KEYS */;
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
  `rol` varchar(20) NOT NULL DEFAULT 'consultor',
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bee_users`
--

LOCK TABLES `bee_users` WRITE;
/*!40000 ALTER TABLE `bee_users` DISABLE KEYS */;
INSERT INTO `bee_users` VALUES (1,'$2y$10$DQ1b51043ISyz1239ZKNy.kS0vCoHsEF00g9BkcSDP3/.sNyjc4D2','bee','$2y$10$xHEI5cJ3q7rBJaL.M9qBRe909ahHvIZVTfRRxlLqfnWwAYwWQE/Wu','jslocal@localhost.com','bee','','','','admin',1,'2021-12-05 15:52:17'),(2,NULL,'Capturista1','$2y$10$DX8YiqKdzbEgIEkOAy9xsunV0sL8PK6JLq/aEljio8vexYbsgwbDq','halemonofre97@gmail.com','Halem Onofre','','','527224296790','capturista',1,'2026-09-25 12:58:38'),(3,NULL,'Consultor1','$2y$10$28DDFy8pGykHdYwZt7sQee7b/c7jpYC0eIVq9Adrf6P/gK2rIpKKG','carmonaavilesanakaren@gmail.com','Ana KAREN C A','C','A','527224212191','consultor',1,'2026-09-25 13:00:12'),(4,'$2y$10$SlUKCuTux0Vzpm6YsGV47ORVlnAPC1oT45bQsCF4FNbRWZbQ78AK.','capturistaP','$2y$10$1vgTZRJQYuwoOeDHkCzgc.ap3Tm9/aNR3Sf7xcJDjC3yXwbPgAeYu','capturista@gmail.com','capturista prueba1','','','7224296790','capturista',1,'2026-09-25 13:37:52'),(5,'$2y$10$0tzseVWH14zYhzWsr17NHucV7Z3ExaNViWPjj/wOSe1bXqVZFjafW','consultorP','$2y$10$1wZIgUTOkLtJy9FwKVbarOSW175L2BVyGJK.3420K4uBDuMlw2pCy','suzukikenna@gmail.com','consultor prueba','','','7296671633','consultor',1,'2026-09-25 13:52:43'),(6,'$2y$10$gst65P/ahVUHCez50sms8.XB7kk0t/i71mIOHjnQhZNpMh7zxCszy','abeja','$2y$10$4VM/Ulax6wi9l3omMXj3ROGVM9OBLfu4KYp7u2fm.iIAbuWTZQWUe','abeja@gmail.com','Abeja Reyna','','','1234567890','capturista',1,'2026-09-25 15:28:54'),(9,NULL,'Yaz123','$2y$10$IZFrUPr8W8LvN4CxiWclguC3KfIWuhOZ/T7WfK90MvHn3Oxx4pHmW','18onofre.halem@gmail.com','Jazmin Onofre García','Onofre','García','7224296790','consultor',1,'2026-10-01 14:43:15'),(10,NULL,'gustavoCA62','$2y$10$rtDPb8rKHkrjRDsIyXGXOOvqJfZJaHFgJKbWlgJMboIkRzuhCsWfG','halemonofre825@gmail.com','Gustavo Carmona Aviles','Carmona','Aviles','7226824138','consultor',1,'2026-10-01 15:10:12'),(11,'$2y$10$oaCphOcYnLQgQuEY9DcmAuG5W2QEWiTYRmX0zr7rppUXx9M9.zpdy','harryPT34','$2y$10$gP4MMcXtRw29sxme/G9kvepeCG7.JDwkRj/z6cXVKI4iHfLl00moK','onofregarciah@gmail.com','Harry Po tter','Po','tter','7225505084','consultor',1,'2026-10-01 15:45:17');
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
  `material` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `id_material` int DEFAULT NULL,
  `id_marca` int DEFAULT NULL,
  `id_modelo` int DEFAULT NULL,
  `color` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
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
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bien`
--

LOCK TABLES `bien` WRITE;
/*!40000 ALTER TABLE `bien` DISABLE KEYS */;
INSERT INTO `bien` VALUES (1,'10C027613G','CI-000001','NIC-000001',4,15,'Computadora de escritorio Dell','Metal y plastico',1,2,3,'Negro',1,2,'000001','Core i5, 16 GB RAM, SSD 512 GB','Donde se guardan las Observaciones de Editar Bien/Bien','2026-09-01','2026-08-20','2026-08-25','2026-09-01',18500.00,1,'PISO1','SECCION1','CUB1','2026-09-22 14:09:30',1),(2,'10C027611G','CI-000002','NIC-000002',17,2,'Laptop DELL LATITUDE','Metal y plastico',1,2,6,'Gris',2,2,'SERIE-DELL-000002','Core i5, 16 GB RAM, SSD 512 GB','Esta es una observación de EditarBien','2026-09-02','2026-08-21','2026-08-26','2026-09-23',22000.00,2,'PISO1','SECCION1','CUB1','2026-09-22 14:09:30',1),(3,'10KH25889','CI-000003','NIC-000003',2,4,'Impresora Laser EPSON','Plastico',2,4,4,'Negro',1,2,'445000003','Impresora multifuncional','Equipo de prueba ','2026-09-03','2026-08-22','2026-08-27','2026-09-03',6500.00,6,'PISO1','SECCION1','CUB1','2026-09-22 14:09:30',1),(4,'10C02761INVS','CI-202609221738531','7856NIC',82,16,'Laptop LENOVO 123','PLASTICO',2,3,7,'GRIS',2,2,'Numserie112234','Intel Xeon, 32GB RAM, SSD 1TB','Equipo de pruebas Editar','2026-09-22','2026-09-23','2026-09-22','2026-09-23',80005.00,3,'PISO1','ALA1','CUB1','2026-09-22 17:38:53',1),(5,'10C027615G','CI-202609231318141','589889',17,17,'Celular','Metal',3,5,11,'Blanco',3,2,'NSERIE','Esta rota la pantalla','S/O','2026-09-23','2026-09-23','2026-09-23','2026-09-23',2500.00,1,'PISO5',NULL,'CUB2','2026-09-23 13:18:14',1),(8,'10C027629G','CI-202609291639001','589899',90,5,'Monitor de 24 pulgadas',NULL,6,2,6,NULL,6,1,'102122','Monitor LED 24\"','Asignado correctamente','2026-09-29','2026-09-29','2026-09-29','2026-09-29',2500.00,5,'PISO1','SECCION1','CUB2','2026-09-29 16:39:00',1),(16,'10C48258INCA','CI-202610141607411','70259NIC',50,19,'RACK GRANDE',NULL,3,7,13,NULL,1,1,'NUMS11984785','S/C','Observaciones del rack desde Ediar','2026-10-01','2026-09-30','2026-10-14',NULL,2000.00,6,'PISO20','ALA10','CUB30','2026-10-14 16:07:41',1),(17,'10C0296358INCA','CI-202610141651441','7025CCEA',50,20,'SERVIDOR 12',NULL,3,2,14,NULL,1,1,'NS1187745987','S/C','SO Reg Bien P','2026-10-01','2026-09-30','2026-10-14',NULL,2000.00,6,'PISO20','ALA10','CUB30','2026-10-14 16:51:44',1),(18,'10C06516358INCA','CI-202610141705411','7025CniEA',49,21,'Escaner de Documentos',NULL,2,4,15,NULL,3,2,'NS1185287745987','S/C','Obsv 2 dese Editar','2026-10-01','2026-09-30','2026-10-14',NULL,2000.00,1,'PISO20','ALA10','CUB30','2026-10-14 17:05:41',1),(19,'10C0259852NVS','CI-202610141721591','NIC-05101',37,22,'proyector',NULL,3,4,16,NULL,7,1,'NSerie11653','S/C','obs 2','2026-10-10','2026-10-09','2026-10-14',NULL,1500.00,7,'PISO1',NULL,NULL,'2026-10-14 17:21:59',1),(20,'10C027628G','CI-202610151432421','789456120',62,23,'Switch',NULL,1,8,18,NULL,2,2,'12F22555FBH','S/C','Equipo destinado a la conexión de dispositivos de red.','2026-10-13','2026-10-08','2026-10-15',NULL,5000.00,1,'3','360','15','2026-10-15 14:32:42',1),(21,'10C0276275429G','CI-202610151443421','78963541111',39,24,'Computadora de escritorio',NULL,3,1,19,NULL,1,1,'HP8DX2257KL45','Procesador Intel Core i5, memoria RAM de 8 GB y almacenamiento SSD de 256 GB.','Equipo asignado para actividades administrativas','2026-10-14','2026-10-09','2026-10-15',NULL,10000.00,5,'15','23','3','2026-10-15 14:43:42',1),(22,'10C027630G','CI-202610151502181','789456122',62,25,'Laptop',NULL,8,3,NULL,NULL,1,1,'LNV82K55Q9P','Procesador Intel Core i5, memoria RAM de 16 GB y almacenamiento SSD de 512 GB','Equipo portátil para actividades de trabajo y reuniones','2026-10-12','2026-10-02','2026-10-15',NULL,18500.00,8,'6','45','15','2026-10-15 15:02:18',1),(23,'10C027631G','CI-202610151520221','1478523697',100,26,'Impresora láser',NULL,1,10,21,NULL,1,3,'BRL6255K90M','Impresión monocromática, conexión USB y conectividad de red','Equipo compartido para impresión de documentos administrativos','2026-10-12','2026-10-07','2026-10-12',NULL,7200.00,9,'2','220','05','2026-10-15 15:20:22',1),(24,'10C027632G','CI-202610151606081','789456124',29,27,'Monitor',NULL,1,2,22,NULL,1,2,'DELLU2422H7XZ','Pantalla LED de 24 pulgadas, resolución Full HD y conexión HDMI y DisplayPort','Monitor destinado a estación de trabajo administrativa','2026-01-14','2026-10-09','2026-10-15',NULL,3799.72,10,'3','365','19','2026-10-15 16:06:08',1);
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
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `codigo_barra`
--

LOCK TABLES `codigo_barra` WRITE;
/*!40000 ALTER TABLE `codigo_barra` DISABLE KEYS */;
INSERT INTO `codigo_barra` VALUES (1,1,'CI-000001','QR',1,'2026-09-22 14:09:54'),(2,2,'CI-000002','QR',1,'2026-09-22 14:09:54'),(3,3,'CI-000003','CODE128',1,'2026-09-22 14:09:54'),(4,4,'CI-202609221738531','QR',1,'2026-09-22 17:38:53'),(5,5,'CI-202609231318141','QR',1,'2026-09-23 13:18:14'),(8,8,'CI-202609291639001','QR',1,'2026-09-29 16:39:00'),(9,16,'CI-202610141607411','QR',1,'2026-10-14 16:07:41'),(10,17,'CI-202610141651441','QR',1,'2026-10-14 16:51:44'),(11,18,'CI-202610141705411','QR',1,'2026-10-14 17:05:41'),(12,19,'CI-202610141721591','QR',1,'2026-10-14 17:21:59'),(13,20,'CI-202610151432421','QR',1,'2026-10-15 14:32:42'),(14,21,'CI-202610151443421','QR',1,'2026-10-15 14:43:42'),(15,22,'CI-202610151502181','QR',1,'2026-10-15 15:02:18'),(16,23,'CI-202610151520221','QR',1,'2026-10-15 15:20:22'),(17,24,'CI-202610151606081','QR',1,'2026-10-15 16:06:08');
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
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `color`
--

LOCK TABLES `color` WRITE;
/*!40000 ALTER TABLE `color` DISABLE KEYS */;
INSERT INTO `color` VALUES (1,'Negro','negro',1),(2,'Gris','gris',1),(3,'Blanco','blanco',1),(5,'Verde','verde',1),(6,'Cafe','cafe',1),(7,'Azul','azul',1),(8,'Plateado','plateado',1);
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
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `componente`
--

LOCK TABLES `componente` WRITE;
/*!40000 ALTER TABLE `componente` DISABLE KEYS */;
INSERT INTO `componente` VALUES (1,1,'Monitor','P2422H','DELL','MON-000001','COMP-000001',0),(2,1,'Teclado','KB216','DELL','TEC-000001','COMP-000002',0),(3,2,'Cargador','65W USB-C','DELL','CAR-000001','COMP-000003',0),(4,1,'CPU','A','A','A',NULL,0),(5,1,'CPU','PRO MAX 1','DELL','3PSJGFVBNJHGF','XXXXXXXXXX',1),(6,2,'CARGADOR','HHJKLÑASD','GENERICO','ASDFGHJNKM','INV123951753684',1),(7,4,'CPU','MODELO PRO MAX','DELL','SERIESADSSD','CI-00000147852458',1),(8,1,'CARGADOR',NULL,NULL,NULL,NULL,1),(9,1,'MONITOR',NULL,NULL,NULL,NULL,1),(10,1,'MOUSE',NULL,NULL,NULL,NULL,1),(11,1,'TECLADO',NULL,NULL,NULL,NULL,1),(12,1,'UPS',NULL,NULL,NULL,NULL,1),(13,3,'CPU','MODELOCPU','MARCACPU','SERIECPU123456','CI-20261007CPU',1),(14,3,'CARGADOR','MODELOCARGADOR','MARCACARGADOR','SERIECARGADOR123456','CI-20261007CARGADOR',1),(15,3,'MONITOR','MODELOMONITOR','MARCAMONITOR','SERIEMONITOR123456','CI-2025841MONITOR',1),(16,3,'MOUSE','MODELOMOUSE','MARCAMOUSE','SERIEMOUSE123456','CI-20261007MOUSE',1),(17,3,'TECLADO','MODELOTECLADO','MARCATECLADO','SERIETECLADO123456','CI-20261007TECLADO',1),(18,3,'UPS','MODELOUPS','MARCAUPS','SERIEUPS123456','CI-20261007UPS',1),(19,21,'CPU','ProDesk 400 G7','HP','HP8DX2257KL','CI-CPU-001',1),(20,21,'MONITOR','E24 G4','HP','HPMN225701','CI-MON-001',1),(21,21,'MOUSE','Wired Mouse','HP','HPMC225702','CI-MOU-001',1),(22,21,'TECLADO','Business Keyboard','HP','HPKB225703',NULL,1),(23,22,'CARGADOR','65W USB-C','Lenovo','LNCG225704','CI-CAR-001',1),(24,22,'MOUSE','Wireless Mouse','Lenovo','LNMU225705','CI-MOU-002',1);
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
  `descripcion` varchar(250) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id_grupo_activo`),
  KEY `FK_grupo_activo_generico` (`id_activo_generico`),
  CONSTRAINT `FK_grupo_activo_generico` FOREIGN KEY (`id_activo_generico`) REFERENCES `activo_generico` (`id_activo_generico`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `grupo_activo`
--

LOCK TABLES `grupo_activo` WRITE;
/*!40000 ALTER TABLE `grupo_activo` DISABLE KEYS */;
INSERT INTO `grupo_activo` VALUES (1,1,'EQUIPO DE CÓMPUTO GENERAL','Equipos principales de cómputo',1),(2,1,'COMPUTADORAS PERSONALES','Laptops y computadoras de escritorio',1),(3,3,'IMPRESORAS','Equipos de impresión',1),(4,4,'REDES Y CONECTIVIDAD','Equipos de red',1),(8,5,'Brochas','Brocha',1),(9,7,'Mesas',NULL,0),(10,1,'Extensiones',NULL,1),(11,8,'Redes',NULL,1),(12,9,'Infraestructura TI',NULL,1),(13,10,'Perifericos',NULL,1),(14,11,'Audio y video',NULL,1),(15,12,'Switch',NULL,1),(16,1,'Computadoras',NULL,1),(17,1,'Impresoras',NULL,1),(18,1,'Monitores',NULL,1);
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
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `marca`
--

LOCK TABLES `marca` WRITE;
/*!40000 ALTER TABLE `marca` DISABLE KEYS */;
INSERT INTO `marca` VALUES (1,'HP',1),(2,'DELL',1),(3,'LENOVO',1),(4,'EPSON',1),(5,'XIAOMI',1),(6,'SUPERTEK',1),(7,'Generico',1),(8,'CISCO',1),(9,'SAMSUNG',1),(10,'Brother',1);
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
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `material`
--

LOCK TABLES `material` WRITE;
/*!40000 ALTER TABLE `material` DISABLE KEYS */;
INSERT INTO `material` VALUES (1,'Metal y plastico','metal y plastico',1),(2,'Plastico','plastico',1),(3,'Metal','metal',1),(5,'Vidrio','vidrio',1),(6,'Carton','carton',1),(7,'Unicel','unicel',1),(8,'Aluminio y Plástico','aluminio y plástico',1),(9,'Aluminio','aluminio',1);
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
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `modelo`
--

LOCK TABLES `modelo` WRITE;
/*!40000 ALTER TABLE `modelo` DISABLE KEYS */;
INSERT INTO `modelo` VALUES (1,1,'S1922',1),(2,1,'LATITUDE 5420',1),(3,2,'THINKCENTRE M70Q',1),(4,4,'ECOTANK L3250',1),(5,4,'LATITUDE 5420',1),(6,2,'LATITUDE 5420',1),(7,3,'SLIM',1),(8,3,'THINKCENTRE M70Q',1),(9,3,'Motog40',1),(10,1,'SLIM',1),(11,5,'Poco M6',1),(12,6,'Algun modelo',1),(13,7,'Rack 42U',1),(14,2,'PowerEdge R550',1),(15,4,'DS-330 II',1),(16,4,'PowerLite E20',1),(17,8,'CP-7841',1),(18,8,'Catalyst 2960X',1),(19,1,'ProDesk 400 G7',1),(20,3,'ThinkPad E14 Gen 4',1),(21,10,'HL-L6200DW',1),(22,2,'P2422H',1);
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
) ENGINE=InnoDB AUTO_INCREMENT=77 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `movimiento_bien`
--

LOCK TABLES `movimiento_bien` WRITE;
/*!40000 ALTER TABLE `movimiento_bien` DISABLE KEYS */;
INSERT INTO `movimiento_bien` VALUES (1,1,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'ASIGNACION',NULL,1,NULL,1,NULL,1,'2026-09-01 09:00:00','Asignacion inicial','Registro inicial del bien'),(2,2,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'ASIGNACION',NULL,2,NULL,2,NULL,2,'2026-09-02 10:00:00','Asignacion inicial','Registro inicial del bien'),(3,3,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'ASIGNACION',NULL,3,NULL,3,NULL,3,'2026-09-03 11:00:00','Asignacion inicial','Registro inicial del bien'),(4,1,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Liberación de resguardo',NULL,NULL,1,NULL,NULL,NULL,'2026-09-22 17:39:37',NULL,NULL),(5,4,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Asignación de resguardo',NULL,NULL,NULL,3,NULL,NULL,'2026-09-23 10:00:43',NULL,NULL),(6,5,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Asignación de resguardo',NULL,NULL,NULL,4,NULL,NULL,'2026-09-23 13:18:14',NULL,NULL),(8,3,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Cambio de resguardante',NULL,NULL,3,2,NULL,NULL,'2026-09-23 15:04:49',NULL,'Transferencia por desactivación de resguardante.'),(9,4,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Cambio de resguardante',NULL,NULL,3,2,NULL,NULL,'2026-09-23 15:04:49',NULL,'Transferencia por desactivación de resguardante.'),(10,2,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Cambio de resguardante',NULL,NULL,2,1,NULL,NULL,'2026-09-23 15:48:05',NULL,'Transferencia individual por desactivación de resguardante.'),(11,3,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Cambio de resguardante',NULL,NULL,2,4,NULL,NULL,'2026-09-23 15:48:05',NULL,'Transferencia individual por desactivación de resguardante.'),(12,4,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Cambio de resguardante',NULL,NULL,2,4,NULL,NULL,'2026-09-23 15:48:05',NULL,'Transferencia individual por desactivación de resguardante.'),(13,3,1,'bee','Dirección de Administración','22600003020000S','Dirección de Administración','22600003020000S','Piso: P · Sección/Ala: SECCION1 · Cubículo: C','Piso: P · Sección/Ala: SECCION1 · Cubículo: C','210061636','JAZMIN ONOFRE GARCIA','210061636','JAZMIN ONOFRE GARCIA','Subdirección de Producción Editorial','22600008000200L','Subdirección de Producción Editorial','22600008000200L','Activo','Inactivo','Baja de bien',NULL,NULL,4,4,10,10,'2026-09-24 13:25:10',NULL,NULL),(14,2,1,'bee','Departamento de Tecnologías de la Información','22600004000003S','Departamento de Tecnologías de la Información','22600004000003S','TOLUCA, TOLUCA · Piso: PISO1 · Sección/Ala: SECCION1 · Cubículo: CUB1','Zinacantepec, Zinacantepec · Piso: PISO1 · Sección/Ala: SECCION1 · Cubículo: CUB1','123450001','Juan Martinez Lopez','123450001','Juan Martinez Lopez','Coordinación Administrativa','22600003000000S','Coordinación Administrativa','22600003000000S','Activo','Activo','Cambio de ubicación',1,2,1,1,9,9,'2026-09-25 10:13:09',NULL,NULL),(15,4,1,'bee','Delegación Administrativa','22600200030100S','Delegación Administrativa','22600200030100S','TOLUCA, TOLUCA · Piso: PISO1 · Sección/Ala: ALA1 · Cubículo: CUB1','Almoloya de Juarez, Almoloya de Juarez · Piso: PISO1 · Sección/Ala: ALA1 · Cubículo: CUB1','210061636','JAZMIN ONOFRE GARCIA','210061636','JAZMIN ONOFRE GARCIA','Subdirección de Producción Editorial','22600008000200L','Subdirección de Producción Editorial','22600008000200L','Activo','Activo','Cambio de ubicación',1,3,4,4,11,11,'2026-09-25 10:14:08',NULL,NULL),(16,3,1,'bee','Dirección de Administración','22600003020000S','Dirección de Administración','22600003020000S','Piso: P · Sección/Ala: SECCION1 · Cubículo: C','Piso: P · Sección/Ala: SECCION1 · Cubículo: C','210061636','JAZMIN ONOFRE GARCIA','210061636','JAZMIN ONOFRE GARCIA','Subdirección de Producción Editorial','22600008000200L','Subdirección de Producción Editorial','22600008000200L','Inactivo','Activo','Reactivación de bien',NULL,NULL,4,4,10,10,'2026-09-28 12:03:16',NULL,NULL),(17,1,1,'bee','Departamento de Tecnologías de la Información','22600004000003S','Departamento de Tecnologías de la Información','22600004000003S','TOLUCA, TOLUCA · Piso: PISO1 · Sección/Ala: SECCION1 · Cubículo: CUB1','TOLUCA, TOLUCA · Piso: PISO1 · Sección/Ala: SECCION1 · Cubículo: CUB1',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Inactivo','Activo','Reactivación de bien',1,1,NULL,NULL,NULL,NULL,'2026-09-28 12:19:19',NULL,NULL),(18,1,1,'bee','Departamento de Tecnologías de la Información','22600004000003S','Departamento de Tecnologías de la Información','22600004000003S','TOLUCA, TOLUCA · Piso: PISO1 · Sección/Ala: SECCION1 · Cubículo: CUB1','TOLUCA, TOLUCA · Piso: PISO1 · Sección/Ala: SECCION1 · Cubículo: CUB1',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Activo','Inactivo','Baja de bien',1,1,NULL,NULL,NULL,NULL,'2026-09-28 12:19:24',NULL,NULL),(19,3,1,'bee','Dirección de Administración','22600003020000S','Dirección de Administración','22600003020000S','Piso: P · Sección/Ala: SECCION1 · Cubículo: C','Piso: P · Sección/Ala: SECCION1 · Cubículo: C','210061636','JAZMIN ONOFRE GARCIA','210061636','JAZMIN ONOFRE GARCIA','Subdirección de Producción Editorial','22600008000200L','Subdirección de Producción Editorial','22600008000200L','Activo','Inactivo','Baja de bien',NULL,NULL,4,4,10,10,'2026-09-28 12:19:31',NULL,NULL),(20,3,1,'bee','Dirección de Administración','22600003020000S','Dirección de Administración','22600003020000S','Piso: P · Sección/Ala: SECCION1 · Cubículo: C','Piso: P · Sección/Ala: SECCION1 · Cubículo: C','210061636','JAZMIN ONOFRE GARCIA','210061636','JAZMIN ONOFRE GARCIA','Subdirección de Producción Editorial','22600008000200L','Subdirección de Producción Editorial','22600008000200L','Inactivo','Activo','Reactivación de bien',NULL,NULL,4,4,10,10,'2026-09-28 12:19:39',NULL,NULL),(21,4,1,'bee','Delegación Administrativa','22600200030100S','Delegación Administrativa','22600200030100S','Almoloya de Juarez, Almoloya de Juarez · Piso: PISO1 · Sección/Ala: ALA1 · Cubículo: CUB1','Almoloya de Juarez, Almoloya de Juarez · Piso: PISO1 · Sección/Ala: ALA1 · Cubículo: CUB1','210061636','JAZMIN ONOFRE GARCIA',NULL,NULL,'Subdirección de Producción Editorial','22600008000200L',NULL,NULL,'Activo','Activo','Devolución de resguardo',3,3,4,NULL,11,NULL,'2026-09-28 14:12:13',NULL,NULL),(22,5,1,'bee','Dirección General de Calidad y Servicios Turísticos','22600011000000L','Dirección General de Calidad y Servicios Turísticos','22600011000000L','TOLUCA, TOLUCA · Piso: 5 · Cubículo: Cub2','TOLUCA, TOLUCA · Piso: 5 · Cubículo: Cub2','210061636','JAZMIN ONOFRE GARCIA',NULL,NULL,'Subdirección de Producción Editorial','22600008000200L',NULL,NULL,'Activo','Activo','Devolución de resguardo',1,1,4,NULL,5,NULL,'2026-09-28 14:13:05','mjbhvcgxt',NULL),(23,5,1,'bee','Dirección General de Calidad y Servicios Turísticos','22600011000000L','Dirección General de Calidad y Servicios Turísticos','22600011000000L','TOLUCA, TOLUCA · Piso: 5 · Cubículo: Cub2','TOLUCA, TOLUCA · Piso: 5 · Cubículo: Cub2',NULL,NULL,'123450001','Juan Martinez Lopez',NULL,NULL,'Coordinación Administrativa','22600003000000S','Activo','Activo','Asignación de resguardo',1,1,NULL,1,NULL,12,'2026-09-28 14:13:51',NULL,NULL),(24,4,1,'bee','Delegación Administrativa','22600200030100S','Delegación Administrativa','22600200030100S','Almoloya de Juarez, Almoloya de Juarez · Piso: PISO1 · Sección/Ala: ALA1 · Cubículo: CUB1','Almoloya de Juarez, Almoloya de Juarez · Piso: PISO1 · Sección/Ala: ALA1 · Cubículo: CUB1',NULL,NULL,'210061636','JAZMIN ONOFRE GARCIA',NULL,NULL,'Subdirección de Producción Editorial','22600008000200L','Activo','Activo','Asignación de resguardo',3,3,NULL,4,NULL,13,'2026-09-28 14:14:04',NULL,NULL),(25,4,1,'bee','Delegación Administrativa','22600200030100S','Delegación Administrativa','22600200030100S','Almoloya de Juarez, Almoloya de Juarez · Piso: PISO1 · Sección/Ala: ALA1 · Cubículo: CUB1','Almoloya de Juarez, Almoloya de Juarez · Piso: PISO1 · Sección/Ala: ALA1 · Cubículo: CUB1','210061636','JAZMIN ONOFRE GARCIA',NULL,NULL,'Subdirección de Producción Editorial','22600008000200L',NULL,NULL,'Activo','Activo','Devolución de resguardo',3,3,4,NULL,13,NULL,'2026-09-28 14:14:27',NULL,NULL),(26,1,1,'bee','Departamento de Tecnologías de la Información','22600004000003S','Departamento de Tecnologías de la Información','22600004000003S','TOLUCA, TOLUCA · Piso: PISO1 · Sección/Ala: SECCION1 · Cubículo: CUB1','TOLUCA, TOLUCA · Piso: PISO1 · Sección/Ala: SECCION1 · Cubículo: CUB1',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Inactivo','Activo','Reactivación de bien',1,1,NULL,NULL,NULL,NULL,'2026-09-29 10:39:25',NULL,NULL),(27,1,1,'bee','Departamento de Tecnologías de la Información','22600004000003S','Departamento de Tecnologías de la Información','22600004000003S','TOLUCA, TOLUCA · Piso: PISO1 · Sección/Ala: SECCION1 · Cubículo: CUB1','TOLUCA, TOLUCA · Piso: PISO1 · Sección/Ala: SECCION1 · Cubículo: CUB1',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Activo','Inactivo','Baja de bien',1,1,NULL,NULL,NULL,NULL,'2026-09-29 10:39:30',NULL,NULL),(29,8,1,'bee',NULL,NULL,'Órgano Interno de Control','22600002000000S',NULL,'Almoloya de Juarez, Almoloya de Juarez',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Activo','Alta de bien',NULL,3,NULL,NULL,NULL,NULL,'2026-09-29 16:39:00',NULL,NULL),(30,8,1,'bee','Órgano Interno de Control','22600002000000S','Área de Responsabilidades','22600002000003S','Almoloya de Juarez, Almoloya de Juarez','Almoloya de Juarez, Almoloya de Juarez',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Activo','Activo','Cambio de unidad administrativa',3,3,NULL,NULL,NULL,NULL,'2026-09-29 16:40:44',NULL,NULL),(31,8,1,'bee','Área de Responsabilidades','22600002000003S','Área de Responsabilidades','22600002000003S','Almoloya de Juarez, Almoloya de Juarez','Ocuilan, Ocuilan de Arteaga',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Activo','Activo','Cambio de ubicación',3,5,NULL,NULL,NULL,NULL,'2026-09-29 17:04:02',NULL,NULL),(46,1,1,'bee','Departamento de Tecnologías de la Información','22600004000003S','Departamento de Tecnologías de la Información','22600004000003S','TOLUCA, TOLUCA · Piso: PISO1 · Sección/Ala: SECCION1 · Cubículo: CUB1','TOLUCA, TOLUCA · Piso: PISO1 · Sección/Ala: SECCION1 · Cubículo: CUB1',NULL,NULL,'123450001','Juan Martinez Lopez',NULL,NULL,'Coordinación Administrativa','22600003000000S','Inactivo','Inactivo','Asignación de resguardo',1,1,NULL,1,NULL,28,'2026-10-02 09:48:46',NULL,NULL),(47,4,1,'bee','Delegación Administrativa','22600200030100S','Delegación Administrativa','22600200030100S','Almoloya de Juarez, Almoloya de Juarez · Piso: PISO1 · Sección/Ala: ALA1 · Cubículo: CUB1','Almoloya de Juarez, Almoloya de Juarez · Piso: PISO1 · Sección/Ala: ALA1 · Cubículo: CUB1',NULL,NULL,'210061636','JAZMIN ONOFRE GARCIA',NULL,NULL,'Subdirección de Producción Editorial','22600008000200L','Activo','Activo','Asignación de resguardo',3,3,NULL,4,NULL,29,'2026-10-02 09:49:08',NULL,NULL),(48,8,1,'bee','Área de Responsabilidades','22600002000003S','Área de Responsabilidades','22600002000003S','Ocuilan, Ocuilan de Arteaga','Ocuilan, Ocuilan de Arteaga',NULL,NULL,'210061636','JAZMIN ONOFRE GARCIA',NULL,NULL,'Subdirección de Producción Editorial','22600008000200L','Activo','Activo','Asignación de resguardo',5,5,NULL,4,NULL,30,'2026-10-02 09:49:26',NULL,NULL),(49,1,4,'capturista prueba1','Departamento de Tecnologías de la Información','22600004000003S','Departamento de Tecnologías de la Información','22600004000003S','TOLUCA, TOLUCA · Piso: PISO1 · Sección/Ala: SECCION1 · Cubículo: CUB1','TOLUCA, TOLUCA · Piso: PISO1 · Sección/Ala: SECCION1 · Cubículo: CUB1','123450001','Juan Martinez Lopez','123450001','Juan Martinez Lopez','Coordinación Administrativa','22600003000000S','Coordinación Administrativa','22600003000000S','Inactivo','Activo','Reactivación de bien',1,1,1,1,28,28,'2026-10-02 16:19:16',NULL,NULL),(50,8,1,'bee','Área de Responsabilidades','22600002000003S','Área de Responsabilidades','22600002000003S','Ocuilan, Ocuilan de Arteaga','Ocuilan, Ocuilan de Arteaga · Piso: PISO1 · Sección/Ala: SECCION1 · Cubículo: Cub2','210061636','JAZMIN ONOFRE GARCIA','210061636','JAZMIN ONOFRE GARCIA','Subdirección de Producción Editorial','22600008000200L','Subdirección de Producción Editorial','22600008000200L','Activo','Activo','Cambio de ubicación',5,5,4,4,30,30,'2026-10-02 17:22:54',NULL,NULL),(51,3,4,'capturista prueba1','Dirección de Administración','22600003020000S','Dirección de Administración','22600003020000S','Piso: P · Sección/Ala: SECCION1 · Cubículo: C','TOLUCA, San Mateo Atenco · Piso: P · Sección/Ala: SECCION1 · Cubículo: C','210061636','JAZMIN ONOFRE GARCIA','210061636','JAZMIN ONOFRE GARCIA','Subdirección de Producción Editorial','22600008000200L','Subdirección de Producción Editorial','22600008000200L','Activo','Activo','Cambio de ubicación',NULL,6,4,4,10,10,'2026-10-07 13:01:35',NULL,NULL),(52,8,1,NULL,'Área de Responsabilidades','22600002000003S','Subdirección de Producción Editorial','22600008000200L','Ocuilan, Ocuilan de Arteaga · Piso: PISO1 · Sección/Ala: SECCION1 · Cubículo: Cub2','Ocuilan, Ocuilan de Arteaga · Piso: PISO1 · Sección/Ala: SECCION1 · Cubículo: Cub2','210061636','JAZMIN ONOFRE GARCIA','123456603','Carlos Ramirez Sanchez','Subdirección de Producción Editorial','22600008000200L','Subdirección de Producción Editorial','22600008000200L','Activo','Activo','Traspaso TR-000004',5,5,4,3,30,31,'2026-10-07 13:28:36','Restablecimiento','sdfgh'),(53,2,1,NULL,'Departamento de Tecnologías de la Información','22600004000003S','Área de Auditoría','22600002000001S','Zinacantepec, Zinacantepec · Piso: PISO1 · Sección/Ala: SECCION1 · Cubículo: CUB1','Zinacantepec, Zinacantepec · Piso: PISO1 · Sección/Ala: SECCION1 · Cubículo: CUB1','123450001','Juan Martinez Lopez','123333333','Maria Hernandez Garcia','Coordinación Administrativa','22600003000000S','Área de Auditoría','22600002000001S','Activo','Activo','Traspaso TR-000007',2,2,1,2,9,32,'2026-10-07 17:22:59','asdd','asdf'),(54,2,1,NULL,'Área de Auditoría','22600002000001S','Área de Auditoría','22600002000001S','Zinacantepec, Zinacantepec · Piso: PISO1 · Sección/Ala: SECCION1 · Cubículo: CUB1','Zinacantepec, Zinacantepec · Piso: PISO1 · Sección/Ala: SECCION1 · Cubículo: CUB1','123333333','Maria Hernandez Garcia','989874874','Luis Valdez Sanchez','Área de Auditoría','22600002000001S','Área de Auditoría','22600002000001S','Activo','Activo','Traspaso TR-000009',2,2,2,17,32,33,'2026-10-12 14:55:49','Restablecimiento','none'),(55,3,1,NULL,'Dirección de Administración','22600003020000S','Secretaría Particular','22600001000000S','TOLUCA, San Mateo Atenco · Piso: P · Sección/Ala: SECCION1 · Cubículo: C','TOLUCA, San Mateo Atenco · Piso: P · Sección/Ala: SECCION1 · Cubículo: C','210061636','JAZMIN ONOFRE GARCIA','200002','Paco hernandez napoleon','Subdirección de Producción Editorial','22600008000200L','Secretaría Particular','22600001000000S','Activo','Activo','Traspaso TR-000008',6,6,4,14,10,34,'2026-10-13 10:14:28','asdf','asdf'),(56,5,1,NULL,'Dirección General de Calidad y Servicios Turísticos','22600011000000L','Dirección de Finanzas','22600003010000S','TOLUCA, TOLUCA · Piso: 5 · Cubículo: Cub2','TOLUCA, TOLUCA · Piso: 5 · Cubículo: Cub2','123450001','Juan Martinez Lopez','983456874','Peter Pa n','Coordinación Administrativa','22600003000000S','Dirección de Finanzas','22600003010000S','Activo','Activo','Traspaso TR-000010',1,1,1,16,12,35,'2026-10-13 10:34:39','pa que si','nada'),(57,1,1,NULL,'Departamento de Tecnologías de la Información','22600004000003S','Área de Auditoría','22600002000001S','TOLUCA, TOLUCA · Piso: PISO1 · Sección/Ala: SECCION1 · Cubículo: CUB1','TOLUCA, TOLUCA · Piso: PISO1 · Sección/Ala: SECCION1 · Cubículo: CUB1','123450001','Juan Martinez Lopez','123333333','Maria Hernandez Garcia','Coordinación Administrativa','22600003000000S','Área de Auditoría','22600002000001S','Activo','Activo','Traspaso TR-000012',1,1,1,2,28,36,'2026-10-13 17:38:19','No hay','Estoy en?'),(58,2,1,NULL,'Área de Auditoría','22600002000001S','Dirección de Finanzas','22600003010000S','Zinacantepec, Zinacantepec · Piso: PISO1 · Sección/Ala: SECCION1 · Cubículo: CUB1','Zinacantepec, Zinacantepec · Piso: PISO1 · Sección/Ala: SECCION1 · Cubículo: CUB1','989874874','Luis Valdez Sanchez','983456874','Peter Pa n','Área de Auditoría','22600002000001S','Dirección de Finanzas','22600003010000S','Activo','Activo','Traspaso TR-000011',2,2,17,16,33,37,'2026-10-14 11:44:06','No hay','En que formato estoy?'),(59,16,4,'capturista prueba1',NULL,NULL,'Departamento de Bibliotecas','22600202010103L',NULL,'TOLUCA, San Mateo Atenco · Piso: PISO20 · Sección/Ala: ALA10 · Cubículo: CUB30',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Activo','Alta de bien',NULL,6,NULL,NULL,NULL,NULL,'2026-10-14 16:07:41',NULL,NULL),(60,16,4,'capturista prueba1','Departamento de Bibliotecas','22600202010103L','Departamento de Bibliotecas','22600202010103L','TOLUCA, San Mateo Atenco · Piso: PISO20 · Sección/Ala: ALA10 · Cubículo: CUB30','TOLUCA, San Mateo Atenco · Piso: PISO20 · Sección/Ala: ALA10 · Cubículo: CUB30',NULL,NULL,'123456789','Chicharito Ramon Valdez',NULL,NULL,'Coordinación Administrativa','22600003000000S','Activo','Activo','Asignación de resguardo',6,6,NULL,15,NULL,38,'2026-10-14 16:07:41',NULL,NULL),(61,17,4,'capturista prueba1',NULL,NULL,'Departamento de Bibliotecas','22600202010103L',NULL,'TOLUCA, San Mateo Atenco · Piso: PISO20 · Sección/Ala: ALA10 · Cubículo: CUB30',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Activo','Alta de bien',NULL,6,NULL,NULL,NULL,NULL,'2026-10-14 16:51:44',NULL,NULL),(62,18,4,'capturista prueba1',NULL,NULL,'Departamento de Fomento a la Lectura','22600202010102L',NULL,'TOLUCA, TOLUCA · Piso: PISO20 · Sección/Ala: ALA10 · Cubículo: CUB30',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Activo','Alta de bien',NULL,1,NULL,NULL,NULL,NULL,'2026-10-14 17:05:41',NULL,NULL),(63,18,4,'capturista prueba1','Departamento de Fomento a la Lectura','22600202010102L','Departamento de Fomento a la Lectura','22600202010102L','TOLUCA, TOLUCA · Piso: PISO20 · Sección/Ala: ALA10 · Cubículo: CUB30','TOLUCA, TOLUCA · Piso: PISO20 · Sección/Ala: ALA10 · Cubículo: CUB30',NULL,NULL,'123456789','Chicharito Ramon Valdez',NULL,NULL,'Coordinación Administrativa','22600003000000S','Activo','Activo','Asignación de resguardo',1,1,NULL,15,NULL,39,'2026-10-14 17:05:41',NULL,NULL),(64,19,4,'capturista prueba1',NULL,NULL,'Departamento de Museos','22600201010002L',NULL,'Lerma, La Concepción · Piso: PISO1',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Activo','Alta de bien',NULL,7,NULL,NULL,NULL,NULL,'2026-10-14 17:21:59',NULL,NULL),(65,8,1,NULL,'Subdirección de Producción Editorial','22600008000200L','Subdirección de Producción Editorial','22600008000200L','Ocuilan, Ocuilan de Arteaga · Piso: PISO1 · Sección/Ala: SECCION1 · Cubículo: CUB2','Ocuilan, Ocuilan de Arteaga · Piso: PISO1 · Sección/Ala: SECCION1 · Cubículo: CUB2','123456603','Carlos Ramirez Sanchez','210061636','JAZMIN ONOFRE GARCIA','Subdirección de Producción Editorial','22600008000200L','Subdirección de Producción Editorial','22600008000200L','Activo','Activo','Traspaso TR-000013',5,5,3,4,31,40,'2026-10-15 12:30:10','Motivo de Prueba','Observacion desde Crear traspaso'),(66,20,1,'bee',NULL,NULL,'Dirección de la Cineteca Mexiquense','22600202030000L',NULL,'TOLUCA, TOLUCA · Piso: 3 · Sección/Ala: 360 · Cubículo: 15',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Activo','Alta de bien',NULL,1,NULL,NULL,NULL,NULL,'2026-10-15 14:32:42',NULL,NULL),(67,20,1,'bee','Dirección de la Cineteca Mexiquense','22600202030000L','Dirección de la Cineteca Mexiquense','22600202030000L','TOLUCA, TOLUCA · Piso: 3 · Sección/Ala: 360 · Cubículo: 15','TOLUCA, TOLUCA · Piso: 3 · Sección/Ala: 360 · Cubículo: 15',NULL,NULL,'123456789','Chicharito Ramon Valdez',NULL,NULL,'Coordinación Administrativa','22600003000000S','Activo','Activo','Asignación de resguardo',1,1,NULL,15,NULL,41,'2026-10-15 14:32:42',NULL,NULL),(68,21,1,'bee',NULL,NULL,'Dirección de Servicios Culturales','22600201020000L',NULL,'Ocuilan, Ocuilan de Arteaga · Piso: 15 · Sección/Ala: 23 · Cubículo: 3',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Activo','Alta de bien',NULL,5,NULL,NULL,NULL,NULL,'2026-10-15 14:43:42',NULL,NULL),(69,22,1,'bee',NULL,NULL,'Dirección de la Cineteca Mexiquense','22600202030000L',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Activo','Alta de bien',NULL,NULL,NULL,NULL,NULL,NULL,'2026-10-15 15:02:18',NULL,NULL),(70,22,1,'bee','Dirección de la Cineteca Mexiquense','22600202030000L','Dirección de la Cineteca Mexiquense','22600202030000L',NULL,NULL,NULL,NULL,'983256874','Areli Martinez Melesio',NULL,NULL,'Departamento de Bibliotecas','22600202010103L','Activo','Activo','Asignación de resguardo',NULL,NULL,NULL,18,NULL,42,'2026-10-15 15:02:18',NULL,NULL),(71,22,1,'bee','Dirección de la Cineteca Mexiquense','22600202030000L','Dirección de la Cineteca Mexiquense','22600202030000L',NULL,'Valle de Bravo, Valle de Bravo · Piso: 6 · Sección/Ala: 45 · Cubículo: 15','983256874','Areli Martinez Melesio','983256874','Areli Martinez Melesio','Departamento de Bibliotecas','22600202010103L','Departamento de Bibliotecas','22600202010103L','Activo','Activo','Cambio de ubicación',NULL,8,18,18,42,42,'2026-10-15 15:14:02',NULL,NULL),(72,23,1,'bee',NULL,NULL,'Dirección de Atracción de Reuniones, Congresos y Convenciones','22600010010000L',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Activo','Alta de bien',NULL,NULL,NULL,NULL,NULL,NULL,'2026-10-15 15:20:22',NULL,NULL),(73,23,1,'bee','Dirección de Atracción de Reuniones, Congresos y Convenciones','22600010010000L','Dirección de Atracción de Reuniones, Congresos y Convenciones','22600010010000L',NULL,NULL,NULL,NULL,'123333333','Maria Hernandez Garcia',NULL,NULL,'Área de Auditoría','22600002000001S','Activo','Activo','Asignación de resguardo',NULL,NULL,NULL,2,NULL,43,'2026-10-15 15:20:22',NULL,NULL),(74,23,1,'bee','Dirección de Atracción de Reuniones, Congresos y Convenciones','22600010010000L','Dirección de Atracción de Reuniones, Congresos y Convenciones','22600010010000L',NULL,'Calimaya, Calimaya de Díaz González · Piso: 2 · Sección/Ala: 220 · Cubículo: 05','123333333','Maria Hernandez Garcia','123333333','Maria Hernandez Garcia','Área de Auditoría','22600002000001S','Área de Auditoría','22600002000001S','Activo','Activo','Cambio de ubicación',NULL,9,2,2,43,43,'2026-10-15 15:25:25',NULL,NULL),(75,24,1,'bee',NULL,NULL,'Departamento de Gestión Documental y Control de Archivos','22600003000001S',NULL,'Chapultepec, Chapultepec · Piso: 3 · Sección/Ala: 365 · Cubículo: 19',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Activo','Alta de bien',NULL,10,NULL,NULL,NULL,NULL,'2026-10-15 16:06:08',NULL,NULL),(76,24,1,'bee','Departamento de Gestión Documental y Control de Archivos','22600003000001S','Departamento de Gestión Documental y Control de Archivos','22600003000001S','Chapultepec, Chapultepec · Piso: 3 · Sección/Ala: 365 · Cubículo: 19','Chapultepec, Chapultepec · Piso: 3 · Sección/Ala: 365 · Cubículo: 19',NULL,NULL,'983456874','Peter Pa n',NULL,NULL,'Dirección de Finanzas','22600003010000S','Activo','Activo','Asignación de resguardo',10,10,NULL,16,NULL,44,'2026-10-15 16:06:08',NULL,NULL);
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
  KEY `idx_password_reset_user_state` (`user_id`,`used_at`,`expires_at`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_requests`
--

LOCK TABLES `password_reset_requests` WRITE;
/*!40000 ALTER TABLE `password_reset_requests` DISABLE KEYS */;
INSERT INTO `password_reset_requests` VALUES (10,5,'email','a2bff5d93f5bd641802181e44d0d3bbebb0414cf01f40a59a86084442515448e','98e153335dda0bd969bdd60bf1b8da7d358d8c035cfec23036e61b37b976b259','$2y$10$p8oD2yA4MTTIRcXQmxxlSOjnsVeMo/T4OM5evkyJQMzEm/Rcmaem6','2026-10-01 19:50:35',0,'2026-10-01 19:41:54','2026-10-01 19:43:00','2026-10-01 19:40:35'),(11,3,'email','83895bb81396c2fccc0b7871fe29a58305b58e642ef0792b91512eb7f2484f72','98e153335dda0bd969bdd60bf1b8da7d358d8c035cfec23036e61b37b976b259','$2y$10$Klc.JBQ3cYt8F7UWqrHYxuCNwzG9Rncs/WQWcg0dAksMVWWzXiF9K','2026-10-01 20:00:14',0,NULL,'2026-10-01 20:07:58','2026-10-01 19:50:14'),(12,3,'email','83895bb81396c2fccc0b7871fe29a58305b58e642ef0792b91512eb7f2484f72','98e153335dda0bd969bdd60bf1b8da7d358d8c035cfec23036e61b37b976b259','$2y$10$Xaao2mesrZXMK2zlD4d/3eNOxRXTyu99CteW/YE043V8opb6GfKqW','2026-10-01 20:17:59',0,NULL,'2026-10-01 20:08:18','2026-10-01 20:07:59'),(13,3,'email','83895bb81396c2fccc0b7871fe29a58305b58e642ef0792b91512eb7f2484f72','98e153335dda0bd969bdd60bf1b8da7d358d8c035cfec23036e61b37b976b259','$2y$10$RMikpzjiBUVAJEBKG1/LfegayykPTDQWrRICxiFPu..sUMphGNC36','2026-10-01 20:18:18',1,'2026-10-01 20:08:57','2026-10-01 20:09:17','2026-10-01 20:08:18'),(14,5,'email','a2bff5d93f5bd641802181e44d0d3bbebb0414cf01f40a59a86084442515448e','5f12d269789167c889397f2d42c55b91541e4e0aca09d8ac30dfec8a20db5f79','$2y$10$zeHEsBKVXniS97kPRmHI3OHJuiwelDndo4nfnd5WVCouylu7EsOg2','2026-10-06 18:00:00',0,NULL,'2026-10-06 17:50:09','2026-10-06 17:50:00'),(15,5,'email','a2bff5d93f5bd641802181e44d0d3bbebb0414cf01f40a59a86084442515448e','5f12d269789167c889397f2d42c55b91541e4e0aca09d8ac30dfec8a20db5f79','$2y$10$uAIXZwwcVV0owAMgNQ1Ise5O6BWRG1DSjoQPK7QBud8nulKy5wEaG','2026-10-06 18:00:09',2,'2026-10-06 17:51:02','2026-10-06 17:51:35','2026-10-06 17:50:09');
/*!40000 ALTER TABLE `password_reset_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `posts`
--

DROP TABLE IF EXISTS `posts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `posts` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `tipo` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT '',
  `id_padre` bigint DEFAULT NULL,
  `id_usuario` bigint DEFAULT NULL,
  `id_ref` bigint DEFAULT NULL,
  `titulo` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `permalink` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `contenido` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `status` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `mime_type` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `creado` datetime DEFAULT NULL,
  `actualizado` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `posts`
--

LOCK TABLES `posts` WRITE;
/*!40000 ALTER TABLE `posts` DISABLE KEYS */;
/*!40000 ALTER TABLE `posts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pruebas`
--

DROP TABLE IF EXISTS `pruebas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pruebas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(255) DEFAULT '',
  `titulo` varchar(255) DEFAULT NULL,
  `contenido` text,
  `creado` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pruebas`
--

LOCK TABLES `pruebas` WRITE;
/*!40000 ALTER TABLE `pruebas` DISABLE KEYS */;
/*!40000 ALTER TABLE `pruebas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `resguardante`
--

DROP TABLE IF EXISTS `resguardante`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `resguardante` (
  `id_resguardante` int NOT NULL AUTO_INCREMENT,
  `clave_interna` varchar(18) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nombre` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `apellido_paterno` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `apellido_materno` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `csp` varchar(9) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_unidad` int DEFAULT NULL,
  `notas` varchar(250) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id_resguardante`),
  UNIQUE KEY `uq_resguardante_csp` (`csp`),
  UNIQUE KEY `clave_interna` (`clave_interna`),
  KEY `idx_resguardante_unidad` (`id_unidad`),
  CONSTRAINT `FK_resguardante_unidad` FOREIGN KEY (`id_unidad`) REFERENCES `unidad_administrativa` (`id_unidad`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `resguardante`
--

LOCK TABLES `resguardante` WRITE;
/*!40000 ALTER TABLE `resguardante` DISABLE KEYS */;
INSERT INTO `resguardante` VALUES (1,NULL,'Juan','Martinez','Lopez','123450001',16,'Resguardante de prueba 1',1),(2,NULL,'Maria','Hernandez','Garcia','123333333',4,'Resguardante de prueba 2',1),(3,NULL,'Carlos','Ramirez','Sanchez','123456603',90,'Resguardante de prueba 3',1),(4,NULL,'JAZMIN','ONOFRE','GARCIA','210061636',90,NULL,1),(14,NULL,'Paco','hernandez','napoleon','200002',2,NULL,1),(15,NULL,'Chicharito','Ramon','Valdez','123456789',16,NULL,1),(16,NULL,'Peter','Pa','n','983456874',17,NULL,1),(17,NULL,'Luis','Valdez','Sanchez','989874874',4,NULL,1),(18,NULL,'Areli','Martinez','Melesio','983256874',50,NULL,1);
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
) ENGINE=InnoDB AUTO_INCREMENT=45 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `resguardo`
--

LOCK TABLES `resguardo` WRITE;
/*!40000 ALTER TABLE `resguardo` DISABLE KEYS */;
INSERT INTO `resguardo` VALUES (1,1,1,'123450001','Computadora de escritorio','Bueno','Equipo asignado para actividades administrativas','NO','2026-09-01','2026-09-22',0),(2,2,2,'123333333','Laptop','Bueno','Equipo portatil asignado al resguardante','SI','2026-09-02','2026-09-23',0),(3,3,3,'123456603','Impresora','Regular','Equipo compartido para impresion','NO','2026-09-03','2026-09-23',0),(4,4,3,'123456603',NULL,NULL,NULL,NULL,'2026-09-23','2026-09-23',0),(5,5,4,'210061636',NULL,NULL,NULL,NULL,'2026-09-23','2026-09-28',0),(7,3,2,'123333333','Impresora','Regular','Equipo compartido para impresion','NO','2026-09-23','2026-09-23',0),(8,4,2,'123333333',NULL,NULL,NULL,NULL,'2026-09-23','2026-09-23',0),(9,2,1,'123450001','Laptop','Bueno','Equipo portatil asignado al resguardante','SI','2026-09-23','2026-10-07',0),(10,3,4,'210061636','Impresora','Regular','Equipo compartido para impresion','NO','2026-09-23','2026-10-13',0),(11,4,4,'210061636',NULL,NULL,NULL,NULL,'2026-09-23','2026-09-28',0),(12,5,1,'123450001',NULL,NULL,NULL,NULL,'2026-09-23','2026-10-13',0),(13,4,4,'210061636',NULL,NULL,NULL,NULL,'2026-09-23','2026-09-28',0),(28,1,1,'123450001',NULL,NULL,NULL,NULL,'2026-10-02','2026-10-13',0),(29,4,4,'210061636',NULL,NULL,NULL,NULL,'2026-10-02',NULL,1),(30,8,4,'210061636',NULL,NULL,NULL,NULL,'2026-10-02','2026-10-07',0),(31,8,3,'123456603',NULL,NULL,NULL,NULL,'2026-10-07','2026-10-15',0),(32,2,2,'123333333','Laptop','Bueno','Equipo portatil asignado al resguardante','SI','2026-10-07','2026-10-12',0),(33,2,17,'989874874','Laptop','Bueno','Equipo portatil asignado al resguardante','SI','2026-10-12','2026-10-14',0),(34,3,14,'200002','Impresora','Regular','Equipo compartido para impresion','NO','2026-10-13',NULL,1),(35,5,16,'983456874',NULL,NULL,NULL,NULL,'2026-10-13',NULL,1),(36,1,2,'123333333',NULL,NULL,NULL,NULL,'2026-10-13',NULL,1),(37,2,16,'983456874','Laptop','Bueno','Equipo portatil asignado al resguardante','SI','2026-10-14',NULL,1),(38,16,15,'123456789',NULL,NULL,NULL,NULL,'2026-10-14',NULL,1),(39,18,15,'123456789',NULL,NULL,NULL,NULL,'2026-10-14',NULL,1),(40,8,4,'210061636',NULL,NULL,NULL,NULL,'2026-10-15',NULL,1),(41,20,15,'123456789',NULL,NULL,NULL,NULL,'2026-10-14',NULL,1),(42,22,18,'983256874',NULL,NULL,NULL,NULL,'2026-10-15',NULL,1),(43,23,2,'123333333',NULL,NULL,NULL,NULL,'2026-10-15',NULL,1),(44,24,16,'983456874',NULL,NULL,NULL,NULL,'2026-10-14',NULL,1);
/*!40000 ALTER TABLE `resguardo` ENABLE KEYS */;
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
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `traspaso`
--

LOCK TABLES `traspaso` WRITE;
/*!40000 ALTER TABLE `traspaso` DISABLE KEYS */;
INSERT INTO `traspaso` VALUES (9,'TR-000009','MISMA_UNIDAD','COMPLETADO',4,4,17,1,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-10-12 14:55:49',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Restablecimiento','none','2026-10-12 14:53:52','2026-10-12 14:55:49','2026-10-12 14:55:49'),(10,'TR-000010','ENTRE_UNIDADES','COMPLETADO',105,17,16,4,1,'2026-10-13 10:23:09',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'pa que si','nada','2026-10-13 10:22:33','2026-10-13 10:34:39','2026-10-13 10:34:39'),(11,'TR-000011','ENTRE_UNIDADES','COMPLETADO',4,17,16,1,1,'2026-10-13 10:56:55',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'No hay','En que formato estoy?','2026-10-13 10:56:47','2026-10-14 11:44:06','2026-10-14 11:44:06'),(12,'TR-000012','ENTRE_UNIDADES','COMPLETADO',10,4,2,1,1,'2026-10-13 12:50:54',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'No hay','Estoy en?','2026-10-13 12:50:02','2026-10-13 17:38:19','2026-10-13 17:38:19'),(13,'TR-000013','MISMA_UNIDAD','COMPLETADO',90,90,4,4,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Motivo de Prueba','Observacion desde Crear traspaso','2026-10-15 10:51:07','2026-10-15 12:30:10','2026-10-15 12:30:10'),(14,'TR-000014','ENTRE_UNIDADES','VALIDADO',17,4,17,4,1,'2026-10-15 11:22:42',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Motivo de Prueba / Areas','Observaciones entre Areas','2026-10-15 10:52:55','2026-10-15 11:22:42',NULL);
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
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `traspaso_bien`
--

LOCK TABLES `traspaso_bien` WRITE;
/*!40000 ALTER TABLE `traspaso_bien` DISABLE KEYS */;
INSERT INTO `traspaso_bien` VALUES (7,9,2,2,32,33,54,NULL,1,'{\"unidad\": {\"id\": 4, \"nombre\": \"Área de Auditoría\", \"codigo_ua\": \"22600002000001S\"}, \"ubicacion\": \"Zinacantepec, Zinacantepec\", \"resguardante\": {\"id\": 2, \"csp\": \"123333333\", \"nombre\": \"Maria Hernandez Garcia\"}, \"resguardo_id\": 32, \"ubicacion_id\": 2, \"clave_interna\": \"CI-000002\", \"numero_inventario\": \"10C027611G\"}','2026-10-12 14:53:52'),(8,10,5,1,12,35,56,NULL,1,'{\"unidad\": {\"id\": 105, \"nombre\": \"Dirección General de Calidad y Servicios Turísticos\", \"codigo_ua\": \"22600011000000L\"}, \"ubicacion\": \"TOLUCA, TOLUCA\", \"resguardante\": {\"id\": 1, \"csp\": \"123450001\", \"nombre\": \"Juan Martinez Lopez\"}, \"resguardo_id\": 12, \"ubicacion_id\": 1, \"clave_interna\": \"CI-202609231318141\", \"numero_inventario\": \"10C027615G\", \"unidad_resguardante\": {\"id\": 16, \"nombre\": \"Coordinación Administrativa\", \"codigo_ua\": \"22600003000000S\"}}','2026-10-13 10:22:33'),(9,11,2,17,33,37,58,NULL,1,'{\"unidad\": {\"id\": 4, \"nombre\": \"Área de Auditoría\", \"codigo_ua\": \"22600002000001S\"}, \"ubicacion\": \"Zinacantepec, Zinacantepec\", \"resguardante\": {\"id\": 17, \"csp\": \"989874874\", \"nombre\": \"Luis Valdez Sanchez\"}, \"resguardo_id\": 33, \"ubicacion_id\": 2, \"clave_interna\": \"CI-000002\", \"numero_inventario\": \"10C027611G\", \"unidad_resguardante\": {\"id\": 4, \"nombre\": \"Área de Auditoría\", \"codigo_ua\": \"22600002000001S\"}}','2026-10-13 10:56:47'),(10,12,1,1,28,36,57,NULL,1,'{\"unidad\": {\"id\": 10, \"nombre\": \"Departamento de Tecnologías de la Información\", \"codigo_ua\": \"22600004000003S\"}, \"ubicacion\": \"TOLUCA, TOLUCA\", \"resguardante\": {\"id\": 1, \"csp\": \"123450001\", \"nombre\": \"Juan Martinez Lopez\"}, \"resguardo_id\": 28, \"ubicacion_id\": 1, \"clave_interna\": \"CI-000001\", \"numero_inventario\": \"10C027613G\", \"unidad_resguardante\": {\"id\": 16, \"nombre\": \"Coordinación Administrativa\", \"codigo_ua\": \"22600003000000S\"}}','2026-10-13 12:50:02'),(11,13,8,3,31,40,65,NULL,1,'{\"unidad\": {\"id\": 90, \"nombre\": \"Subdirección de Producción Editorial\", \"codigo_ua\": \"22600008000200L\"}, \"ubicacion\": \"Ocuilan, Ocuilan de Arteaga\", \"resguardante\": {\"id\": 3, \"csp\": \"123456603\", \"nombre\": \"Carlos Ramirez Sanchez\"}, \"resguardo_id\": 31, \"ubicacion_id\": 5, \"clave_interna\": \"CI-202609291639001\", \"numero_inventario\": \"10C027629G\", \"unidad_resguardante\": {\"id\": 90, \"nombre\": \"Subdirección de Producción Editorial\", \"codigo_ua\": \"22600008000200L\"}}','2026-10-15 10:51:07'),(12,14,5,16,35,NULL,NULL,NULL,1,'{\"unidad\": {\"id\": 17, \"nombre\": \"Dirección de Finanzas\", \"codigo_ua\": \"22600003010000S\"}, \"ubicacion\": \"TOLUCA, TOLUCA\", \"resguardante\": {\"id\": 16, \"csp\": \"983456874\", \"nombre\": \"Peter Pa n\"}, \"resguardo_id\": 35, \"ubicacion_id\": 1, \"clave_interna\": \"CI-202609231318141\", \"numero_inventario\": \"10C027615G\", \"unidad_resguardante\": {\"id\": 17, \"nombre\": \"Dirección de Finanzas\", \"codigo_ua\": \"22600003010000S\"}}','2026-10-15 10:52:55');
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
) ENGINE=InnoDB AUTO_INCREMENT=194 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `traspaso_documento`
--

LOCK TABLES `traspaso_documento` WRITE;
/*!40000 ALTER TABLE `traspaso_documento` DISABLE KEYS */;
INSERT INTO `traspaso_documento` VALUES (79,9,2,'TARJETA_RESGUARDO','TR-000009/doc-0ade22714e4f37337e04e3f1a49d71b3edfb.pdf','TARJETA_RESGUARDO-CI-000002.pdf','application/pdf',4326,'800df921b26d9e24cc9ec7e572a8c6c979918c57a3eab65c0aad089d6acce2e8',1,NULL,1,'2026-10-12 14:54:12'),(80,9,2,'RESGUARDO_EQUIPO','TR-000009/doc-a0da1994b140feb279e1241a21f35b3b1c96.pdf','RESGUARDO_EQUIPO-CI-000002.pdf','application/pdf',3414,'599bc8bf5cf2a371932f3965ff40658c2fd91f2759dee8f87ee8c67ca4992215',1,NULL,1,'2026-10-12 14:54:12'),(81,9,2,'RESGUARDO_EQUIPO','TR-000009/firmado-80-d56663cf0fd874017d7755debf4dd724.pdf','Resguardo de Equipo de Cómputo (1).pdf','application/pdf',77701,'f497d6d0daac368c1a732be3a97a770d62129c50e4e7fe99fce77ce25832c21d',2,80,1,'2026-10-12 14:54:32'),(82,9,2,'TARJETA_RESGUARDO','TR-000009/firmado-79-9fdd938d1fd68b7ffe332005907a535f.pdf','TARJETA_RESGUARDO-CI-000002.pdf','application/pdf',4326,'800df921b26d9e24cc9ec7e572a8c6c979918c57a3eab65c0aad089d6acce2e8',2,79,1,'2026-10-12 14:54:51'),(86,10,NULL,'OFICIO_AUTORIZACION','TR-000010/oficio-7afac503fdafa1379947f1e01c0a51a8.pdf','resguardo-del-equipo.pdf','application/pdf',1749,'f610f2d762a5f68915a24d73f1c0a18ec4c67dd662af9186f0e2dc4639695b11',1,NULL,4,'2026-10-13 10:22:33'),(87,10,5,'TARJETA_RESGUARDO','TR-000010/doc-e866459cbdfea2d740bc973c461f05c6014a.pdf','TARJETA_RESGUARDO-CI-202609231318141.pdf','application/pdf',137835,'2f8a5cf5d7d18ab39d42d13b26144a9907644dba859a781aef8fce55595d6baa',1,NULL,4,'2026-10-13 10:22:38'),(88,10,5,'RESGUARDO_EQUIPO','TR-000010/doc-90b211e4ae1d19936284eb243d34de555b57.pdf','RESGUARDO_EQUIPO-CI-202609231318141.pdf','application/pdf',58792,'cdfe598229d2cf80f4e927d018d80b4f84c1f9b73242601a96dca2e3e9871aa5',1,NULL,4,'2026-10-13 10:22:38'),(89,10,5,'BAJA_RESGUARDANTE','TR-000010/doc-5b713ceed6a12eb3d6143fd5d5249cf1f6b1.pdf','BAJA_RESGUARDANTE-CI-202609231318141.pdf','application/pdf',155858,'e093248f4b75ef759baa2308656aa44bb5d4374874f934faa8cc6ed5a074feaa',1,NULL,4,'2026-10-13 10:22:38'),(90,10,5,'BAJA_RESGUARDANTE','TR-000010/doc-8f632c8680d2deb53a6ea17377e6773dca60.pdf','BAJA_RESGUARDANTE-CI-202609231318141.pdf','application/pdf',155901,'83519afd09f57ce3b75b16ae55a3d4faeef79fbccdf5ac1d34716966a9de9a41',2,89,1,'2026-10-13 10:29:30'),(91,10,5,'BAJA_RESGUARDANTE','TR-000010/firmado-90-2c4a47f4b3a787a8152848e120facadc.pdf','BAJA_RESGUARDANTE-CI-202609231318141.pdf','application/pdf',163992,'f7734349cad870e6429180117f6b3d2435cb4ae9d7f75efea177ae8aa13fa92a',3,90,4,'2026-10-13 10:30:41'),(92,10,5,'RESGUARDO_EQUIPO','TR-000010/firmado-88-4ee2a802edd8b59ac7f6734c43936854.pdf','RESGUARDO_EQUIPO-CI-202609231318141.pdf','application/pdf',64902,'51596dad2e29230bdb11c91ec7fea348c435a9a5355cdd37055f18580c7a10fa',2,88,4,'2026-10-13 10:31:23'),(93,10,5,'RESGUARDO_EQUIPO','TR-000010/firmado-88-03f4540c77b1aa0eb8cd2b6cf55c0f2c.pdf','RESGUARDO_EQUIPO-CI-202609231318141.pdf','application/pdf',64902,'51596dad2e29230bdb11c91ec7fea348c435a9a5355cdd37055f18580c7a10fa',3,88,4,'2026-10-13 10:31:24'),(94,10,5,'TARJETA_RESGUARDO','TR-000010/firmado-87-b41fe933db061c3bbdf8d736fa96e52b.pdf','TARJETA_RESGUARDO-CI-202609231318141.pdf','application/pdf',141641,'ecde7c2898facfab618dcb58bf87b5f84e150fad28ce63d9aa6fe07d075e6f00',2,87,4,'2026-10-13 10:32:14'),(95,11,NULL,'OFICIO_AUTORIZACION','TR-000011/oficio-883aca15cb9dd81f57e81ecc52ad5ddd.pdf','Membrete Carta S_Oficialia Mayor.pdf','application/pdf',5126917,'d8cacc962661fdba1cf1e7c49301689cadfde36c3ca06a65aa48cf141a9308bb',1,NULL,1,'2026-10-13 10:56:47'),(96,11,2,'TARJETA_RESGUARDO','TR-000011/doc-f78ac9b5ae1889f423662e1865e95c2d33b8.pdf','TARJETA_RESGUARDO-CI-000002.pdf','application/pdf',137938,'9a9e6573fb5609481317ec7384c244cd26b0e88e4871c2da5aca49c75cae5833',1,NULL,1,'2026-10-13 10:56:48'),(97,11,2,'RESGUARDO_EQUIPO','TR-000011/doc-06edcd1b0bd8eed7f48b6b2358cc6c3aaccb.pdf','RESGUARDO_EQUIPO-CI-000002.pdf','application/pdf',58853,'176dec529cde3ec133be3b3d13cfe2f2f4b666646c995be5d03ae63294f09ffe',1,NULL,1,'2026-10-13 10:56:48'),(98,11,2,'BAJA_RESGUARDANTE','TR-000011/doc-9f5c3a79e62ef5c2ebed5476c9fe5b7d2c28.pdf','BAJA_RESGUARDANTE-CI-000002.pdf','application/pdf',155870,'9efd1e38772518552bd9cc82427c4f9f8f787575b176820b77bc21f4822fdde1',1,NULL,1,'2026-10-13 10:56:48'),(99,11,2,'BAJA_RESGUARDANTE','TR-000011/doc-b56a86e9839779ba2b0eed0c90684e8b775a.pdf','BAJA_RESGUARDANTE-CI-000002.pdf','application/pdf',155913,'5a09043b220fc428e2d1328935e1693059cd71d365e302180124d9b9864b7bab',2,98,1,'2026-10-13 10:57:14'),(100,11,2,'BAJA_RESGUARDANTE','TR-000011/doc-328cbab9307bad033f17e6c2019dc317033e.pdf','BAJA_RESGUARDANTE-CI-000002.pdf','application/pdf',155910,'3624d6dc5424abd6739b90c835bbf242c9c7bf57ccfd7411792774da3ea196d1',3,99,1,'2026-10-13 10:58:26'),(101,11,2,'BAJA_RESGUARDANTE','TR-000011/doc-dab27d258ac5ae46195ced92a8a07f9278df.pdf','BAJA_RESGUARDANTE-CI-000002.pdf','application/pdf',155948,'a327438bd4d807b518831695114a0082470bba175bc818c757c77c2c18311263',4,100,1,'2026-10-13 10:58:59'),(102,11,2,'BAJA_RESGUARDANTE','TR-000011/doc-b7ba611edad19b2ebcf073937a7882b0b1f6.pdf','BAJA_RESGUARDANTE-CI-000002.pdf','application/pdf',155998,'2f5084ff71d887d051bb50f0c24d03116e778ccb95b9adb91e1660489d452c90',5,101,1,'2026-10-13 11:01:40'),(103,11,2,'BAJA_RESGUARDANTE','TR-000011/doc-0e0bc20de0baa7c9baa0f09e0ea794ce5fa4.pdf','BAJA_RESGUARDANTE-CI-000002.pdf','application/pdf',155973,'99cbbd197d205bc1b99c17eea6fb8eaee8e09df81a865512d71803f5811cf129',6,102,1,'2026-10-13 11:02:30'),(104,11,2,'BAJA_RESGUARDANTE','TR-000011/doc-2eac4def3d07972fa553e8a0e325cccff49a.pdf','BAJA_RESGUARDANTE-CI-000002.pdf','application/pdf',155967,'43a7ce4a389cff91f1733b816f28583a5f9f7357acd44f35fcf36adf3277c35f',7,103,1,'2026-10-13 11:14:51'),(105,11,2,'TARJETA_RESGUARDO','TR-000011/doc-55fa93c9eeb4f854a61b6ec695b815198bc0.pdf','TARJETA_RESGUARDO-CI-000002.pdf','application/pdf',137777,'9451e6f35e296151fc899a24d8064b16e4830c7a8043de9ea5c5b41a90cfd4fd',2,96,1,'2026-10-13 11:57:37'),(106,11,2,'TARJETA_RESGUARDO','TR-000011/doc-8629a155f6dcbbcf4d3623681614f0e2a4b2.pdf','TARJETA_RESGUARDO-CI-000002.pdf','application/pdf',137724,'e13df020a7ba2a0ef037a9bb5daadbe4f9d2860dafb4aed1f18fc03e6f784698',3,105,1,'2026-10-13 12:11:28'),(107,11,2,'BAJA_RESGUARDANTE','TR-000011/doc-7bc625c1393787f2433a934e75afddc87be8.pdf','BAJA_RESGUARDANTE-CI-000002.pdf','application/pdf',155969,'6f97ee84447f0109f55f350af07a2261e5c4ddf8522d1ace6ade59d8aa9d4e8d',8,104,1,'2026-10-13 12:17:11'),(108,11,2,'TARJETA_RESGUARDO','TR-000011/doc-2630e1643a813e5c96eb96833ba4dd965e87.pdf','TARJETA_RESGUARDO-CI-000002.pdf','application/pdf',137720,'acd0e6fa8e2d64f4dea137b50eeaad6e01e7f50035473490a218880aec886833',4,106,1,'2026-10-13 12:22:24'),(109,11,2,'TARJETA_RESGUARDO','TR-000011/doc-3e84b7b8a8cd1d2cbcc1e150cfd7bd4e7ed3.pdf','TARJETA_RESGUARDO-CI-000002.pdf','application/pdf',137730,'3359b337a4913003408d757873134c46da7b6e2818780d9dbb85e82986f18b39',5,108,1,'2026-10-13 12:29:01'),(110,11,2,'TARJETA_RESGUARDO','TR-000011/doc-6b3352b2f81a7341735fb4236c6d05c6d472.pdf','TARJETA_RESGUARDO-CI-000002.pdf','application/pdf',137729,'50534d5873d95395af2ad732e5a4fb5230d7645226a9b02dd28975d6103b4424',6,109,1,'2026-10-13 12:30:31'),(111,11,2,'TARJETA_RESGUARDO','TR-000011/doc-7c81be56c53e1a3c15fc9059048e64fd3c66.pdf','TARJETA_RESGUARDO-CI-000002.pdf','application/pdf',137730,'b997074f6cd652d3c7fbc28ccf1b28ec273a4f8a3789b412694e9679f559e3b6',7,110,1,'2026-10-13 12:31:08'),(112,11,2,'TARJETA_RESGUARDO','TR-000011/doc-13c472eaa0b806386e9e40308dff47c0d284.pdf','TARJETA_RESGUARDO-CI-000002.pdf','application/pdf',137729,'16d4786f21732c068a206b11c529fbe672329551c3bc05e117556e45da08f849',8,111,1,'2026-10-13 12:32:17'),(113,11,2,'TARJETA_RESGUARDO','TR-000011/doc-ea1853f36a3c7841f08ffb422370f13203c7.pdf','TARJETA_RESGUARDO-CI-000002.pdf','application/pdf',137729,'171e2fdb5b53abbe08d253a85acad7ad9bf525030359b4025e296198a093a9c6',9,112,1,'2026-10-13 12:33:05'),(114,11,2,'TARJETA_RESGUARDO','TR-000011/doc-4cfb441951b20a9675bf4fbdbaf6ff76e90a.pdf','TARJETA_RESGUARDO-CI-000002.pdf','application/pdf',137730,'796c6d1a3389365fed9e210ac7a636eeb9ea302b7a64da1a83b7b30eac5cb239',10,113,1,'2026-10-13 12:34:46'),(115,11,2,'TARJETA_RESGUARDO','TR-000011/doc-8272d464f5c2741d9fa39ed86397a861dd77.pdf','TARJETA_RESGUARDO-CI-000002.pdf','application/pdf',137717,'7dd9fc4144109334a94f5ea455d19784d2ee41d8fba495bf9bd48630e3b96360',11,114,1,'2026-10-13 12:35:31'),(116,11,2,'TARJETA_RESGUARDO','TR-000011/firmado-115-e1e1449c8ecc165f50fb437e3ea0c54c.pdf','TARJETA_RESGUARDO-CI-000002 (2).pdf','application/pdf',189817,'b8170286cf668e20b719d5f5ffe93c121e67320d78ea2a093beece062afc7f8a',12,115,1,'2026-10-13 12:37:37'),(117,12,NULL,'OFICIO_AUTORIZACION','TR-000012/oficio-e4421dcafe542920c1b6e3d57076fb55.pdf','Membrete Carta S_Cultura y Turismo.pdf','application/pdf',253455,'df53ea0ab37b100cebd09352a1ad213571025e6394a66c32c8de28200609d22d',1,NULL,1,'2026-10-13 12:50:02'),(118,12,1,'TARJETA_RESGUARDO','TR-000012/doc-45e624e466fe43d629de4c9d96f3f64b93c8.pdf','TARJETA_RESGUARDO-CI-000001.pdf','application/pdf',137683,'4c4f58c3503804652e959be684ed4b417ff7bdc1e78e2b2930dfcb7f85326dcf',1,NULL,1,'2026-10-13 12:50:02'),(119,12,1,'RESGUARDO_EQUIPO','TR-000012/doc-65b48baa9f05fbc2604841f7bf92e7980ea1.pdf','RESGUARDO_EQUIPO-CI-000001.pdf','application/pdf',58843,'5b958dcdbd35bcf292ed30785fe86965855b6955f0c7df081a0a16face19b1c2',1,NULL,1,'2026-10-13 12:50:02'),(120,12,1,'BAJA_RESGUARDANTE','TR-000012/doc-ae256deaab8d5424043f755882b94f361ba5.pdf','BAJA_RESGUARDANTE-CI-000001.pdf','application/pdf',155902,'d584a8a7200d1dcfd27505ae6ad6046955546a1d3de0f7892d6569c6226e3183',1,NULL,1,'2026-10-13 12:50:02'),(121,12,1,'RESGUARDO_EQUIPO','TR-000012/doc-66e57a37346d649ef0d6f601c9d13b7ed6a1.pdf','RESGUARDO_EQUIPO-CI-000001.pdf','application/pdf',58836,'255823273e94c25831de296dbf9e455324c163b9f1a38592de606d18e5b264a9',2,119,1,'2026-10-13 13:16:27'),(122,12,1,'TARJETA_RESGUARDO','TR-000012/firmado-118-77d8b582455db7d1ad3486c3d9cb0cf5.pdf','TARJETA_RESGUARDO-CI-000001.pdf','application/pdf',199415,'37f72946e4d431da4c79adf61a62dc5a0345ca86fa39b5b91ed7d878a6e416c0',2,118,1,'2026-10-13 13:21:46'),(123,12,1,'RESGUARDO_EQUIPO','TR-000012/doc-8d1dc7e32642889c7eecdecb81c2e664732d.pdf','RESGUARDO_EQUIPO-CI-000001.pdf','application/pdf',59065,'2be136792b9f7b60147afa421bed8f89f76df04489dca6a51eb3166abc33732d',3,121,1,'2026-10-13 13:39:08'),(124,12,1,'RESGUARDO_EQUIPO','TR-000012/doc-950ae7b0928e23e000c535e768e86e86fc30.pdf','RESGUARDO_EQUIPO-CI-000001.pdf','application/pdf',59085,'f6db891ab0ed3681045fb10463c359eb0e89a8731071bb288b0bff2da7e259d6',4,123,1,'2026-10-13 13:40:54'),(125,12,1,'RESGUARDO_EQUIPO','TR-000012/doc-22e8a9ebe34e92e4cc9ef04ad50e0fad427e.pdf','RESGUARDO_EQUIPO-CI-000001.pdf','application/pdf',59087,'eb989de05d6ce293f0875c48ac797350f5f1654b17d8f2ae84496cfb5dad70d9',5,124,1,'2026-10-13 13:50:48'),(126,12,1,'RESGUARDO_EQUIPO','TR-000012/doc-f8d51ce3445c841ef6466cbb26edba9be12a.pdf','RESGUARDO_EQUIPO-CI-000001.pdf','application/pdf',59081,'8caee09126090231210f60c9a85141cb8f50a27f3df5ddeeebf278691c212fc6',6,125,1,'2026-10-13 13:52:27'),(127,12,1,'RESGUARDO_EQUIPO','TR-000012/doc-f8542c98e5ef92f9280eb5fe19dd68acd7ea.pdf','RESGUARDO_EQUIPO-CI-000001.pdf','application/pdf',59516,'35accb98783c0a7713972e4ebdec3e0e4d667af963f60bbf88cad16d892168dd',7,126,1,'2026-10-13 13:55:36'),(128,12,1,'RESGUARDO_EQUIPO','TR-000012/doc-d5ab659bb502fe9a2828b5da58d848e86a32.pdf','RESGUARDO_EQUIPO-CI-000001.pdf','application/pdf',60357,'a1c207bdf707d6be01cd2294f5aedf4b4acff11c6480f6091bcc0d3c04001837',8,127,1,'2026-10-13 14:04:33'),(129,12,1,'RESGUARDO_EQUIPO','TR-000012/doc-989be7194598ffee0f06b7389cddeb702ec9.pdf','RESGUARDO_EQUIPO-CI-000001.pdf','application/pdf',59517,'a6e9f1c634796eb63ba997bf4fa9d96b063489d6461dafcf022e0fbfda2eaa08',9,128,1,'2026-10-13 14:05:13'),(130,12,1,'RESGUARDO_EQUIPO','TR-000012/doc-b66f6c06852b27873287ae453cfcf21d2854.pdf','RESGUARDO_EQUIPO-CI-000001.pdf','application/pdf',59509,'797d91cd1f326496daec7464ffd79b1e0872ae38d80dd147552e72f959a9db02',10,129,1,'2026-10-13 14:06:21'),(131,12,1,'RESGUARDO_EQUIPO','TR-000012/doc-45252fcb7501932f922a4314951e292419ce.pdf','RESGUARDO_EQUIPO-CI-000001.pdf','application/pdf',59494,'d3b811716e777f50b54ab048bc45eaf7af9377949caee45812749f4f96cb1c95',11,130,1,'2026-10-13 14:07:14'),(132,12,1,'RESGUARDO_EQUIPO','TR-000012/doc-c112ae610d84bf298e85bb6e319046d57bd0.pdf','RESGUARDO_EQUIPO-CI-000001.pdf','application/pdf',59510,'3d827396b3bad5ba5127fda62af334cf40d8bdd1e4de3ae46b8967da8b412325',12,131,1,'2026-10-13 14:07:41'),(133,12,1,'RESGUARDO_EQUIPO','TR-000012/doc-2b3e7049433ce187a4e9f60d89bb4360b64f.pdf','RESGUARDO_EQUIPO-CI-000001.pdf','application/pdf',59122,'e660e5e3234d91bd3589f0dada4025d674f4ed3a2caf68340f01bfc761457e82',13,132,1,'2026-10-13 14:17:51'),(134,12,1,'RESGUARDO_EQUIPO','TR-000012/doc-5503e64f42f94c0fcb03cec488ebce95babd.pdf','RESGUARDO_EQUIPO-CI-000001.pdf','application/pdf',59138,'bdd338f16a32544de9f8861ab545a08ad4de92d6c261b6197d546fb9182bbd4c',14,133,1,'2026-10-13 14:38:36'),(135,12,1,'RESGUARDO_EQUIPO','TR-000012/doc-49cec2b89186b30bf1e5798053ab467e9b77.pdf','RESGUARDO_EQUIPO-CI-000001.pdf','application/pdf',59147,'56ea96b944d8d3cb3bb7d93a2fa61f3c8a04c663e14d1c23c14a048cc2b447ae',15,134,1,'2026-10-13 15:00:25'),(136,12,1,'RESGUARDO_EQUIPO','TR-000012/doc-296ede36769b724cf818d1277f3c4306061c.pdf','RESGUARDO_EQUIPO-CI-000001.pdf','application/pdf',59548,'767aacb1df599e03adfff5d83dee2626a19222b62cb397948f2df78c495deb65',16,135,1,'2026-10-13 15:01:21'),(137,12,1,'RESGUARDO_EQUIPO','TR-000012/doc-681d4f3d0c2d97d409ca020a785da5ab5a62.pdf','RESGUARDO_EQUIPO-CI-000001.pdf','application/pdf',59435,'dda92244d3c77fbf14701b5b7b66b45669aef125f76ef1446bc453f9f0fa438b',17,136,1,'2026-10-13 15:07:32'),(138,12,1,'RESGUARDO_EQUIPO','TR-000012/doc-15989496dce39b5de239f2d0311d8c9b79ae.pdf','RESGUARDO_EQUIPO-CI-000001.pdf','application/pdf',59437,'cbda7893d75915e6d0be0fa7906da14390cc11477fdcad375d4564b53f3bd3e5',18,137,1,'2026-10-13 15:08:52'),(139,12,1,'RESGUARDO_EQUIPO','TR-000012/doc-30c446b76eae9d9276905cbb01f123cbb7c8.pdf','RESGUARDO_EQUIPO-CI-000001.pdf','application/pdf',59040,'e5660fae30a3098022207ad10f9f1a11ea71e98f616b77666b336de9ec87c68a',19,138,1,'2026-10-13 15:10:29'),(140,12,1,'RESGUARDO_EQUIPO','TR-000012/doc-877402f5be5bbc711d8d75dffe2eb87120dd.pdf','RESGUARDO_EQUIPO-CI-000001.pdf','application/pdf',59042,'edae252751a5e5dfbcc753907e045db593b46118dd29dac3679bed1a714cead2',20,139,1,'2026-10-13 15:10:56'),(141,12,1,'RESGUARDO_EQUIPO','TR-000012/doc-5560a686052225bda17a961abbd856f0bb5f.pdf','RESGUARDO_EQUIPO-CI-000001.pdf','application/pdf',59437,'f153f82fc4ef7bee328e6dac217c279da3d64a1b2f98f6a6635f42067a2b9cf1',21,140,1,'2026-10-13 15:11:27'),(142,12,1,'RESGUARDO_EQUIPO','TR-000012/doc-d1b439132ddcaf79a79cb9828d051da7cf67.pdf','RESGUARDO_EQUIPO-CI-000001.pdf','application/pdf',59042,'cbf1c1d135da1e99fda2002b7edf268cce47b32e4291ee4c71e2829d70c30fb5',22,141,1,'2026-10-13 15:12:13'),(143,12,1,'RESGUARDO_EQUIPO','TR-000012/doc-3c411965e62235d34dabd4cbeda007a3ec9a.pdf','RESGUARDO_EQUIPO-CI-000001.pdf','application/pdf',59036,'515c4269e440d6e4c8bc0c7ae50721a62f8837945627245a462453059b25a87e',23,142,1,'2026-10-13 15:23:15'),(144,12,1,'RESGUARDO_EQUIPO','TR-000012/doc-755a262954ade9f1e978dcfeec8637dc50e5.pdf','RESGUARDO_EQUIPO-CI-000001.pdf','application/pdf',59037,'9b38d1aea1e7ded280fdff42a86c3a01ee84e8ef517dc483d56998ebd8b5428f',24,143,1,'2026-10-13 15:24:31'),(145,12,1,'RESGUARDO_EQUIPO','TR-000012/doc-621e9ca7855862164ca386da088dfa02c88b.pdf','RESGUARDO_EQUIPO-CI-000001.pdf','application/pdf',59037,'035ba86938b3c0851226e25a09f3498fa5a31f63e73c9ffc2ef82a7d3545eb06',25,144,1,'2026-10-13 15:25:53'),(146,12,1,'RESGUARDO_EQUIPO','TR-000012/doc-78cbb8d9af461fbae4e2bc077ccc49286ea6.pdf','RESGUARDO_EQUIPO-CI-000001.pdf','application/pdf',59438,'6561358c0beca201e4d152942d2d23fdbf2214cdb2563476011e04d0a47db750',26,145,1,'2026-10-13 15:28:23'),(147,12,1,'RESGUARDO_EQUIPO','TR-000012/doc-7f6d02a62d1c8a33d00b51de07e4c07e3926.pdf','RESGUARDO_EQUIPO-CI-000001.pdf','application/pdf',59434,'0f247d056d05312ef84786e126a192433d250c3ebd0ecaccd2720810e25a3bf0',27,146,1,'2026-10-13 15:29:33'),(148,12,1,'RESGUARDO_EQUIPO','TR-000012/doc-adfbad2338b9cf82c5a68cd7f15076a8469e.pdf','RESGUARDO_EQUIPO-CI-000001.pdf','application/pdf',59041,'8ec18a80fd7925d50901104637cf2724be414f343ce48acb946ff01dca9af029',28,147,1,'2026-10-13 15:30:03'),(149,12,1,'RESGUARDO_EQUIPO','TR-000012/doc-3d2ecbf5c95c0a5e153b143ad758f9b79ec4.pdf','RESGUARDO_EQUIPO-CI-000001.pdf','application/pdf',59437,'e89d2bf4edb16a38c834e4bfda88826555e12e80b2108279ddf2f1444ca0ca4d',29,148,1,'2026-10-13 15:30:37'),(150,12,1,'RESGUARDO_EQUIPO','TR-000012/doc-16459692afa5984c0ad483c1c4bf8eb3d784.pdf','RESGUARDO_EQUIPO-CI-000001.pdf','application/pdf',59040,'bab50a5cb3bae276be5bcd2866a0048f2e71859615af525599414f22d3babaaa',30,149,1,'2026-10-13 15:30:58'),(151,12,1,'RESGUARDO_EQUIPO','TR-000012/doc-f73b0378ebcc0605be32b6a05ed74144fa2e.pdf','RESGUARDO_EQUIPO-CI-000001.pdf','application/pdf',59432,'7fe55cb776c03c0472210fa96c11c5df926fa7eeff8ba58e59e08a58a5bb2346',31,150,1,'2026-10-13 15:31:29'),(152,12,1,'RESGUARDO_EQUIPO','TR-000012/doc-86495452e06c170b4f911fac442c935c5464.pdf','RESGUARDO_EQUIPO-CI-000001.pdf','application/pdf',59570,'f188821fc813e5d77e6f89323a79b940629fe7938c51b4687c5743507eb85463',32,151,1,'2026-10-13 15:33:55'),(153,12,1,'RESGUARDO_EQUIPO','TR-000012/doc-1b022adfb67e75ca5b2b12e800e3284575ea.pdf','RESGUARDO_EQUIPO-CI-000001.pdf','application/pdf',59432,'a3d3960bb80ea759dd2c6fbb50789e76b5180a19c5387ca49559972caf0efa21',33,152,1,'2026-10-13 15:34:37'),(154,12,1,'RESGUARDO_EQUIPO','TR-000012/doc-ebd81a7fe00f7d5f34bd43c75f5dab4a6ea1.pdf','RESGUARDO_EQUIPO-CI-000001.pdf','application/pdf',59437,'01a018da9fba7e17bdcc2bed911a00cabfb44b86332750328b2fba8c687064ac',34,153,1,'2026-10-13 15:34:58'),(155,12,1,'RESGUARDO_EQUIPO','TR-000012/doc-e1218b0bf3f13faa6f5f8bff25ef8c1400e4.pdf','RESGUARDO_EQUIPO-CI-000001.pdf','application/pdf',59040,'5adf8cc3c227f5aa4c67b4f28ea87a05c34c486785e7f748a38374153000de67',35,154,1,'2026-10-13 15:35:30'),(156,12,1,'RESGUARDO_EQUIPO','TR-000012/firmado-155-c9a15227976aa1eb7ae928875d908eb7.pdf','RESGUARDO_EQUIPO-CI-000001.pdf','application/pdf',107061,'bff9fbefe1c569c8358a2fe530020f1a13c9f46e97b0fc85b10e530551777a6d',36,155,1,'2026-10-13 15:37:47'),(157,11,2,'RESGUARDO_EQUIPO','TR-000011/doc-82725f5bb6570c7fcbbd9f2a831b96f0ec69.pdf','RESGUARDO_EQUIPO-CI-000002.pdf','application/pdf',59027,'ff9a924cc0a039a3b24fafb265d14e521441ccc10b4567c31e8db80af98b7d6a',2,97,1,'2026-10-13 16:17:35'),(158,11,2,'BAJA_RESGUARDANTE','TR-000011/doc-30fc5e0ef3e5771586940676b6358926c9f4.pdf','BAJA_RESGUARDANTE-CI-000002.pdf','application/pdf',155890,'585504048f32573e019dce43ff6033e83b5d06a9aa4fdbac1bfa49b81810d71a',9,107,1,'2026-10-13 16:35:36'),(159,11,2,'RESGUARDO_EQUIPO','TR-000011/doc-78290aab2a7585e79c500244a087aaec1839.pdf','RESGUARDO_EQUIPO-CI-000002.pdf','application/pdf',59036,'5b6979e92da6efb8166316dc9c5774981a6fc828ce07a7c87d384db4cef25ee9',3,157,1,'2026-10-13 16:52:47'),(160,12,1,'BAJA_RESGUARDANTE','TR-000012/doc-0ef3ca6436eb1140e84a5cecb31751c6efa2.pdf','BAJA_RESGUARDANTE-CI-000001.pdf','application/pdf',155852,'fe0789e50a909f07b6ddb0c79316dff211114633846939785cba390627bf8e53',2,120,1,'2026-10-13 16:59:48'),(161,12,1,'BAJA_RESGUARDANTE','TR-000012/doc-e4eb871900a5cbf177eeae2d4d4e2a508e03.pdf','BAJA_RESGUARDANTE-CI-000001.pdf','application/pdf',155981,'4dbb1df494972222f5a6a1ddf963697151c59b032fa30238be05fdef41e4d627',3,160,1,'2026-10-13 17:04:12'),(162,12,1,'TARJETA_RESGUARDO','TR-000012/doc-d84b2e8e1d5a364697e4f3fb5c39a5bd5df9.pdf','TARJETA_RESGUARDO-CI-000001.pdf','application/pdf',137689,'7d8afe7d0482f0425feb32447f729353665c51d492effd48e260cebed327caf3',3,118,1,'2026-10-13 17:04:39'),(163,12,1,'BAJA_RESGUARDANTE','TR-000012/doc-f57ad81309ef90787a1f4681541f2ecfa2f4.pdf','BAJA_RESGUARDANTE-CI-000001.pdf','application/pdf',156001,'9e15dc9df5e7bd63ebc3779be725b832458664f39b1963f00f606649eb76c25f',4,161,1,'2026-10-13 17:17:00'),(164,12,1,'BAJA_RESGUARDANTE','TR-000012/doc-d25440b5227ad9fec914bc7233da38339b3c.pdf','BAJA_RESGUARDANTE-CI-000001.pdf','application/pdf',156033,'bfc3d0b83a0b18e21293b5f4a6f73286b20c46888bd75f1ee7ae5105059589d9',5,163,1,'2026-10-13 17:34:16'),(165,12,1,'BAJA_RESGUARDANTE','TR-000012/firmado-164-0730f3d07318c93c0bb41b239d7c5ced.pdf','BAJA_RESGUARDANTE-CI-000001 (1).pdf','application/pdf',222370,'fff4b1ecf43183347727bd00864c7a101dfe19f7c4eae0bdc5a825bffc6ffc22',6,164,1,'2026-10-13 17:37:29'),(166,12,1,'TARJETA_RESGUARDO','TR-000012/firmado-162-aa14e109c4d43ce540cf30e3be62533a.pdf','TARJETA_RESGUARDO-CI-000001.pdf','application/pdf',199415,'37f72946e4d431da4c79adf61a62dc5a0345ca86fa39b5b91ed7d878a6e416c0',4,162,1,'2026-10-13 17:37:49'),(167,11,2,'RESGUARDO_EQUIPO','TR-000011/doc-00ef27e21cad2429b1bfb7ddfe3c3c00409b.pdf','RESGUARDO_EQUIPO-CI-000002.pdf','application/pdf',59043,'d6d2c26b82790a534d96e9d8776a18c0d3c7c8b4a779358961b866feec57ffe3',4,159,1,'2026-10-14 11:33:27'),(168,11,2,'BAJA_RESGUARDANTE','TR-000011/doc-999c1613cdfb9098a28f8cb5211feece1cea.pdf','BAJA_RESGUARDANTE-CI-000002.pdf','application/pdf',155940,'1a6518e73eef04dff780a6def125d1d5eb2d6d87d69dc38394c82a9651a7fb32',10,158,1,'2026-10-14 11:33:27'),(169,11,2,'RESGUARDO_EQUIPO','TR-000011/firmado-167-81ac09c62a47a9c9460bc97f6abc27c3.pdf','RESGUARDO_EQUIPO-CI-000002 (1).pdf','application/pdf',79114,'860fc54d6b009c156d9f171cf669cbefc5a0c3ff160d5cce0f048f9a958638b0',5,167,1,'2026-10-14 11:34:12'),(170,11,2,'BAJA_RESGUARDANTE','TR-000011/firmado-168-9ac173776afabd02d5eafec8927f2215.pdf','BAJA_RESGUARDANTE-CI-000002.pdf','application/pdf',167806,'7023bc14c3524f340acd8f948166a5f07f7e7f08778ea5bc42d5bb7d523daf44',11,168,1,'2026-10-14 11:43:31'),(171,13,8,'TARJETA_RESGUARDO','TR-000013/doc-4b6b431f403f550ff50ccc25bdc83b737314.pdf','TARJETA_RESGUARDO-CI-202609291639001.pdf','application/pdf',137760,'5de0ff42882ad2d2a7e5bb28343446649d56b1e62df3a3ae33a400ebf04d41ca',1,NULL,4,'2026-10-15 10:51:12'),(172,13,8,'RESGUARDO_EQUIPO','TR-000013/doc-6d53448334fb44f9c686942850f7c4e032e4.pdf','RESGUARDO_EQUIPO-CI-202609291639001.pdf','application/pdf',58992,'eeae84c45f8ea22a32bda7ed13790a740d5f5c489a7ac6c2674f9c0fc49b9047',1,NULL,4,'2026-10-15 10:51:12'),(173,13,8,'BAJA_RESGUARDANTE','TR-000013/doc-f8f46f340454c9f556ec60b3bb6763dbdd21.pdf','BAJA_RESGUARDANTE-CI-202609291639001.pdf','application/pdf',155906,'d15e0934bea5a5d4543342b4ad520ee596992be3c2daebc6fc02f612e541a7d6',1,NULL,4,'2026-10-15 10:51:13'),(174,14,NULL,'OFICIO_AUTORIZACION','TR-000014/oficio-878e853d627172f1fe697c42bf8b90cb.pdf','Organigrama1.pdf','application/pdf',217660,'c39fb9159d7c68fcb56cbb0e9b8a5cbda41d59e4ba4c82294b484805bce25c51',1,NULL,4,'2026-10-15 10:52:55'),(175,14,5,'TARJETA_RESGUARDO','TR-000014/doc-4ec6a4c3f03a3babcfcf368899825f27ca4c.pdf','TARJETA_RESGUARDO-CI-202609231318141.pdf','application/pdf',137665,'e61941aa7d792cd91d8f6a1b845c61e6ea4cb8e6907a72533f268326ef3a65d5',1,NULL,4,'2026-10-15 10:52:56'),(176,14,5,'RESGUARDO_EQUIPO','TR-000014/doc-390e62038c3437927a5113d0e370afdc63f3.pdf','RESGUARDO_EQUIPO-CI-202609231318141.pdf','application/pdf',58983,'797bb7d4a5c9ad2da805b1fe1cc3ec579a7332595c0012eb2c274c5a10273522',1,NULL,4,'2026-10-15 10:52:56'),(177,14,5,'BAJA_RESGUARDANTE','TR-000014/doc-73f3c107da028e664c5a73abdaa5f5acbc22.pdf','BAJA_RESGUARDANTE-CI-202609231318141.pdf','application/pdf',155880,'74595a00dbd511d4120c4b4ddba4b7954ad2ff70038c6913c0ecef6d2c93d00b',1,NULL,4,'2026-10-15 10:52:56'),(178,14,NULL,'OFICIO_AUTORIZACION','TR-000014/oficio-0f3c6dee56fecba5650e33546f75e8b2.pdf','Organigrama1.pdf','application/pdf',217660,'c39fb9159d7c68fcb56cbb0e9b8a5cbda41d59e4ba4c82294b484805bce25c51',2,174,4,'2026-10-15 11:20:37'),(179,14,NULL,'OFICIO_AUTORIZACION','TR-000014/oficio-c4d664af4102eaaa762ade05920c81ae.pdf','Membrete Carta Sria. Cultura y Turismo.pdf','application/pdf',253455,'2d26f55f87a8f25fdd1bd23de9914941d388220ad6245f08573df33e0f38fbbe',3,178,4,'2026-10-15 11:21:59'),(180,13,8,'BAJA_RESGUARDANTE','TR-000013/doc-57b4d8487acafe852ab5684c2ceeebc0176a.pdf','BAJA_RESGUARDANTE-CI-202609291639001.pdf','application/pdf',155941,'97875bc75f2e903d934d7b0d6f46ab1388fbf7097fa7841864010b894cab03ff',2,173,4,'2026-10-15 11:53:23'),(181,13,8,'RESGUARDO_EQUIPO','TR-000013/doc-8395971bc398c9dc432ce1f846828abd0bd8.pdf','RESGUARDO_EQUIPO-CI-202609291639001.pdf','application/pdf',58990,'e74b12642497a59a7fe51288a6410f0263f694534b4821212de72e546d2fc3c3',2,172,4,'2026-10-15 11:54:25'),(182,13,8,'RESGUARDO_EQUIPO','TR-000013/firmado-181-07466fb998783ab5031ad42f5bc33a97.pdf','RESGUARDO_EQUIPO-CI-202609291639001 (1).pdf','application/pdf',58990,'e74b12642497a59a7fe51288a6410f0263f694534b4821212de72e546d2fc3c3',3,181,4,'2026-10-15 11:54:58'),(183,14,5,'BAJA_RESGUARDANTE','TR-000014/firmado-177-abe76aa080f8288af85f1f53ccdb372b.pdf','BAJA_RESGUARDANTE-CI-202609231318141 (1).pdf','application/pdf',155880,'74595a00dbd511d4120c4b4ddba4b7954ad2ff70038c6913c0ecef6d2c93d00b',2,177,4,'2026-10-15 11:57:05'),(184,13,8,'BAJA_RESGUARDANTE','TR-000013/doc-b08b079e025c6e78865e320f6cc9fa982401.pdf','BAJA_RESGUARDANTE-CI-202609291639001.pdf','application/pdf',155946,'8dab5a7622b88b9fe7eab8c8c1af3c52404bbbf48d7388303cafc61690369ba9',3,180,4,'2026-10-15 11:58:03'),(185,13,8,'BAJA_RESGUARDANTE','TR-000013/firmado-184-3cb8a09054636075e26dfdc75e685e7c.pdf','BAJA_RESGUARDANTE-CI-202609291639001.pdf','application/pdf',155946,'8dab5a7622b88b9fe7eab8c8c1af3c52404bbbf48d7388303cafc61690369ba9',4,184,4,'2026-10-15 11:58:10'),(186,13,8,'TARJETA_RESGUARDO','TR-000013/firmado-171-0344cd1e410ab12a793b196180d26b0c.pdf','TARJETA_RESGUARDO-CI-202609291639001.pdf','application/pdf',137760,'5de0ff42882ad2d2a7e5bb28343446649d56b1e62df3a3ae33a400ebf04d41ca',2,171,4,'2026-10-15 11:58:29'),(187,13,8,'BAJA_RESGUARDANTE','TR-000013/firmado-184-a8347a20837ee4fc8cede9ee18ca9d42.pdf','formato_baja_resguardante_editable.pdf','application/pdf',166972,'fb81619375f147520c1ae0d7266e65b9f6a43f118a37b016930373111915b361',5,184,4,'2026-10-15 12:04:00'),(188,14,5,'BAJA_RESGUARDANTE','TR-000014/doc-be80e7c4dc1689862a7b4860a44a1a3030f7.pdf','BAJA_RESGUARDANTE-CI-202609231318141.pdf','application/pdf',155949,'e9c8db3135db47c91c2a5f0186793c43a05e136370f8776e088e3011fa3ab979',3,177,4,'2026-10-15 12:41:43'),(189,14,5,'BAJA_RESGUARDANTE','TR-000014/firmado-188-3bfb088bad56916087c2a4d96b21f420.pdf','BAJA_RESGUARDANTE-CI-202609231318141 (2).pdf','application/pdf',167738,'a24b3e98fdaf56752976b1256cd828b968b99207b2147893676c73e6173bdaab',4,188,4,'2026-10-15 12:42:16'),(190,14,5,'RESGUARDO_EQUIPO','TR-000014/doc-60f1f792d7dd29f74344c5cd2e28fcc1cad5.pdf','RESGUARDO_EQUIPO-CI-202609231318141.pdf','application/pdf',59002,'61e1ef811ab953a6101a1d945a838dc398efffde26ab85e3eb5a20a60a1a666b',2,176,4,'2026-10-15 13:44:09'),(191,14,5,'RESGUARDO_EQUIPO','TR-000014/firmado-190-c506270b17c4c4ea29379f09c6e968f6.pdf','RESGUARDO_EQUIPO-CI-202609231318141.pdf','application/pdf',70662,'b26f4c64960d6cc514f215e121d2fee55ca03ca220ecf055d2600e208f33201d',3,190,4,'2026-10-15 13:44:50'),(192,14,5,'RESGUARDO_EQUIPO','TR-000014/doc-7fecc729688e543cbcf14acd3810d33db450.pdf','RESGUARDO_EQUIPO-CI-202609231318141.pdf','application/pdf',59009,'072556b98d3a66c127e03091a3d123cb83484d2376ca3b325771bb25dca7b065',4,190,4,'2026-10-15 13:46:46'),(193,14,5,'RESGUARDO_EQUIPO','TR-000014/firmado-192-47201e2dc0c224d561b1f8f1bec455ce.pdf','RESGUARDO_EQUIPO-CI-202609231318141.pdf','application/pdf',70662,'b26f4c64960d6cc514f215e121d2fee55ca03ca220ecf055d2600e208f33201d',5,192,4,'2026-10-15 13:46:57');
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
) ENGINE=InnoDB AUTO_INCREMENT=275 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `traspaso_evento`
--

LOCK TABLES `traspaso_evento` WRITE;
/*!40000 ALTER TABLE `traspaso_evento` DISABLE KEYS */;
INSERT INTO `traspaso_evento` VALUES (105,9,1,'CREACION',NULL,'DOCUMENTOS',NULL,'{\"tipo\": \"MISMA_UNIDAD\", \"folio\": \"TR-000009\", \"bienes\": [2], \"resguardante_origen\": 2}','2026-10-12 14:53:52'),(106,9,1,'GENERACION_DOCUMENTO','DOCUMENTOS','DOCUMENTOS',NULL,'{\"bien\": 2, \"tipo\": \"TARJETA_RESGUARDO\", \"documento\": 79}','2026-10-12 14:54:12'),(107,9,1,'GENERACION_DOCUMENTO','DOCUMENTOS','DOCUMENTOS',NULL,'{\"bien\": 2, \"tipo\": \"RESGUARDO_EQUIPO\", \"documento\": 80}','2026-10-12 14:54:12'),(108,9,1,'AVANCE','DOCUMENTOS','FIRMA',NULL,NULL,'2026-10-12 14:54:12'),(109,9,1,'CARGA_DOCUMENTO_FIRMADO','FIRMA','FIRMA',NULL,'{\"bien\": 2, \"tipo\": \"RESGUARDO_EQUIPO\", \"sha256\": \"f497d6d0daac368c1a732be3a97a770d62129c50e4e7fe99fce77ce25832c21d\", \"version\": 2, \"documento\": 81, \"documento_origen\": 80}','2026-10-12 14:54:32'),(110,9,1,'CARGA_DOCUMENTO_FIRMADO','FIRMA','FIRMA',NULL,'{\"bien\": 2, \"tipo\": \"TARJETA_RESGUARDO\", \"sha256\": \"800df921b26d9e24cc9ec7e572a8c6c979918c57a3eab65c0aad089d6acce2e8\", \"version\": 2, \"documento\": 82, \"documento_origen\": 79}','2026-10-12 14:54:51'),(111,9,1,'EJECUCION','FIRMA','COMPLETADO',NULL,NULL,'2026-10-12 14:55:49'),(119,10,4,'CREACION',NULL,'PENDIENTE_VALIDACION',NULL,'{\"tipo\": \"ENTRE_UNIDADES\", \"folio\": \"TR-000010\", \"bienes\": [5], \"resguardante_origen\": 1}','2026-10-13 10:22:33'),(120,10,4,'CARGA_DOCUMENTO','PENDIENTE_VALIDACION','PENDIENTE_VALIDACION',NULL,'{\"tipo\": \"OFICIO_AUTORIZACION\", \"sha256\": \"f610f2d762a5f68915a24d73f1c0a18ec4c67dd662af9186f0e2dc4639695b11\", \"version\": 1, \"documento\": 86, \"fecha_oficio\": \"2026-10-13\", \"numero_oficio\": \"123456\"}','2026-10-13 10:22:33'),(121,10,4,'GENERACION_DOCUMENTO','PENDIENTE_VALIDACION','PENDIENTE_VALIDACION',NULL,'{\"bien\": 5, \"tipo\": \"TARJETA_RESGUARDO\", \"formato\": \"TARJETA_RESGUARDO_V1\", \"version\": 1, \"documento\": 87, \"formato_hash\": \"7810b5951c5f3ba88ecc44f3a7ce562794a34481c470ef0c68c793a56e6063ca\"}','2026-10-13 10:22:38'),(122,10,4,'GENERACION_DOCUMENTO','PENDIENTE_VALIDACION','PENDIENTE_VALIDACION',NULL,'{\"bien\": 5, \"tipo\": \"RESGUARDO_EQUIPO\", \"formato\": \"RESGUARDO_EQUIPO_INSTITUCIONAL_V1\", \"version\": 1, \"documento\": 88, \"formato_hash\": \"46e2afd857b923c93c1ee677b17710940ca1231300b60fd6233c319256125243\"}','2026-10-13 10:22:38'),(123,10,4,'GENERACION_DOCUMENTO','PENDIENTE_VALIDACION','PENDIENTE_VALIDACION',NULL,'{\"bien\": 5, \"tipo\": \"BAJA_RESGUARDANTE\", \"formato\": \"BAJA_INSTITUCIONAL_V1\", \"version\": 1, \"documento\": 89, \"formato_hash\": \"fbfef83eab07af2f0812293c387eb61dbe619b572c6ad2fcdf84119dcb1046ba\"}','2026-10-13 10:22:38'),(124,10,1,'VALIDACION_DOCUMENTAL','PENDIENTE_VALIDACION','VALIDADO','El administrador validó documentalmente el oficio externo.',NULL,'2026-10-13 10:23:09'),(125,10,1,'EDICION_CCP_BAJA','VALIDADO','VALIDADO',NULL,'{\"ccp\": \"Anonimo\\nAnonimo1\", \"bien\": 5, \"documento_baja\": 89}','2026-10-13 10:29:29'),(126,10,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 5, \"tipo\": \"BAJA_RESGUARDANTE\", \"formato\": \"BAJA_INSTITUCIONAL_V1\", \"version\": 2, \"documento\": 90, \"formato_hash\": \"fb7bdbe6fb7fce2ef38356cbd4a0074dcb33b1cf68e9be69fcd0cb53499ea6e7\"}','2026-10-13 10:29:30'),(127,10,4,'CARGA_DOCUMENTO_FIRMADO','VALIDADO','VALIDADO',NULL,'{\"bien\": 5, \"tipo\": \"BAJA_RESGUARDANTE\", \"sha256\": \"f7734349cad870e6429180117f6b3d2435cb4ae9d7f75efea177ae8aa13fa92a\", \"version\": 3, \"documento\": 91, \"documento_origen\": 90}','2026-10-13 10:30:41'),(128,10,1,'VALIDACION_EVIDENCIA','VALIDADO','VALIDADO',NULL,'{\"bien\": 5, \"tipo\": \"BAJA_RESGUARDANTE\", \"documento_origen\": 90, \"documento_evidencia\": 91}','2026-10-13 10:31:06'),(129,10,4,'CARGA_DOCUMENTO_FIRMADO','VALIDADO','VALIDADO',NULL,'{\"bien\": 5, \"tipo\": \"RESGUARDO_EQUIPO\", \"sha256\": \"51596dad2e29230bdb11c91ec7fea348c435a9a5355cdd37055f18580c7a10fa\", \"version\": 2, \"documento\": 92, \"documento_origen\": 88}','2026-10-13 10:31:23'),(130,10,4,'CARGA_DOCUMENTO_FIRMADO','VALIDADO','VALIDADO',NULL,'{\"bien\": 5, \"tipo\": \"RESGUARDO_EQUIPO\", \"sha256\": \"51596dad2e29230bdb11c91ec7fea348c435a9a5355cdd37055f18580c7a10fa\", \"version\": 3, \"documento\": 93, \"documento_origen\": 88}','2026-10-13 10:31:24'),(131,10,4,'CARGA_DOCUMENTO_FIRMADO','VALIDADO','VALIDADO',NULL,'{\"bien\": 5, \"tipo\": \"TARJETA_RESGUARDO\", \"sha256\": \"ecde7c2898facfab618dcb58bf87b5f84e150fad28ce63d9aa6fe07d075e6f00\", \"version\": 2, \"documento\": 94, \"documento_origen\": 87}','2026-10-13 10:32:14'),(132,10,1,'VALIDACION_EVIDENCIA','VALIDADO','VALIDADO',NULL,'{\"bien\": 5, \"tipo\": \"RESGUARDO_EQUIPO\", \"documento_origen\": 88, \"documento_evidencia\": 93}','2026-10-13 10:33:05'),(133,10,1,'VALIDACION_EVIDENCIA','VALIDADO','VALIDADO',NULL,'{\"bien\": 5, \"tipo\": \"TARJETA_RESGUARDO\", \"documento_origen\": 87, \"documento_evidencia\": 94}','2026-10-13 10:34:28'),(134,10,1,'EJECUCION','VALIDADO','COMPLETADO',NULL,NULL,'2026-10-13 10:34:39'),(135,11,1,'CREACION',NULL,'PENDIENTE_VALIDACION',NULL,'{\"tipo\": \"ENTRE_UNIDADES\", \"folio\": \"TR-000011\", \"bienes\": [2], \"resguardante_origen\": 17}','2026-10-13 10:56:47'),(136,11,1,'CARGA_DOCUMENTO','PENDIENTE_VALIDACION','PENDIENTE_VALIDACION',NULL,'{\"tipo\": \"OFICIO_AUTORIZACION\", \"sha256\": \"d8cacc962661fdba1cf1e7c49301689cadfde36c3ca06a65aa48cf141a9308bb\", \"version\": 1, \"documento\": 95, \"fecha_oficio\": \"2026-10-13\", \"numero_oficio\": \"asdfgfds-147852369\"}','2026-10-13 10:56:47'),(137,11,1,'GENERACION_DOCUMENTO','PENDIENTE_VALIDACION','PENDIENTE_VALIDACION',NULL,'{\"bien\": 2, \"tipo\": \"TARJETA_RESGUARDO\", \"formato\": \"TARJETA_RESGUARDO_V1\", \"version\": 1, \"documento\": 96, \"formato_hash\": \"d237a545b8d27cc311a04b8274a913d36f7e7041d054ae49089d99d4c70ac5ff\"}','2026-10-13 10:56:48'),(138,11,1,'GENERACION_DOCUMENTO','PENDIENTE_VALIDACION','PENDIENTE_VALIDACION',NULL,'{\"bien\": 2, \"tipo\": \"RESGUARDO_EQUIPO\", \"formato\": \"RESGUARDO_EQUIPO_INSTITUCIONAL_V1\", \"version\": 1, \"documento\": 97, \"formato_hash\": \"57850e9585f99def8efc49044480712744d6d328a8bf892408bade7ad6fba063\"}','2026-10-13 10:56:48'),(139,11,1,'GENERACION_DOCUMENTO','PENDIENTE_VALIDACION','PENDIENTE_VALIDACION',NULL,'{\"bien\": 2, \"tipo\": \"BAJA_RESGUARDANTE\", \"formato\": \"BAJA_INSTITUCIONAL_V1\", \"version\": 1, \"documento\": 98, \"formato_hash\": \"87024ffd92c23fbb93e6f632674ef697dfd580b196efd1bd580bfb325ef7e6b8\"}','2026-10-13 10:56:48'),(140,11,1,'VALIDACION_DOCUMENTAL','PENDIENTE_VALIDACION','VALIDADO','El administrador validó documentalmente el oficio externo.',NULL,'2026-10-13 10:56:55'),(141,11,1,'EDICION_CCP_BAJA','VALIDADO','VALIDADO',NULL,'{\"ccp\": \"Anonimo 1\\nAnonimo 2\", \"bien\": 2, \"documento_baja\": 98}','2026-10-13 10:57:14'),(142,11,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 2, \"tipo\": \"BAJA_RESGUARDANTE\", \"formato\": \"BAJA_INSTITUCIONAL_V1\", \"version\": 2, \"documento\": 99, \"formato_hash\": \"3835d79c8600166dadfa5fb8c8dee3a6b9fe5cf0ef75fbaf8be508ed531d4805\"}','2026-10-13 10:57:14'),(143,11,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 2, \"tipo\": \"BAJA_RESGUARDANTE\", \"formato\": \"BAJA_INSTITUCIONAL_V1\", \"version\": 3, \"documento\": 100, \"formato_hash\": \"37e7b670d72a191820f3fbb757aba092a1e8621f2f989b9c926eee22f68ac9d1\"}','2026-10-13 10:58:26'),(144,11,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 2, \"tipo\": \"BAJA_RESGUARDANTE\", \"formato\": \"BAJA_INSTITUCIONAL_V1\", \"version\": 4, \"documento\": 101, \"formato_hash\": \"bbd09122390cde2719838516d9cf05a03e2f88ede8aac5bc473c52803fe3a459\"}','2026-10-13 10:58:59'),(145,11,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 2, \"tipo\": \"BAJA_RESGUARDANTE\", \"formato\": \"BAJA_INSTITUCIONAL_V1\", \"version\": 5, \"documento\": 102, \"formato_hash\": \"431a06d8b051f215dd880e59559c3402bca13783a59a8d61f1cb3e347efc09cb\"}','2026-10-13 11:01:40'),(146,11,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 2, \"tipo\": \"BAJA_RESGUARDANTE\", \"formato\": \"BAJA_INSTITUCIONAL_V1\", \"version\": 6, \"documento\": 103, \"formato_hash\": \"5682a71a00a3eb14da48084a54e3479db1b491016f465a76d87f825715287138\"}','2026-10-13 11:02:30'),(147,11,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 2, \"tipo\": \"BAJA_RESGUARDANTE\", \"formato\": \"BAJA_INSTITUCIONAL_V1\", \"version\": 7, \"documento\": 104, \"formato_hash\": \"084e5475b68ee58ea23bd7c64e2785cb672237c7c2433d9d75936c39db161f32\"}','2026-10-13 11:14:51'),(148,11,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 2, \"tipo\": \"TARJETA_RESGUARDO\", \"formato\": \"TARJETA_RESGUARDO_V1\", \"version\": 2, \"documento\": 105, \"formato_hash\": \"781b56f2ba5736e569080b0605f50aff7bdccadd4fb1601ed6858c1f2982a75e\"}','2026-10-13 11:57:37'),(149,11,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 2, \"tipo\": \"TARJETA_RESGUARDO\", \"formato\": \"TARJETA_RESGUARDO_V1\", \"version\": 3, \"documento\": 106, \"formato_hash\": \"cc67ff73456d01c11189b831486a34f2f4f340ce4e3364cd44481b20fe5ec0a3\"}','2026-10-13 12:11:28'),(150,11,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 2, \"tipo\": \"BAJA_RESGUARDANTE\", \"formato\": \"BAJA_INSTITUCIONAL_V1\", \"version\": 8, \"documento\": 107, \"formato_hash\": \"80bbbc93ee541ce6fd0d064d72d36ead70cafbba3ec02411fb912a59ec838c68\"}','2026-10-13 12:17:11'),(151,11,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 2, \"tipo\": \"TARJETA_RESGUARDO\", \"formato\": \"TARJETA_RESGUARDO_V1\", \"version\": 4, \"documento\": 108, \"formato_hash\": \"f5174ec457c366ef1433c3b404b200d8d70dabac913ea531cd1f0c48db1d4664\"}','2026-10-13 12:22:24'),(152,11,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 2, \"tipo\": \"TARJETA_RESGUARDO\", \"formato\": \"TARJETA_RESGUARDO_V1\", \"version\": 5, \"documento\": 109, \"formato_hash\": \"8101391b57bcaab5a48be034885ada5b5813a8364b9f6d791d1ecd3dd6db98b4\"}','2026-10-13 12:29:01'),(153,11,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 2, \"tipo\": \"TARJETA_RESGUARDO\", \"formato\": \"TARJETA_RESGUARDO_V1\", \"version\": 6, \"documento\": 110, \"formato_hash\": \"6e0962e522c7a87517adbda2ebf7dddebad22daed0a131891758645ba5765803\"}','2026-10-13 12:30:31'),(154,11,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 2, \"tipo\": \"TARJETA_RESGUARDO\", \"formato\": \"TARJETA_RESGUARDO_V1\", \"version\": 7, \"documento\": 111, \"formato_hash\": \"8527574f1cc1749995cc644e75b5cba191a9ac62775610edf9f504c12678b96d\"}','2026-10-13 12:31:08'),(155,11,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 2, \"tipo\": \"TARJETA_RESGUARDO\", \"formato\": \"TARJETA_RESGUARDO_V1\", \"version\": 8, \"documento\": 112, \"formato_hash\": \"5f3522ed1f83fd64ea7e27d4dfa199c2cee8536f102dc7447e6b420e4bce81ca\"}','2026-10-13 12:32:17'),(156,11,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 2, \"tipo\": \"TARJETA_RESGUARDO\", \"formato\": \"TARJETA_RESGUARDO_V1\", \"version\": 9, \"documento\": 113, \"formato_hash\": \"53f44788eef2c110171c291585aa47bd64a6b972ec66ecc9419d016b27b847fe\"}','2026-10-13 12:33:05'),(157,11,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 2, \"tipo\": \"TARJETA_RESGUARDO\", \"formato\": \"TARJETA_RESGUARDO_V1\", \"version\": 10, \"documento\": 114, \"formato_hash\": \"747d730a426ff65adb653b7f24a5a5f21b93a3c89eb24dd1952c16d32880e49a\"}','2026-10-13 12:34:46'),(158,11,1,'EDICION_TARJETA_RESGUARDO','VALIDADO','VALIDADO',NULL,'{\"bien\": 2, \"campos\": {\"observaciones\": \"Algo\"}, \"documento_tarjeta\": 114}','2026-10-13 12:35:30'),(159,11,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 2, \"tipo\": \"TARJETA_RESGUARDO\", \"formato\": \"TARJETA_RESGUARDO_V1\", \"version\": 11, \"documento\": 115, \"formato_hash\": \"18f90c38bb16f94a7e2e8f63568e3198108540fb674ab18e78afe1ad1573b3b6\"}','2026-10-13 12:35:31'),(160,11,1,'CARGA_DOCUMENTO_FIRMADO','VALIDADO','VALIDADO',NULL,'{\"bien\": 2, \"tipo\": \"TARJETA_RESGUARDO\", \"sha256\": \"b8170286cf668e20b719d5f5ffe93c121e67320d78ea2a093beece062afc7f8a\", \"version\": 12, \"documento\": 116, \"documento_origen\": 115}','2026-10-13 12:37:37'),(161,11,1,'VALIDACION_EVIDENCIA','VALIDADO','VALIDADO',NULL,'{\"bien\": 2, \"tipo\": \"TARJETA_RESGUARDO\", \"documento_origen\": 115, \"documento_evidencia\": 116}','2026-10-13 12:37:49'),(162,12,1,'CREACION',NULL,'PENDIENTE_VALIDACION',NULL,'{\"tipo\": \"ENTRE_UNIDADES\", \"folio\": \"TR-000012\", \"bienes\": [1], \"resguardante_origen\": 1}','2026-10-13 12:50:02'),(163,12,1,'CARGA_DOCUMENTO','PENDIENTE_VALIDACION','PENDIENTE_VALIDACION',NULL,'{\"tipo\": \"OFICIO_AUTORIZACION\", \"sha256\": \"df53ea0ab37b100cebd09352a1ad213571025e6394a66c32c8de28200609d22d\", \"version\": 1, \"documento\": 117, \"fecha_oficio\": \"2026-10-13\", \"numero_oficio\": \"asdfgfds-147852654\"}','2026-10-13 12:50:02'),(164,12,1,'GENERACION_DOCUMENTO','PENDIENTE_VALIDACION','PENDIENTE_VALIDACION',NULL,'{\"bien\": 1, \"tipo\": \"TARJETA_RESGUARDO\", \"formato\": \"TARJETA_RESGUARDO_V1\", \"version\": 1, \"documento\": 118, \"formato_hash\": \"1dc1ff8c2002858dba35c3e0d7c72dd12cc2b54aed54ed8a617bb1d1898d1381\"}','2026-10-13 12:50:02'),(165,12,1,'GENERACION_DOCUMENTO','PENDIENTE_VALIDACION','PENDIENTE_VALIDACION',NULL,'{\"bien\": 1, \"tipo\": \"RESGUARDO_EQUIPO\", \"formato\": \"RESGUARDO_EQUIPO_INSTITUCIONAL_V1\", \"version\": 1, \"documento\": 119, \"formato_hash\": \"ffbc4c5f9f06b2225691a8f8bbd1a3df13f9110c5ba3baac9398dd22f53ddb9f\"}','2026-10-13 12:50:02'),(166,12,1,'GENERACION_DOCUMENTO','PENDIENTE_VALIDACION','PENDIENTE_VALIDACION',NULL,'{\"bien\": 1, \"tipo\": \"BAJA_RESGUARDANTE\", \"formato\": \"BAJA_INSTITUCIONAL_V1\", \"version\": 1, \"documento\": 120, \"formato_hash\": \"e3f5378054cfdb4b2dceca8c11e6a82a223100c21357a60cdf63e98c858efc5b\"}','2026-10-13 12:50:03'),(167,12,1,'VALIDACION_DOCUMENTAL','PENDIENTE_VALIDACION','VALIDADO','El administrador validó documentalmente el oficio externo.',NULL,'2026-10-13 12:50:54'),(168,12,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"RESGUARDO_EQUIPO\", \"formato\": \"RESGUARDO_EQUIPO_INSTITUCIONAL_V1\", \"version\": 2, \"documento\": 121, \"formato_hash\": \"ccb96b72e2fde98be4fdc48af7aedafbf0edd2abc347a7d2fc8f00ce451e13b2\"}','2026-10-13 13:16:27'),(169,12,1,'CARGA_DOCUMENTO_FIRMADO','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"TARJETA_RESGUARDO\", \"sha256\": \"37f72946e4d431da4c79adf61a62dc5a0345ca86fa39b5b91ed7d878a6e416c0\", \"version\": 2, \"documento\": 122, \"documento_origen\": 118}','2026-10-13 13:21:46'),(170,12,1,'VALIDACION_EVIDENCIA','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"TARJETA_RESGUARDO\", \"documento_origen\": 118, \"documento_evidencia\": 122}','2026-10-13 13:21:50'),(171,12,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"RESGUARDO_EQUIPO\", \"formato\": \"RESGUARDO_EQUIPO_INSTITUCIONAL_V1\", \"version\": 3, \"documento\": 123, \"formato_hash\": \"9c459a8045714371e4ed3f985928933e139ef973a7b65165bc82b73900914b37\"}','2026-10-13 13:39:08'),(172,12,1,'EDICION_RESGUARDO_EQUIPO','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"campos\": {\"notas\": \"Área de Auditoría \", \"candado\": \"SI\", \"tipo_equipo\": \"Computadora de Escritorio\", \"estado_equipo\": \"Completo\", \"observaciones\": \"Se estrega bonito \"}, \"documento_resguardo_equipo\": 123}','2026-10-13 13:40:54'),(173,12,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"RESGUARDO_EQUIPO\", \"formato\": \"RESGUARDO_EQUIPO_INSTITUCIONAL_V1\", \"version\": 4, \"documento\": 124, \"formato_hash\": \"cc5cb78c472731722736d3d0c7e61cb439aa5cc52f63cb295e9aad0291e34704\"}','2026-10-13 13:40:54'),(174,12,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"RESGUARDO_EQUIPO\", \"formato\": \"RESGUARDO_EQUIPO_INSTITUCIONAL_V1\", \"version\": 5, \"documento\": 125, \"formato_hash\": \"6ee6d376bd772caa08a625fd3c9ab9a0761263f44a5417b13f5b3e2a0bb685c7\"}','2026-10-13 13:50:48'),(175,12,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"RESGUARDO_EQUIPO\", \"formato\": \"RESGUARDO_EQUIPO_INSTITUCIONAL_V1\", \"version\": 6, \"documento\": 126, \"formato_hash\": \"89d80940ffbd19e11ee83bac0f6a69c124f393309176a594ced470abb6175110\"}','2026-10-13 13:52:27'),(176,12,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"RESGUARDO_EQUIPO\", \"formato\": \"RESGUARDO_EQUIPO_INSTITUCIONAL_V1\", \"version\": 7, \"documento\": 127, \"formato_hash\": \"414ad01e594f59eead2883883fd78ba384dd38b77c7364a4466996d6f6d6cce3\"}','2026-10-13 13:55:36'),(177,12,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"RESGUARDO_EQUIPO\", \"formato\": \"RESGUARDO_EQUIPO_INSTITUCIONAL_V1\", \"version\": 8, \"documento\": 128, \"formato_hash\": \"c81bfbe81eb93f72b1f8239a951a8450c8e8f4b3a67f6c3a1c938cbc853e90da\"}','2026-10-13 14:04:33'),(178,12,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"RESGUARDO_EQUIPO\", \"formato\": \"RESGUARDO_EQUIPO_INSTITUCIONAL_V1\", \"version\": 9, \"documento\": 129, \"formato_hash\": \"5f6eabcb76bda1aa52f2eebb3cbcb60ca98a989462cda0e550cc6827f31e0857\"}','2026-10-13 14:05:13'),(179,12,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"RESGUARDO_EQUIPO\", \"formato\": \"RESGUARDO_EQUIPO_INSTITUCIONAL_V1\", \"version\": 10, \"documento\": 130, \"formato_hash\": \"08b18873a6e816236e9c3ea99e4c516bb820fdb17ecfd6ee0c75e74290b8422b\"}','2026-10-13 14:06:21'),(180,12,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"RESGUARDO_EQUIPO\", \"formato\": \"RESGUARDO_EQUIPO_INSTITUCIONAL_V1\", \"version\": 11, \"documento\": 131, \"formato_hash\": \"ec4b51a0ff65bd990c23f0abe076768557e13c16d6ad11ec261724996cac4620\"}','2026-10-13 14:07:14'),(181,12,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"RESGUARDO_EQUIPO\", \"formato\": \"RESGUARDO_EQUIPO_INSTITUCIONAL_V1\", \"version\": 12, \"documento\": 132, \"formato_hash\": \"c5a83ee47f7b3d162570c63b290987bcc7a1331dc7484a9d50fd1916f9f185cf\"}','2026-10-13 14:07:41'),(182,12,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"RESGUARDO_EQUIPO\", \"formato\": \"RESGUARDO_EQUIPO_INSTITUCIONAL_V1\", \"version\": 13, \"documento\": 133, \"formato_hash\": \"11833a3b798878c96322dfc7b2b1a60c354b228ef1d5e90fb1826a0f1e63763e\"}','2026-10-13 14:17:51'),(183,12,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"RESGUARDO_EQUIPO\", \"formato\": \"RESGUARDO_EQUIPO_INSTITUCIONAL_V1\", \"version\": 14, \"documento\": 134, \"formato_hash\": \"fb3608f9762f8ec90ff68da8dd03e80225fe4f45190b321e4939cfcaf5fcc3fb\"}','2026-10-13 14:38:36'),(184,12,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"RESGUARDO_EQUIPO\", \"formato\": \"RESGUARDO_EQUIPO_INSTITUCIONAL_V1\", \"version\": 15, \"documento\": 135, \"formato_hash\": \"316442ecaf04ea5edf12da08db784248bf55e878d92cb0ced002e16f03060ea9\"}','2026-10-13 15:00:25'),(185,12,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"RESGUARDO_EQUIPO\", \"formato\": \"RESGUARDO_EQUIPO_INSTITUCIONAL_V1\", \"version\": 16, \"documento\": 136, \"formato_hash\": \"904a1b683e3e4fd6f6b8e965b72a629dd6dbb8b4e5adf65ddb4b3a65026b0aae\"}','2026-10-13 15:01:21'),(186,12,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"RESGUARDO_EQUIPO\", \"formato\": \"RESGUARDO_EQUIPO_INSTITUCIONAL_V1\", \"version\": 17, \"documento\": 137, \"formato_hash\": \"446bd3d5b193a75ca093a4383fb519293e957749660306dbc5c2da38c6973ab0\"}','2026-10-13 15:07:32'),(187,12,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"RESGUARDO_EQUIPO\", \"formato\": \"RESGUARDO_EQUIPO_INSTITUCIONAL_V1\", \"version\": 18, \"documento\": 138, \"formato_hash\": \"e7faacc3a0a3977e03a13ba203667151939b2ec27599829f17af7eaa672e9ccd\"}','2026-10-13 15:08:52'),(188,12,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"RESGUARDO_EQUIPO\", \"formato\": \"RESGUARDO_EQUIPO_INSTITUCIONAL_V1\", \"version\": 19, \"documento\": 139, \"formato_hash\": \"674fc8519542e04647b2a792703dee8ada9ae67cc7108345966724aecb9a16f0\"}','2026-10-13 15:10:29'),(189,12,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"RESGUARDO_EQUIPO\", \"formato\": \"RESGUARDO_EQUIPO_INSTITUCIONAL_V1\", \"version\": 20, \"documento\": 140, \"formato_hash\": \"73179f1e5ba1e64e9d065a344ecfa658278ad38cf8230f3a3ed643a980298ec6\"}','2026-10-13 15:10:56'),(190,12,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"RESGUARDO_EQUIPO\", \"formato\": \"RESGUARDO_EQUIPO_INSTITUCIONAL_V1\", \"version\": 21, \"documento\": 141, \"formato_hash\": \"cf5ab25d68081032d95ff576f0c81c15351b74b60599e89c4d52bfe97434db4a\"}','2026-10-13 15:11:27'),(191,12,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"RESGUARDO_EQUIPO\", \"formato\": \"RESGUARDO_EQUIPO_INSTITUCIONAL_V1\", \"version\": 22, \"documento\": 142, \"formato_hash\": \"73179f1e5ba1e64e9d065a344ecfa658278ad38cf8230f3a3ed643a980298ec6\"}','2026-10-13 15:12:13'),(192,12,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"RESGUARDO_EQUIPO\", \"formato\": \"RESGUARDO_EQUIPO_INSTITUCIONAL_V1\", \"version\": 23, \"documento\": 143, \"formato_hash\": \"1a3be1bf397dffd948ce5c17c1b1f75ecc124ead78ca1fdef2392c37dff19abc\"}','2026-10-13 15:23:15'),(193,12,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"RESGUARDO_EQUIPO\", \"formato\": \"RESGUARDO_EQUIPO_INSTITUCIONAL_V1\", \"version\": 24, \"documento\": 144, \"formato_hash\": \"f52b7bd27d6d1353aab4fdc4cb0abf0065225f3c98e71073811a6bf669041154\"}','2026-10-13 15:24:31'),(194,12,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"RESGUARDO_EQUIPO\", \"formato\": \"RESGUARDO_EQUIPO_INSTITUCIONAL_V1\", \"version\": 25, \"documento\": 145, \"formato_hash\": \"6f70fad0df7bd27a9cd7bb9e5fcc8e4adbdc53e4c1eca0336c62cc2440520b22\"}','2026-10-13 15:25:53'),(195,12,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"RESGUARDO_EQUIPO\", \"formato\": \"RESGUARDO_EQUIPO_INSTITUCIONAL_V1\", \"version\": 26, \"documento\": 146, \"formato_hash\": \"6b4c4fdc58b55ec909ddf822adb8d3146790d9aa7f64fe5e5e5bc4f155b760e7\"}','2026-10-13 15:28:23'),(196,12,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"RESGUARDO_EQUIPO\", \"formato\": \"RESGUARDO_EQUIPO_INSTITUCIONAL_V1\", \"version\": 27, \"documento\": 147, \"formato_hash\": \"bbbdc7461568c92d26e7da6467d4fca8c12c72ec6c8c3c1f575fcd925d763a2f\"}','2026-10-13 15:29:33'),(197,12,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"RESGUARDO_EQUIPO\", \"formato\": \"RESGUARDO_EQUIPO_INSTITUCIONAL_V1\", \"version\": 28, \"documento\": 148, \"formato_hash\": \"f8f2038e695af7ed78e827296aa6c15df69f6a192a781ad824666b92c78ad202\"}','2026-10-13 15:30:03'),(198,12,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"RESGUARDO_EQUIPO\", \"formato\": \"RESGUARDO_EQUIPO_INSTITUCIONAL_V1\", \"version\": 29, \"documento\": 149, \"formato_hash\": \"4aba0666960c85164b7470ba3410ddae85202d715804805654a447b4996b4744\"}','2026-10-13 15:30:37'),(199,12,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"RESGUARDO_EQUIPO\", \"formato\": \"RESGUARDO_EQUIPO_INSTITUCIONAL_V1\", \"version\": 30, \"documento\": 150, \"formato_hash\": \"91e96a76b8cf45bbfd8989b69bb3c2220360374357e1fcfaf3c3963b4d5e4101\"}','2026-10-13 15:30:58'),(200,12,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"RESGUARDO_EQUIPO\", \"formato\": \"RESGUARDO_EQUIPO_INSTITUCIONAL_V1\", \"version\": 31, \"documento\": 151, \"formato_hash\": \"79290902445ac78338a17d69683722f2a77e6e0b8a838eaa0e07752c2ba5c2d2\"}','2026-10-13 15:31:29'),(201,12,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"RESGUARDO_EQUIPO\", \"formato\": \"RESGUARDO_EQUIPO_INSTITUCIONAL_V1\", \"version\": 32, \"documento\": 152, \"formato_hash\": \"cf57e4ba825cf00cd64f9d32195928c8f7e3d82d40edfe53214c25507c1c4921\"}','2026-10-13 15:33:55'),(202,12,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"RESGUARDO_EQUIPO\", \"formato\": \"RESGUARDO_EQUIPO_INSTITUCIONAL_V1\", \"version\": 33, \"documento\": 153, \"formato_hash\": \"79290902445ac78338a17d69683722f2a77e6e0b8a838eaa0e07752c2ba5c2d2\"}','2026-10-13 15:34:37'),(203,12,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"RESGUARDO_EQUIPO\", \"formato\": \"RESGUARDO_EQUIPO_INSTITUCIONAL_V1\", \"version\": 34, \"documento\": 154, \"formato_hash\": \"4aba0666960c85164b7470ba3410ddae85202d715804805654a447b4996b4744\"}','2026-10-13 15:34:58'),(204,12,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"RESGUARDO_EQUIPO\", \"formato\": \"RESGUARDO_EQUIPO_INSTITUCIONAL_V1\", \"version\": 35, \"documento\": 155, \"formato_hash\": \"91e96a76b8cf45bbfd8989b69bb3c2220360374357e1fcfaf3c3963b4d5e4101\"}','2026-10-13 15:35:30'),(205,12,1,'CARGA_DOCUMENTO_FIRMADO','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"RESGUARDO_EQUIPO\", \"sha256\": \"bff9fbefe1c569c8358a2fe530020f1a13c9f46e97b0fc85b10e530551777a6d\", \"version\": 36, \"documento\": 156, \"documento_origen\": 155}','2026-10-13 15:37:47'),(206,12,1,'VALIDACION_EVIDENCIA','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"RESGUARDO_EQUIPO\", \"documento_origen\": 155, \"documento_evidencia\": 156}','2026-10-13 15:37:57'),(207,11,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 2, \"tipo\": \"RESGUARDO_EQUIPO\", \"formato\": \"RESGUARDO_EQUIPO_INSTITUCIONAL_V1\", \"version\": 2, \"documento\": 157, \"formato_hash\": \"2a8622d35d0674a3ad4254b997df862866367f711f2c88b5ae29b32c12c75b0f\"}','2026-10-13 16:17:35'),(208,11,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 2, \"tipo\": \"BAJA_RESGUARDANTE\", \"formato\": \"BAJA_INSTITUCIONAL_V1\", \"version\": 9, \"documento\": 158, \"formato_hash\": \"59363616327ce440ecacc6c0d25dff02154664483cf484a25b6d322638192c08\"}','2026-10-13 16:35:36'),(209,11,1,'EDICION_RESGUARDO_EQUIPO','VALIDADO','VALIDADO',NULL,'{\"bien\": 2, \"campos\": {\"notas\": \"\", \"candado\": \"SI\", \"tipo_equipo\": \"Laptop\", \"estado_equipo\": \"Bueno completito\", \"observaciones\": \"Equipo portatil asignado al resguardante\"}, \"documento_resguardo_equipo\": 157}','2026-10-13 16:52:46'),(210,11,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 2, \"tipo\": \"RESGUARDO_EQUIPO\", \"formato\": \"RESGUARDO_EQUIPO_INSTITUCIONAL_V1\", \"version\": 3, \"documento\": 159, \"formato_hash\": \"c65b9f01abf4719a66b7cf63c92573f94e2e71496ddb328bc87b057d34a4a331\"}','2026-10-13 16:52:47'),(211,12,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"BAJA_RESGUARDANTE\", \"formato\": \"BAJA_INSTITUCIONAL_V1\", \"version\": 2, \"documento\": 160, \"formato_hash\": \"eaaf2dd8d1d90a7e00cace928942f6042bf6fab6816beed459c08e3805c88fd0\"}','2026-10-13 16:59:48'),(212,12,1,'EDICION_CCP_BAJA','VALIDADO','VALIDADO',NULL,'{\"ccp\": \"L. C Anonimo 1 - Jefe UIPPE\\nLic. Anonimo - Direccion de Administración\\nArchivo\\nEAGP/LEAA/aam*\", \"bien\": 1, \"observaciones\": \"Sin observaciones ni detalles\", \"documento_baja\": 160}','2026-10-13 17:04:12'),(213,12,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"BAJA_RESGUARDANTE\", \"formato\": \"BAJA_INSTITUCIONAL_V1\", \"version\": 3, \"documento\": 161, \"formato_hash\": \"535a64804b00c3ad0a709737623325dada9ffe7e865201770a083c06f05b8733\"}','2026-10-13 17:04:12'),(214,12,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"TARJETA_RESGUARDO\", \"formato\": \"TARJETA_RESGUARDO_V1\", \"version\": 3, \"documento\": 162, \"formato_hash\": \"d23b8dc7e2bf9d3708de1b58bcafd16c0107aa4ed6353ddced5c44b30269e958\"}','2026-10-13 17:04:39'),(215,12,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"BAJA_RESGUARDANTE\", \"formato\": \"BAJA_INSTITUCIONAL_V1\", \"version\": 4, \"documento\": 163, \"formato_hash\": \"1b6f6614b009623a7f8b8a29bcfa62f16f99f71bb2ea144a6f7ede983dcda72f\"}','2026-10-13 17:17:00'),(216,12,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"BAJA_RESGUARDANTE\", \"formato\": \"BAJA_INSTITUCIONAL_V1\", \"version\": 5, \"documento\": 164, \"formato_hash\": \"d0854c1eadd708955956999e5cdad579593ab275151b054bffffc3618b2a889f\"}','2026-10-13 17:34:16'),(217,12,1,'CARGA_DOCUMENTO_FIRMADO','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"BAJA_RESGUARDANTE\", \"sha256\": \"fff4b1ecf43183347727bd00864c7a101dfe19f7c4eae0bdc5a825bffc6ffc22\", \"version\": 6, \"documento\": 165, \"documento_origen\": 164}','2026-10-13 17:37:29'),(218,12,1,'VALIDACION_EVIDENCIA','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"BAJA_RESGUARDANTE\", \"documento_origen\": 164, \"documento_evidencia\": 165}','2026-10-13 17:37:33'),(219,12,1,'CARGA_DOCUMENTO_FIRMADO','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"TARJETA_RESGUARDO\", \"sha256\": \"37f72946e4d431da4c79adf61a62dc5a0345ca86fa39b5b91ed7d878a6e416c0\", \"version\": 4, \"documento\": 166, \"documento_origen\": 162}','2026-10-13 17:37:49'),(220,12,1,'VALIDACION_EVIDENCIA','VALIDADO','VALIDADO',NULL,'{\"bien\": 1, \"tipo\": \"TARJETA_RESGUARDO\", \"documento_origen\": 162, \"documento_evidencia\": 166}','2026-10-13 17:37:54'),(221,12,1,'EJECUCION','VALIDADO','COMPLETADO',NULL,NULL,'2026-10-13 17:38:19'),(222,11,1,'EDICION_RESGUARDO_EQUIPO','VALIDADO','VALIDADO',NULL,'{\"bien\": 2, \"campos\": {\"notas\": \"Dir Finanzas\", \"candado\": \"SI\", \"tipo_equipo\": \"Laptop\", \"estado_equipo\": \"Bueno completito\", \"observaciones\": \"Equipo portatil asignado al resguardante\"}, \"documento_resguardo_equipo\": 159}','2026-10-14 11:33:26'),(223,11,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 2, \"tipo\": \"RESGUARDO_EQUIPO\", \"formato\": \"RESGUARDO_EQUIPO_INSTITUCIONAL_V1\", \"version\": 4, \"documento\": 167, \"formato_hash\": \"96ccf4a735cf5ab30fd0135237531baed7a71c814e9e3384c6586906794f1607\"}','2026-10-14 11:33:27'),(224,11,1,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 2, \"tipo\": \"BAJA_RESGUARDANTE\", \"formato\": \"BAJA_INSTITUCIONAL_V1\", \"version\": 10, \"documento\": 168, \"formato_hash\": \"81bc13f81e56c568a1a36e37816515b70d1b31f96e7a77153ab1f98ffe592d82\"}','2026-10-14 11:33:27'),(225,11,1,'CARGA_DOCUMENTO_FIRMADO','VALIDADO','VALIDADO',NULL,'{\"bien\": 2, \"tipo\": \"RESGUARDO_EQUIPO\", \"sha256\": \"860fc54d6b009c156d9f171cf669cbefc5a0c3ff160d5cce0f048f9a958638b0\", \"version\": 5, \"documento\": 169, \"documento_origen\": 167}','2026-10-14 11:34:12'),(226,11,1,'VALIDACION_EVIDENCIA','VALIDADO','VALIDADO',NULL,'{\"bien\": 2, \"tipo\": \"RESGUARDO_EQUIPO\", \"documento_origen\": 167, \"documento_evidencia\": 169}','2026-10-14 11:34:29'),(227,11,1,'CARGA_DOCUMENTO_FIRMADO','VALIDADO','VALIDADO',NULL,'{\"bien\": 2, \"tipo\": \"BAJA_RESGUARDANTE\", \"sha256\": \"7023bc14c3524f340acd8f948166a5f07f7e7f08778ea5bc42d5bb7d523daf44\", \"version\": 11, \"documento\": 170, \"documento_origen\": 168}','2026-10-14 11:43:31'),(228,11,1,'VALIDACION_EVIDENCIA','VALIDADO','VALIDADO',NULL,'{\"bien\": 2, \"tipo\": \"BAJA_RESGUARDANTE\", \"documento_origen\": 168, \"documento_evidencia\": 170}','2026-10-14 11:43:42'),(229,11,1,'EJECUCION','VALIDADO','COMPLETADO',NULL,NULL,'2026-10-14 11:44:06'),(230,13,4,'CREACION',NULL,'VALIDADO',NULL,'{\"tipo\": \"MISMA_UNIDAD\", \"folio\": \"TR-000013\", \"bienes\": [8], \"resguardante_origen\": 3}','2026-10-15 10:51:07'),(231,13,4,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 8, \"tipo\": \"TARJETA_RESGUARDO\", \"formato\": \"TARJETA_RESGUARDO_V1\", \"version\": 1, \"documento\": 171, \"formato_hash\": \"1f38e9d465ffa9a05fb15a38c53bcb67e52c86655ca91028ca8dd6ef08998e5a\"}','2026-10-15 10:51:12'),(232,13,4,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 8, \"tipo\": \"RESGUARDO_EQUIPO\", \"formato\": \"RESGUARDO_EQUIPO_INSTITUCIONAL_V1\", \"version\": 1, \"documento\": 172, \"formato_hash\": \"01da6f00c42bde4b3dcd16a4737f69c5bdee260348305c6aa349f9e52489fef9\"}','2026-10-15 10:51:12'),(233,13,4,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 8, \"tipo\": \"BAJA_RESGUARDANTE\", \"formato\": \"BAJA_INSTITUCIONAL_V1\", \"version\": 1, \"documento\": 173, \"formato_hash\": \"80f58462b50c3de234ee6b2b9b23e5428eaf89047854940c89238f7dd34d34e5\"}','2026-10-15 10:51:13'),(234,14,4,'CREACION',NULL,'PENDIENTE_VALIDACION',NULL,'{\"tipo\": \"ENTRE_UNIDADES\", \"folio\": \"TR-000014\", \"bienes\": [5], \"resguardante_origen\": 16}','2026-10-15 10:52:55'),(235,14,4,'CARGA_DOCUMENTO','PENDIENTE_VALIDACION','PENDIENTE_VALIDACION',NULL,'{\"tipo\": \"OFICIO_AUTORIZACION\", \"sha256\": \"c39fb9159d7c68fcb56cbb0e9b8a5cbda41d59e4ba4c82294b484805bce25c51\", \"version\": 1, \"documento\": 174, \"fecha_oficio\": \"2026-10-15\", \"numero_oficio\": \"poiyttre4588-54521\"}','2026-10-15 10:52:55'),(236,14,4,'GENERACION_DOCUMENTO','PENDIENTE_VALIDACION','PENDIENTE_VALIDACION',NULL,'{\"bien\": 5, \"tipo\": \"TARJETA_RESGUARDO\", \"formato\": \"TARJETA_RESGUARDO_V1\", \"version\": 1, \"documento\": 175, \"formato_hash\": \"2d8c72ca8f837bd18c8d130f7acdccded2e7dd28f589879131069fdea4500508\"}','2026-10-15 10:52:56'),(237,14,4,'GENERACION_DOCUMENTO','PENDIENTE_VALIDACION','PENDIENTE_VALIDACION',NULL,'{\"bien\": 5, \"tipo\": \"RESGUARDO_EQUIPO\", \"formato\": \"RESGUARDO_EQUIPO_INSTITUCIONAL_V1\", \"version\": 1, \"documento\": 176, \"formato_hash\": \"953723820c430a942908b0a3aabba52aa29d740defe290fc1f21c36727fc487b\"}','2026-10-15 10:52:56'),(238,14,4,'GENERACION_DOCUMENTO','PENDIENTE_VALIDACION','PENDIENTE_VALIDACION',NULL,'{\"bien\": 5, \"tipo\": \"BAJA_RESGUARDANTE\", \"formato\": \"BAJA_INSTITUCIONAL_V1\", \"version\": 1, \"documento\": 177, \"formato_hash\": \"a09092d43a53917fd5e2f7d09b9c988f1982f78d2451f70f7c3d79a2eca3cac8\"}','2026-10-15 10:52:56'),(239,14,1,'RECHAZO_OFICIO','PENDIENTE_VALIDACION','RECHAZADO','no me gusto','{\"documento\": 174}','2026-10-15 11:15:18'),(240,14,4,'OFICIO_REEMPLAZADO','RECHAZADO','PENDIENTE_VALIDACION','El reemplazo del oficio requiere nueva validación documental.',NULL,'2026-10-15 11:20:37'),(241,14,4,'CARGA_DOCUMENTO','PENDIENTE_VALIDACION','PENDIENTE_VALIDACION',NULL,'{\"tipo\": \"OFICIO_AUTORIZACION\", \"sha256\": \"c39fb9159d7c68fcb56cbb0e9b8a5cbda41d59e4ba4c82294b484805bce25c51\", \"version\": 2, \"documento\": 178, \"fecha_oficio\": \"2026-10-15\", \"numero_oficio\": \"poieertre4588-54521\"}','2026-10-15 11:20:37'),(242,14,1,'RECHAZO_OFICIO','PENDIENTE_VALIDACION','RECHAZADO','no era','{\"documento\": 178}','2026-10-15 11:21:32'),(243,14,4,'OFICIO_REEMPLAZADO','RECHAZADO','PENDIENTE_VALIDACION','El reemplazo del oficio requiere nueva validación documental.',NULL,'2026-10-15 11:21:59'),(244,14,4,'CARGA_DOCUMENTO','PENDIENTE_VALIDACION','PENDIENTE_VALIDACION',NULL,'{\"tipo\": \"OFICIO_AUTORIZACION\", \"sha256\": \"2d26f55f87a8f25fdd1bd23de9914941d388220ad6245f08573df33e0f38fbbe\", \"version\": 3, \"documento\": 179, \"fecha_oficio\": \"2026-10-15\", \"numero_oficio\": \"poieertre4588-54521\"}','2026-10-15 11:21:59'),(245,14,1,'VALIDACION_DOCUMENTAL','PENDIENTE_VALIDACION','VALIDADO','El administrador validó documentalmente el oficio externo.',NULL,'2026-10-15 11:22:42'),(246,13,4,'EDICION_CCP_BAJA','VALIDADO','VALIDADO',NULL,'{\"ccp\": \"Prod Editorial\", \"bien\": 8, \"observaciones\": \"Observacion desde Crear traspaso\", \"documento_baja\": 173}','2026-10-15 11:53:23'),(247,13,4,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 8, \"tipo\": \"BAJA_RESGUARDANTE\", \"formato\": \"BAJA_INSTITUCIONAL_V1\", \"version\": 2, \"documento\": 180, \"formato_hash\": \"46cca0687ef0731cadbd47996feaf0ef25ba3424eef60f0e79a24ce73956c657\"}','2026-10-15 11:53:23'),(248,13,4,'EDICION_RESGUARDO_EQUIPO','VALIDADO','VALIDADO',NULL,'{\"bien\": 8, \"campos\": {\"notas\": \"Prod Editorial\", \"candado\": \"SI\", \"tipo_equipo\": \"\", \"estado_equipo\": \"Completo\", \"observaciones\": \"\"}, \"documento_resguardo_equipo\": 172}','2026-10-15 11:54:24'),(249,13,4,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 8, \"tipo\": \"RESGUARDO_EQUIPO\", \"formato\": \"RESGUARDO_EQUIPO_INSTITUCIONAL_V1\", \"version\": 2, \"documento\": 181, \"formato_hash\": \"bfcd847bb39ee66d574dcea08b9e8d82ff9cc10ebf8c67b9314c3253fe48dc49\"}','2026-10-15 11:54:25'),(250,13,4,'CARGA_DOCUMENTO_FIRMADO','VALIDADO','VALIDADO',NULL,'{\"bien\": 8, \"tipo\": \"RESGUARDO_EQUIPO\", \"sha256\": \"e74b12642497a59a7fe51288a6410f0263f694534b4821212de72e546d2fc3c3\", \"version\": 3, \"documento\": 182, \"documento_origen\": 181}','2026-10-15 11:54:58'),(251,13,1,'VALIDACION_EVIDENCIA','VALIDADO','VALIDADO',NULL,'{\"bien\": 8, \"tipo\": \"RESGUARDO_EQUIPO\", \"documento_origen\": 181, \"documento_evidencia\": 182}','2026-10-15 11:55:59'),(252,14,4,'CARGA_DOCUMENTO_FIRMADO','VALIDADO','VALIDADO',NULL,'{\"bien\": 5, \"tipo\": \"BAJA_RESGUARDANTE\", \"sha256\": \"74595a00dbd511d4120c4b4ddba4b7954ad2ff70038c6913c0ecef6d2c93d00b\", \"version\": 2, \"documento\": 183, \"documento_origen\": 177}','2026-10-15 11:57:05'),(253,13,4,'EDICION_CCP_BAJA','VALIDADO','VALIDADO',NULL,'{\"ccp\": \"Anonimo 1\\nAnonimo 2\", \"bien\": 8, \"observaciones\": \"Observacion desde Crear traspaso\", \"documento_baja\": 180}','2026-10-15 11:58:02'),(254,13,4,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 8, \"tipo\": \"BAJA_RESGUARDANTE\", \"formato\": \"BAJA_INSTITUCIONAL_V1\", \"version\": 3, \"documento\": 184, \"formato_hash\": \"4f167c4f4b129f61eb85b474cf8a5c603c0430d537c3ecdf6b3c7ba7e2da0fbd\"}','2026-10-15 11:58:03'),(255,13,4,'CARGA_DOCUMENTO_FIRMADO','VALIDADO','VALIDADO',NULL,'{\"bien\": 8, \"tipo\": \"BAJA_RESGUARDANTE\", \"sha256\": \"8dab5a7622b88b9fe7eab8c8c1af3c52404bbbf48d7388303cafc61690369ba9\", \"version\": 4, \"documento\": 185, \"documento_origen\": 184}','2026-10-15 11:58:10'),(256,14,1,'RECHAZO_EVIDENCIA','VALIDADO','VALIDADO','Prueba','{\"bien\": 5, \"tipo\": \"BAJA_RESGUARDANTE\", \"documento_origen\": 177, \"documento_evidencia\": 183}','2026-10-15 11:58:14'),(257,13,4,'CARGA_DOCUMENTO_FIRMADO','VALIDADO','VALIDADO',NULL,'{\"bien\": 8, \"tipo\": \"TARJETA_RESGUARDO\", \"sha256\": \"5de0ff42882ad2d2a7e5bb28343446649d56b1e62df3a3ae33a400ebf04d41ca\", \"version\": 2, \"documento\": 186, \"documento_origen\": 171}','2026-10-15 11:58:29'),(258,13,1,'RECHAZO_EVIDENCIA','VALIDADO','VALIDADO','No lo se','{\"bien\": 8, \"tipo\": \"BAJA_RESGUARDANTE\", \"documento_origen\": 184, \"documento_evidencia\": 185}','2026-10-15 11:59:07'),(259,13,1,'VALIDACION_EVIDENCIA','VALIDADO','VALIDADO',NULL,'{\"bien\": 8, \"tipo\": \"TARJETA_RESGUARDO\", \"documento_origen\": 171, \"documento_evidencia\": 186}','2026-10-15 11:59:18'),(260,13,4,'CARGA_DOCUMENTO_FIRMADO','VALIDADO','VALIDADO',NULL,'{\"bien\": 8, \"tipo\": \"BAJA_RESGUARDANTE\", \"sha256\": \"fb81619375f147520c1ae0d7266e65b9f6a43f118a37b016930373111915b361\", \"version\": 5, \"documento\": 187, \"documento_origen\": 184}','2026-10-15 12:04:00'),(261,13,1,'VALIDACION_EVIDENCIA','VALIDADO','VALIDADO',NULL,'{\"bien\": 8, \"tipo\": \"BAJA_RESGUARDANTE\", \"documento_origen\": 184, \"documento_evidencia\": 187}','2026-10-15 12:29:47'),(262,13,1,'EJECUCION','VALIDADO','COMPLETADO',NULL,NULL,'2026-10-15 12:30:10'),(263,14,4,'EDICION_CCP_BAJA','VALIDADO','VALIDADO',NULL,'{\"ccp\": \"Anonimon1\\nAnonimon2\\nAnonimon3\\nAnonimon4\\nAnonimon5\", \"bien\": 5, \"observaciones\": \"Observaciones entre Areas\", \"documento_baja\": 177}','2026-10-15 12:41:43'),(264,14,4,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 5, \"tipo\": \"BAJA_RESGUARDANTE\", \"formato\": \"BAJA_INSTITUCIONAL_V1\", \"version\": 3, \"documento\": 188, \"formato_hash\": \"98921ad7245289d50c1fdf1aa2f760123413b2be48edfdf56967e89bc85a28fd\"}','2026-10-15 12:41:43'),(265,14,4,'CARGA_DOCUMENTO_FIRMADO','VALIDADO','VALIDADO',NULL,'{\"bien\": 5, \"tipo\": \"BAJA_RESGUARDANTE\", \"sha256\": \"a24b3e98fdaf56752976b1256cd828b968b99207b2147893676c73e6173bdaab\", \"version\": 4, \"documento\": 189, \"documento_origen\": 188}','2026-10-15 12:42:16'),(266,14,1,'VALIDACION_EVIDENCIA','VALIDADO','VALIDADO',NULL,'{\"bien\": 5, \"tipo\": \"BAJA_RESGUARDANTE\", \"documento_origen\": 188, \"documento_evidencia\": 189}','2026-10-15 12:42:45'),(267,14,4,'EDICION_RESGUARDO_EQUIPO','VALIDADO','VALIDADO',NULL,'{\"bien\": 5, \"campos\": {\"notas\": \"Algun lugar P\", \"candado\": \"NO\", \"tipo_equipo\": \"Celular v2\", \"estado_equipo\": \"Completo\", \"observaciones\": \"No se rescataron\"}, \"documento_resguardo_equipo\": 176}','2026-10-15 13:44:09'),(268,14,4,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 5, \"tipo\": \"RESGUARDO_EQUIPO\", \"formato\": \"RESGUARDO_EQUIPO_INSTITUCIONAL_V1\", \"version\": 2, \"documento\": 190, \"formato_hash\": \"2fe9492ee0c7b3b364ace4b66e8a1df530fb4053e0bda91d227c03ec25fac7be\"}','2026-10-15 13:44:09'),(269,14,4,'CARGA_DOCUMENTO_FIRMADO','VALIDADO','VALIDADO',NULL,'{\"bien\": 5, \"tipo\": \"RESGUARDO_EQUIPO\", \"sha256\": \"b26f4c64960d6cc514f215e121d2fee55ca03ca220ecf055d2600e208f33201d\", \"version\": 3, \"documento\": 191, \"documento_origen\": 190}','2026-10-15 13:44:50'),(270,14,1,'RECHAZO_EVIDENCIA','VALIDADO','VALIDADO','prueba','{\"bien\": 5, \"tipo\": \"RESGUARDO_EQUIPO\", \"documento_origen\": 190, \"documento_evidencia\": 191}','2026-10-15 13:46:17'),(271,14,4,'EDICION_RESGUARDO_EQUIPO','VALIDADO','VALIDADO',NULL,'{\"bien\": 5, \"campos\": {\"notas\": \"Algun lugar de prueba\", \"candado\": \"NO\", \"tipo_equipo\": \"Celular v2\", \"estado_equipo\": \"Completo\", \"observaciones\": \"No se rescataron\"}, \"documento_resguardo_equipo\": 190}','2026-10-15 13:46:46'),(272,14,4,'GENERACION_DOCUMENTO','VALIDADO','VALIDADO',NULL,'{\"bien\": 5, \"tipo\": \"RESGUARDO_EQUIPO\", \"formato\": \"RESGUARDO_EQUIPO_INSTITUCIONAL_V1\", \"version\": 4, \"documento\": 192, \"formato_hash\": \"981dc3989c48a292aeec4ff7d800ded15d91beb0509eec4c8f039ca970bf781f\"}','2026-10-15 13:46:46'),(273,14,4,'CARGA_DOCUMENTO_FIRMADO','VALIDADO','VALIDADO',NULL,'{\"bien\": 5, \"tipo\": \"RESGUARDO_EQUIPO\", \"sha256\": \"b26f4c64960d6cc514f215e121d2fee55ca03ca220ecf055d2600e208f33201d\", \"version\": 5, \"documento\": 193, \"documento_origen\": 192}','2026-10-15 13:46:57'),(274,14,1,'VALIDACION_EVIDENCIA','VALIDADO','VALIDADO',NULL,'{\"bien\": 5, \"tipo\": \"RESGUARDO_EQUIPO\", \"documento_origen\": 192, \"documento_evidencia\": 193}','2026-10-15 13:47:07');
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
  PRIMARY KEY (`id_ubicacion`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ubicacion`
--

LOCK TABLES `ubicacion` WRITE;
/*!40000 ALTER TABLE `ubicacion` DISABLE KEYS */;
INSERT INTO `ubicacion` VALUES (1,'TOLUCA','TOLUCA',NULL,1),(2,'Zinacantepec','Zinacantepec','Departamento de Tecnologias de la Informacion',1),(3,'Almoloya de Juarez','Almoloya de Juarez','Departamento de Recursos Humanos',1),(4,'TOLUCA','SAN BUENAVENTURA','Departamento de Recursos Materiales',1),(5,'Ocuilan','Ocuilan de Arteaga',NULL,1),(6,'TOLUCA','San Mateo Atenco',NULL,1),(7,'Lerma','La Concepción',NULL,1),(8,'Valle de Bravo','Valle de Bravo',NULL,1),(9,'Calimaya','Calimaya de Díaz González',NULL,1),(10,'Chapultepec','Chapultepec',NULL,1),(11,'Chiautla','Chiautla',NULL,1),(12,'Acolman','San Miguel Totolcingo',NULL,0);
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
) ENGINE=InnoDB AUTO_INCREMENT=109 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `unidad_administrativa`
--

LOCK TABLES `unidad_administrativa` WRITE;
/*!40000 ALTER TABLE `unidad_administrativa` DISABLE KEYS */;
INSERT INTO `unidad_administrativa` VALUES (1,'22600000000000L','SECRETARIA','Secretaría de Cultura y Turismo',NULL,1),(2,'22600001000000S','SUBSECRETARIA','Secretaría Particular',1,1),(3,'22600002000000S','STAFF','Órgano Interno de Control',1,1),(4,'22600002000001S','PENDIENTE','Área de Auditoría',3,1),(5,'22600002000002S','PENDIENTE','Área de Quejas',3,1),(6,'22600002000003S','PENDIENTE','Área de Responsabilidades',3,1),(7,'22600004000000S','SUBSECRETARIA','Unidad de Información, Planeación, Programación y Evaluación',1,1),(8,'22600004000001S','DEPARTAMENTO','Departamento de Información y Planeación',7,1),(9,'22600004000002S','DEPARTAMENTO','Departamento de Programación y Evaluación',7,1),(10,'22600004000003S','DEPARTAMENTO','Departamento de Tecnologías de la Información',7,1),(11,'22600004000004S','DEPARTAMENTO','Departamento de Mejora Regulatoria',7,1),(12,'22600007000000S','SUBSECRETARIA','Coordinación Jurídica, de Igualdad de Género y Erradicación de la Violencia',1,1),(13,'22600007000100S','SUBDIRECCION','Subdirección Jurídica de Cultura',12,1),(14,'22600007000200S','SUBDIRECCION','Subdirección Jurídica de Turismo',12,1),(15,'22600007000300S','SUBDIRECCION','Subdirección de Normatividad y Consulta',12,1),(16,'22600003000000S','SUBSECRETARIA','Coordinación Administrativa',1,1),(17,'22600003010000S','DIRECCION','Dirección de Finanzas',16,1),(18,'22600003010001S','DEPARTAMENTO','Departamento de Control de Ingresos',17,1),(19,'22600003010002S','DEPARTAMENTO','Departamento de Contabilidad',17,1),(20,'22600003010003S','DEPARTAMENTO','Departamento de Control Presupuestal',17,1),(21,'22600003020000S','DIRECCION','Dirección de Administración',16,1),(22,'22600003020001S','DEPARTAMENTO','Departamento de Recursos Humanos',21,1),(23,'22600003020002S','DEPARTAMENTO','Departamento de Recursos Materiales',21,1),(24,'22600003020003S','DEPARTAMENTO','Departamento de Servicios Generales',21,1),(25,'22600003030000S','DIRECCION','Dirección de Infraestructura',16,1),(26,'22600003030001S','DEPARTAMENTO','Departamento de Proyectos de Inversión y Control de Estimaciones',25,1),(27,'22600003030004S','DEPARTAMENTO','Departamento de Mantenimiento',25,1),(28,'22600003030005S','DEPARTAMENTO','Departamento de Arquitectura y Diseño',25,1),(29,'22600003000001S','DEPARTAMENTO','Departamento de Gestión Documental y Control de Archivos',16,1),(30,'22600200000000L','SUBSECRETARIA','Subsecretaría de Cultura',1,1),(31,'22600201000000L','DIRECCION','Dirección General de Patrimonio y Servicios Culturales del Valle de los Volcanes',30,1),(32,'22600201000100S','PENDIENTE','Delegación Administrativa',31,1),(33,'22600201000101L','DEPARTAMENTO','Departamento de Supervisión de la Calidad de los Servicios y Validación de Pagos (PPS)',32,1),(34,'22600201010000L','DIRECCION_AREA','Dirección de Patrimonio Cultural',31,1),(35,'22600201010001L','DEPARTAMENTO','Departamento de Bibliotecas',34,1),(36,NULL,'PENDIENTE','Bibliotecas',35,1),(37,'22600201010002L','DEPARTAMENTO','Departamento de Museos',34,1),(38,NULL,'PENDIENTE','Museos',37,1),(39,'22600201020000L','DIRECCION_AREA','Dirección de Servicios Culturales',31,1),(40,'22600201020001L','DEPARTAMENTO','Departamento de Enseñanza Artística, Centros Regionales y Capacitación Cultural',39,1),(41,'22600201020002L','DEPARTAMENTO','Departamento de Actividades Culturales y Artísticas',39,1),(42,NULL,'PENDIENTE','Centros Regionales de Cultura',41,1),(43,'22600202000000L','DIRECCION','Dirección General de Patrimonio y Servicios Culturales del Valle de Toluca',30,1),(44,'22600202010000S','DIRECCION_AREA','Unidad de Desarrollo de Proyectos Culturales',43,1),(45,'22600202000100S','PENDIENTE','Delegación Administrativa',43,1),(46,'22600202010000L','DIRECCION_AREA','Dirección de Patrimonio Cultural',43,1),(47,'22600202010100L','SUBDIRECCION','Subdirección de Bibliotecas y Documentación',46,1),(48,'22600202010101L','DEPARTAMENTO','Archivo Histórico del Estado De México',47,1),(49,'22600202010102L','DEPARTAMENTO','Departamento de Fomento a la Lectura',47,1),(50,'22600202010103L','DEPARTAMENTO','Departamento de Bibliotecas',47,1),(51,NULL,'PENDIENTE','Bibliotecas',50,1),(52,'22600202010200L','SUBDIRECCION','Subdirección de Acervo Cultural',46,1),(53,'22600202010201L','DEPARTAMENTO','Departamento de Restauración',52,1),(54,'22600202010202L','DEPARTAMENTO','Departamento de Museos',52,1),(55,NULL,'PENDIENTE','Museos',54,1),(56,'22600202020000L','DIRECCION_AREA','Dirección de Servicios Culturales',43,1),(57,'22600202020001L','PENDIENTE','Coordinación de Artes Escénicas',56,1),(58,'22600202020100L','SUBDIRECCION','Subdirección de Promoción Cultural',56,1),(59,'22600202020101L','DEPARTAMENTO','Departamento de Capacitación Cultural y Vinculación',58,1),(60,'22600202020102L','DEPARTAMENTO','Departamento de Artes Plásticas y Visuales',58,1),(61,NULL,'PENDIENTE','Centros Regionales de Cultura',60,1),(62,'22600202030000L','DIRECCION_AREA','Dirección de la Cineteca Mexiquense',43,1),(63,'22600202030100L','SUBDIRECCION','Subdirección de Acervos',62,1),(64,'22600202030101L','DEPARTAMENTO','Departamento de Investigación y Preservación de Acervos',63,1),(65,'22600202030102L','DEPARTAMENTO','Departamento de Operación de Salas y Apoyo Técnico',63,1),(66,'22600202030200L','SUBDIRECCION','Subdirección de Programación',62,1),(67,'22600202030201L','DEPARTAMENTO','Departamento de Contenidos Audiovisuales',66,1),(68,'22600202030202L','DEPARTAMENTO','Departamento de Relaciones Públicas',66,1),(69,'22600200010000L','DIRECCION_AREA','Dirección de Desarrollo de Proyectos Culturales',30,1),(70,'22600200020000L','DIRECCION_AREA','Dirección del Conservatorio de Música del Estado de México',30,1),(71,'22600200020100S','PENDIENTE','Delegación Administrativa',70,1),(72,'22600200020200L','SUBDIRECCION','Subdirección Académica',70,1),(73,NULL,'PENDIENTE','Coordinación de Licenciatura',72,1),(74,NULL,'PENDIENTE','Control Escolar de Licenciatura',73,1),(75,NULL,'PENDIENTE','Coordinación de Carreras Técnicas',72,1),(76,NULL,'PENDIENTE','Control Escolar de Carreras Técnicas',75,1),(77,NULL,'PENDIENTE','Informática',72,1),(78,NULL,'PENDIENTE','Biblioteca',72,1),(79,NULL,'PENDIENTE','Fonoteca',72,1),(80,NULL,'PENDIENTE','Relaciones Públicas y Vinculación',70,1),(81,'22600200030000L','DIRECCION_AREA','Dirección de la Orquesta Sinfónica del Estado de México',30,1),(82,'22600200030100S','PENDIENTE','Delegación Administrativa',81,1),(83,'22600200030200L','SUBDIRECCION','Subdirección Artística de la Orquesta Filarmónica Mexiquense',81,1),(84,'22600200030300L','SUBDIRECCION','Subdirección Artística del Coro Polifónico del Estado de México',81,1),(85,'22600200030400L','SUBDIRECCION','Subdirección Operativa',81,1),(86,'22600200030500L','SUBDIRECCION','Subdirección de Relaciones Públicas',81,1),(87,'22600200030600L','SUBDIRECCION','Subdirección de Promoción y Ventas',81,1),(88,'22600008000000L','DIRECCION','Secretaría Ejecutiva del Consejo Editorial de la Administración Pública Estatal',1,1),(89,'22600008000100S','PENDIENTE','Delegación Administrativa',88,1),(90,'22600008000200L','SUBDIRECCION','Subdirección de Producción Editorial',88,1),(91,'22600008000201L','DEPARTAMENTO','Departamento de Ediciones, Publicidad y Diseño Gráfico',90,1),(92,'22600008000300L','SUBDIRECCION','Subdirección de Difusión y Distribución',88,1),(93,'22600009000000L','DIRECCION','Dirección General de Planeación y Desarrollo Turístico Sostenible',1,1),(94,'22600009000100S','PENDIENTE','Delegación Administrativa',93,1),(95,'22600009010000L','DIRECCION_AREA','Dirección de Fomento y Desarrollo Turístico Sostenible',93,1),(96,'22600009010001L','DEPARTAMENTO','Departamento de Planeación en Materia Turística',95,1),(97,'22600009010002L','DEPARTAMENTO','Departamento de Desarrollo Turístico Sostenible',95,1),(98,'22600009000200L','SUBDIRECCION','Subdirección de Vinculación y Evaluación Turística',93,1),(99,'22600010000000L','DIRECCION','Dirección General de Promoción Turística',1,1),(100,'22600010010000L','DIRECCION_AREA','Dirección de Atracción de Reuniones, Congresos y Convenciones',99,1),(101,'22600010010001L','DEPARTAMENTO','Departamento de Vinculación Empresarial y Reuniones de Negocios',100,1),(102,'22600010010002L','DEPARTAMENTO','Departamento de Promoción Turística',100,1),(103,'22600010020000L','DIRECCION_AREA','Dirección de Proyectos Turísticos',99,1),(104,'22600010020001L','DEPARTAMENTO','Departamento de Seguimiento y Evaluación de Proyectos Turísticos',103,1),(105,'22600011000000L','DIRECCION','Dirección General de Calidad y Servicios Turísticos',1,1),(106,'22600011000100L','SUBDIRECCION','Subdirección de Capacitación Turística',105,1),(107,'22600011000001L','DEPARTAMENTO','Departamento de Calidad, Certificación y Regulación Turística',105,1);
/*!40000 ALTER TABLE `unidad_administrativa` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'bienes_informaticos'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-10-16  9:32:48
