-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 30-11-2026 a las 04:15:07
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `uniformate`
--
CREATE DATABASE IF NOT EXISTS `uniformate` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `uniformate`;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `calificacion`
--

CREATE TABLE `calificacion` (
  `id_calificacion` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `id_empresa` int(11) NOT NULL,
  `puntuacion` int(11) NOT NULL,
  `comentario` varchar(500) DEFAULT NULL,
  `fecha` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `calificacion`
--

INSERT INTO `calificacion` (`id_calificacion`, `id_usuario`, `id_empresa`, `puntuacion`, `comentario`, `fecha`) VALUES
(1, 7, 2, 5, 'La atención fue muy buena y encontré el uniforme que necesitaba.', '2026-05-12 10:00:00'),
(2, 8, 1, 5, 'Buenos precios y diferentes opciones de tela.', '2026-05-08 15:30:00'),
(3, 6, 3, 4, 'Gran variedad de diseños y buena calidad.', '2026-05-02 09:15:00'),
(4, 6, 1, 4, 'La tela es resistente y entregaron a tiempo.', '2026-05-20 11:00:00'),
(5, 7, 3, 4, 'Buen precio en el overol, la entrega fue rápida.', '2026-05-22 16:40:00');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `categoria`
--

CREATE TABLE `categoria` (
  `id_categoria` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `descripcion` varchar(150) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `categoria`
--

INSERT INTO `categoria` (`id_categoria`, `nombre`, `descripcion`) VALUES
(1, 'Uniformes Escolares', 'Prendas para instituciones y academias'),
(2, 'Dotación Industrial', 'Overoles, botas y prendas de trabajo');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `comparacion`
--

CREATE TABLE `comparacion` (
  `id_comparacion` int(11) NOT NULL,
  `id_usuario` int(11) DEFAULT NULL,
  `fecha_comparacion` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `detalle_comparacion`
--

CREATE TABLE `detalle_comparacion` (
  `id_detalle` int(11) NOT NULL,
  `id_comparacion` int(11) NOT NULL,
  `id_producto` int(11) NOT NULL,
  `precio_consultado` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `empresa`
--

CREATE TABLE `empresa` (
  `id_empresa` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `nombre_empresa` varchar(100) NOT NULL,
  `slogan` varchar(150) DEFAULT NULL,
  `nit` varchar(30) NOT NULL,
  `telefono` varchar(30) DEFAULT NULL,
  `whatsapp` varchar(15) DEFAULT NULL,
  `correo` varchar(100) DEFAULT NULL,
  `direccion` varchar(150) DEFAULT NULL,
  `horario` varchar(150) DEFAULT NULL,
  `foto_local` varchar(120) DEFAULT NULL,
  `maps_url` varchar(500) DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  `dias_entrega` int(11) NOT NULL DEFAULT 5,
  `estado` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `empresa`
--

INSERT INTO `empresa` (`id_empresa`, `id_usuario`, `nombre_empresa`, `slogan`, `nit`, `telefono`, `whatsapp`, `correo`, `direccion`, `horario`, `foto_local`, `maps_url`, `descripcion`, `dias_entrega`, `estado`) VALUES
(1, 2, 'Textiles Jhon', 'Calidad y estilo', '900111222-3', '300 111 0001', '3001110001', 'ventas@textilesjhon.com', 'Bogotá', NULL, NULL, NULL, 'Fabricantes directos de uniformes SENA', 5, 1),
(2, 3, 'Dotaciones SENA', 'Tu formación, nuestra prioridad', '900222333-4', '300 111 0002', '3001110002', 'ventas@dotacionessena.com', 'Bogotá - Salitre', NULL, NULL, NULL, 'Especialistas en prendas antifluido y calzado', 7, 1),
(3, 4, 'Confecciones Gamarra', 'Uniformes que trabajan contigo', '900333444-5', '300 111 0003', '3001110003', 'info@gamarra.com', 'Bogotá - Chapinero', NULL, NULL, NULL, 'Prendas institucionales y de dotación industrial', 4, 1),
(4, 5, 'Uniformes del Norte', 'Vístete para el éxito', '900444555-6', '300 111 0004', '3001110004', 'info@uniformesnorte.com', 'Bogotá - Usaquén', NULL, NULL, NULL, 'Uniformes para todos los programas de formación', 6, 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `historial_actividad`
--

CREATE TABLE `historial_actividad` (
  `id_historial` int(11) NOT NULL,
  `id_usuario` int(11) DEFAULT NULL,
  `accion` varchar(100) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `fecha_hora` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `mensaje_contacto`
--

CREATE TABLE `mensaje_contacto` (
  `id_mensaje` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `correo` varchar(100) NOT NULL,
  `mensaje` varchar(1000) NOT NULL,
  `fecha` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `producto`
--

CREATE TABLE `producto` (
  `id_producto` int(11) NOT NULL,
  `id_empresa` int(11) NOT NULL,
  `id_categoria` int(11) NOT NULL DEFAULT 1,
  `prenda` varchar(50) NOT NULL,
  `programa` varchar(50) NOT NULL DEFAULT 'General',
  `nombre_producto` varchar(100) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `talla` varchar(50) DEFAULT NULL,
  `genero` varchar(30) DEFAULT NULL,
  `precio` decimal(10,2) NOT NULL,
  `tela` varchar(100) NOT NULL,
  `calidad` varchar(20) NOT NULL DEFAULT 'Standard',
  `disponibilidad` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `producto`
--

INSERT INTO `producto` (`id_producto`, `id_empresa`, `id_categoria`, `prenda`, `programa`, `nombre_producto`, `descripcion`, `talla`, `genero`, `precio`, `tela`, `calidad`, `disponibilidad`) VALUES
(1, 1, 2, 'Overol', 'Mantenimiento', 'Overol Mantenimiento', NULL, 'S-XL', 'Unisex', 90000.00, 'Drill', 'Alta', 1),
(2, 1, 1, 'Chaqueta', 'ADSO', 'Chaqueta ADSO', NULL, 'S-XL', 'Unisex', 70000.00, 'Poliéster', 'Standard', 1),
(3, 1, 1, 'Bata', 'Salud', 'Bata Salud', NULL, 'S-XL', 'Unisex', 55000.00, 'Antifluido', 'Premium', 1),
(4, 1, 1, 'Camisa', 'General', 'Camisa institucional', NULL, 'S-XL', 'Unisex', 42000.00, 'Algodón', 'Standard', 1),
(5, 2, 1, 'Chaqueta', 'ADSO', 'Chaqueta ADSO', NULL, 'S-XL', 'Unisex', 65000.00, 'Algodón', 'Alta', 1),
(6, 2, 1, 'Bata', 'Salud', 'Bata Salud', NULL, 'S-XL', 'Unisex', 60000.00, 'Algodón', 'Alta', 1),
(7, 2, 2, 'Botas', 'Mantenimiento', 'Botas de seguridad', NULL, '36-44', 'Unisex', 120000.00, 'Cuero', 'Premium', 1),
(8, 2, 1, 'Camisa', 'General', 'Camisa institucional', NULL, 'S-XL', 'Unisex', 45000.00, 'Algodón', 'Alta', 1),
(9, 3, 1, 'Chaqueta', 'ADSO', 'Chaqueta ADSO', NULL, 'S-XL', 'Unisex', 72000.00, 'Poliéster', 'Alta', 1),
(10, 3, 2, 'Overol', 'Mantenimiento', 'Overol Mantenimiento', NULL, 'S-XL', 'Unisex', 85000.00, 'Drill', 'Premium', 1),
(11, 3, 2, 'Botas', 'Mantenimiento', 'Botas de seguridad', NULL, '36-44', 'Unisex', 110000.00, 'Cuero', 'Alta', 1),
(12, 3, 1, 'Camisa', 'General', 'Camisa institucional', NULL, 'S-XL', 'Unisex', 40000.00, 'Poliéster', 'Standard', 1),
(13, 4, 1, 'Chaqueta', 'ADSO', 'Chaqueta ADSO', NULL, 'S-XL', 'Unisex', 68000.00, 'Gabardina', 'Premium', 1),
(14, 4, 1, 'Bata', 'Salud', 'Bata Salud', NULL, 'S-XL', 'Unisex', 58000.00, 'Antifluido', 'Alta', 1),
(15, 4, 2, 'Overol', 'Mantenimiento', 'Overol Mantenimiento', NULL, 'S-XL', 'Unisex', 88000.00, 'Gabardina', 'Standard', 1),
(16, 4, 1, 'Camisa', 'General', 'Camisa institucional', NULL, 'S-XL', 'Unisex', 43000.00, 'Algodón', 'Alta', 1);

--
-- Disparadores `producto`
--
DELIMITER $$
CREATE TRIGGER `validar_precio_producto` BEFORE INSERT ON `producto` FOR EACH ROW BEGIN
  IF NEW.precio <= 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: El precio no puede ser menor o igual a cero.';
  END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `validar_precio_producto_upd` BEFORE UPDATE ON `producto` FOR EACH ROW BEGIN
  IF NEW.precio <= 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: El precio no puede ser menor o igual a cero.';
  END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reporte`
--

CREATE TABLE `reporte` (
  `id_reporte` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `tipo_reporte` varchar(100) NOT NULL,
  `fecha_generacion` datetime NOT NULL DEFAULT current_timestamp(),
  `formato` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuario`
--

CREATE TABLE `usuario` (
  `id_usuario` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `correo` varchar(100) NOT NULL,
  `contrasena` varchar(255) NOT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `rol` varchar(20) NOT NULL DEFAULT 'Cliente',
  `estado` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuario`
--

INSERT INTO `usuario` (`id_usuario`, `nombre`, `correo`, `contrasena`, `telefono`, `rol`, `estado`) VALUES
(1, 'Carlos Administrador', 'carlos@uniformate.com', '$2y$10$EGTHqBpkmz7kvfnL6SM3T.wxHZefBbjd25M.4P9oS0hodUwq.WCOO', '3101234567', 'Administrador', 1),
(2, 'Jhon Textiles', 'jhon@textilesjhon.com', '$2y$10$8ztxPkkWu/3qG3YywTFLDOAx9G5Aw3WGyRHJ/vwySBTp3TnS.iLU2', '3001110001', 'Empresa', 1),
(3, 'Ana Dotaciones', 'ana@dotacionessena.com', '$2y$10$EK8tiFdQhzoMGzEm5VWFL.nDZ9rH0B.0Uw5YPZMPQBXAVp2.zIyGG', '3001110002', 'Empresa', 1),
(4, 'Luis Gamarra', 'luis@gamarra.com', '$2y$10$gW0tEFGJUggvjgi9uAkGOeHwHOdtv/VkXPobnnEbCZVz71AStTN7C', '3001110003', 'Empresa', 1),
(5, 'Sofia Norte', 'sofia@uniformesnorte.com', '$2y$10$cmRPEYitOjFt.gDlSgJdhuxwidIc8U7w2HhxIBvScSDVjqCboLPs.', '3001110004', 'Empresa', 1),
(6, 'Laura Gómez', 'laura@misena.edu.co', '$2y$10$FZcJtYbhckMxFnJcJi4zEOZJAQPiewmgQdTA4HiS9kZ0ZLzflWhbi', '3112223344', 'Cliente', 1),
(7, 'Juan Pérez', 'juan@misena.edu.co', '$2y$10$mG8o8Xxf2zT7oCvebkIkFOOfvpNXLTk6t/q2oykoUU9sfrKXSQ8qi', '3112223345', 'Cliente', 1),
(8, 'María López', 'maria@misena.edu.co', '$2y$10$5yfcGNplRzLz/S6D0CtRE.vkgspFVpj1AA/h7jxupdlosrBdMYwl6', '3112223346', 'Cliente', 1);

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `calificacion`
--
ALTER TABLE `calificacion`
  ADD PRIMARY KEY (`id_calificacion`),
  ADD UNIQUE KEY `uq_usuario_empresa` (`id_usuario`,`id_empresa`),
  ADD KEY `calificacion_empresa` (`id_empresa`);

--
-- Indices de la tabla `categoria`
--
ALTER TABLE `categoria`
  ADD PRIMARY KEY (`id_categoria`),
  ADD UNIQUE KEY `nombre` (`nombre`);

--
-- Indices de la tabla `comparacion`
--
ALTER TABLE `comparacion`
  ADD PRIMARY KEY (`id_comparacion`),
  ADD KEY `comparacion_usuario` (`id_usuario`);

--
-- Indices de la tabla `detalle_comparacion`
--
ALTER TABLE `detalle_comparacion`
  ADD PRIMARY KEY (`id_detalle`),
  ADD KEY `fk_detalle_comparacion` (`id_comparacion`),
  ADD KEY `fk_detalle_producto` (`id_producto`);

--
-- Indices de la tabla `empresa`
--
ALTER TABLE `empresa`
  ADD PRIMARY KEY (`id_empresa`),
  ADD UNIQUE KEY `nit` (`nit`),
  ADD KEY `empresa_usuario` (`id_usuario`);

--
-- Indices de la tabla `historial_actividad`
--
ALTER TABLE `historial_actividad`
  ADD PRIMARY KEY (`id_historial`),
  ADD KEY `historial_usuario` (`id_usuario`);

--
-- Indices de la tabla `mensaje_contacto`
--
ALTER TABLE `mensaje_contacto`
  ADD PRIMARY KEY (`id_mensaje`);

--
-- Indices de la tabla `producto`
--
ALTER TABLE `producto`
  ADD PRIMARY KEY (`id_producto`),
  ADD UNIQUE KEY `uq_empresa_prenda_programa` (`id_empresa`,`prenda`,`programa`),
  ADD KEY `producto_categoria` (`id_categoria`);

--
-- Indices de la tabla `reporte`
--
ALTER TABLE `reporte`
  ADD PRIMARY KEY (`id_reporte`),
  ADD KEY `reporte_usuario` (`id_usuario`);

--
-- Indices de la tabla `usuario`
--
ALTER TABLE `usuario`
  ADD PRIMARY KEY (`id_usuario`),
  ADD UNIQUE KEY `correo` (`correo`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `calificacion`
--
ALTER TABLE `calificacion`
  MODIFY `id_calificacion` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `categoria`
--
ALTER TABLE `categoria`
  MODIFY `id_categoria` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `comparacion`
--
ALTER TABLE `comparacion`
  MODIFY `id_comparacion` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `detalle_comparacion`
--
ALTER TABLE `detalle_comparacion`
  MODIFY `id_detalle` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `empresa`
--
ALTER TABLE `empresa`
  MODIFY `id_empresa` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `historial_actividad`
--
ALTER TABLE `historial_actividad`
  MODIFY `id_historial` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `mensaje_contacto`
--
ALTER TABLE `mensaje_contacto`
  MODIFY `id_mensaje` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `producto`
--
ALTER TABLE `producto`
  MODIFY `id_producto` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT de la tabla `reporte`
--
ALTER TABLE `reporte`
  MODIFY `id_reporte` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `usuario`
--
ALTER TABLE `usuario`
  MODIFY `id_usuario` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `calificacion`
--
ALTER TABLE `calificacion`
  ADD CONSTRAINT `calificacion_empresa` FOREIGN KEY (`id_empresa`) REFERENCES `empresa` (`id_empresa`),
  ADD CONSTRAINT `calificacion_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`);

--
-- Filtros para la tabla `comparacion`
--
ALTER TABLE `comparacion`
  ADD CONSTRAINT `comparacion_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`);

--
-- Filtros para la tabla `detalle_comparacion`
--
ALTER TABLE `detalle_comparacion`
  ADD CONSTRAINT `fk_detalle_comparacion` FOREIGN KEY (`id_comparacion`) REFERENCES `comparacion` (`id_comparacion`),
  ADD CONSTRAINT `fk_detalle_producto` FOREIGN KEY (`id_producto`) REFERENCES `producto` (`id_producto`);

--
-- Filtros para la tabla `empresa`
--
ALTER TABLE `empresa`
  ADD CONSTRAINT `empresa_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`);

--
-- Filtros para la tabla `historial_actividad`
--
ALTER TABLE `historial_actividad`
  ADD CONSTRAINT `historial_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`);

--
-- Filtros para la tabla `producto`
--
ALTER TABLE `producto`
  ADD CONSTRAINT `producto_categoria` FOREIGN KEY (`id_categoria`) REFERENCES `categoria` (`id_categoria`),
  ADD CONSTRAINT `producto_empresa` FOREIGN KEY (`id_empresa`) REFERENCES `empresa` (`id_empresa`);

--
-- Filtros para la tabla `reporte`
--
ALTER TABLE `reporte`
  ADD CONSTRAINT `reporte_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
