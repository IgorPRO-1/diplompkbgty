-- Удаляем существующего администратора, если он есть
DELETE FROM users WHERE account_id IN (SELECT id FROM accounts WHERE email = 'admin@admin.ru');
DELETE FROM accounts WHERE email = 'admin@admin.ru';

-- Создаем аккаунт администратора с правильным хэшем пароля
INSERT INTO accounts (email, password, role_id) VALUES ('admin@admin.ru', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1);

-- Получаем ID созданного аккаунта
SET @account_id = LAST_INSERT_ID();

-- Создаем пользователя-администратора
INSERT INTO users (first_name, last_name, account_id) VALUES ('Admin', 'Admin', @account_id);

-- Создаем аккаунт менеджера
INSERT INTO accounts (email, password, role_id) VALUES ('manager@manager.ru', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 3);

-- Получаем ID созданного аккаунта менеджера
SET @manager_account_id = LAST_INSERT_ID();

-- Создаем пользователя-менеджера
INSERT INTO users (first_name, last_name, account_id) VALUES ('Manager', 'Manager', @manager_account_id); 