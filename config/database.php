<?php

class Database {
    private $host = 'localhost';
    private $db_name = 'chat_app';
    private $username = 'root';
    private $password = '';
    private $conn;

    public function getConnection() {
        $this->conn = null;

        try {
            // Пытаемся подключиться к MySQL
            $this->conn = new PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name, $this->username, $this->password);
            $this->conn->exec("set names utf8");
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Проверяем существование таблиц в MySQL
            $tables = $this->conn->query("SHOW TABLES LIKE 'users'")->fetch();
            if (!$tables) {
                // Таблиц нет, создаем их
                $this->createTables($this->conn, 'mysql');
            }
            
        } catch(PDOException $exception) {
            try {
                // Пытаемся использовать SQLite
                $this->conn = new PDO("sqlite:chat_app.db");
                $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                
                // Создаем таблицы в SQLite если их нет
                $this->createTables($this->conn, 'sqlite');
            } catch (PDOException $e) {
                // SQLite тоже недоступен, используем файловую систему
                include_once __DIR__ . '/database_fallback.php';
                $this->conn = new DatabaseFallback();
            }
        }

        return $this->conn;
    }

    private function createTables($conn, $db_type) {
        // Таблица пользователей
        if ($db_type === 'mysql') {
            $conn->exec("CREATE TABLE IF NOT EXISTS users (
                id INT AUTO_INCREMENT PRIMARY KEY,
                username VARCHAR(50) NOT NULL UNIQUE,
                password VARCHAR(255) NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )");

            $conn->exec("CREATE TABLE IF NOT EXISTS messages (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                username VARCHAR(50) NOT NULL,
                message TEXT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            )");
        } else {
            // SQLite
            $conn->exec("CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT NOT NULL UNIQUE,
                password TEXT NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )");

            $conn->exec("CREATE TABLE IF NOT EXISTS messages (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                username TEXT NOT NULL,
                message TEXT NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )");
        }

        // Вставляем тестовые данные если таблицы пустые
        $userCount = $conn->query("SELECT COUNT(*) FROM users")->fetchColumn();
        if ($userCount == 0) {
            $hashed_password = password_hash('password', PASSWORD_DEFAULT);
            $conn->exec("INSERT INTO users (username, password) VALUES 
                ('admin', '$hashed_password'),
                ('user1', '$hashed_password'),
                ('user2', '$hashed_password')
            ");

            $conn->exec("INSERT INTO messages (user_id, username, message) VALUES 
                (1, 'admin', 'Добро пожаловать в чат!'),
                (2, 'user1', 'Привет всем!'),
                (3, 'user2', 'Как дела?')
            ");
        }
    }
}

?>