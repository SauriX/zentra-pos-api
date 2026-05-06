-- ============================================================
-- KGB POS - Modern clean database schema
-- Database: zentra_pos
-- Purpose: New normalized restaurant POS schema designed from scratch.
-- Legacy dump used only as business reference, not as structural source.
-- ============================================================

CREATE DATABASE IF NOT EXISTS `zentra_pos`
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE `zentra_pos`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================
-- Core catalog
-- ============================================================

CREATE TABLE IF NOT EXISTS `categorias` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `area_preparacion` enum('general', 'cocina', 'bar') NOT NULL DEFAULT 'general',
  `usa_impresora_default` tinyint(1) NOT NULL DEFAULT 1,
  `impresora_nombre` varchar(120) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_categorias_nombre` (`nombre`),
  KEY `idx_categorias_activo` (`activo`),
  KEY `idx_categorias_area_preparacion` (`area_preparacion`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @categorias_area_exists := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'categorias'
    AND COLUMN_NAME = 'area_preparacion'
);

SET @categorias_area_sql := IF(
  @categorias_area_exists = 0,
  "ALTER TABLE `categorias` ADD COLUMN `area_preparacion` enum('general', 'cocina', 'bar') NOT NULL DEFAULT 'general' AFTER `nombre`",
  'SELECT 1'
);

PREPARE stmt_categorias_area FROM @categorias_area_sql;
EXECUTE stmt_categorias_area;
DEALLOCATE PREPARE stmt_categorias_area;

SET @categorias_usa_impresora_default_exists := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'categorias'
    AND COLUMN_NAME = 'usa_impresora_default'
);

SET @categorias_usa_impresora_default_sql := IF(
  @categorias_usa_impresora_default_exists = 0,
  "ALTER TABLE `categorias` ADD COLUMN `usa_impresora_default` tinyint(1) NOT NULL DEFAULT 1 AFTER `area_preparacion`",
  'SELECT 1'
);

PREPARE stmt_categorias_usa_impresora_default FROM @categorias_usa_impresora_default_sql;
EXECUTE stmt_categorias_usa_impresora_default;
DEALLOCATE PREPARE stmt_categorias_usa_impresora_default;

SET @categorias_impresora_nombre_exists := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'categorias'
    AND COLUMN_NAME = 'impresora_nombre'
);

SET @categorias_impresora_nombre_sql := IF(
  @categorias_impresora_nombre_exists = 0,
  "ALTER TABLE `categorias` ADD COLUMN `impresora_nombre` varchar(120) DEFAULT NULL AFTER `usa_impresora_default`",
  'SELECT 1'
);

PREPARE stmt_categorias_impresora_nombre FROM @categorias_impresora_nombre_sql;
EXECUTE stmt_categorias_impresora_nombre;
DEALLOCATE PREPARE stmt_categorias_impresora_nombre;

CREATE TABLE IF NOT EXISTS `impresion_config` (
  `id` tinyint unsigned NOT NULL DEFAULT 1,
  `usar_impresora_unica` tinyint(1) NOT NULL DEFAULT 0,
  `impresora_unica` varchar(120) DEFAULT NULL,
  `impresora_pagos` varchar(120) DEFAULT NULL,
  `impresora_comanda_general` varchar(120) DEFAULT NULL,
  `impresora_comanda_cocina` varchar(120) DEFAULT NULL,
  `impresora_comanda_bar` varchar(120) DEFAULT NULL,
  `impresora_cortes` varchar(120) DEFAULT NULL,
  `establecimiento` varchar(150) DEFAULT NULL,
  `sucursal` varchar(80) DEFAULT NULL,
  `direccion` varchar(255) DEFAULT NULL,
  `telefono` varchar(30) DEFAULT NULL,
  `celular` varchar(30) DEFAULT NULL,
  `rfc` varchar(20) DEFAULT NULL,
  `ticket_texto_encabezado` varchar(255) DEFAULT NULL,
  `ticket_texto_pie` varchar(255) DEFAULT NULL,
  `ticket_encabezados_json` text DEFAULT NULL,
  `ticket_pies_json` text DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `impresion_config` (`id`)
VALUES (1)
ON DUPLICATE KEY UPDATE `id` = VALUES(`id`);

SET @imp_cfg_ticket_encabezados_json_exists := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'impresion_config'
    AND COLUMN_NAME = 'ticket_encabezados_json'
);

SET @imp_cfg_ticket_encabezados_json_sql := IF(
  @imp_cfg_ticket_encabezados_json_exists = 0,
  "ALTER TABLE `impresion_config` ADD COLUMN `ticket_encabezados_json` text DEFAULT NULL AFTER `ticket_texto_pie`",
  'SELECT 1'
);

PREPARE stmt_imp_cfg_ticket_encabezados_json FROM @imp_cfg_ticket_encabezados_json_sql;
EXECUTE stmt_imp_cfg_ticket_encabezados_json;
DEALLOCATE PREPARE stmt_imp_cfg_ticket_encabezados_json;

SET @imp_cfg_ticket_pies_json_exists := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'impresion_config'
    AND COLUMN_NAME = 'ticket_pies_json'
);

SET @imp_cfg_ticket_pies_json_sql := IF(
  @imp_cfg_ticket_pies_json_exists = 0,
  "ALTER TABLE `impresion_config` ADD COLUMN `ticket_pies_json` text DEFAULT NULL AFTER `ticket_encabezados_json`",
  'SELECT 1'
);

PREPARE stmt_imp_cfg_ticket_pies_json FROM @imp_cfg_ticket_pies_json_sql;
EXECUTE stmt_imp_cfg_ticket_pies_json;
DEALLOCATE PREPARE stmt_imp_cfg_ticket_pies_json;

SET @imp_cfg_establecimiento_exists := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'impresion_config'
    AND COLUMN_NAME = 'establecimiento'
);

SET @imp_cfg_establecimiento_sql := IF(
  @imp_cfg_establecimiento_exists = 0,
  "ALTER TABLE `impresion_config` ADD COLUMN `establecimiento` varchar(150) DEFAULT NULL AFTER `impresora_cortes`",
  'SELECT 1'
);

PREPARE stmt_imp_cfg_establecimiento FROM @imp_cfg_establecimiento_sql;
EXECUTE stmt_imp_cfg_establecimiento;
DEALLOCATE PREPARE stmt_imp_cfg_establecimiento;

SET @imp_cfg_sucursal_exists := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'impresion_config'
    AND COLUMN_NAME = 'sucursal'
);

SET @imp_cfg_sucursal_sql := IF(
  @imp_cfg_sucursal_exists = 0,
  "ALTER TABLE `impresion_config` ADD COLUMN `sucursal` varchar(80) DEFAULT NULL AFTER `establecimiento`",
  'SELECT 1'
);

PREPARE stmt_imp_cfg_sucursal FROM @imp_cfg_sucursal_sql;
EXECUTE stmt_imp_cfg_sucursal;
DEALLOCATE PREPARE stmt_imp_cfg_sucursal;

SET @imp_cfg_direccion_exists := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'impresion_config'
    AND COLUMN_NAME = 'direccion'
);

SET @imp_cfg_direccion_sql := IF(
  @imp_cfg_direccion_exists = 0,
  "ALTER TABLE `impresion_config` ADD COLUMN `direccion` varchar(255) DEFAULT NULL AFTER `sucursal`",
  'SELECT 1'
);

PREPARE stmt_imp_cfg_direccion FROM @imp_cfg_direccion_sql;
EXECUTE stmt_imp_cfg_direccion;
DEALLOCATE PREPARE stmt_imp_cfg_direccion;

SET @imp_cfg_telefono_exists := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'impresion_config'
    AND COLUMN_NAME = 'telefono'
);

SET @imp_cfg_telefono_sql := IF(
  @imp_cfg_telefono_exists = 0,
  "ALTER TABLE `impresion_config` ADD COLUMN `telefono` varchar(30) DEFAULT NULL AFTER `direccion`",
  'SELECT 1'
);

PREPARE stmt_imp_cfg_telefono FROM @imp_cfg_telefono_sql;
EXECUTE stmt_imp_cfg_telefono;
DEALLOCATE PREPARE stmt_imp_cfg_telefono;

SET @imp_cfg_celular_exists := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'impresion_config'
    AND COLUMN_NAME = 'celular'
);

SET @imp_cfg_celular_sql := IF(
  @imp_cfg_celular_exists = 0,
  "ALTER TABLE `impresion_config` ADD COLUMN `celular` varchar(30) DEFAULT NULL AFTER `telefono`",
  'SELECT 1'
);

PREPARE stmt_imp_cfg_celular FROM @imp_cfg_celular_sql;
EXECUTE stmt_imp_cfg_celular;
DEALLOCATE PREPARE stmt_imp_cfg_celular;

SET @imp_cfg_rfc_exists := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'impresion_config'
    AND COLUMN_NAME = 'rfc'
);

SET @imp_cfg_rfc_sql := IF(
  @imp_cfg_rfc_exists = 0,
  "ALTER TABLE `impresion_config` ADD COLUMN `rfc` varchar(20) DEFAULT NULL AFTER `celular`",
  'SELECT 1'
);

PREPARE stmt_imp_cfg_rfc FROM @imp_cfg_rfc_sql;
EXECUTE stmt_imp_cfg_rfc;
DEALLOCATE PREPARE stmt_imp_cfg_rfc;

CREATE TABLE IF NOT EXISTS `productos` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `categoria_id` bigint unsigned NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `precio` decimal(12,2) NOT NULL,
  `tipo` enum('producto', 'extra', 'sin', 'paquete') NOT NULL DEFAULT 'producto',
  `inventariable` tinyint(1) NOT NULL DEFAULT 0,
  `unidad_stock` varchar(30) DEFAULT NULL,
  `stock_actual` decimal(14,3) NOT NULL DEFAULT 0.000,
  `stock_minimo` decimal(14,3) NOT NULL DEFAULT 0.000,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_productos_categoria_nombre` (`categoria_id`, `nombre`),
  KEY `idx_productos_categoria_id` (`categoria_id`),
  KEY `idx_productos_inventariable` (`inventariable`),
  KEY `idx_productos_activo` (`activo`),
  CONSTRAINT `fk_productos_categoria`
    FOREIGN KEY (`categoria_id`) REFERENCES `categorias` (`id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT `chk_productos_precio_no_negativo`
    CHECK (`precio` >= 0),
  CONSTRAINT `chk_productos_stock_actual_no_negativo`
    CHECK (`stock_actual` >= 0),
  CONSTRAINT `chk_productos_stock_minimo_no_negativo`
    CHECK (`stock_minimo` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @producto_tipo_exists := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'productos'
    AND COLUMN_NAME = 'tipo'
);

SET @producto_tipo_sql := IF(
  @producto_tipo_exists = 0,
  "ALTER TABLE `productos` ADD COLUMN `tipo` enum('producto', 'extra', 'sin', 'paquete') NOT NULL DEFAULT 'producto' AFTER `precio`",
  'SELECT 1'
);

PREPARE stmt_producto_tipo FROM @producto_tipo_sql;
EXECUTE stmt_producto_tipo;
DEALLOCATE PREPARE stmt_producto_tipo;

SET @producto_inventariable_exists := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'productos'
    AND COLUMN_NAME = 'inventariable'
);

SET @producto_inventariable_sql := IF(
  @producto_inventariable_exists = 0,
  "ALTER TABLE `productos` ADD COLUMN `inventariable` tinyint(1) NOT NULL DEFAULT 0 AFTER `tipo`",
  'SELECT 1'
);

PREPARE stmt_producto_inventariable FROM @producto_inventariable_sql;
EXECUTE stmt_producto_inventariable;
DEALLOCATE PREPARE stmt_producto_inventariable;

SET @producto_unidad_stock_exists := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'productos'
    AND COLUMN_NAME = 'unidad_stock'
);

SET @producto_unidad_stock_sql := IF(
  @producto_unidad_stock_exists = 0,
  "ALTER TABLE `productos` ADD COLUMN `unidad_stock` varchar(30) DEFAULT NULL AFTER `inventariable`",
  'SELECT 1'
);

PREPARE stmt_producto_unidad_stock FROM @producto_unidad_stock_sql;
EXECUTE stmt_producto_unidad_stock;
DEALLOCATE PREPARE stmt_producto_unidad_stock;

SET @producto_stock_actual_exists := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'productos'
    AND COLUMN_NAME = 'stock_actual'
);

SET @producto_stock_actual_sql := IF(
  @producto_stock_actual_exists = 0,
  "ALTER TABLE `productos` ADD COLUMN `stock_actual` decimal(14,3) NOT NULL DEFAULT 0.000 AFTER `unidad_stock`",
  'SELECT 1'
);

PREPARE stmt_producto_stock_actual FROM @producto_stock_actual_sql;
EXECUTE stmt_producto_stock_actual;
DEALLOCATE PREPARE stmt_producto_stock_actual;

SET @producto_stock_minimo_exists := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'productos'
    AND COLUMN_NAME = 'stock_minimo'
);

SET @producto_stock_minimo_sql := IF(
  @producto_stock_minimo_exists = 0,
  "ALTER TABLE `productos` ADD COLUMN `stock_minimo` decimal(14,3) NOT NULL DEFAULT 0.000 AFTER `stock_actual`",
  'SELECT 1'
);

PREPARE stmt_producto_stock_minimo FROM @producto_stock_minimo_sql;
EXECUTE stmt_producto_stock_minimo;
DEALLOCATE PREPARE stmt_producto_stock_minimo;

CREATE TABLE IF NOT EXISTS `producto_paquetes` (
  `producto_paquete_id` bigint unsigned NOT NULL,
  `producto_componente_id` bigint unsigned NOT NULL,
  `cantidad` decimal(12,3) NOT NULL DEFAULT 1.000,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`producto_paquete_id`, `producto_componente_id`),
  KEY `idx_producto_paquetes_componente` (`producto_componente_id`),
  CONSTRAINT `fk_producto_paquetes_paquete`
    FOREIGN KEY (`producto_paquete_id`) REFERENCES `productos` (`id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,
  CONSTRAINT `fk_producto_paquetes_componente`
    FOREIGN KEY (`producto_componente_id`) REFERENCES `productos` (`id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT `chk_producto_paquetes_cantidad_positiva`
    CHECK (`cantidad` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `producto_imagenes` (
  `producto_id` bigint unsigned NOT NULL,
  `mime_type` varchar(50) NOT NULL,
  `filename` varchar(255) DEFAULT NULL,
  `size_bytes` int unsigned NOT NULL,
  `data` longblob NOT NULL,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`producto_id`),
  CONSTRAINT `fk_producto_imagenes_producto`
    FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Users, roles and permissions
-- ============================================================

CREATE TABLE IF NOT EXISTS `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(120) NOT NULL,
  `username` varchar(60) NOT NULL,
  `password` varchar(255) NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `ultimo_acceso_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_users_username` (`username`),
  KEY `idx_users_activo` (`activo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `roles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(60) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_roles_nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `permissions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(100) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_permissions_key` (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_roles` (
  `user_id` bigint unsigned NOT NULL,
  `role_id` bigint unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`, `role_id`),
  KEY `idx_user_roles_role_id` (`role_id`),
  CONSTRAINT `fk_user_roles_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,
  CONSTRAINT `fk_user_roles_role`
    FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `role_permissions` (
  `role_id` bigint unsigned NOT NULL,
  `permission_id` bigint unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`role_id`, `permission_id`),
  KEY `idx_role_permissions_permission_id` (`permission_id`),
  CONSTRAINT `fk_role_permissions_role`
    FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,
  CONSTRAINT `fk_role_permissions_permission`
    FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Customers
-- ============================================================

CREATE TABLE IF NOT EXISTS `clientes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(150) NOT NULL,
  `telefono` varchar(30) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `direccion` varchar(255) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_clientes_nombre` (`nombre`),
  KEY `idx_clientes_telefono` (`telefono`),
  KEY `idx_clientes_activo` (`activo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cliente_direcciones` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `cliente_id` bigint unsigned NOT NULL,
  `alias` varchar(80) DEFAULT NULL,
  `telefono` varchar(30) DEFAULT NULL,
  `direccion` varchar(255) NOT NULL,
  `referencias` varchar(255) DEFAULT NULL,
  `principal` tinyint(1) NOT NULL DEFAULT 0,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cliente_direcciones_cliente_id` (`cliente_id`),
  KEY `idx_cliente_direcciones_telefono` (`telefono`),
  KEY `idx_cliente_direcciones_principal` (`principal`),
  CONSTRAINT `fk_cliente_direcciones_cliente`
    FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `mesas` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `codigo` varchar(30) NOT NULL,
  `descripcion` varchar(120) DEFAULT NULL,
  `estado` enum('abierta', 'cerrada', 'pagada') NOT NULL DEFAULT 'cerrada',
  `venta_abierta_id` bigint unsigned DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_mesas_codigo` (`codigo`),
  KEY `idx_mesas_estado` (`estado`),
  KEY `idx_mesas_activo` (`activo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @mesas_estado_esquema_viejo := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'mesas'
    AND COLUMN_NAME = 'estado'
    AND COLUMN_TYPE LIKE "%libre%"
);

SET @mesas_expand_enum_sql := IF(
  @mesas_estado_esquema_viejo > 0,
  "ALTER TABLE `mesas` MODIFY COLUMN `estado` enum('libre', 'ocupada', 'inhabilitada', 'abierta', 'cerrada', 'pagada') NOT NULL DEFAULT 'cerrada'",
  'SELECT 1'
);

PREPARE stmt_mesas_expand_enum FROM @mesas_expand_enum_sql;
EXECUTE stmt_mesas_expand_enum;
DEALLOCATE PREPARE stmt_mesas_expand_enum;

SET @mesas_convert_ocupada_sql := IF(
  @mesas_estado_esquema_viejo > 0,
  "UPDATE mesas SET estado = 'abierta' WHERE estado = 'ocupada'",
  'SELECT 1'
);

PREPARE stmt_mesas_convert_ocupada FROM @mesas_convert_ocupada_sql;
EXECUTE stmt_mesas_convert_ocupada;
DEALLOCATE PREPARE stmt_mesas_convert_ocupada;

SET @mesas_convert_cerrada_sql := IF(
  @mesas_estado_esquema_viejo > 0,
  "UPDATE mesas SET estado = 'cerrada' WHERE estado IN ('libre', 'inhabilitada')",
  'SELECT 1'
);

PREPARE stmt_mesas_convert_cerrada FROM @mesas_convert_cerrada_sql;
EXECUTE stmt_mesas_convert_cerrada;
DEALLOCATE PREPARE stmt_mesas_convert_cerrada;

SET @mesas_estado_sql := IF(
  @mesas_estado_esquema_viejo > 0,
  "ALTER TABLE `mesas` MODIFY COLUMN `estado` enum('abierta', 'cerrada', 'pagada') NOT NULL DEFAULT 'cerrada'",
  'SELECT 1'
);

PREPARE stmt_mesas_estado FROM @mesas_estado_sql;
EXECUTE stmt_mesas_estado;
DEALLOCATE PREPARE stmt_mesas_estado;

INSERT INTO mesas (codigo, descripcion, estado, activo)
VALUES ('BARRA', 'Barra principal', 'cerrada', 1)
ON DUPLICATE KEY UPDATE activo = 1;

-- ============================================================
-- Sales
-- ============================================================

CREATE TABLE IF NOT EXISTS `ventas` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `usuario_id` bigint unsigned NOT NULL,
  `cliente_id` bigint unsigned DEFAULT NULL,
  `origen` enum('barra', 'mesa', 'domicilio') NOT NULL DEFAULT 'barra',
  `mesa_codigo` varchar(30) NOT NULL DEFAULT 'BARRA',
  `direccion_entrega_id` bigint unsigned DEFAULT NULL,
  `observaciones` varchar(255) DEFAULT NULL,
  `fecha_hora` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `estado` enum('abierta', 'pagada', 'cancelada') NOT NULL DEFAULT 'abierta',
  `descuento_tipo` enum('ninguno', 'manual', 'cupon') NOT NULL DEFAULT 'ninguno',
  `descuento_id` bigint unsigned DEFAULT NULL,
  `cupon_id` bigint unsigned DEFAULT NULL,
  `descuento_descripcion` varchar(150) DEFAULT NULL,
  `descuento_monto` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ventas_usuario_id` (`usuario_id`),
  KEY `idx_ventas_cliente_id` (`cliente_id`),
  KEY `idx_ventas_origen` (`origen`),
  KEY `idx_ventas_mesa_codigo` (`mesa_codigo`),
  KEY `idx_ventas_direccion_entrega_id` (`direccion_entrega_id`),
  KEY `idx_ventas_fecha_hora` (`fecha_hora`),
  KEY `idx_ventas_estado` (`estado`),
  KEY `idx_ventas_estado_fecha` (`estado`, `fecha_hora`),
  CONSTRAINT `fk_ventas_usuario`
    FOREIGN KEY (`usuario_id`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT `fk_ventas_cliente`
    FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,
  CONSTRAINT `fk_ventas_direccion_entrega`
    FOREIGN KEY (`direccion_entrega_id`) REFERENCES `cliente_direcciones` (`id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,
  CONSTRAINT `chk_ventas_total_no_negativo`
    CHECK (`total` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @ventas_origen_exists := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'ventas'
    AND COLUMN_NAME = 'origen'
);

SET @ventas_origen_sql := IF(
  @ventas_origen_exists = 0,
  "ALTER TABLE `ventas` ADD COLUMN `origen` enum('barra', 'mesa', 'domicilio') NOT NULL DEFAULT 'barra' AFTER `cliente_id`",
  'SELECT 1'
);

PREPARE stmt_ventas_origen FROM @ventas_origen_sql;
EXECUTE stmt_ventas_origen;
DEALLOCATE PREPARE stmt_ventas_origen;

SET @ventas_mesa_codigo_exists := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'ventas'
    AND COLUMN_NAME = 'mesa_codigo'
);

SET @ventas_mesa_codigo_sql := IF(
  @ventas_mesa_codigo_exists = 0,
  "ALTER TABLE `ventas` ADD COLUMN `mesa_codigo` varchar(30) NOT NULL DEFAULT 'BARRA' AFTER `origen`",
  'SELECT 1'
);

PREPARE stmt_ventas_mesa_codigo FROM @ventas_mesa_codigo_sql;
EXECUTE stmt_ventas_mesa_codigo;
DEALLOCATE PREPARE stmt_ventas_mesa_codigo;

SET @ventas_direccion_entrega_exists := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'ventas'
    AND COLUMN_NAME = 'direccion_entrega_id'
);

SET @ventas_direccion_entrega_sql := IF(
  @ventas_direccion_entrega_exists = 0,
  "ALTER TABLE `ventas` ADD COLUMN `direccion_entrega_id` bigint unsigned DEFAULT NULL AFTER `mesa_codigo`",
  'SELECT 1'
);

PREPARE stmt_ventas_direccion_entrega FROM @ventas_direccion_entrega_sql;
EXECUTE stmt_ventas_direccion_entrega;
DEALLOCATE PREPARE stmt_ventas_direccion_entrega;

SET @ventas_observaciones_exists := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'ventas'
    AND COLUMN_NAME = 'observaciones'
);

SET @ventas_observaciones_sql := IF(
  @ventas_observaciones_exists = 0,
  "ALTER TABLE `ventas` ADD COLUMN `observaciones` varchar(255) DEFAULT NULL AFTER `direccion_entrega_id`",
  'SELECT 1'
);

PREPARE stmt_ventas_observaciones FROM @ventas_observaciones_sql;
EXECUTE stmt_ventas_observaciones;
DEALLOCATE PREPARE stmt_ventas_observaciones;

SET @ventas_descuento_tipo_exists := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'ventas'
    AND COLUMN_NAME = 'descuento_tipo'
);

SET @ventas_descuento_tipo_sql := IF(
  @ventas_descuento_tipo_exists = 0,
  "ALTER TABLE `ventas` ADD COLUMN `descuento_tipo` enum('ninguno', 'manual', 'cupon') NOT NULL DEFAULT 'ninguno' AFTER `estado`",
  'SELECT 1'
);

PREPARE stmt_ventas_descuento_tipo FROM @ventas_descuento_tipo_sql;
EXECUTE stmt_ventas_descuento_tipo;
DEALLOCATE PREPARE stmt_ventas_descuento_tipo;

SET @ventas_descuento_id_exists := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'ventas'
    AND COLUMN_NAME = 'descuento_id'
);

SET @ventas_descuento_id_sql := IF(
  @ventas_descuento_id_exists = 0,
  "ALTER TABLE `ventas` ADD COLUMN `descuento_id` bigint unsigned DEFAULT NULL AFTER `descuento_tipo`",
  'SELECT 1'
);

PREPARE stmt_ventas_descuento_id FROM @ventas_descuento_id_sql;
EXECUTE stmt_ventas_descuento_id;
DEALLOCATE PREPARE stmt_ventas_descuento_id;

SET @ventas_cupon_id_exists := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'ventas'
    AND COLUMN_NAME = 'cupon_id'
);

SET @ventas_cupon_id_sql := IF(
  @ventas_cupon_id_exists = 0,
  "ALTER TABLE `ventas` ADD COLUMN `cupon_id` bigint unsigned DEFAULT NULL AFTER `descuento_id`",
  'SELECT 1'
);

PREPARE stmt_ventas_cupon_id FROM @ventas_cupon_id_sql;
EXECUTE stmt_ventas_cupon_id;
DEALLOCATE PREPARE stmt_ventas_cupon_id;

SET @ventas_descuento_descripcion_exists := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'ventas'
    AND COLUMN_NAME = 'descuento_descripcion'
);

SET @ventas_descuento_descripcion_sql := IF(
  @ventas_descuento_descripcion_exists = 0,
  "ALTER TABLE `ventas` ADD COLUMN `descuento_descripcion` varchar(150) DEFAULT NULL AFTER `cupon_id`",
  'SELECT 1'
);

PREPARE stmt_ventas_descuento_descripcion FROM @ventas_descuento_descripcion_sql;
EXECUTE stmt_ventas_descuento_descripcion;
DEALLOCATE PREPARE stmt_ventas_descuento_descripcion;

SET @ventas_descuento_monto_exists := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'ventas'
    AND COLUMN_NAME = 'descuento_monto'
);

SET @ventas_descuento_monto_sql := IF(
  @ventas_descuento_monto_exists = 0,
  "ALTER TABLE `ventas` ADD COLUMN `descuento_monto` decimal(12,2) NOT NULL DEFAULT 0.00 AFTER `descuento_descripcion`",
  'SELECT 1'
);

PREPARE stmt_ventas_descuento_monto FROM @ventas_descuento_monto_sql;
EXECUTE stmt_ventas_descuento_monto;
DEALLOCATE PREPARE stmt_ventas_descuento_monto;

CREATE TABLE IF NOT EXISTS `ventas_cancelaciones` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `venta_id` bigint unsigned NOT NULL,
  `usuario_id` bigint unsigned NOT NULL,
  `motivo` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ventas_cancelaciones_venta_id` (`venta_id`),
  KEY `idx_ventas_cancelaciones_usuario_id` (`usuario_id`),
  KEY `idx_ventas_cancelaciones_created_at` (`created_at`),
  CONSTRAINT `fk_ventas_cancelaciones_venta`
    FOREIGN KEY (`venta_id`) REFERENCES `ventas` (`id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,
  CONSTRAINT `fk_ventas_cancelaciones_usuario`
    FOREIGN KEY (`usuario_id`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `descuentos_config` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(120) NOT NULL,
  `tipo` enum('porcentaje') NOT NULL,
  `valor` decimal(12,2) NOT NULL,
  `monto_maximo` decimal(12,2) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_descuentos_config_activo` (`activo`),
  CONSTRAINT `chk_descuentos_config_valor_positivo` CHECK (`valor` > 0),
  CONSTRAINT `chk_descuentos_config_monto_maximo_positivo` CHECK (`monto_maximo` IS NULL OR `monto_maximo` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @descuentos_tipo_expand_exists := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'descuentos_config'
    AND COLUMN_NAME = 'tipo'
    AND COLUMN_TYPE LIKE "%monto_fijo%"
);

SET @descuentos_tipo_expand_sql := IF(
  @descuentos_tipo_expand_exists > 0,
  "ALTER TABLE `descuentos_config` MODIFY COLUMN `tipo` enum('porcentaje') NOT NULL",
  'SELECT 1'
);

PREPARE stmt_descuentos_tipo_expand FROM @descuentos_tipo_expand_sql;
EXECUTE stmt_descuentos_tipo_expand;
DEALLOCATE PREPARE stmt_descuentos_tipo_expand;

CREATE TABLE IF NOT EXISTS `cupones` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `codigo` varchar(40) NOT NULL,
  `descripcion` varchar(150) DEFAULT NULL,
  `tipo` enum('porcentaje', 'monto_fijo', 'producto_gratis') NOT NULL,
  `valor` decimal(12,2) NOT NULL,
  `producto_id_gratis` bigint unsigned DEFAULT NULL,
  `cantidad_gratis` decimal(12,3) NOT NULL DEFAULT 1.000,
  `monto_maximo` decimal(12,2) DEFAULT NULL,
  `uso_maximo` int unsigned DEFAULT NULL,
  `fecha_inicio` datetime DEFAULT NULL,
  `fecha_fin` datetime DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_cupones_codigo` (`codigo`),
  KEY `idx_cupones_activo` (`activo`),
  KEY `idx_cupones_producto_id_gratis` (`producto_id_gratis`),
  CONSTRAINT `chk_cupones_valor_por_tipo` CHECK ((`tipo` = 'producto_gratis' AND `valor` = 0) OR (`tipo` IN ('porcentaje', 'monto_fijo') AND `valor` > 0)),
  CONSTRAINT `chk_cupones_cantidad_gratis_positiva` CHECK (`cantidad_gratis` > 0),
  CONSTRAINT `chk_cupones_monto_maximo_positivo` CHECK (`monto_maximo` IS NULL OR `monto_maximo` > 0),
  CONSTRAINT `chk_cupones_uso_maximo_positivo` CHECK (`uso_maximo` IS NULL OR `uso_maximo` > 0),
  CONSTRAINT `fk_cupones_producto_gratis`
    FOREIGN KEY (`producto_id_gratis`) REFERENCES `productos` (`id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @cupones_tipo_expand_exists := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'cupones'
    AND COLUMN_NAME = 'tipo'
    AND COLUMN_TYPE NOT LIKE "%producto_gratis%"
);

SET @cupones_tipo_expand_sql := IF(
  @cupones_tipo_expand_exists > 0,
  "ALTER TABLE `cupones` MODIFY COLUMN `tipo` enum('porcentaje', 'monto_fijo', 'producto_gratis') NOT NULL",
  'SELECT 1'
);

PREPARE stmt_cupones_tipo_expand FROM @cupones_tipo_expand_sql;
EXECUTE stmt_cupones_tipo_expand;
DEALLOCATE PREPARE stmt_cupones_tipo_expand;

SET @cupones_producto_gratis_exists := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'cupones'
    AND COLUMN_NAME = 'producto_id_gratis'
);

SET @cupones_producto_gratis_sql := IF(
  @cupones_producto_gratis_exists = 0,
  "ALTER TABLE `cupones` ADD COLUMN `producto_id_gratis` bigint unsigned DEFAULT NULL AFTER `valor`",
  'SELECT 1'
);

PREPARE stmt_cupones_producto_gratis FROM @cupones_producto_gratis_sql;
EXECUTE stmt_cupones_producto_gratis;
DEALLOCATE PREPARE stmt_cupones_producto_gratis;

SET @cupones_cantidad_gratis_exists := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'cupones'
    AND COLUMN_NAME = 'cantidad_gratis'
);

SET @cupones_cantidad_gratis_sql := IF(
  @cupones_cantidad_gratis_exists = 0,
  "ALTER TABLE `cupones` ADD COLUMN `cantidad_gratis` decimal(12,3) NOT NULL DEFAULT 1.000 AFTER `producto_id_gratis`",
  'SELECT 1'
);

PREPARE stmt_cupones_cantidad_gratis FROM @cupones_cantidad_gratis_sql;
EXECUTE stmt_cupones_cantidad_gratis;
DEALLOCATE PREPARE stmt_cupones_cantidad_gratis;

CREATE TABLE IF NOT EXISTS `venta_detalle` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `venta_id` bigint unsigned NOT NULL,
  `producto_id` bigint unsigned NOT NULL,
  `cantidad` decimal(12,3) NOT NULL,
  `precio_unitario` decimal(12,2) NOT NULL,
  `nota` varchar(500) DEFAULT NULL,
  `detalle_padre_id` bigint unsigned DEFAULT NULL,
  `es_desglose_paquete` tinyint(1) NOT NULL DEFAULT 0,
  `subtotal` decimal(12,2) GENERATED ALWAYS AS (ROUND(`cantidad` * `precio_unitario`, 2)) STORED,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_venta_detalle_venta_id` (`venta_id`),
  KEY `idx_venta_detalle_producto_id` (`producto_id`),
  KEY `idx_venta_detalle_padre_id` (`detalle_padre_id`),
  KEY `idx_venta_detalle_es_desglose_paquete` (`es_desglose_paquete`),
  CONSTRAINT `fk_venta_detalle_venta`
    FOREIGN KEY (`venta_id`) REFERENCES `ventas` (`id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,
  CONSTRAINT `fk_venta_detalle_producto`
    FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT `chk_venta_detalle_cantidad_positiva`
    CHECK (`cantidad` > 0),
  CONSTRAINT `chk_venta_detalle_precio_no_negativo`
    CHECK (`precio_unitario` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @venta_detalle_nota_exists := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'venta_detalle'
    AND COLUMN_NAME = 'nota'
);

SET @venta_detalle_nota_sql := IF(
  @venta_detalle_nota_exists = 0,
  "ALTER TABLE `venta_detalle` ADD COLUMN `nota` varchar(500) DEFAULT NULL AFTER `precio_unitario`",
  'SELECT 1'
);

PREPARE stmt_venta_detalle_nota FROM @venta_detalle_nota_sql;
EXECUTE stmt_venta_detalle_nota;
DEALLOCATE PREPARE stmt_venta_detalle_nota;

SET @venta_detalle_padre_exists := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'venta_detalle'
    AND COLUMN_NAME = 'detalle_padre_id'
);

SET @venta_detalle_padre_sql := IF(
  @venta_detalle_padre_exists = 0,
  "ALTER TABLE `venta_detalle` ADD COLUMN `detalle_padre_id` bigint unsigned DEFAULT NULL AFTER `nota`",
  'SELECT 1'
);

PREPARE stmt_venta_detalle_padre FROM @venta_detalle_padre_sql;
EXECUTE stmt_venta_detalle_padre;
DEALLOCATE PREPARE stmt_venta_detalle_padre;

SET @venta_detalle_desglose_exists := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'venta_detalle'
    AND COLUMN_NAME = 'es_desglose_paquete'
);

SET @venta_detalle_desglose_sql := IF(
  @venta_detalle_desglose_exists = 0,
  "ALTER TABLE `venta_detalle` ADD COLUMN `es_desglose_paquete` tinyint(1) NOT NULL DEFAULT 0 AFTER `detalle_padre_id`",
  'SELECT 1'
);

PREPARE stmt_venta_detalle_desglose FROM @venta_detalle_desglose_sql;
EXECUTE stmt_venta_detalle_desglose;
DEALLOCATE PREPARE stmt_venta_detalle_desglose;

CREATE TABLE IF NOT EXISTS `venta_detalle_ingrediente_ajustes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `venta_detalle_id` bigint unsigned NOT NULL,
  `ingrediente_id` bigint unsigned NOT NULL,
  `accion` enum('agregar', 'quitar') NOT NULL,
  `cantidad` decimal(14,3) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_vdia_venta_detalle_id` (`venta_detalle_id`),
  KEY `idx_vdia_ingrediente_id` (`ingrediente_id`),
  KEY `idx_vdia_accion` (`accion`),
  CONSTRAINT `fk_vdia_venta_detalle`
    FOREIGN KEY (`venta_detalle_id`) REFERENCES `venta_detalle` (`id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,
  CONSTRAINT `fk_vdia_ingrediente`
    FOREIGN KEY (`ingrediente_id`) REFERENCES `ingredientes` (`id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT `chk_vdia_cantidad_positiva`
    CHECK (`cantidad` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Multi-payment system
-- ============================================================

CREATE TABLE IF NOT EXISTS `pagos` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `venta_id` bigint unsigned NOT NULL,
  `tipo` enum('efectivo', 'tarjeta', 'transferencia') NOT NULL,
  -- monto is the amount applied to the sale total.
  -- For cash tendered above the sale total, store the received amount in monto_recibido.
  `monto` decimal(12,2) NOT NULL,
  `monto_recibido` decimal(12,2) DEFAULT NULL,
  `cambio` decimal(12,2) GENERATED ALWAYS AS (
    CASE
      WHEN `monto_recibido` IS NULL THEN 0.00
      WHEN `monto_recibido` > `monto` THEN ROUND(`monto_recibido` - `monto`, 2)
      ELSE 0.00
    END
  ) STORED,
  `referencia` varchar(150) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pagos_venta_id` (`venta_id`),
  KEY `idx_pagos_tipo` (`tipo`),
  KEY `idx_pagos_created_at` (`created_at`),
  CONSTRAINT `fk_pagos_venta`
    FOREIGN KEY (`venta_id`) REFERENCES `ventas` (`id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT `chk_pagos_monto_positivo`
    CHECK (`monto` > 0),
  CONSTRAINT `chk_pagos_monto_recibido_no_negativo`
    CHECK (`monto_recibido` IS NULL OR `monto_recibido` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- View for payment validation and reports.
CREATE OR REPLACE VIEW `vw_ventas_pago_resumen` AS
SELECT
  v.id AS venta_id,
  v.estado,
  v.total,
  COALESCE(SUM(p.monto), 0.00) AS total_pagado,
  COALESCE(SUM(COALESCE(p.monto_recibido, p.monto)), 0.00) AS total_recibido,
  COALESCE(SUM(p.cambio), 0.00) AS cambio_entregado,
  v.total - COALESCE(SUM(p.monto), 0.00) AS saldo
FROM ventas v
LEFT JOIN pagos p ON p.venta_id = v.id
GROUP BY v.id, v.estado, v.total;

-- ============================================================
-- Cash register closing
-- ============================================================

CREATE TABLE IF NOT EXISTS `cortes_caja` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `usuario_id` bigint unsigned NOT NULL,
  `fecha_apertura` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_cierre` datetime DEFAULT NULL,
  `estado` enum('abierto', 'cerrado') NOT NULL DEFAULT 'abierto',
  `fondo_inicial` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_ventas` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_pagos_efectivo` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_pagos_tarjeta` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_pagos_transferencia` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_gastos` decimal(12,2) NOT NULL DEFAULT 0.00,
  `efectivo_contado` decimal(12,2) DEFAULT NULL,
  `diferencia` decimal(12,2) DEFAULT NULL,
  `observaciones` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cortes_caja_usuario_id` (`usuario_id`),
  KEY `idx_cortes_caja_estado` (`estado`),
  KEY `idx_cortes_caja_fecha_apertura` (`fecha_apertura`),
  CONSTRAINT `fk_cortes_caja_usuario`
    FOREIGN KEY (`usuario_id`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT `chk_cortes_caja_fondo_no_negativo`
    CHECK (`fondo_inicial` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `gastos` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `corte_caja_id` bigint unsigned DEFAULT NULL,
  `usuario_id` bigint unsigned NOT NULL,
  `concepto` varchar(150) NOT NULL,
  `monto` decimal(12,2) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_gastos_corte_caja_id` (`corte_caja_id`),
  KEY `idx_gastos_usuario_id` (`usuario_id`),
  KEY `idx_gastos_created_at` (`created_at`),
  CONSTRAINT `fk_gastos_corte_caja`
    FOREIGN KEY (`corte_caja_id`) REFERENCES `cortes_caja` (`id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,
  CONSTRAINT `fk_gastos_usuario`
    FOREIGN KEY (`usuario_id`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT `chk_gastos_monto_positivo`
    CHECK (`monto` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Inventory: ingredients and recipes
-- ============================================================

CREATE TABLE IF NOT EXISTS `ingredientes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(150) NOT NULL,
  `unidad` varchar(30) NOT NULL,
  `usa_unidad` tinyint(1) NOT NULL DEFAULT 0,
  `unidad_uso` varchar(30) DEFAULT NULL,
  `factor_unidad` decimal(14,3) NOT NULL DEFAULT 1.000,
  `stock_actual` decimal(14,3) NOT NULL DEFAULT 0.000,
  `stock_minimo` decimal(14,3) NOT NULL DEFAULT 0.000,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_ingredientes_nombre` (`nombre`),
  KEY `idx_ingredientes_activo` (`activo`),
  KEY `idx_ingredientes_usa_unidad` (`usa_unidad`),
  KEY `idx_ingredientes_stock_actual` (`stock_actual`),
  CONSTRAINT `chk_ingredientes_stock_actual_no_negativo`
    CHECK (`stock_actual` >= 0),
  CONSTRAINT `chk_ingredientes_stock_minimo_no_negativo`
    CHECK (`stock_minimo` >= 0),
  CONSTRAINT `chk_ingredientes_factor_unidad_positivo`
    CHECK (`factor_unidad` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @ingredientes_usa_unidad_exists := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'ingredientes'
    AND COLUMN_NAME = 'usa_unidad'
);

SET @ingredientes_usa_unidad_sql := IF(
  @ingredientes_usa_unidad_exists = 0,
  "ALTER TABLE `ingredientes` ADD COLUMN `usa_unidad` tinyint(1) NOT NULL DEFAULT 0 AFTER `unidad`",
  'SELECT 1'
);

PREPARE stmt_ingredientes_usa_unidad FROM @ingredientes_usa_unidad_sql;
EXECUTE stmt_ingredientes_usa_unidad;
DEALLOCATE PREPARE stmt_ingredientes_usa_unidad;

SET @ingredientes_unidad_uso_exists := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'ingredientes'
    AND COLUMN_NAME = 'unidad_uso'
);

SET @ingredientes_unidad_uso_sql := IF(
  @ingredientes_unidad_uso_exists = 0,
  "ALTER TABLE `ingredientes` ADD COLUMN `unidad_uso` varchar(30) DEFAULT NULL AFTER `usa_unidad`",
  'SELECT 1'
);

PREPARE stmt_ingredientes_unidad_uso FROM @ingredientes_unidad_uso_sql;
EXECUTE stmt_ingredientes_unidad_uso;
DEALLOCATE PREPARE stmt_ingredientes_unidad_uso;

SET @ingredientes_factor_unidad_exists := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'ingredientes'
    AND COLUMN_NAME = 'factor_unidad'
);

SET @ingredientes_factor_unidad_sql := IF(
  @ingredientes_factor_unidad_exists = 0,
  "ALTER TABLE `ingredientes` ADD COLUMN `factor_unidad` decimal(14,3) NOT NULL DEFAULT 1.000 AFTER `unidad_uso`",
  'SELECT 1'
);

PREPARE stmt_ingredientes_factor_unidad FROM @ingredientes_factor_unidad_sql;
EXECUTE stmt_ingredientes_factor_unidad;
DEALLOCATE PREPARE stmt_ingredientes_factor_unidad;

CREATE TABLE IF NOT EXISTS `producto_ingredientes` (
  `producto_id` bigint unsigned NOT NULL,
  `ingrediente_id` bigint unsigned NOT NULL,
  `cantidad_requerida` decimal(14,3) NOT NULL,
  `factor_consumo` decimal(14,3) NOT NULL DEFAULT 1.000,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`producto_id`, `ingrediente_id`),
  KEY `idx_producto_ingredientes_ingrediente_id` (`ingrediente_id`),
  CONSTRAINT `fk_producto_ingredientes_producto`
    FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,
  CONSTRAINT `fk_producto_ingredientes_ingrediente`
    FOREIGN KEY (`ingrediente_id`) REFERENCES `ingredientes` (`id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT `chk_producto_ingredientes_cantidad_positiva`
    CHECK (`cantidad_requerida` > 0),
  CONSTRAINT `chk_producto_ingredientes_factor_consumo_positivo`
    CHECK (`factor_consumo` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @producto_ingredientes_factor_exists := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'producto_ingredientes'
    AND COLUMN_NAME = 'factor_consumo'
);

SET @producto_ingredientes_factor_sql := IF(
  @producto_ingredientes_factor_exists = 0,
  "ALTER TABLE `producto_ingredientes` ADD COLUMN `factor_consumo` decimal(14,3) NOT NULL DEFAULT 1.000 AFTER `cantidad_requerida`",
  'SELECT 1'
);

PREPARE stmt_producto_ingredientes_factor FROM @producto_ingredientes_factor_sql;
EXECUTE stmt_producto_ingredientes_factor;
DEALLOCATE PREPARE stmt_producto_ingredientes_factor;

UPDATE producto_ingredientes pi
JOIN ingredientes i ON i.id = pi.ingrediente_id
SET pi.factor_consumo = CASE WHEN i.usa_unidad = 1 THEN i.factor_unidad ELSE 1 END;

CREATE TABLE IF NOT EXISTS `movimientos_inventario` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ingrediente_id` bigint unsigned NOT NULL,
  `tipo` enum('entrada', 'salida') NOT NULL,
  `cantidad` decimal(14,3) NOT NULL,
  `motivo` varchar(200) DEFAULT NULL,
  `referencia_tipo` enum('venta', 'compra', 'ajuste', 'manual') DEFAULT 'manual',
  `referencia_id` bigint unsigned DEFAULT NULL,
  `usuario_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_movimientos_inventario_ingrediente_id` (`ingrediente_id`),
  KEY `idx_movimientos_inventario_tipo` (`tipo`),
  KEY `idx_movimientos_inventario_created_at` (`created_at`),
  KEY `idx_movimientos_inventario_usuario_id` (`usuario_id`),
  CONSTRAINT `fk_movimientos_inventario_ingrediente`
    FOREIGN KEY (`ingrediente_id`) REFERENCES `ingredientes` (`id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT `fk_movimientos_inventario_usuario`
    FOREIGN KEY (`usuario_id`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,
  CONSTRAINT `chk_movimientos_inventario_cantidad_positiva`
    CHECK (`cantidad` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE OR REPLACE VIEW `vw_inventario_ingredientes` AS
SELECT
  i.id,
  i.nombre,
  i.unidad,
  i.usa_unidad,
  i.unidad_uso,
  i.factor_unidad,
  i.stock_actual,
  i.stock_minimo,
  (i.stock_actual - i.stock_minimo) AS margen_stock,
  CASE
    WHEN i.stock_actual <= i.stock_minimo THEN 1
    ELSE 0
  END AS en_minimo,
  i.activo,
  i.updated_at
FROM ingredientes i;

-- ============================================================
-- Inventory operations: dotaciones and mermas
-- ============================================================

CREATE TABLE IF NOT EXISTS `inventario_dotaciones` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `usuario_id` bigint unsigned NOT NULL,
  `observaciones` varchar(255) DEFAULT NULL,
  `estado` enum('activa', 'eliminada') NOT NULL DEFAULT 'activa',
  `eliminado_por` bigint unsigned DEFAULT NULL,
  `eliminado_motivo` varchar(255) DEFAULT NULL,
  `eliminado_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_inventario_dotaciones_usuario_id` (`usuario_id`),
  KEY `idx_inventario_dotaciones_estado` (`estado`),
  KEY `idx_inventario_dotaciones_eliminado_por` (`eliminado_por`),
  CONSTRAINT `fk_inventario_dotaciones_usuario`
    FOREIGN KEY (`usuario_id`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT `fk_inventario_dotaciones_eliminado_por`
    FOREIGN KEY (`eliminado_por`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `inventario_dotaciones_detalle` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `dotacion_id` bigint unsigned NOT NULL,
  `ingrediente_id` bigint unsigned NOT NULL,
  `cantidad_capturada` decimal(14,3) NOT NULL,
  `cantidad_base` decimal(14,3) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_inventario_dotaciones_detalle_dotacion_id` (`dotacion_id`),
  KEY `idx_inventario_dotaciones_detalle_ingrediente_id` (`ingrediente_id`),
  CONSTRAINT `fk_inventario_dotaciones_detalle_dotacion`
    FOREIGN KEY (`dotacion_id`) REFERENCES `inventario_dotaciones` (`id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,
  CONSTRAINT `fk_inventario_dotaciones_detalle_ingrediente`
    FOREIGN KEY (`ingrediente_id`) REFERENCES `ingredientes` (`id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT `chk_inventario_dotaciones_detalle_cantidad_capturada`
    CHECK (`cantidad_capturada` > 0),
  CONSTRAINT `chk_inventario_dotaciones_detalle_cantidad_base`
    CHECK (`cantidad_base` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `inventario_mermas` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `usuario_id` bigint unsigned NOT NULL,
  `observaciones` varchar(255) DEFAULT NULL,
  `estado` enum('activa', 'eliminada') NOT NULL DEFAULT 'activa',
  `eliminado_por` bigint unsigned DEFAULT NULL,
  `eliminado_motivo` varchar(255) DEFAULT NULL,
  `eliminado_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_inventario_mermas_usuario_id` (`usuario_id`),
  KEY `idx_inventario_mermas_estado` (`estado`),
  KEY `idx_inventario_mermas_eliminado_por` (`eliminado_por`),
  CONSTRAINT `fk_inventario_mermas_usuario`
    FOREIGN KEY (`usuario_id`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT `fk_inventario_mermas_eliminado_por`
    FOREIGN KEY (`eliminado_por`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `inventario_mermas_detalle` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `merma_id` bigint unsigned NOT NULL,
  `ingrediente_id` bigint unsigned NOT NULL,
  `cantidad_capturada` decimal(14,3) NOT NULL,
  `cantidad_base` decimal(14,3) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_inventario_mermas_detalle_merma_id` (`merma_id`),
  KEY `idx_inventario_mermas_detalle_ingrediente_id` (`ingrediente_id`),
  CONSTRAINT `fk_inventario_mermas_detalle_merma`
    FOREIGN KEY (`merma_id`) REFERENCES `inventario_mermas` (`id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,
  CONSTRAINT `fk_inventario_mermas_detalle_ingrediente`
    FOREIGN KEY (`ingrediente_id`) REFERENCES `ingredientes` (`id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT `chk_inventario_mermas_detalle_cantidad_capturada`
    CHECK (`cantidad_capturada` > 0),
  CONSTRAINT `chk_inventario_mermas_detalle_cantidad_base`
    CHECK (`cantidad_base` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Optional seed data
-- ============================================================

INSERT INTO `roles` (`nombre`) VALUES
  ('admin'),
  ('cajero'),
  ('gerente')
ON DUPLICATE KEY UPDATE `nombre` = VALUES(`nombre`);

INSERT INTO `permissions` (`key`, `descripcion`) VALUES
  ('ventas.crear', 'Crear ventas'),
  ('ventas.cobrar', 'Cobrar ventas'),
  ('ventas.cancelar', 'Cancelar ventas'),
  ('ventas.mesa.cambiar', 'Cambiar venta a otra mesa'),
  ('ventas.mesa.reabrir', 'Reabrir venta pagada en mesa'),
  ('productos.ver', 'Ver productos'),
  ('productos.editar', 'Editar productos'),
  ('inventario.ver', 'Ver inventario de ingredientes'),
  ('inventario.movimientos', 'Registrar movimientos de inventario'),
  ('inventario.dotaciones.ver', 'Ver dotaciones de inventario'),
  ('inventario.dotaciones.crear', 'Registrar dotaciones de inventario'),
  ('inventario.dotaciones.eliminar', 'Eliminar dotaciones de inventario'),
  ('inventario.mermas.ver', 'Ver mermas de inventario'),
  ('inventario.mermas.crear', 'Registrar mermas de inventario'),
  ('inventario.mermas.eliminar', 'Eliminar mermas de inventario'),
  ('cortes.abrir', 'Abrir corte de caja'),
  ('cortes.cerrar', 'Cerrar corte de caja'),
  ('reportes.ver', 'Ver reportes'),
  ('promociones.configurar', 'Configurar descuentos y cupones'),
  ('promociones.aplicar', 'Aplicar descuentos y cupones en ventas')
ON DUPLICATE KEY UPDATE `descripcion` = VALUES(`descripcion`);

INSERT INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id
FROM roles r
JOIN permissions p
WHERE r.nombre = 'admin'
ON DUPLICATE KEY UPDATE `role_id` = VALUES(`role_id`);

INSERT INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id
FROM roles r
JOIN permissions p ON p.`key` IN ('ventas.crear', 'ventas.cobrar', 'productos.ver', 'inventario.ver', 'cortes.abrir')
WHERE r.nombre = 'cajero'
ON DUPLICATE KEY UPDATE `role_id` = VALUES(`role_id`);

INSERT INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id
FROM roles r
JOIN permissions p ON p.`key` IN (
  'ventas.crear',
  'ventas.cobrar',
  'ventas.cancelar',
  'ventas.mesa.cambiar',
  'ventas.mesa.reabrir',
  'productos.ver',
  'productos.editar',
  'inventario.ver',
  'inventario.movimientos',
  'inventario.dotaciones.ver',
  'inventario.dotaciones.crear',
  'inventario.mermas.ver',
  'inventario.mermas.crear',
  'cortes.abrir',
  'cortes.cerrar',
  'reportes.ver',
  'promociones.aplicar'
)
WHERE r.nombre = 'gerente'
ON DUPLICATE KEY UPDATE `role_id` = VALUES(`role_id`);

INSERT INTO `users` (`nombre`, `username`, `password`, `activo`) VALUES
  ('Administrador', 'admin', '$2y$12$yl/5K8aBTJG9pHRDqEJOy.W36HnSDMWwoil6BHqoJevBWkh2JLr8W', 1)
ON DUPLICATE KEY UPDATE
  `nombre` = VALUES(`nombre`),
  `activo` = VALUES(`activo`);

INSERT INTO `user_roles` (`user_id`, `role_id`)
SELECT u.id, r.id
FROM users u
JOIN roles r ON r.nombre = 'admin'
WHERE u.username = 'admin'
ON DUPLICATE KEY UPDATE `user_id` = VALUES(`user_id`);

-- ============================================================
-- Business-rule triggers
-- ============================================================

DELIMITER $$

DROP TRIGGER IF EXISTS `trg_pagos_before_insert`$$

CREATE TRIGGER `trg_pagos_before_insert`
BEFORE INSERT ON `pagos`
FOR EACH ROW
BEGIN
  DECLARE venta_total decimal(12,2);
  DECLARE venta_estado varchar(20);
  DECLARE pagado_actual decimal(12,2);

  SELECT total, estado
    INTO venta_total, venta_estado
  FROM ventas
  WHERE id = NEW.venta_id;

  IF venta_estado = 'cancelada' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'No se pueden registrar pagos en una venta cancelada';
  END IF;

  SELECT COALESCE(SUM(monto), 0.00)
    INTO pagado_actual
  FROM pagos
  WHERE venta_id = NEW.venta_id;

  IF pagado_actual + NEW.monto > venta_total THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'El total de pagos no puede exceder el total de la venta';
  END IF;

  IF NEW.tipo = 'efectivo'
     AND NEW.monto_recibido IS NOT NULL
     AND NEW.monto_recibido < NEW.monto THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'En efectivo, monto_recibido no puede ser menor al monto aplicado';
  END IF;

  IF NEW.tipo <> 'efectivo'
     AND NEW.monto_recibido IS NOT NULL
     AND NEW.monto_recibido <> NEW.monto THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Solo pagos en efectivo pueden tener monto_recibido diferente al monto aplicado';
  END IF;
END$$

DROP TRIGGER IF EXISTS `trg_pagos_before_update`$$

CREATE TRIGGER `trg_pagos_before_update`
BEFORE UPDATE ON `pagos`
FOR EACH ROW
BEGIN
  DECLARE venta_total decimal(12,2);
  DECLARE venta_estado varchar(20);
  DECLARE pagado_actual decimal(12,2);

  SELECT total, estado
    INTO venta_total, venta_estado
  FROM ventas
  WHERE id = NEW.venta_id;

  IF venta_estado = 'cancelada' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'No se pueden modificar pagos de una venta cancelada';
  END IF;

  SELECT COALESCE(SUM(monto), 0.00)
    INTO pagado_actual
  FROM pagos
  WHERE venta_id = NEW.venta_id
    AND id <> OLD.id;

  IF pagado_actual + NEW.monto > venta_total THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'El total de pagos no puede exceder el total de la venta';
  END IF;

  IF NEW.tipo = 'efectivo'
     AND NEW.monto_recibido IS NOT NULL
     AND NEW.monto_recibido < NEW.monto THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'En efectivo, monto_recibido no puede ser menor al monto aplicado';
  END IF;

  IF NEW.tipo <> 'efectivo'
     AND NEW.monto_recibido IS NOT NULL
     AND NEW.monto_recibido <> NEW.monto THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Solo pagos en efectivo pueden tener monto_recibido diferente al monto aplicado';
  END IF;
END$$

DROP TRIGGER IF EXISTS `trg_ventas_before_update`$$

CREATE TRIGGER `trg_ventas_before_update`
BEFORE UPDATE ON `ventas`
FOR EACH ROW
BEGIN
  DECLARE pagado_actual decimal(12,2);

  IF NEW.estado = 'pagada' THEN
    SELECT COALESCE(SUM(monto), 0.00)
      INTO pagado_actual
    FROM pagos
    WHERE venta_id = NEW.id;

    IF pagado_actual <> NEW.total THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Para marcar una venta como pagada, SUM(pagos.monto) debe ser igual a ventas.total';
    END IF;
  END IF;
END$$

DROP TRIGGER IF EXISTS `trg_movimientos_inventario_before_insert`$$

CREATE TRIGGER `trg_movimientos_inventario_before_insert`
BEFORE INSERT ON `movimientos_inventario`
FOR EACH ROW
BEGIN
  DECLARE stock_actual_local decimal(14,3);

  SELECT stock_actual
    INTO stock_actual_local
  FROM ingredientes
  WHERE id = NEW.ingrediente_id
  FOR UPDATE;

  IF stock_actual_local IS NULL THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Ingrediente no encontrado para movimiento de inventario';
  END IF;

  IF NEW.tipo = 'salida' AND stock_actual_local < NEW.cantidad THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Stock insuficiente para realizar salida de inventario';
  END IF;

  IF NEW.tipo = 'entrada' THEN
    UPDATE ingredientes
    SET stock_actual = stock_actual + NEW.cantidad
    WHERE id = NEW.ingrediente_id;
  ELSE
    UPDATE ingredientes
    SET stock_actual = stock_actual - NEW.cantidad
    WHERE id = NEW.ingrediente_id;
  END IF;
END$$

DROP TRIGGER IF EXISTS `trg_ventas_after_update_consumo_ingredientes`$$

CREATE TRIGGER `trg_ventas_after_update_consumo_ingredientes`
AFTER UPDATE ON `ventas`
FOR EACH ROW
BEGIN
  IF OLD.estado <> 'pagada' AND NEW.estado = 'pagada' THEN
    INSERT INTO movimientos_inventario (
      ingrediente_id,
      tipo,
      cantidad,
      motivo,
      referencia_tipo,
      referencia_id,
      usuario_id
    )
    SELECT
      pi.ingrediente_id,
      'salida',
      ROUND(
        SUM(
          vd.cantidad
          * (pi.cantidad_requerida + COALESCE(adj.ajuste_neto, 0))
          * pi.factor_consumo
        ),
        3
      ) AS cantidad_total,
      CONCAT('Consumo por venta #', NEW.id),
      'venta',
      NEW.id,
      NEW.usuario_id
    FROM venta_detalle vd
    JOIN productos pr ON pr.id = vd.producto_id
    JOIN producto_ingredientes pi ON pi.producto_id = vd.producto_id
    LEFT JOIN (
      SELECT
        venta_detalle_id,
        ingrediente_id,
        SUM(
          CASE
            WHEN accion = 'agregar' THEN cantidad
            ELSE -cantidad
          END
        ) AS ajuste_neto
      FROM venta_detalle_ingrediente_ajustes
      GROUP BY venta_detalle_id, ingrediente_id
    ) adj
      ON adj.venta_detalle_id = vd.id
     AND adj.ingrediente_id = pi.ingrediente_id
    WHERE vd.venta_id = NEW.id
      AND (pr.tipo <> 'paquete' OR vd.es_desglose_paquete = 1)
      AND (pi.cantidad_requerida + COALESCE(adj.ajuste_neto, 0)) > 0
    GROUP BY pi.ingrediente_id;
  END IF;
END$$

DELIMITER ;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- Useful validation queries
-- ============================================================

-- Permission check example:
-- SELECT COUNT(*) > 0 AS tiene_permiso
-- FROM users u
-- JOIN user_roles ur ON ur.user_id = u.id
-- JOIN role_permissions rp ON rp.role_id = ur.role_id
-- JOIN permissions p ON p.id = rp.permission_id
-- WHERE u.id = 1
--   AND p.`key` = 'ventas.cobrar';

-- Payment validation report:
-- SELECT *
-- FROM vw_ventas_pago_resumen
-- WHERE estado = 'pagada'
--   AND saldo <> 0.00;

-- Cash change example:
-- Sale total: 700.00, customer gives 1000.00, POS applies 700.00 and returns 300.00.
-- INSERT INTO pagos (venta_id, tipo, monto, monto_recibido, referencia)
-- VALUES (1, 'efectivo', 700.00, 1000.00, NULL);
