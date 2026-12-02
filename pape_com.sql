-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Servidor: localhost
-- Tiempo de generación: 02-12-2026 a las 04:56:54
-- Versión del servidor: 8.0.46-0ubuntu0.24.04.5
-- Versión de PHP: 8.3.6

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `pape_com`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `detalle_pedidos`
--

CREATE TABLE `detalle_pedidos` (
  `id` int NOT NULL,
  `pedido_id` int NOT NULL,
  `producto_id` int NOT NULL DEFAULT '0',
  `nombre_producto` varchar(120) NOT NULL,
  `cantidad` int NOT NULL,
  `precio_unitario` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Volcado de datos para la tabla `detalle_pedidos`
--

INSERT INTO `detalle_pedidos` (`id`, `pedido_id`, `producto_id`, `nombre_producto`, `cantidad`, `precio_unitario`, `subtotal`) VALUES
(1, 1, 13, 'Libretas', 1, 25.00, 25.00);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pedidos`
--

CREATE TABLE `pedidos` (
  `id` int NOT NULL,
  `folio` varchar(30) NOT NULL,
  `usuario_id` int NOT NULL DEFAULT '0',
  `usuario` varchar(100) NOT NULL,
  `direccion` text NOT NULL,
  `metodo_pago` varchar(60) NOT NULL,
  `total_piezas` int NOT NULL,
  `total` decimal(10,2) NOT NULL,
  `fecha_compra` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Volcado de datos para la tabla `pedidos`
--

INSERT INTO `pedidos` (`id`, `folio`, `usuario_id`, `usuario`, `direccion`, `metodo_pago`, `total_piezas`, `total`, `fecha_compra`) VALUES
(1, 'PAPE-20261202-3328', 1, 'pol', 'calle lis 34', 'Transferencia bancaria', 1, 25.00, '2026-12-02 04:48:59');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `productos`
--

CREATE TABLE `productos` (
  `id` int UNSIGNED NOT NULL,
  `nombre` varchar(255) COLLATE utf8mb4_spanish2_ci NOT NULL,
  `descript` text COLLATE utf8mb4_spanish2_ci NOT NULL,
  `precio` decimal(10,2) UNSIGNED NOT NULL,
  `imagen` varchar(255) COLLATE utf8mb4_spanish2_ci NOT NULL,
  `categoria` enum('utiles','arte','oficina','cuadernos') COLLATE utf8mb4_spanish2_ci NOT NULL,
  `destacado` tinyint(1) NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish2_ci;

--
-- Volcado de datos para la tabla `productos`
--

INSERT INTO `productos` (`id`, `nombre`, `descript`, `precio`, `imagen`, `categoria`, `destacado`) VALUES
(1, 'Lápices', 'Lápices de grafito HB de trazo uniforme, madera resistente y fáciles de sacar punta para uso escolar diario.', 10.00, 'imagenes/producto_01.jpg', 'utiles', 1),
(2, 'Plumas', 'Plumas de tinta suave y secado rápido con punta mediana para escritura cómoda sin manchas.', 12.00, 'imagenes/producto_02.jpg', 'utiles', 1),
(3, 'Colores', 'Estuche de lápices de colores con minas resistentes y pigmentos intensos para dibujar e ilustrar.', 193.00, 'imagenes/producto_03.jpg', 'utiles', 1),
(4, 'Borradores', 'Borrador suave de migajón que elimina trazos de grafito con limpieza sin maltratar ni manchar el papel.', 5.00, 'imagenes/producto_04.jpg', 'utiles', 1),
(5, 'Sacapuntas', 'Sacapuntas metálico compacto con navaja de acero afilada para lápices estándar.', 3.50, 'imagenes/producto_05.jpg', 'utiles', 1),
(6, 'Portaminas', 'Portaminas ergonómico con mecanismo de avance preciso y borrador integrado para trazos finos.', 20.00, 'imagenes/producto_06.jpg', 'utiles', 0),
(7, 'Correctores', 'Corrector de cobertura uniforme y secado rápido ideal para corregir apuntes y documentos.', 25.00, 'imagenes/producto_07.jpg', 'utiles', 0),
(8, 'Marcatextos', 'Marcatextos con punta biselada de tinta brillante que no traspasa la mayoría de las hojas.', 10.00, 'imagenes/producto_08.jpg', 'utiles', 0),
(9, 'Reglas', 'Regla graduada de 30 cm con escala clara en centímetros y milímetros para trazos precisos.', 20.00, 'imagenes/producto_09.jpg', 'utiles', 0),
(10, 'Juego de geometría', 'Juego completo con regla, escuadras, transportador y compás para matemáticas y dibujo técnico.', 45.00, 'imagenes/producto_10.jpg', 'utiles', 0),
(11, 'Cuadernos profesionales', 'Cuaderno profesional de 100 hojas de papel bond resistente con espiral metálico doble.', 35.00, 'imagenes/producto_11.jpg', 'cuadernos', 0),
(12, 'Cuadernos de espiral', 'Cuaderno práctico con pasta semirrígida y arillo continuo para abrirlo completamente al escribir.', 40.00, 'imagenes/producto_12.jpg', 'cuadernos', 0),
(13, 'Libretas', 'Libreta versátil de formato práctico para tomar notas rápidas, listas y apuntes diarios.', 25.00, 'imagenes/producto_13.jpg', 'cuadernos', 0),
(14, 'Agendas', 'Agenda organizadora con secciones de planificación para tareas, fechas de entrega y pendientes.', 50.00, 'imagenes/producto_14.jpg', 'cuadernos', 0),
(15, 'Bloc de notas', 'Bloc de hojas desprendibles ideal para recordatorios, borradores y notas de escritorio.', 10.00, 'imagenes/producto_15.jpg', 'cuadernos', 0),
(16, 'Hojas blancas', 'Paquete de hojas blancas tamaño carta de alta blancura para impresión, tareas y trabajos escolares.', 40.00, 'imagenes/producto_16.jpg', 'cuadernos', 0),
(17, 'Hojas de colores', 'Paquete de hojas en tonos surtidos ideales para separadores, portadas y proyectos creativos.', 35.00, 'imagenes/producto_17.jpg', 'cuadernos', 0),
(18, 'Cuaderno de dibujo', 'Cuaderno de hojas gruesas blancas diseñado para bocetos a lápiz, color o carboncillo.', 45.00, 'imagenes/producto_18.jpg', 'cuadernos', 0),
(19, 'Libretas pequeñas', 'Libreta de bolsillo ligera y compacta para llevar siempre contigo a cualquier clase.', 20.00, 'imagenes/producto_19.jpg', 'cuadernos', 0),
(20, 'Cuaderno de pasta dura', 'Cuaderno con cubierta rígida de alta durabilidad para proteger tus apuntes todo el semestre.', 60.00, 'imagenes/producto_20.jpg', 'cuadernos', 0),
(21, 'Pinturas', 'Set de pinturas acrílicas de colores vivos con excelente cobertura sobre papel, cartón y madera.', 100.00, 'imagenes/producto_21.jpg', 'arte', 0),
(22, 'Pinceles', 'Pincel de cerdas suaves y mango cómodo para detalles finos y rellenos en proyectos escolares.', 5.00, 'imagenes/producto_22.jpg', 'arte', 0),
(23, 'Cartulinas', 'Cartulina gruesa de superficie lisa ideal para exposiciones, láminas, maquetas y carteles.', 7.00, 'imagenes/producto_23.jpg', 'arte', 0),
(24, 'Foami', 'Hoja de foami flexible y fácil de recortar o pegar para todo tipo de manualidades escolares.', 4.00, 'imagenes/producto_24.jpg', 'arte', 0),
(25, 'Pegamentos', 'Pegamento escolar de secado limpio y alta adherencia para papel, cartulina y cartón.', 20.00, 'imagenes/producto_25.jpg', 'arte', 0),
(26, 'Acuarelas', 'Estuche de acuarelas en pastilla con colores mezclables e incluye pincel aplicador.', 30.00, 'imagenes/producto_26.jpg', 'arte', 0),
(27, 'Crayones', 'Caja de crayones de cera resistente con trazos suaves y colores brillantes.', 35.00, 'imagenes/producto_27.jpg', 'arte', 0),
(28, 'Plumones', 'Set de plumones de tinta lavable a base de agua con punta resistente para colorear y rotular.', 155.00, 'imagenes/producto_28.jpg', 'arte', 0),
(29, 'Plastilina', 'Barra de plastilina suave y moldeable que no se reseca fácilmente para maquetas y figuras.', 15.00, 'imagenes/producto_29.jpg', 'arte', 0),
(30, 'Papel Craft', 'Pliego de papel craft resistente en tono natural para envolver, forrar y realizar proyectos de arte.', 8.00, 'imagenes/producto_30.jpg', 'arte', 0),
(31, 'Carpetas', 'Carpeta resistente con broche para archivar y proteger documentos y trabajos entregables.', 15.00, 'imagenes/producto_31.jpg', 'oficina', 0),
(32, 'Folders', 'Folder tamaño carta con pestaña rotulable para organizar entregas, apuntes y expedientes.', 2.50, 'imagenes/producto_32.jpg', 'oficina', 0),
(33, 'Clips', 'Caja de clips metálicos estándar para sujetar hojas sin perforarlas ni maltratarlas.', 10.00, 'imagenes/producto_33.jpg', 'oficina', 0),
(34, 'Grapas', 'Caja de grapas metálicas estándar compatibles con engrapadoras de escritorio.', 14.00, 'imagenes/producto_34.jpg', 'oficina', 0),
(35, 'Marcadores', 'Marcadores permanentes de trazo firme para etiquetar carpetas, cajas y material de oficina.', 30.00, 'imagenes/producto_35.jpg', 'oficina', 0),
(36, 'Cinta adhesiva', 'Rollo de cinta adhesiva transparente de buena sujeción para escritorio y empaque ligero.', 10.00, 'imagenes/producto_36.jpg', 'oficina', 0),
(37, 'Tijeras', 'Tijeras con hojas de acero inoxidable y mango ergonómico para cortes limpios en papel y cartulina.', 16.00, 'imagenes/producto_37.jpg', 'oficina', 0),
(38, 'Separadores', 'Juego de separadores con pestañas para clasificar materias y secciones en carpetas de argollas.', 30.00, 'imagenes/producto_38.jpg', 'oficina', 0),
(39, 'Notas adhesivas', 'Bloque de notas autoadhesivas reposicionables para marcar páginas y escribir recordatorios.', 20.00, 'imagenes/producto_39.jpg', 'oficina', 0),
(40, 'Quita grapas', 'Quita grapas metálico con agarre cómodo para retirar grapas sin romper las hojas.', 35.00, 'imagenes/producto_40.jpg', 'oficina', 0);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int UNSIGNED NOT NULL,
  `usuario` varchar(100) COLLATE utf8mb4_spanish2_ci NOT NULL,
  `contra` varchar(255) COLLATE utf8mb4_spanish2_ci NOT NULL,
  `rol` enum('cliente','admin') COLLATE utf8mb4_spanish2_ci NOT NULL DEFAULT 'cliente',
  `creado_en` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish2_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `usuario`, `contra`, `rol`, `creado_en`) VALUES
(1, 'pol', '$2y$10$ssPQw.SUPQRWu5bGPf7OWOTIkMu2kLlBsAR7fT6HtheevsPYtOS.a', 'admin', '2026-11-29 00:44:36'),
(3, 'kim', '$2y$10$bQ7lnq0CxHXzYrhBXRzIFeEmOjy.clnnHK2eQ4VP9v2of6Keg.8Ty', 'cliente', '2026-11-29 01:04:46');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `detalle_pedidos`
--
ALTER TABLE `detalle_pedidos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_pedido_id` (`pedido_id`);

--
-- Indices de la tabla `pedidos`
--
ALTER TABLE `pedidos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `folio` (`folio`);

--
-- Indices de la tabla `productos`
--
ALTER TABLE `productos`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `usuario` (`usuario`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `detalle_pedidos`
--
ALTER TABLE `detalle_pedidos`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `pedidos`
--
ALTER TABLE `pedidos`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `productos`
--
ALTER TABLE `productos`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
