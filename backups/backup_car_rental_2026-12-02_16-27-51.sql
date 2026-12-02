-- Резервная копия БД `car_rental` от 2026-12-02 16:27:51
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS=0;

-- Таблица `audit_log`
DROP TABLE IF EXISTS `audit_log`;
CREATE TABLE `audit_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `table_name` varchar(50) DEFAULT NULL,
  `action_type` varchar(20) DEFAULT NULL,
  `record_id` int(11) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Таблица `cars`
DROP TABLE IF EXISTS `cars`;
CREATE TABLE `cars` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `brand` varchar(50) NOT NULL,
  `model` varchar(50) NOT NULL,
  `plate_number` varchar(20) NOT NULL,
  `daily_rate` decimal(10,2) NOT NULL,
  `status` enum('available','rented','maintenance') DEFAULT 'available',
  PRIMARY KEY (`id`),
  UNIQUE KEY `plate_number` (`plate_number`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cars` VALUES ('1', 'Toyota', 'Camry', 'А123ВС77', '4500.00', 'available');
INSERT INTO `cars` VALUES ('2', 'Kia', 'Rio', 'В456ОР77', '2500.00', 'available');
INSERT INTO `cars` VALUES ('3', 'BMW', 'X5', 'К789МН77', '9000.00', 'rented');

-- Таблица `rentals`
DROP TABLE IF EXISTS `rentals`;
CREATE TABLE `rentals` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `car_id` int(11) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `total_price` decimal(10,2) DEFAULT 0.00,
  `status` enum('active','completed','cancelled') DEFAULT 'active',
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `car_id` (`car_id`),
  CONSTRAINT `rentals_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `rentals_ibfk_2` FOREIGN KEY (`car_id`) REFERENCES `cars` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `rentals` VALUES ('1', '2', '3', '2026-12-02', '2026-12-04', '18000.00', 'active');

-- Таблица `users`
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `login` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `role` enum('admin','manager','client') DEFAULT 'client',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `login` (`login`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` VALUES ('2', 'admin', '$2y$10$wT.5.9m1u0m4g8r9L0u8.e5v4K7J2y9R6m8N3p5Q7s9T1v3W5y7Z', 'Иванов Иван', 'admin', '2026-12-02 22:11:12');

-- Хранимые процедуры
DELIMITER //
DROP PROCEDURE IF EXISTS `sp_complete_rental`//
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_complete_rental`(IN p_rental_id INT)
BEGIN
    UPDATE `rentals` SET `status` = 'completed' WHERE `id` = p_rental_id;
END//

DROP PROCEDURE IF EXISTS `sp_create_rental`//
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_create_rental`(
    IN p_user_id INT,
    IN p_car_id INT,
    IN p_start_date DATE,
    IN p_end_date DATE
)
BEGIN
    DECLARE v_status VARCHAR(20);
    SELECT `status` INTO v_status FROM `cars` WHERE `id` = p_car_id;
    
    IF v_status = 'available' THEN
        INSERT INTO `rentals` (`user_id`, `car_id`, `start_date`, `end_date`, `status`)
        VALUES (p_user_id, p_car_id, p_start_date, p_end_date, 'active');
    ELSE
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Автомобиль недоступен для аренды';
    END IF;
END//

DROP PROCEDURE IF EXISTS `sp_get_revenue`//
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_get_revenue`(
    IN p_from DATE,
    IN p_to DATE,
    OUT p_total DECIMAL(10, 2)
)
BEGIN
    SELECT IFNULL(SUM(`total_price`), 0) INTO p_total
    FROM `rentals`
    WHERE `status` = 'completed' AND `start_date` >= p_from AND `end_date` <= p_to;
END//

DELIMITER ;

-- Триггеры
DELIMITER //
DROP TRIGGER IF EXISTS `trg_audit_car_insert`//
CREATE DEFINER=`root`@`localhost` TRIGGER `trg_audit_car_insert`
AFTER INSERT ON `cars`
FOR EACH ROW
BEGIN
    INSERT INTO `audit_log` (`table_name`, `action_type`, `record_id`, `details`)
    VALUES ('cars', 'INSERT', NEW.id, CONCAT('Добавлено авто: ', NEW.brand, ' ', NEW.model, ' (', NEW.plate_number, ')'));
END//

DROP TRIGGER IF EXISTS `trg_audit_car_price_update`//
CREATE DEFINER=`root`@`localhost` TRIGGER `trg_audit_car_price_update`
AFTER UPDATE ON `cars`
FOR EACH ROW
BEGIN
    IF OLD.daily_rate <> NEW.daily_rate THEN
        INSERT INTO `audit_log` (`table_name`, `action_type`, `record_id`, `details`)
        VALUES ('cars', 'UPDATE_RATE', NEW.id, CONCAT('Цена изменена с ', OLD.daily_rate, ' на ', NEW.daily_rate));
    END IF;
END//

DROP TRIGGER IF EXISTS `trg_prevent_rented_car_delete`//
CREATE DEFINER=`root`@`localhost` TRIGGER `trg_prevent_rented_car_delete`
BEFORE DELETE ON `cars`
FOR EACH ROW
BEGIN
    IF OLD.status = 'rented' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Нельзя удалить автомобиль, находящийся в аренде';
    END IF;
END//

DROP TRIGGER IF EXISTS `trg_calc_rental_price_insert`//
CREATE DEFINER=`root`@`localhost` TRIGGER `trg_calc_rental_price_insert`
BEFORE INSERT ON `rentals`
FOR EACH ROW
BEGIN
    DECLARE v_rate DECIMAL(10, 2);
    DECLARE v_days INT;
    SELECT `daily_rate` INTO v_rate FROM `cars` WHERE `id` = NEW.car_id;
    SET v_days = GREATEST(DATEDIFF(NEW.end_date, NEW.start_date), 1);
    SET NEW.total_price = v_rate * v_days;
END//

DROP TRIGGER IF EXISTS `trg_car_set_rented`//
CREATE DEFINER=`root`@`localhost` TRIGGER `trg_car_set_rented`
AFTER INSERT ON `rentals`
FOR EACH ROW
BEGIN
    IF NEW.status = 'active' THEN
        UPDATE `cars` SET `status` = 'rented' WHERE `id` = NEW.car_id;
    END IF;
END//

DROP TRIGGER IF EXISTS `trg_car_set_available`//
CREATE DEFINER=`root`@`localhost` TRIGGER `trg_car_set_available`
AFTER UPDATE ON `rentals`
FOR EACH ROW
BEGIN
    IF NEW.status IN ('completed', 'cancelled') AND OLD.status = 'active' THEN
        UPDATE `cars` SET `status` = 'available' WHERE `id` = NEW.car_id;
    END IF;
END//

DELIMITER ;

SET FOREIGN_KEY_CHECKS=1;
