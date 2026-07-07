-- Add Chinese display name for categories (run once on existing DB)
-- USE your database name;

ALTER TABLE `categories`
    ADD COLUMN `name_cn` VARCHAR(100) DEFAULT NULL AFTER `name_th`;

UPDATE `categories` SET `name_cn` = '厨房餐饮' WHERE `id` = 1;
UPDATE `categories` SET `name_cn` = '美妆护肤' WHERE `id` = 2;
UPDATE `categories` SET `name_cn` = '手机配件' WHERE `id` = 3;
UPDATE `categories` SET `name_cn` = '文具' WHERE `id` = 4;
UPDATE `categories` SET `name_cn` = '玩具游戏' WHERE `id` = 5;
UPDATE `categories` SET `name_cn` = '零食食品' WHERE `id` = 6;
UPDATE `categories` SET `name_cn` = '健康养生' WHERE `id` = 7;
UPDATE `categories` SET `name_cn` = '浴室用品' WHERE `id` = 8;
UPDATE `categories` SET `name_cn` = '家居装饰' WHERE `id` = 9;
UPDATE `categories` SET `name_cn` = '箱包收纳' WHERE `id` = 10;
UPDATE `categories` SET `name_cn` = '袜子服饰' WHERE `id` = 11;
UPDATE `categories` SET `name_cn` = '发饰用品' WHERE `id` = 12;
UPDATE `categories` SET `name_cn` = '清洁用品' WHERE `id` = 13;
UPDATE `categories` SET `name_cn` = '工具五金' WHERE `id` = 14;
UPDATE `categories` SET `name_cn` = '宠物用品' WHERE `id` = 15;
UPDATE `categories` SET `name_cn` = '汽车用品' WHERE `id` = 16;
UPDATE `categories` SET `name_cn` = '园艺绿植' WHERE `id` = 17;
UPDATE `categories` SET `name_cn` = '运动健身' WHERE `id` = 18;
UPDATE `categories` SET `name_cn` = '收纳整理' WHERE `id` = 19;
UPDATE `categories` SET `name_cn` = '珠宝饰品' WHERE `id` = 20;
UPDATE `categories` SET `name_cn` = '眼镜太阳镜' WHERE `id` = 21;
UPDATE `categories` SET `name_cn` = '旅行用品' WHERE `id` = 22;
UPDATE `categories` SET `name_cn` = '派对用品' WHERE `id` = 23;
UPDATE `categories` SET `name_cn` = '手工DIY' WHERE `id` = 24;
UPDATE `categories` SET `name_cn` = '电子配件' WHERE `id` = 25;
UPDATE `categories` SET `name_cn` = '婴童用品' WHERE `id` = 26;
UPDATE `categories` SET `name_cn` = '季节性商品' WHERE `id` = 27;
UPDATE `categories` SET `name_cn` = '泰国纪念品' WHERE `id` = 28;
UPDATE `categories` SET `name_cn` = '内衣基础款' WHERE `id` = 29;
UPDATE `categories` SET `name_cn` = '办公用品' WHERE `id` = 30;
