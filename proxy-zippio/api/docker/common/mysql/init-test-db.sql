-- Optional init: create app_test on the primary DB if not using api-mysql-test.
-- PHPUnit / DB_TEST_* (see .env.example DB_TEST_DATABASE).
CREATE DATABASE IF NOT EXISTS `app_test` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON `app_test`.* TO 'app'@'%';
FLUSH PRIVILEGES;
