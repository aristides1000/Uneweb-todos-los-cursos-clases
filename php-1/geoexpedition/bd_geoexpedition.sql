CREATE DATABASE IF NOT EXISTS geoexpedition_db
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE geoexpedition_db;

CREATE TABLE IF NOT EXISTS expediciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo_ruta VARCHAR(25) NOT NULL UNIQUE,
    titulo VARCHAR(130) NOT NULL,
    region VARCHAR(80) NOT NULL,
    dificultad VARCHAR(20) NOT NULL,
    altitud_msnm INT NOT NULL DEFAULT 0,
    precio_persona DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    cupos_max INT NOT NULL DEFAULT 1,
    estado_salida VARCHAR(25) NOT NULL DEFAULT 'Abierta',
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO expediciones (codigo_ruta, titulo, region, dificultad, altitud_msnm, precio_persona, cupos_max, estado_salida) VALUES
('EXP-101', 'Pico Naiguatá Amanecer', 'Cordillera de la Costa', 'Alta', 2765, 35.00, 14, 'Abierta'),
('EXP-102', 'Silla de Caracas por Sabas Nieves', 'Cordillera de la Costa', 'Media', 2480, 22.00, 20, 'Abierta'),
('EXP-103', 'Páramo de Mucubají y Laguna Negra', 'Andes Venezolanos', 'Baja', 3570, 48.00, 16, 'Abierta'),
('EXP-104', 'Travesía Pico Bolívar y Espejo', 'Andes Venezolanos', 'Extrema', 4765, 95.00, 8, 'Cupos Limitados');
