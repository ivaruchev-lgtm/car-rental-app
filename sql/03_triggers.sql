-- Триггер 1: Автоматический расчет стоимости аренды перед вставкой заказа
CREATE TRIGGER `trg_calc_rental_price_insert`
BEFORE INSERT ON `rentals`
FOR EACH ROW
BEGIN
    DECLARE v_rate DECIMAL(10, 2);
    DECLARE v_days INT;
    SELECT `daily_rate` INTO v_rate FROM `cars` WHERE `id` = NEW.car_id;
    SET v_days = GREATEST(DATEDIFF(NEW.end_date, NEW.start_date), 1);
    SET NEW.total_price = v_rate * v_days;
END //

-- Триггер 2: Смена статуса авто на 'rented' при создании активной аренды
CREATE TRIGGER `trg_car_set_rented`
AFTER INSERT ON `rentals`
FOR EACH ROW
BEGIN
    IF NEW.status = 'active' THEN
        UPDATE `cars` SET `status` = 'rented' WHERE `id` = NEW.car_id;
    END IF;
END //

-- Триггер 3: Возврат авто в статус 'available' при завершении или отмене аренды
CREATE TRIGGER `trg_car_set_available`
AFTER UPDATE ON `rentals`
FOR EACH ROW
BEGIN
    IF NEW.status IN ('completed', 'cancelled') AND OLD.status = 'active' THEN
        UPDATE `cars` SET `status` = 'available' WHERE `id` = NEW.car_id;
    END IF;
END //

-- Триггер 4: Запрет на удаление автомобиля, если он сейчас в аренде
CREATE TRIGGER `trg_prevent_rented_car_delete`
BEFORE DELETE ON `cars`
FOR EACH ROW
BEGIN
    IF OLD.status = 'rented' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Нельзя удалить автомобиль, находящийся в аренде';
    END IF;
END //

-- Триггер 5: Логирование добавления нового автомобиля в аудит
CREATE TRIGGER `trg_audit_car_insert`
AFTER INSERT ON `cars`
FOR EACH ROW
BEGIN
    INSERT INTO `audit_log` (`table_name`, `action_type`, `record_id`, `details`)
    VALUES ('cars', 'INSERT', NEW.id, CONCAT('Добавлено авто: ', NEW.brand, ' ', NEW.model, ' (', NEW.plate_number, ')'));
END //

-- Триггер 6: Логирование изменения цены суточной аренды
CREATE TRIGGER `trg_audit_car_price_update`
AFTER UPDATE ON `cars`
FOR EACH ROW
BEGIN
    IF OLD.daily_rate <> NEW.daily_rate THEN
        INSERT INTO `audit_log` (`table_name`, `action_type`, `record_id`, `details`)
        VALUES ('cars', 'UPDATE_RATE', NEW.id, CONCAT('Цена изменена с ', OLD.daily_rate, ' на ', NEW.daily_rate));
    END IF;
END //