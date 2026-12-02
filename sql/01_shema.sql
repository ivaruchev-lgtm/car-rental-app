CREATE DATABASE IF NOT EXISTS `car_rental` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `car_rental`;

-- 1. Пользователи (админы, менеджеры, клиенты)
CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `login` VARCHAR(50) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `role` ENUM('admin', 'manager', 'client') DEFAULT 'client',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Тестовый пользователь: логин admin, пароль admin
INSERT INTO `users` (`login`, `password_hash`, `full_name`, `role`) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Иванов Иван', 'admin');

-- 2. Автомобили
CREATE TABLE `cars` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `brand` VARCHAR(50) NOT NULL,
  `model` VARCHAR(50) NOT NULL,
  `plate_number` VARCHAR(20) NOT NULL UNIQUE,
  `daily_rate` DECIMAL(10, 2) NOT NULL,
  `status` ENUM('available', 'rented', 'maintenance') DEFAULT 'available'
);

INSERT INTO `cars` (`brand`, `model`, `plate_number`, `daily_rate`, `status`) VALUES
('Toyota', 'Camry', 'А123ВС77', 4500.00, 'available'),
('Kia', 'Rio', 'В456ОР77', 2500.00, 'available'),
('BMW', 'X5', 'К789МН77', 9000.00, 'available');

-- 3. Заказы на аренду
CREATE TABLE `rentals` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `car_id` INT NOT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `total_price` DECIMAL(10, 2) DEFAULT 0,
  `status` ENUM('active', 'completed', 'cancelled') DEFAULT 'active',
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`car_id`) REFERENCES `cars`(`id`) ON DELETE CASCADE
);

-- 4. Журнал аудита (для работы триггеров)
CREATE TABLE `audit_log` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `table_name` VARCHAR(50),
  `action_type` VARCHAR(20),
  `record_id` INT,
  `details` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);