USE cinema_lab3;

DROP TABLE IF EXISTS storage_demo;

CREATE TABLE storage_demo (
    id_demo INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100) NOT NULL
) ENGINE=MyISAM
  DEFAULT CHARSET=cp1251
  COLLATE=cp1251_general_ci;

INSERT INTO storage_demo (title) VALUES ('Тестовая запись для демонстрации ENGINE и CHARSET');

SHOW TABLE STATUS LIKE 'storage_demo';
SHOW CREATE TABLE storage_demo;

ALTER TABLE storage_demo ENGINE=InnoDB;
ALTER TABLE storage_demo CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

SHOW TABLE STATUS LIKE 'storage_demo';
SHOW CREATE TABLE storage_demo;

/*
Основная идея для отчета:
1. storage_demo сначала создается как MyISAM с кодировкой cp1251.
2. Затем таблица переводится в InnoDB.
3. После этого ее кодировка меняется на utf8mb4.
4. Результат можно показать через SHOW TABLE STATUS и SHOW CREATE TABLE.
*/
