-- MySQL dump 10.13  Distrib 8.0.38, for Win64 (x86_64)
--
-- Host: localhost    Database: m2m_system
-- ------------------------------------------------------
-- Server version	5.5.5-10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `categories` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `project_id` bigint(20) NOT NULL,
  `parent_id` bigint(20) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `status` enum('not_started','in_progress','completed','delivered') DEFAULT 'not_started',
  `delivery_date` date DEFAULT NULL,
  `completed_date` timestamp NULL DEFAULT NULL,
  `delivered_date` timestamp NULL DEFAULT NULL,
  `progress_percentage` decimal(5,2) DEFAULT 0.00,
  `priority` enum('low','medium','high') DEFAULT 'medium',
  `estimated_hours` decimal(8,2) DEFAULT NULL,
  `actual_hours` decimal(8,2) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `project_id` (`project_id`),
  KEY `parent_id` (`parent_id`),
  CONSTRAINT `categories_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `categories_ibfk_2` FOREIGN KEY (`parent_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=41 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (1,1,NULL,'Planeación Estratégica','Definición de objetivos y análisis del entorno','2025-08-15','2025-12-31','2025-08-20 17:09:03','2025-08-28 03:45:41','delivered','2025-08-30',NULL,NULL,0.00,'high',NULL,NULL),(2,1,NULL,'Ejecución','Implementación de las tareas del proyecto',NULL,NULL,'2025-08-20 17:09:03','2025-08-22 05:06:44','not_started',NULL,NULL,NULL,0.00,'medium',NULL,NULL),(3,1,NULL,'Control y Monitoreo','Seguimiento del proyecto',NULL,NULL,'2025-08-20 17:09:03','2025-08-20 17:09:03','not_started',NULL,NULL,NULL,0.00,'medium',NULL,NULL),(4,1,NULL,'Cierre de Proyecto','Documentación y entrega final',NULL,NULL,'2025-08-20 17:09:03','2025-08-22 15:48:58','not_started',NULL,NULL,NULL,0.00,'medium',NULL,NULL),(5,1,1,'Selección de sitio','Estudio para evaluar donde es el mejor lugar para la construccion','2025-08-21',NULL,'2025-08-20 17:09:03','2025-08-22 23:47:49','completed','2025-08-29',NULL,NULL,0.00,'high',NULL,NULL),(6,1,2,'Macro Localización','Selección de la ciudad y región adecuada','2025-08-16','2025-09-10','2025-08-20 17:09:03','2025-08-20 17:09:03','not_started',NULL,NULL,NULL,0.00,'medium',NULL,NULL),(7,1,3,'Entorno Competitivo','Estudio de la competencia en la región','2025-08-16','2025-09-05','2025-08-20 17:09:03','2025-08-20 17:09:03','not_started',NULL,NULL,NULL,0.00,'medium',NULL,NULL),(8,1,5,'Evaluación de sitio','proceso donde se piden todos los documentos necesarios para la evaluación del sitio','2025-08-21',NULL,'2025-08-22 02:35:40','2025-08-30 00:27:58','delivered','2025-08-28',NULL,NULL,0.00,'high',NULL,NULL),(9,1,8,'MacroLocalizacion','Es el proceso de elegir la ubicación general de un negocio, determinando si se establece en una ciudad, región o país específico.','2025-08-21',NULL,'2025-08-22 04:53:31','2025-08-26 23:40:51','delivered','2025-08-25',NULL,NULL,0.00,'high',NULL,NULL),(10,1,9,'Entorno Competitivo','xxssd','2025-08-22',NULL,'2025-08-23 00:18:31','2025-08-23 00:18:31','in_progress','2025-08-31',NULL,NULL,0.00,'low',NULL,NULL),(11,2,NULL,'Planeación Estratégica','',NULL,NULL,'2025-08-29 16:13:02','2025-08-29 16:13:02','not_started',NULL,NULL,NULL,0.00,'medium',NULL,NULL),(12,2,11,'Pasos de planeación estratégica','',NULL,NULL,'2025-08-29 16:13:02','2025-08-29 16:13:02','not_started',NULL,NULL,NULL,0.00,'medium',NULL,NULL),(13,2,12,'Definición de sitio','',NULL,NULL,'2025-08-29 16:13:02','2025-08-29 16:13:02','not_started',NULL,NULL,NULL,0.00,'medium',NULL,NULL),(14,2,12,'Entregables','',NULL,NULL,'2025-08-29 16:13:02','2025-08-29 16:13:02','not_started',NULL,NULL,NULL,0.00,'medium',NULL,NULL),(15,2,14,'Plan de direcciones del proyecto','',NULL,NULL,'2025-08-29 16:13:02','2025-08-29 16:13:02','not_started',NULL,NULL,NULL,0.00,'medium',NULL,NULL),(16,2,NULL,'Ejecución','',NULL,NULL,'2025-08-29 16:13:02','2025-08-29 16:13:02','not_started',NULL,NULL,NULL,0.00,'medium',NULL,NULL),(17,2,16,'Diseño arquitectónico y de ingenierías','',NULL,NULL,'2025-08-29 16:13:02','2025-08-29 16:13:02','not_started',NULL,NULL,NULL,0.00,'medium',NULL,NULL),(18,2,17,'Etapa A: diseño preliminar y un análisis de costos','',NULL,NULL,'2025-08-29 16:13:02','2025-08-29 16:13:02','not_started',NULL,NULL,NULL,0.00,'medium',NULL,NULL),(19,2,17,'Etapa B: desarrollo de diseño de permisos','',NULL,NULL,'2025-08-29 16:13:02','2025-08-29 16:13:02','not_started',NULL,NULL,NULL,0.00,'medium',NULL,NULL),(20,2,17,'Etapa C: integración de la fase de construcción','',NULL,NULL,'2025-08-29 16:13:02','2025-08-29 16:13:02','not_started',NULL,NULL,NULL,0.00,'medium',NULL,NULL),(21,2,16,'Acuerdo de contratos de construcción','',NULL,NULL,'2025-08-29 16:13:02','2025-08-29 16:13:02','not_started',NULL,NULL,NULL,0.00,'medium',NULL,NULL),(22,2,21,'adjudicación   del contrato','',NULL,NULL,'2025-08-29 16:13:02','2025-08-29 16:13:02','not_started',NULL,NULL,NULL,0.00,'medium',NULL,NULL),(23,2,NULL,'Control y monitoreo','',NULL,NULL,'2025-08-29 16:13:02','2025-08-29 16:13:02','not_started',NULL,NULL,NULL,0.00,'medium',NULL,NULL),(24,2,23,'Permiso de construcción','',NULL,NULL,'2025-08-29 16:13:02','2025-08-29 16:13:02','not_started',NULL,NULL,NULL,0.00,'medium',NULL,NULL),(25,2,24,'Estudio de factibilidad y viabilidad del proyecto','',NULL,NULL,'2025-08-29 16:13:02','2025-08-29 16:13:02','not_started',NULL,NULL,NULL,0.00,'medium',NULL,NULL),(26,2,23,'Construcción','',NULL,NULL,'2025-08-29 16:13:02','2025-08-29 16:13:02','not_started',NULL,NULL,NULL,0.00,'medium',NULL,NULL),(27,2,26,'Control y monitoreo de seguridad','',NULL,NULL,'2025-08-29 16:13:02','2025-08-29 16:13:02','not_started',NULL,NULL,NULL,0.00,'medium',NULL,NULL),(28,2,23,'Cierre de obra','',NULL,NULL,'2025-08-29 16:13:02','2025-08-29 16:13:02','not_started',NULL,NULL,NULL,0.00,'medium',NULL,NULL),(29,2,28,'Entrega de proyecto','',NULL,NULL,'2025-08-29 16:13:02','2025-08-29 16:13:02','not_started',NULL,NULL,NULL,0.00,'medium',NULL,NULL),(30,2,NULL,'Cierre de proyecto','',NULL,NULL,'2025-08-29 16:13:02','2025-08-29 16:13:02','not_started',NULL,NULL,NULL,0.00,'medium',NULL,NULL),(31,2,30,'Entrega substancial del proyecto','',NULL,NULL,'2025-08-29 16:13:02','2025-08-29 16:13:02','not_started',NULL,NULL,NULL,0.00,'medium',NULL,NULL),(32,2,30,'Entrega final','',NULL,NULL,'2025-08-29 16:13:02','2025-08-29 16:13:02','not_started',NULL,NULL,NULL,0.00,'medium',NULL,NULL),(33,3,NULL,'Planeación Estratégica','',NULL,NULL,'2025-08-29 16:32:40','2025-08-29 16:32:40','not_started',NULL,NULL,NULL,0.00,'medium',NULL,NULL),(34,3,33,'Pasos de planeación estratégica','',NULL,NULL,'2025-08-29 16:32:40','2025-08-29 16:32:40','not_started',NULL,NULL,NULL,0.00,'medium',NULL,NULL),(35,3,34,'Informe estratégico final','',NULL,NULL,'2025-08-29 16:32:41','2025-08-29 16:32:41','not_started',NULL,NULL,NULL,0.00,'medium',NULL,NULL),(36,3,NULL,'Ejecución','',NULL,NULL,'2025-08-29 16:32:41','2025-08-29 16:32:41','not_started',NULL,NULL,NULL,0.00,'medium',NULL,NULL),(37,3,36,'Cost management','',NULL,NULL,'2025-08-29 16:32:41','2025-08-29 16:32:41','not_started',NULL,NULL,NULL,0.00,'medium',NULL,NULL),(38,3,NULL,'Cierre de proyecto','',NULL,NULL,'2025-08-29 16:32:41','2025-08-29 16:32:41','not_started',NULL,NULL,NULL,0.00,'medium',NULL,NULL),(39,3,38,'Entrega substancial del proyecto','',NULL,NULL,'2025-08-29 16:32:41','2025-08-29 16:32:41','not_started',NULL,NULL,NULL,0.00,'medium',NULL,NULL),(40,3,NULL,'Soporte','dgfegrttr',NULL,NULL,'2025-08-29 16:34:38','2025-08-30 00:34:48','in_progress',NULL,NULL,NULL,0.00,'low',NULL,NULL);
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `category_deliverables`
--

DROP TABLE IF EXISTS `category_deliverables`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `category_deliverables` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `category_id` bigint(20) NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `file_path` varchar(500) DEFAULT NULL,
  `file_type` varchar(50) DEFAULT NULL,
  `file_size` bigint(20) DEFAULT NULL,
  `uploaded_by` bigint(20) DEFAULT NULL,
  `is_final_deliverable` tinyint(1) DEFAULT 0,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `category_id` (`category_id`),
  KEY `uploaded_by` (`uploaded_by`),
  CONSTRAINT `category_deliverables_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE,
  CONSTRAINT `category_deliverables_ibfk_2` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `category_deliverables`
--

LOCK TABLES `category_deliverables` WRITE;
/*!40000 ALTER TABLE `category_deliverables` DISABLE KEYS */;
INSERT INTO `category_deliverables` VALUES (1,4,'Reporte Final Competencia','Documento consolidado para gerencia','/entregables/reporte_final_competencia.pdf','pdf',204800,2,1,'2025-08-20 17:09:03');
/*!40000 ALTER TABLE `category_deliverables` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `category_field_values`
--

DROP TABLE IF EXISTS `category_field_values`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `category_field_values` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `category_id` bigint(20) NOT NULL,
  `field_id` bigint(20) NOT NULL,
  `value_text` text DEFAULT NULL,
  `value_number` decimal(15,2) DEFAULT NULL,
  `value_date` date DEFAULT NULL,
  `value_file` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `category_id` (`category_id`),
  KEY `field_id` (`field_id`),
  CONSTRAINT `category_field_values_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE,
  CONSTRAINT `category_field_values_ibfk_2` FOREIGN KEY (`field_id`) REFERENCES `category_fields` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `category_field_values`
--

LOCK TABLES `category_field_values` WRITE;
/*!40000 ALTER TABLE `category_field_values` DISABLE KEYS */;
/*!40000 ALTER TABLE `category_field_values` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `category_fields`
--

DROP TABLE IF EXISTS `category_fields`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `category_fields` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `field_type` enum('text','number','date','file') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `category_fields`
--

LOCK TABLES `category_fields` WRITE;
/*!40000 ALTER TABLE `category_fields` DISABLE KEYS */;
/*!40000 ALTER TABLE `category_fields` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `category_notes`
--

DROP TABLE IF EXISTS `category_notes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `category_notes` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `category_id` bigint(20) NOT NULL,
  `user_id` bigint(20) DEFAULT NULL,
  `note` text NOT NULL,
  `note_type` enum('comment','update','issue','resolution') DEFAULT 'comment',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `category_id` (`category_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `category_notes_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE,
  CONSTRAINT `category_notes_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `category_notes`
--

LOCK TABLES `category_notes` WRITE;
/*!40000 ALTER TABLE `category_notes` DISABLE KEYS */;
INSERT INTO `category_notes` VALUES (1,4,2,'Se identificaron 3 competidores principales en la zona industrial.','comment','2025-08-20 17:09:03');
/*!40000 ALTER TABLE `category_notes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `category_status_history`
--

DROP TABLE IF EXISTS `category_status_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `category_status_history` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `category_id` bigint(20) NOT NULL,
  `previous_status` enum('not_started','in_progress','completed','delivered') DEFAULT NULL,
  `new_status` enum('not_started','in_progress','completed','delivered') NOT NULL,
  `changed_by` bigint(20) DEFAULT NULL,
  `change_reason` text DEFAULT NULL,
  `changed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `category_id` (`category_id`),
  KEY `changed_by` (`changed_by`),
  CONSTRAINT `category_status_history_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE,
  CONSTRAINT `category_status_history_ibfk_2` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `category_status_history`
--

LOCK TABLES `category_status_history` WRITE;
/*!40000 ALTER TABLE `category_status_history` DISABLE KEYS */;
INSERT INTO `category_status_history` VALUES (1,5,'in_progress','completed',1,NULL,'2025-08-21 03:35:39'),(2,5,'in_progress','completed',1,NULL,'2025-08-21 03:35:46');
/*!40000 ALTER TABLE `category_status_history` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `category_users`
--

DROP TABLE IF EXISTS `category_users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `category_users` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `category_id` bigint(20) NOT NULL,
  `user_id` bigint(20) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `category_id` (`category_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `category_users_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE,
  CONSTRAINT `category_users_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `category_users`
--

LOCK TABLES `category_users` WRITE;
/*!40000 ALTER TABLE `category_users` DISABLE KEYS */;
/*!40000 ALTER TABLE `category_users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `document_versions`
--

DROP TABLE IF EXISTS `document_versions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `document_versions` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `document_id` bigint(20) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `version_number` int(11) NOT NULL,
  `uploaded_by` bigint(20) DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `document_id` (`document_id`),
  KEY `uploaded_by` (`uploaded_by`),
  CONSTRAINT `document_versions_ibfk_1` FOREIGN KEY (`document_id`) REFERENCES `documents` (`id`) ON DELETE CASCADE,
  CONSTRAINT `document_versions_ibfk_2` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `document_versions`
--

LOCK TABLES `document_versions` WRITE;
/*!40000 ALTER TABLE `document_versions` DISABLE KEYS */;
INSERT INTO `document_versions` VALUES (1,1,'/docs/entorno_competitivo/estudio_competencia_v1.pdf',1,2,'2025-08-20 17:09:03');
/*!40000 ALTER TABLE `document_versions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `documents`
--

DROP TABLE IF EXISTS `documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `documents` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `category_id` bigint(20) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `category_id` (`category_id`),
  CONSTRAINT `documents_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `documents`
--

LOCK TABLES `documents` WRITE;
/*!40000 ALTER TABLE `documents` DISABLE KEYS */;
INSERT INTO `documents` VALUES (1,4,'Estudio de Competencia','Análisis de competidores directos en la región seleccionada','2025-08-20 17:09:03');
/*!40000 ALTER TABLE `documents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `logs`
--

DROP TABLE IF EXISTS `logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `logs` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `category_id` bigint(20) NOT NULL,
  `action` varchar(255) NOT NULL,
  `details` text DEFAULT NULL,
  `changed_by` bigint(20) DEFAULT NULL,
  `changed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `category_id` (`category_id`),
  KEY `changed_by` (`changed_by`),
  CONSTRAINT `logs_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE,
  CONSTRAINT `logs_ibfk_2` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `logs`
--

LOCK TABLES `logs` WRITE;
/*!40000 ALTER TABLE `logs` DISABLE KEYS */;
INSERT INTO `logs` VALUES (1,4,'Documento Subido','Se cargó la versión 1 del Estudio de Competencia',2,'2025-08-20 17:09:03');
/*!40000 ALTER TABLE `logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `permissions`
--

DROP TABLE IF EXISTS `permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `permissions` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `permissions`
--

LOCK TABLES `permissions` WRITE;
/*!40000 ALTER TABLE `permissions` DISABLE KEYS */;
INSERT INTO `permissions` VALUES (1,'crear_categoria','Puede crear categorías y subcategorías'),(2,'subir_documento','Puede subir documentos'),(3,'ver_avance','Puede ver el semáforo de avance');
/*!40000 ALTER TABLE `permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `project_notes`
--

DROP TABLE IF EXISTS `project_notes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_notes` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `project_id` bigint(20) NOT NULL,
  `user_id` bigint(20) DEFAULT NULL,
  `note` text NOT NULL,
  `note_type` enum('comment','update','issue','resolution','milestone') DEFAULT 'comment',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `project_id` (`project_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `project_notes_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `project_notes_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `project_notes`
--

LOCK TABLES `project_notes` WRITE;
/*!40000 ALTER TABLE `project_notes` DISABLE KEYS */;
/*!40000 ALTER TABLE `project_notes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `project_status_history`
--

DROP TABLE IF EXISTS `project_status_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_status_history` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `project_id` bigint(20) NOT NULL,
  `previous_status` enum('not_started','in_progress','completed','delivered','cancelled') DEFAULT NULL,
  `new_status` enum('not_started','in_progress','completed','delivered','cancelled') NOT NULL,
  `changed_by` bigint(20) DEFAULT NULL,
  `change_reason` text DEFAULT NULL,
  `changed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `project_id` (`project_id`),
  KEY `changed_by` (`changed_by`),
  CONSTRAINT `project_status_history_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `project_status_history_ibfk_2` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `project_status_history`
--

LOCK TABLES `project_status_history` WRITE;
/*!40000 ALTER TABLE `project_status_history` DISABLE KEYS */;
/*!40000 ALTER TABLE `project_status_history` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `projects`
--

DROP TABLE IF EXISTS `projects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `projects` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `status` enum('not_started','in_progress','completed','delivered','cancelled') DEFAULT 'not_started',
  `delivery_date` date DEFAULT NULL,
  `completed_date` timestamp NULL DEFAULT NULL,
  `delivered_date` timestamp NULL DEFAULT NULL,
  `progress_percentage` decimal(5,2) DEFAULT 0.00,
  `priority` enum('low','medium','high') DEFAULT 'medium',
  `budget` decimal(15,2) DEFAULT NULL,
  `actual_cost` decimal(15,2) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `projects`
--

LOCK TABLES `projects` WRITE;
/*!40000 ALTER TABLE `projects` DISABLE KEYS */;
INSERT INTO `projects` VALUES (1,'Proyecto Ejemplo','Implementación de una nueva planta de producción','2025-08-15','2026-08-15','2025-08-20 17:09:03','2025-08-22 23:52:54','in_progress','2028-08-21',NULL,NULL,25.00,'high',500000.00,NULL),(2,'prueba proyecto','sdfs','0000-00-00',NULL,'2025-08-30 00:13:02','2025-08-30 00:13:02','not_started','0000-00-00',NULL,NULL,0.00,'medium',NULL,NULL),(3,'ATI','Implementación de una nueva planta de producción','2025-08-15',NULL,'2025-08-30 00:32:40','2025-08-30 00:32:40','in_progress','2028-08-21',NULL,NULL,0.00,'medium',NULL,NULL);
/*!40000 ALTER TABLE `projects` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `role_permissions`
--

DROP TABLE IF EXISTS `role_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `role_permissions` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `role_id` bigint(20) NOT NULL,
  `permission_id` bigint(20) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `role_id` (`role_id`),
  KEY `permission_id` (`permission_id`),
  CONSTRAINT `role_permissions_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `role_permissions_ibfk_2` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `role_permissions`
--

LOCK TABLES `role_permissions` WRITE;
/*!40000 ALTER TABLE `role_permissions` DISABLE KEYS */;
INSERT INTO `role_permissions` VALUES (1,1,1),(2,1,2),(3,1,3),(4,2,2),(5,2,3);
/*!40000 ALTER TABLE `role_permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `roles` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `roles`
--

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES (1,'Administrador','Acceso total al sistema'),(2,'Analista','Puede registrar y consultar información'),(3,'Lector','Solo puede visualizar');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_roles`
--

DROP TABLE IF EXISTS `user_roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_roles` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) NOT NULL,
  `role_id` bigint(20) NOT NULL,
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `role_id` (`role_id`),
  CONSTRAINT `user_roles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `user_roles_ibfk_2` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_roles`
--

LOCK TABLES `user_roles` WRITE;
/*!40000 ALTER TABLE `user_roles` DISABLE KEYS */;
INSERT INTO `user_roles` VALUES (1,1,1,'2025-08-20 17:09:03'),(2,2,2,'2025-08-20 17:09:03');
/*!40000 ALTER TABLE `user_roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Carlos Ramírez','carlos@empresa.com','2025-08-20 17:09:03'),(2,'Ana Torres','ana@empresa.com','2025-08-20 17:09:03');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2025-09-06 10:22:00
