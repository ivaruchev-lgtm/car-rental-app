-- Процедура 1: Оформление новой аренды с проверкой доступности авто
CREATE PROCEDURE `sp_create_rental`(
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
END //

-- Процедура 2: Завершение аренды
CREATE PROCEDURE `sp_complete_rental`(IN p_rental_id INT)
BEGIN
    UPDATE `rentals` SET `status` = 'completed' WHERE `id` = p_rental_id;
END //

-- Процедура 3: Подсчет выручки за выбранный период
CREATE PROCEDURE `sp_get_revenue`(
    IN p_from DATE,
    IN p_to DATE,
    OUT p_total DECIMAL(10, 2)
)
BEGIN
    SELECT IFNULL(SUM(`total_price`), 0) INTO p_total
    FROM `rentals`
    WHERE `status` = 'completed' AND `start_date` >= p_from AND `end_date` <= p_to;
END //