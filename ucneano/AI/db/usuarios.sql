-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 08-12-2025 a las 07:58:08
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `ucneano`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `usuarioId` int(11) NOT NULL,
  `nombre` text NOT NULL,
  `apellido` text NOT NULL,
  `sexo` text DEFAULT NULL,
  `correo` text DEFAULT NULL,
  `contrasena` text NOT NULL,
  `rolId` int(11) DEFAULT NULL,
  `departamentoId` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`usuarioId`, `nombre`, `apellido`, `sexo`, `correo`, `contrasena`, `rolId`, `departamentoId`) VALUES
(1, 'Claudio', 'Merejo', 'M', 'carlos.martinez@ucne.edu.do', 'pass123', 3, 1),
(2, 'Yudelka', 'Gomez', 'F', 'ana.gomez@ucne.edu.do', 'pass123', 2, 2),
(3, 'Luis', 'Fernandez', 'M', 'luis.fernandez@ucne.edu.do', 'pass123', 2, 1),
(4, 'Maria', 'Lopez', 'F', 'maria.lopez@ucne.edu.do', 'pass123', 2, 3),
(5, 'Pedro', 'Santos', 'M', 'pedro.santos@ucne.edu.do', 'pass123', 3, 1),
(6, 'Yudelka', 'Ramirez', 'F', 'lucia.ramirez@ucne.edu.do', 'pass123', 3, 3),
(7, 'Jorge', 'Pereira', 'M', 'jorge.pereira@ucne.edu.do', 'pass123', 4, 1),
(8, 'Yudelka', 'Diaz', 'F', 'sofia.diaz@ucne.edu.do', 'pass123', 4, 2),
(9, 'Miguel', 'Torres', 'M', 'miguel.torres@ucne.edu.do', 'pass123', 4, 3),
(10, 'Carla', 'Vega', 'F', 'carla.vega@ucne.edu.do', 'pass123', 5, 1),
(11, 'David', 'Mendez', 'M', 'david.mendez@ucne.edu.do', 'pass123', 2, 1),
(12, 'Elena', 'Rojas', 'F', 'elena.rojas@ucne.edu.do', 'pass123', 2, 1),
(13, 'Victor', 'Almonte', 'M', 'victor.almonte@ucne.edu.do', 'pass123', 2, 2),
(14, 'Patricia', 'Santos', 'F', 'patricia.santos@ucne.edu.do', 'pass123', 2, 2),
(15, 'Felipe', 'Castillo', 'M', 'felipe.castillo@ucne.edu.do', 'pass123', 2, 3),
(16, 'Monica', 'Perez', 'F', 'monica.perez@ucne.edu.do', 'pass123', 2, 3),
(17, 'Andres', 'Gutierrez', 'M', 'andres.gutierrez@ucne.edu.do', 'pass123', 5, 1),
(18, 'Isabella', 'Morales', 'F', 'isabella.morales@ucne.edu.do', 'pass123', 5, 2),
(19, 'Roberto', 'Jimenez', 'M', 'roberto.jimenez@ucne.edu.do', 'pass123', 5, 3),
(20, 'Carolina', 'Fernandez', 'F', 'carolina.fernandez@ucne.edu.do', 'pass123', 2, 1);

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`usuarioId`),
  ADD UNIQUE KEY `correo` (`correo`) USING HASH,
  ADD KEY `rolId` (`rolId`),
  ADD KEY `departamentoId` (`departamentoId`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `usuarioId` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD CONSTRAINT `usuarios_ibfk_1` FOREIGN KEY (`rolId`) REFERENCES `roles` (`rolId`),
  ADD CONSTRAINT `usuarios_ibfk_2` FOREIGN KEY (`departamentoId`) REFERENCES `departamentos` (`departamentoId`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
