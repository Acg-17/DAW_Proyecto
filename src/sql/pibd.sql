-- ============================================================================
-- Base de datos: pibd (HabitaQ - Portal Inmobiliario)
-- Motor: MySQL / MariaDB (InnoDB, utf8mb4_unicode_ci)
-- ============================================================================
-- En local (XAMPP), puedes descomentar las dos líneas siguientes si aún no
-- has creado la base de datos manualmente:
-- CREATE DATABASE IF NOT EXISTS `pibd` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE `pibd`;
--
-- En hosting compartido (p. ej. AwardSpace), selecciona primero tu base de
-- datos en phpMyAdmin e importa este fichero directamente.
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `Mensajes`;
DROP TABLE IF EXISTS `Solicitudes`;
DROP TABLE IF EXISTS `Fotos`;
DROP TABLE IF EXISTS `Anuncios`;
DROP TABLE IF EXISTS `Usuarios`;
DROP TABLE IF EXISTS `TiposMensajes`;
DROP TABLE IF EXISTS `TiposViviendas`;
DROP TABLE IF EXISTS `TiposAnuncios`;
DROP TABLE IF EXISTS `Estilos`;
DROP TABLE IF EXISTS `Paises`;

SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- Tablas maestras
-- ----------------------------------------------------------------------------

CREATE TABLE `Paises` (
    `IdPais` INT NOT NULL AUTO_INCREMENT,
    `NomPais` VARCHAR(100) NOT NULL,
    PRIMARY KEY (`IdPais`),
    UNIQUE KEY `uq_paises_nombre` (`NomPais`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `Estilos` (
    `IdEstilo` INT NOT NULL AUTO_INCREMENT,
    `Nombre` VARCHAR(100) NOT NULL,
    `Descripcion` TEXT NULL,
    `Fichero` VARCHAR(255) NOT NULL,
    PRIMARY KEY (`IdEstilo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `TiposAnuncios` (
    `IdTAnuncio` SMALLINT NOT NULL AUTO_INCREMENT,
    `NomTAnuncio` VARCHAR(50) NOT NULL,
    PRIMARY KEY (`IdTAnuncio`),
    UNIQUE KEY `uq_tipos_anuncios_nombre` (`NomTAnuncio`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `TiposViviendas` (
    `IdTVivienda` SMALLINT NOT NULL AUTO_INCREMENT,
    `NomTVivienda` VARCHAR(50) NOT NULL,
    PRIMARY KEY (`IdTVivienda`),
    UNIQUE KEY `uq_tipos_viviendas_nombre` (`NomTVivienda`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `TiposMensajes` (
    `IdTMensaje` SMALLINT NOT NULL AUTO_INCREMENT,
    `NomTMensaje` VARCHAR(50) NOT NULL,
    PRIMARY KEY (`IdTMensaje`),
    UNIQUE KEY `uq_tipos_mensajes_nombre` (`NomTMensaje`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Tablas principales
-- ----------------------------------------------------------------------------

CREATE TABLE `Usuarios` (
    `IdUsuario` INT NOT NULL AUTO_INCREMENT,
    `NomUsuario` VARCHAR(15) NOT NULL,
    `Clave` VARCHAR(255) NOT NULL,
    `Email` VARCHAR(254) NOT NULL,
    `Sexo` TINYINT NOT NULL,
    `FNacimiento` DATE NOT NULL,
    `Ciudad` VARCHAR(100) NULL,
    `Pais` INT NULL,
    `Foto` VARCHAR(255) NULL,
    `FRegistro` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `Estilo` INT NOT NULL DEFAULT 1,
    PRIMARY KEY (`IdUsuario`),
    UNIQUE KEY `uq_usuarios_nomusuario` (`NomUsuario`),
    KEY `idx_usuarios_pais` (`Pais`),
    KEY `idx_usuarios_estilo` (`Estilo`),
    CONSTRAINT `fk_usuarios_pais` FOREIGN KEY (`Pais`) REFERENCES `Paises` (`IdPais`) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT `fk_usuarios_estilo` FOREIGN KEY (`Estilo`) REFERENCES `Estilos` (`IdEstilo`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `Anuncios` (
    `IdAnuncio` INT NOT NULL AUTO_INCREMENT,
    `TAnuncio` SMALLINT NOT NULL,
    `TVivienda` SMALLINT NOT NULL,
    `FPrincipal` VARCHAR(255) NULL,
    `Alternativo` VARCHAR(255) NOT NULL,
    `Titulo` VARCHAR(255) NOT NULL,
    `Precio` DECIMAL(12, 2) NOT NULL,
    `Texto` TEXT NOT NULL,
    `Ciudad` VARCHAR(100) NOT NULL,
    `Pais` INT NOT NULL,
    `Superficie` DECIMAL(10, 2) NULL,
    `NHabitaciones` INT NULL,
    `NBanyos` INT NULL,
    `Planta` INT NULL,
    `Anyo` INT NULL,
    `FRegistro` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `Usuario` INT NOT NULL,
    PRIMARY KEY (`IdAnuncio`),
    KEY `idx_anuncios_tanuncio` (`TAnuncio`),
    KEY `idx_anuncios_tvivienda` (`TVivienda`),
    KEY `idx_anuncios_pais` (`Pais`),
    KEY `idx_anuncios_usuario` (`Usuario`),
    KEY `idx_anuncios_fregistro` (`FRegistro`),
    CONSTRAINT `chk_anuncios_alternativo` CHECK (CHAR_LENGTH(`Alternativo`) >= 10),
    CONSTRAINT `fk_anuncios_tanuncio` FOREIGN KEY (`TAnuncio`) REFERENCES `TiposAnuncios` (`IdTAnuncio`) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `fk_anuncios_tvivienda` FOREIGN KEY (`TVivienda`) REFERENCES `TiposViviendas` (`IdTVivienda`) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `fk_anuncios_pais` FOREIGN KEY (`Pais`) REFERENCES `Paises` (`IdPais`) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `fk_anuncios_usuario` FOREIGN KEY (`Usuario`) REFERENCES `Usuarios` (`IdUsuario`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `Fotos` (
    `IdFoto` INT NOT NULL AUTO_INCREMENT,
    `Titulo` VARCHAR(255) NULL,
    `Foto` VARCHAR(255) NOT NULL,
    `Alternativo` VARCHAR(255) NOT NULL,
    `Anuncio` INT NOT NULL,
    PRIMARY KEY (`IdFoto`),
    KEY `idx_fotos_anuncio` (`Anuncio`),
    CONSTRAINT `chk_fotos_alternativo` CHECK (CHAR_LENGTH(`Alternativo`) >= 10),
    CONSTRAINT `fk_fotos_anuncio` FOREIGN KEY (`Anuncio`) REFERENCES `Anuncios` (`IdAnuncio`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `Solicitudes` (
    `IdSolicitud` INT NOT NULL AUTO_INCREMENT,
    `Anuncio` INT NOT NULL,
    `Texto` VARCHAR(4000) NULL,
    `Nombre` VARCHAR(200) NOT NULL,
    `Email` VARCHAR(254) NOT NULL,
    `Direccion` TEXT NOT NULL,
    `Telefono` VARCHAR(20) NULL,
    `Color` VARCHAR(20) NOT NULL DEFAULT '#000000',
    `Copias` INT NOT NULL DEFAULT 1,
    `Resolucion` INT NOT NULL DEFAULT 150,
    `Fecha` DATE NULL,
    `IColor` TINYINT(1) NOT NULL DEFAULT 0,
    `IPrecio` TINYINT(1) NOT NULL DEFAULT 1,
    `FRegistro` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `Coste` DECIMAL(10, 2) NOT NULL,
    PRIMARY KEY (`IdSolicitud`),
    KEY `idx_solicitudes_anuncio` (`Anuncio`),
    CONSTRAINT `fk_solicitudes_anuncio` FOREIGN KEY (`Anuncio`) REFERENCES `Anuncios` (`IdAnuncio`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `Mensajes` (
    `IdMensaje` INT NOT NULL AUTO_INCREMENT,
    `TMensaje` SMALLINT NOT NULL,
    `Texto` VARCHAR(4000) NOT NULL,
    `Anuncio` INT NOT NULL,
    `UsuOrigen` INT NOT NULL,
    `UsuDestino` INT NOT NULL,
    `FRegistro` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`IdMensaje`),
    KEY `idx_mensajes_tmensaje` (`TMensaje`),
    KEY `idx_mensajes_anuncio` (`Anuncio`),
    KEY `idx_mensajes_origen` (`UsuOrigen`),
    KEY `idx_mensajes_destino` (`UsuDestino`),
    CONSTRAINT `fk_mensajes_tmensaje` FOREIGN KEY (`TMensaje`) REFERENCES `TiposMensajes` (`IdTMensaje`) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `fk_mensajes_anuncio` FOREIGN KEY (`Anuncio`) REFERENCES `Anuncios` (`IdAnuncio`) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT `fk_mensajes_usuorigen` FOREIGN KEY (`UsuOrigen`) REFERENCES `Usuarios` (`IdUsuario`) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT `fk_mensajes_usudestino` FOREIGN KEY (`UsuDestino`) REFERENCES `Usuarios` (`IdUsuario`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Datos iniciales (Tablas maestras)
-- ----------------------------------------------------------------------------

INSERT INTO `Paises` (`IdPais`, `NomPais`) VALUES
(1, 'Alemania'),
(2, 'Andorra'),
(3, 'Argentina'),
(4, 'Bélgica'),
(5, 'España'),
(6, 'Estados Unidos'),
(7, 'Francia'),
(8, 'Italia'),
(9, 'Portugal'),
(10, 'Reino Unido');

INSERT INTO `Estilos` (`IdEstilo`, `Nombre`, `Descripcion`, `Fichero`) VALUES
(1, 'Estilo principal', 'Diseño estándar luminoso de HabitaQ', 'variables.css'),
(2, 'Tema oscuro / Modo noche', 'Esquema oscuro de bajo brillo para entornos con poca luz', 'variables-oscuro.css'),
(3, 'Letras grandes', 'Tipografía ampliada para facilitar la lectura', 'variables-letra-grande.css'),
(4, 'Alto contraste', 'Paleta de contraste elevado conforme a WCAG AAA', 'variables-contraste.css'),
(5, 'Alto contraste + Letras grandes', 'Combinación de alto contraste y tipografía ampliada', 'variables-accesibilidad-combinada.css');

INSERT INTO `TiposAnuncios` (`IdTAnuncio`, `NomTAnuncio`) VALUES
(1, 'Venta'),
(2, 'Alquiler');

INSERT INTO `TiposViviendas` (`IdTVivienda`, `NomTVivienda`) VALUES
(1, 'Obra nueva'),
(2, 'Vivienda'),
(3, 'Oficina'),
(4, 'Local'),
(5, 'Garaje');

INSERT INTO `TiposMensajes` (`IdTMensaje`, `NomTMensaje`) VALUES
(1, 'Más información'),
(2, 'Solicitar una cita'),
(3, 'Comunicar una oferta');

-- ----------------------------------------------------------------------------
-- Datos de prueba (Usuarios, Anuncios, Fotos, Mensajes, Solicitudes)
-- ----------------------------------------------------------------------------

INSERT INTO `Usuarios` (`IdUsuario`, `NomUsuario`, `Clave`, `Email`, `Sexo`, `FNacimiento`, `Ciudad`, `Pais`, `Foto`, `FRegistro`, `Estilo`) VALUES
(1, 'Pau', '$2y$10$g1bKRlzK5NglpUgP0AAwQuajS/6iBKzK3xqLSVQ2v38sZCLS2l6WC', 'pau@habitaq.com', 1, '2004-06-20', 'Alicante', 5, '../img/user.png', '2026-09-01 10:00:00', 2),
(2, 'Antonio', '$2y$10$cna/pZziLyNhxPVFAgjg7u1awEuO5IyMnynz6IBs0vfxhJx/H.ZCq', 'antonio@habitaq.com', 1, '2004-09-15', 'Alicante', 5, '../img/user.png', '2026-09-02 11:30:00', 1),
(3, 'DonPepito', '$2y$10$s5LPs54iVTJKW2OtiQ7d2ug.pClEIt9vKJ4GzyQdAs8YWp8vcNxuG', 'donpepito@habitaq.com', 1, '2002-08-21', 'Valencia', 5, '../img/user.png', '2026-09-05 16:15:00', 3),
(4, 'DonJosé', '$2y$10$FvaYNBL4uf1LZv8R6Ai61.JmbA79X5UyNAjMsxvCAVykuiQKYtRRS', 'donjose@habitaq.com', 1, '2008-02-10', 'Madrid', 5, '../img/user.png', '2026-09-10 09:45:00', 4);

INSERT INTO `Anuncios` (`IdAnuncio`, `TAnuncio`, `TVivienda`, `FPrincipal`, `Alternativo`, `Titulo`, `Precio`, `Texto`, `Ciudad`, `Pais`, `Superficie`, `NHabitaciones`, `NBanyos`, `Planta`, `Anyo`, `FRegistro`, `Usuario`) VALUES
(1, 1, 2, '../img/casa1.png', 'Fachada exterior de casa moderna con jardín privado', 'Casa moderna con jardín', 285000.00, 'Casa moderna y luminosa, completamente equipada, con amplios espacios interiores, jardín privado y excelente distribución en zona residencial tranquila.', 'Valencia', 5, 180.00, 3, 2, 2, 2020, '2026-09-15 10:00:00', 2),
(2, 1, 2, '../img/casa2.png', 'Vista frontal de chalet exclusivo junto al mar', 'Chalet exclusivo junto al mar', 420000.00, 'Chalet mediterráneo con vistas panorámicas a la costa, acabados de primera calidad, piscina privada y acceso directo a calas.', 'Alicante', 5, 250.00, 4, 3, 0, 2022, '2026-09-18 12:20:00', 1),
(3, 2, 2, '../img/casa3.png', 'Casa rural rodeada de pinos en zona de montaña', 'Casa rural de montaña', 950.00, 'Acogedora vivienda rústica en alquiler de larga temporada, con chimenea, terraza orientada al sur y vistas a la sierra.', 'Granada', 5, 140.00, 3, 1, 0, 1998, '2026-09-20 17:05:00', 3),
(4, 1, 1, '../img/casa4.png', 'Ático de obra nueva con amplia terraza urbana', 'Ático céntrico con terraza', 310000.00, 'Promoción de obra nueva en pleno centro con terraza privada de 40 metros cuadrados, aerotermia y calificación energética A.', 'Madrid', 5, 115.00, 2, 2, 6, 2025, '2026-09-22 09:30:00', 4),
(5, 2, 2, '../img/casa5.png', 'Salón luminoso de dúplex de diseño contemporáneo', 'Dúplex de diseño', 1450.00, 'Dúplex reformado con doble altura, grandes ventanales, cocina abierta equipada y excelente comunicación con transporte público.', 'Barcelona', 5, 130.00, 3, 2, 4, 2018, '2026-09-25 18:40:00', 1),
(6, 2, 3, '../img/casa1.png', 'Oficina diáfana con grandes ventanales en avenida', 'Oficina luminosa en centro financiero', 1100.00, 'Espacio de oficina listo para entrar a trabajar, con sala de reuniones acristalada, climatización por conductos y fibra óptica.', 'Alicante', 5, 95.00, 2, 1, 3, 2016, '2026-09-27 11:10:00', 2),
(7, 2, 4, '../img/casa2.png', 'Local comercial a pie de calle con escaparate', 'Local comercial en zona peatonal', 1600.00, 'Local comercial en esquina con amplia fachada acristalada, almacén independiente y salida de humos autorizada.', 'París', 7, 120.00, 0, 1, 0, 2010, '2026-09-29 15:00:00', 3),
(8, 1, 5, '../img/casa3.png', 'Plaza de garaje amplia en sótano con acceso fácil', 'Plaza de garaje doble en centro', 24500.00, 'Plaza de garaje cerrada para vehículo grande y motocicleta, con puerta automática y vigilancia 24 horas.', 'Lisboa', 9, 28.00, 0, 0, -1, 2019, '2026-10-01 08:50:00', 4),
(9, 1, 1, '../img/casa4.png', 'Vivienda unifamiliar de obra nueva con jardín', 'Vivienda de obra nueva en Roma', 365000.00, 'Residencia de reciente construcción en barrio tranquilo, materiales sostenibles, garaje privado y patio interior ajardinado.', 'Roma', 8, 165.00, 3, 2, 1, 2026, '2026-10-03 19:15:00', 1);

INSERT INTO `Fotos` (`IdFoto`, `Titulo`, `Foto`, `Alternativo`, `Anuncio`) VALUES
(1, 'Jardín trasero', '../img/casa2.png', 'Jardín trasero con césped y zona de descanso', 1),
(2, 'Salón principal', '../img/casa3.png', 'Salón principal amplio con iluminación natural', 1),
(3, 'Piscina exterior', '../img/casa1.png', 'Piscina privada rodeada de terraza solárium', 2),
(4, 'Porche cubierto', '../img/casa4.png', 'Porche cubierto con mobiliario de exterior', 2),
(5, 'Chimenea rústica', '../img/casa5.png', 'Zona de estar con chimenea de piedra natural', 3),
(6, 'Terraza panorámica', '../img/casa1.png', 'Terraza en planta alta con vistas a la ciudad', 4),
(7, 'Cocina abierta', '../img/casa2.png', 'Cocina moderna integrada en el salón comedor', 5),
(8, 'Sala de reuniones', '../img/casa4.png', 'Sala de juntas luminosa con mesa para ocho personas', 6),
(9, 'Escaparate principal', '../img/casa5.png', 'Fachada acristalada del local comercial en esquina', 7),
(10, 'Patio interior', '../img/casa3.png', 'Patio ajardinado de la vivienda de obra nueva', 9);

INSERT INTO `Mensajes` (`IdMensaje`, `TMensaje`, `Texto`, `Anuncio`, `UsuOrigen`, `UsuDestino`, `FRegistro`) VALUES
(1, 2, '¿Sería posible concertar una visita este fin de semana por la mañana? Muchas gracias.', 1, 1, 2, '2026-10-04 10:15:00'),
(2, 1, 'Hola, me gustaría saber si el chalet incluye mobiliario de jardín en el precio de venta.', 2, 3, 1, '2026-10-05 16:30:00'),
(3, 3, 'Buenos días, estoy muy interesado en el inmueble y me gustaría presentar una oferta de 295.000 euros.', 4, 2, 4, '2026-10-06 12:00:00'),
(4, 1, '¿Los gastos de comunidad están incluidos en la mensualidad del alquiler?', 5, 4, 1, '2026-10-07 18:45:00');

INSERT INTO `Solicitudes` (`IdSolicitud`, `Anuncio`, `Texto`, `Nombre`, `Email`, `Direccion`, `Telefono`, `Color`, `Copias`, `Resolucion`, `Fecha`, `IColor`, `IPrecio`, `FRegistro`, `Coste`) VALUES
(1, 2, 'Incluir plano de distribución en la contraportada.', 'Pau Cremades García', 'pau@habitaq.com', 'Av. de la Constitución, 14, 3º B, 03005, Alicante, Alicante, España', '+34 600 111 222', '#000000', 5, 600, '2026-10-20', 1, 1, '2026-10-08 09:20:00', 128.00),
(2, 1, NULL, 'Antonio Carbonell Gómez', 'antonio@habitaq.com', 'C/ Mayor, 8, 1º A, 46001, Valencia, Valencia, España', NULL, '#000000', 2, 300, '2026-10-25', 0, 1, '2026-10-09 14:10:00', 36.00);
