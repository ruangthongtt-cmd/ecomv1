-- Delivery type + hotel fields on orders (auto-created by orders_ensure_delivery_columns()).

-- ALTER TABLE `orders` ADD COLUMN `delivery_type` VARCHAR(20) NULL DEFAULT 'home' AFTER `shipping_country`;
-- ALTER TABLE `orders` ADD COLUMN `hotel_name` VARCHAR(255) NULL AFTER `delivery_type`;
-- ALTER TABLE `orders` ADD COLUMN `hotel_check_in` DATE NULL AFTER `hotel_name`;
-- ALTER TABLE `orders` ADD COLUMN `hotel_room` VARCHAR(50) NULL AFTER `hotel_check_in`;
