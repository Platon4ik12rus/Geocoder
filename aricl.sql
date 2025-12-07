--- Структура таблицы `shop`

-- CREATE TABLE IF NOT EXISTS `shop` (
-- `id` int(11) NOT NULL AUTO_INCREMENT,
-- `article` char(10) NOT NULL,
-- `dealer` char(10) NOT NULL,
-- `price` float NOT NULL,
-- PRIMARY KEY (`id`))CHARSET=utf8 AUTO_INCREMENT=1;

-- INSERT INTO `shop` (`id`, `article`, `dealer`, `price`) VALUES
-- (1, '0001', 'B', 3.99),
-- (2, '0002', 'A', 10.99),
-- (3, '0003', 'C', 1.69),
-- (4, '0004', 'D', 19.95),
-- (5, '0005', 'E', 21.05),
-- (6, '0001', 'A', 3.32),
-- (7, '0002', 'D', 10.99);


SELECT article,MAX(price) AS max_price FROM shop GROUP BY article ;

SELECT s1.article, s1.dealer, s1.price FROM shop s1
JOIN (
    SELECT article,MAX(price) AS max_price FROM shop GROUP BY article
) s2 
ON s1.article = s2.article AND s1.price = s2.max_price ORDER BY s1.article;
