SET NAMES utf8mb4;

DROP DATABASE IF EXISTS korochki_edu;
CREATE DATABASE korochki_edu
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE korochki_edu;

CREATE TABLE accounts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    login_name VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    fio VARCHAR(150) NOT NULL,
    phone_number VARCHAR(20) NOT NULL,
    email_address VARCHAR(100) NOT NULL,
    account_role ENUM('listener', 'admin') NOT NULL DEFAULT 'listener',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE catalog_courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_title VARCHAR(150) NOT NULL,
    hours_count SMALLINT UNSIGNED NOT NULL,
    short_desc VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE applications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    account_id INT NOT NULL,
    course_id INT NOT NULL,
    start_date DATE NOT NULL,
    pay_method ENUM('Наличными', 'Переводом по номеру телефона') NOT NULL,
    app_status ENUM('Новая', 'Идет обучение', 'Обучение завершено') NOT NULL DEFAULT 'Новая',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_applications_account (account_id),
    INDEX idx_applications_course (course_id),
    CONSTRAINT fk_applications_account FOREIGN KEY (account_id) REFERENCES accounts(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_applications_course FOREIGN KEY (course_id) REFERENCES catalog_courses(id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE course_reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    application_id INT NOT NULL UNIQUE,
    account_id INT NOT NULL,
    review_body TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_reviews_account (account_id),
    CONSTRAINT fk_reviews_application FOREIGN KEY (application_id) REFERENCES applications(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_reviews_account FOREIGN KEY (account_id) REFERENCES accounts(id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Справочник курсов дополнительного профессионального образования (по заданию)
INSERT INTO catalog_courses (course_title, hours_count, short_desc) VALUES
('Основы алгоритмизации и программирования', 72, 'Проектирование алгоритмов, базовые структуры данных и практика разработки программ.'),
('Основы веб-дизайна', 64, 'Композиция интерфейсов, цветовые схемы, типографика и адаптивная вёрстка страниц.'),
('Основы проектирования баз данных', 72, 'Реляционная модель, построение ER-диаграмм, нормализация и язык запросов SQL.');

-- Учётные записи для проверки функционала:
-- Администратор: admin_edu / Kseniya2026
-- Слушатели:     morozov2026 / Korochki26, volkova2026 / Korochki26, zaitsev2026 / Korochki26
INSERT INTO accounts (login_name, password_hash, fio, phone_number, email_address, account_role) VALUES
('admin_edu', '$2y$10$7/E7qwi0CGs3clB1OP/lNulITxlht4kIbaWLd1fpu6CneGSo65y4i', 'Администратор Портала', '8(800)555-35-35', 'admin@edu-korochki.ru', 'admin'),
('morozov2026', '$2y$10$gQ4m03iWExBvTRp.WR0pGOyzNWMTxT0GOzk9rjtKLGTikLx7Q0/k.', 'Морозов Илья Сергеевич', '8(921)418-29-14', 'morozov.i@mail.ru', 'listener'),
('volkova2026', '$2y$10$gQ4m03iWExBvTRp.WR0pGOyzNWMTxT0GOzk9rjtKLGTikLx7Q0/k.', 'Волкова Екатерина Андреевна', '8(911)724-63-09', 'volkova.e@yandex.ru', 'listener'),
('zaitsev2026', '$2y$10$gQ4m03iWExBvTRp.WR0pGOyzNWMTxT0GOzk9rjtKLGTikLx7Q0/k.', 'Зайцев Роман Владимирович', '8(952)831-17-45', 'zaitsev.r@inbox.ru', 'listener');

-- Тестовые заявки слушателей (7 записей для демонстрации фильтров, пагинации и отзывов)
INSERT INTO applications (account_id, course_id, start_date, pay_method, app_status) VALUES
(2, 1, '2026-09-08', 'Переводом по номеру телефона', 'Обучение завершено'),
(2, 2, '2026-10-14', 'Наличными', 'Идет обучение'),
(3, 3, '2026-09-12', 'Переводом по номеру телефона', 'Обучение завершено'),
(3, 1, '2026-11-09', 'Наличными', 'Новая'),
(4, 2, '2026-10-21', 'Переводом по номеру телефона', 'Идет обучение'),
(4, 3, '2026-11-24', 'Наличными', 'Новая'),
(2, 3, '2026-12-03', 'Переводом по номеру телефона', 'Новая');

INSERT INTO course_reviews (application_id, account_id, review_body) VALUES
(3, 3, 'Очень полезный курс: понятно объяснили построение ER-диаграмм, нормальные формы и внешние ключи.');
