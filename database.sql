-- MySQL Workbench Forward Engineering

SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0;
SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0;
SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';

-- -----------------------------------------------------
-- Schema mydb
-- -----------------------------------------------------
-- -----------------------------------------------------
-- Schema ecommerce_lentes
-- -----------------------------------------------------

-- -----------------------------------------------------
-- Schema ecommerce_lentes
-- -----------------------------------------------------
CREATE SCHEMA IF NOT EXISTS `ecommerce_lentes` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ;
USE `ecommerce_lentes` ;

-- -----------------------------------------------------
-- Table `ecommerce_lentes`.`categorias`
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `ecommerce_lentes`.`categorias` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(120) NOT NULL,
  `descripcion` TEXT NULL DEFAULT NULL,
  `created_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE INDEX `slug` (`slug` ASC) VISIBLE)
ENGINE = InnoDB
AUTO_INCREMENT = 4
DEFAULT CHARACTER SET = utf8mb4
COLLATE = utf8mb4_unicode_ci;


-- -----------------------------------------------------
-- Table `ecommerce_lentes`.`colores`
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `ecommerce_lentes`.`colores` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre` VARCHAR(50) NOT NULL,
  `codigo_hex` VARCHAR(10) NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE INDEX `nombre` (`nombre` ASC) VISIBLE)
ENGINE = InnoDB
AUTO_INCREMENT = 5
DEFAULT CHARACTER SET = utf8mb4
COLLATE = utf8mb4_unicode_ci;


-- -----------------------------------------------------
-- Table `ecommerce_lentes`.`usuarios`
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `ecommerce_lentes`.`usuarios` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre` VARCHAR(120) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `telefono` VARCHAR(30) NULL DEFAULT NULL,
  `rol` ENUM('cliente', 'admin') NULL DEFAULT 'cliente',
  `creado` DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
  `actualizado` DATETIME NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `activo` TINYINT(1) NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE INDEX `email` (`email` ASC) VISIBLE)
ENGINE = InnoDB
AUTO_INCREMENT = 3
DEFAULT CHARACTER SET = utf8mb4
COLLATE = utf8mb4_unicode_ci;


-- -----------------------------------------------------
-- Table `ecommerce_lentes`.`direcciones`
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `ecommerce_lentes`.`direcciones` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `usuario_id` INT UNSIGNED NOT NULL,
  `alias` VARCHAR(60) NULL DEFAULT NULL,
  `destinatario` VARCHAR(120) NOT NULL,
  `direccion` VARCHAR(255) NOT NULL,
  `ciudad` VARCHAR(100) NOT NULL,
  `departamento` VARCHAR(100) NULL DEFAULT NULL,
  `pais` VARCHAR(100) NULL DEFAULT 'Bolivia',
  `telefono` VARCHAR(30) NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  INDEX `usuario_id` (`usuario_id` ASC) VISIBLE,
  CONSTRAINT `direcciones_ibfk_1`
    FOREIGN KEY (`usuario_id`)
    REFERENCES `ecommerce_lentes`.`usuarios` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE)
ENGINE = InnoDB
DEFAULT CHARACTER SET = utf8mb4
COLLATE = utf8mb4_unicode_ci;


-- -----------------------------------------------------
-- Table `ecommerce_lentes`.`materiales`
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `ecommerce_lentes`.`materiales` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre` VARCHAR(80) NOT NULL,
  `descripcion` VARCHAR(255) NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE INDEX `nombre` (`nombre` ASC) VISIBLE)
ENGINE = InnoDB
AUTO_INCREMENT = 4
DEFAULT CHARACTER SET = utf8mb4
COLLATE = utf8mb4_unicode_ci;


-- -----------------------------------------------------
-- Table `ecommerce_lentes`.`tipos_lente`
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `ecommerce_lentes`.`tipos_lente` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre` VARCHAR(100) NOT NULL,
  `descripcion` VARCHAR(255) NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE INDEX `nombre` (`nombre` ASC) VISIBLE)
ENGINE = InnoDB
AUTO_INCREMENT = 4
DEFAULT CHARACTER SET = utf8mb4
COLLATE = utf8mb4_unicode_ci;


-- -----------------------------------------------------
-- Table `ecommerce_lentes`.`productos`
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `ecommerce_lentes`.`productos` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `categoria_id` INT UNSIGNED NOT NULL,
  `nombre` VARCHAR(150) NOT NULL,
  `slug` VARCHAR(180) NOT NULL,
  `descripcion` TEXT NULL DEFAULT NULL,
  `precio` DECIMAL(10,2) NOT NULL DEFAULT '0.00',
  `descuento_percent` TINYINT UNSIGNED NULL DEFAULT '0',
  `sku` VARCHAR(60) NULL DEFAULT NULL,
  `stock` INT NULL DEFAULT '0',
  `activo` TINYINT(1) NULL DEFAULT '1',
  `color_id` INT UNSIGNED NULL DEFAULT NULL,
  `material_id` INT UNSIGNED NULL DEFAULT NULL,
  `tipo_lente_id` INT UNSIGNED NULL DEFAULT NULL,
  `creado` DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
  `actualizado` DATETIME NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE INDEX `slug` (`slug` ASC) VISIBLE,
  UNIQUE INDEX `sku` (`sku` ASC) VISIBLE,
  INDEX `categoria_id` (`categoria_id` ASC) VISIBLE,
  INDEX `color_id` (`color_id` ASC) VISIBLE,
  INDEX `material_id` (`material_id` ASC) VISIBLE,
  INDEX `tipo_lente_id` (`tipo_lente_id` ASC) VISIBLE,
  INDEX `precio` (`precio` ASC) VISIBLE,
  INDEX `activo` (`activo` ASC) VISIBLE,
  CONSTRAINT `productos_ibfk_1`
    FOREIGN KEY (`categoria_id`)
    REFERENCES `ecommerce_lentes`.`categorias` (`id`)
    ON DELETE RESTRICT
    ON UPDATE CASCADE,
  CONSTRAINT `productos_ibfk_2`
    FOREIGN KEY (`color_id`)
    REFERENCES `ecommerce_lentes`.`colores` (`id`)
    ON DELETE SET NULL
    ON UPDATE CASCADE,
  CONSTRAINT `productos_ibfk_3`
    FOREIGN KEY (`material_id`)
    REFERENCES `ecommerce_lentes`.`materiales` (`id`)
    ON DELETE SET NULL
    ON UPDATE CASCADE,
  CONSTRAINT `productos_ibfk_4`
    FOREIGN KEY (`tipo_lente_id`)
    REFERENCES `ecommerce_lentes`.`tipos_lente` (`id`)
    ON DELETE SET NULL
    ON UPDATE CASCADE)
ENGINE = InnoDB
AUTO_INCREMENT = 4
DEFAULT CHARACTER SET = utf8mb4
COLLATE = utf8mb4_unicode_ci;


-- -----------------------------------------------------
-- Table `ecommerce_lentes`.`inventario_movimientos`
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `ecommerce_lentes`.`inventario_movimientos` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `producto_id` INT UNSIGNED NOT NULL,
  `tipo` ENUM('entrada', 'salida', 'ajuste') NOT NULL,
  `cantidad` INT NOT NULL,
  `nota` VARCHAR(255) NULL DEFAULT NULL,
  `creado` DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `producto_id` (`producto_id` ASC) VISIBLE,
  CONSTRAINT `inventario_movimientos_ibfk_1`
    FOREIGN KEY (`producto_id`)
    REFERENCES `ecommerce_lentes`.`productos` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE)
ENGINE = InnoDB
DEFAULT CHARACTER SET = utf8mb4
COLLATE = utf8mb4_unicode_ci;


-- -----------------------------------------------------
-- Table `ecommerce_lentes`.`payments`
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `ecommerce_lentes`.`payments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `pedido_id` INT UNSIGNED NULL DEFAULT NULL,
  `metodo` VARCHAR(80) NOT NULL,
  `provider` VARCHAR(80) NULL DEFAULT NULL,
  `amount` DECIMAL(12,2) NOT NULL DEFAULT '0.00',
  `currency` VARCHAR(8) NULL DEFAULT 'BOB',
  `token` VARCHAR(128) NULL DEFAULT NULL,
  `status` ENUM('pending', 'paid', 'failed', 'expired', 'cancelled') NULL DEFAULT 'pending',
  `provider_data` JSON NULL DEFAULT NULL,
  `created_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
  `paid_at` DATETIME NULL DEFAULT NULL,
  `expires_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE INDEX `token` (`token` ASC) VISIBLE,
  INDEX `pedido_id` (`pedido_id` ASC) VISIBLE,
  INDEX `status` (`status` ASC) VISIBLE)
ENGINE = InnoDB
DEFAULT CHARACTER SET = utf8mb4
COLLATE = utf8mb4_unicode_ci;


-- -----------------------------------------------------
-- Table `ecommerce_lentes`.`pedidos`
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `ecommerce_lentes`.`pedidos` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `usuario_id` INT UNSIGNED NULL DEFAULT NULL,
  `codigo_pedido` VARCHAR(50) NOT NULL,
  `direccion_id` INT UNSIGNED NULL DEFAULT NULL,
  `subtotal` DECIMAL(12,2) NOT NULL DEFAULT '0.00',
  `shipping` DECIMAL(12,2) NOT NULL DEFAULT '0.00',
  `currency` VARCHAR(8) NULL DEFAULT 'BOB',
  `total` DECIMAL(12,2) NOT NULL DEFAULT '0.00',
  `estado` ENUM('pendiente', 'pagado', 'enviado', 'entregado', 'cancelado') NULL DEFAULT 'pendiente',
  `metodo_pago` VARCHAR(80) NULL DEFAULT NULL,
  `payment_id` INT UNSIGNED NULL DEFAULT NULL,
  `creado` DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
  `payment_token` VARCHAR(128) NULL DEFAULT NULL,
  `payment_status` ENUM('pending', 'paid', 'expired') NULL DEFAULT 'pending',
  `payment_expires_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE INDEX `codigo_pedido` (`codigo_pedido` ASC) VISIBLE,
  INDEX `usuario_id` (`usuario_id` ASC) VISIBLE,
  INDEX `direccion_id` (`direccion_id` ASC) VISIBLE,
  INDEX `payment_id` (`payment_id` ASC) VISIBLE,
  INDEX `codigo_pedido_2` (`codigo_pedido` ASC) VISIBLE,
  INDEX `payment_token` (`payment_token` ASC) VISIBLE,
  CONSTRAINT `fk_pedidos_payment`
    FOREIGN KEY (`payment_id`)
    REFERENCES `ecommerce_lentes`.`payments` (`id`)
    ON DELETE SET NULL
    ON UPDATE CASCADE,
  CONSTRAINT `pedidos_ibfk_1`
    FOREIGN KEY (`usuario_id`)
    REFERENCES `ecommerce_lentes`.`usuarios` (`id`)
    ON DELETE SET NULL
    ON UPDATE CASCADE,
  CONSTRAINT `pedidos_ibfk_2`
    FOREIGN KEY (`direccion_id`)
    REFERENCES `ecommerce_lentes`.`direcciones` (`id`)
    ON DELETE SET NULL
    ON UPDATE CASCADE)
ENGINE = InnoDB
DEFAULT CHARACTER SET = utf8mb4
COLLATE = utf8mb4_unicode_ci;


-- -----------------------------------------------------
-- Table `ecommerce_lentes`.`pedido_items`
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `ecommerce_lentes`.`pedido_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `pedido_id` INT UNSIGNED NOT NULL,
  `producto_id` INT UNSIGNED NOT NULL,
  `cantidad` INT UNSIGNED NOT NULL DEFAULT '1',
  `precio_unitario` DECIMAL(10,2) NOT NULL,
  `total_item` DECIMAL(12,2) NOT NULL,
  PRIMARY KEY (`id`),
  INDEX `pedido_id` (`pedido_id` ASC) VISIBLE,
  INDEX `producto_id` (`producto_id` ASC) VISIBLE,
  CONSTRAINT `pedido_items_ibfk_1`
    FOREIGN KEY (`pedido_id`)
    REFERENCES `ecommerce_lentes`.`pedidos` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT `pedido_items_ibfk_2`
    FOREIGN KEY (`producto_id`)
    REFERENCES `ecommerce_lentes`.`productos` (`id`)
    ON DELETE RESTRICT
    ON UPDATE CASCADE)
ENGINE = InnoDB
DEFAULT CHARACTER SET = utf8mb4
COLLATE = utf8mb4_unicode_ci;


-- -----------------------------------------------------
-- Table `ecommerce_lentes`.`producto_imagenes`
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `ecommerce_lentes`.`producto_imagenes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `producto_id` INT UNSIGNED NOT NULL,
  `url` VARCHAR(255) NOT NULL,
  `orden` SMALLINT NULL DEFAULT '0',
  `alt_text` VARCHAR(150) NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  INDEX `producto_id` (`producto_id` ASC) VISIBLE,
  CONSTRAINT `producto_imagenes_ibfk_1`
    FOREIGN KEY (`producto_id`)
    REFERENCES `ecommerce_lentes`.`productos` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE)
ENGINE = InnoDB
AUTO_INCREMENT = 4
DEFAULT CHARACTER SET = utf8mb4
COLLATE = utf8mb4_unicode_ci;


SET SQL_MODE=@OLD_SQL_MODE;
SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS;
SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS;
