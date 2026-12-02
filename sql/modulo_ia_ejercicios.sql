-- =============================================================================
-- RaízLab - Módulo Generador de Ejercicios con IA (Gemini)
-- Base de datos: MySQL / MariaDB (XAMPP)
-- =============================================================================

CREATE DATABASE IF NOT EXISTS `raizlab`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `raizlab`;

-- Tabla base de docentes (relacionada con banco_preguntas.profesor_id)
CREATE TABLE IF NOT EXISTS `profesores` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nombre` VARCHAR(120) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `activo` TINYINT(1) NOT NULL DEFAULT 1,
  `fecha_creacion` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla principal del Banco de Preguntas
CREATE TABLE IF NOT EXISTS `banco_preguntas` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `profesor_id` INT NOT NULL,
  `titulo` VARCHAR(255) NOT NULL,
  `curso_nivel` VARCHAR(50) NOT NULL COMMENT 'Ej: 8° Básico, 1° Medio',
  `eje_tematico` VARCHAR(100) NOT NULL COMMENT 'Ej: Números, Álgebra y Funciones, Geometría',
  `dificultad` ENUM('Básica', 'Media', 'Desafío') NOT NULL DEFAULT 'Media',
  `tipo_respuesta` VARCHAR(50) NOT NULL DEFAULT 'opcion_multiple' COMMENT 'opcion_multiple | numerica',
  `enunciado` TEXT NOT NULL COMMENT 'Soporte para expresiones LaTeX entre $...$ o $$...$$',
  `alternativas_json` JSON NULL COMMENT 'Arreglo JSON [{letra, texto, es_correcta}] o NULL si es numerica',
  `respuesta_correcta` TEXT NOT NULL,
  `pistas_json` JSON NOT NULL COMMENT 'Arreglo JSON de pistas progresivas',
  `solucion_paso_a_paso` TEXT NOT NULL,
  `estado` VARCHAR(30) NOT NULL DEFAULT 'borrador' COMMENT 'borrador | publicado',
  `creado_con_ia` TINYINT(1) NOT NULL DEFAULT 1,
  `fecha_creacion` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_banco_profesor` (`profesor_id`),
  INDEX `idx_banco_estado` (`estado`),
  INDEX `idx_banco_curso` (`curso_nivel`),
  CONSTRAINT `fk_banco_profesor`
    FOREIGN KEY (`profesor_id`) REFERENCES `profesores` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla auxiliar para reutilizar / asignar ejercicios a guías, prácticas o evaluaciones
CREATE TABLE IF NOT EXISTS `asignaciones_ejercicios` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `ejercicio_id` INT NOT NULL,
  `profesor_id` INT NOT NULL,
  `tipo_actividad` VARCHAR(50) NOT NULL DEFAULT 'guia_practica' COMMENT 'guia_practica | evaluacion | ticket_salida',
  `nombre_actividad` VARCHAR(180) NOT NULL,
  `curso_destino` VARCHAR(50) NOT NULL,
  `fecha_creacion` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_asig_ejercicio` (`ejercicio_id`),
  INDEX `idx_asig_profesor` (`profesor_id`),
  CONSTRAINT `fk_asig_ejercicio`
    FOREIGN KEY (`ejercicio_id`) REFERENCES `banco_preguntas` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT `fk_asig_profesor`
    FOREIGN KEY (`profesor_id`) REFERENCES `profesores` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Docente de prueba para desarrollo local en XAMPP
-- Email: profesor@raizlab.cl | Contraseña: RaizLab2026!
INSERT IGNORE INTO `profesores` (`id`, `nombre`, `email`, `password_hash`, `activo`)
VALUES (
  1,
  'Docente RaízLab',
  'profesor@raizlab.cl',
  '$2y$12$Q96ePhAZqSdzoOmREKGVt.BuFW98dA80/1gXQrEBczAlr1T80pAtq',
  1
);
