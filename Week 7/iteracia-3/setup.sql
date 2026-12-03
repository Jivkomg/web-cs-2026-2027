-- Изпълнете в phpMyAdmin → таб SQL
SET NAMES utf8mb4;   -- заявките в този файл са в UTF-8
CREATE DATABASE IF NOT EXISTS university CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE university;

DROP TABLE IF EXISTS electives;

CREATE TABLE electives (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(128) NOT NULL,
    description VARCHAR(1024),
    lecturer VARCHAR(128) NOT NULL
);

INSERT INTO electives (title, description, lecturer) VALUES
    ('Програмиране с Go', 'Да научим Go', 'Николай Бачийски'),
    ('АКДУ', 'Да завършим', 'Светлин Иванов'),
    ('Уеб технологии', 'Да научим уеба', 'Милен Петров');
