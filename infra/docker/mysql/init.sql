-- Banco descartável para os testes automatizados (PHPUnit contra MySQL real, ADR-008).
CREATE DATABASE IF NOT EXISTS demo_base_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON demo_base_testing.* TO 'demo_base'@'%';
FLUSH PRIVILEGES;
