<?php

class DatabaseSQLite {
    private $db_file = 'chat_app.db';
    private $conn;

    public function getConnection() {
        $this->conn = null;

        try {
            // Создаем базу данных SQLite в текущей директории
            $this->conn = new PDO("sqlite:" . $this->db_file);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Создаем таблицы если их нет
            $this->createTables();
            
        } catch(PDOException $exception) {
            echo "Connection error: " . $exception->getMessage();
        }

        return $this->conn;
    }

    private function createTables() {
        // Таблица пользователей
        $this->conn->exec("CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NOT NULL UNIQUE,
            password TEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        // Таблица сообщений
        $this->conn->exec("CREATE TABLE IF NOT EXISTS messages (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            username TEXT NOT NULL,
            message TEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )");

        // Вставляем тестовые данные
        $this->insertSampleData();
    }

    private function insertSampleData() {
        // Проверяем, есть ли уже пользователи
        $stmt = $this->conn->query("SELECT COUNT(*) FROM users");
        $count = $stmt->fetchColumn();

        if ($count == 0) {
            // Хешируем пароли
            $hashed_password = password_hash('password', PASSWORD_DEFAULT);
            
            // Вставляем тестовых пользователей
            $this->conn->exec("INSERT INTO users (username, password) VALUES 
                ('admin', '$hashed_password'),
                ('user1', '$hashed_password'),
                ('user2', '$hashed_password')
            ");

            // Вставляем тестовые сообщения
            $this->conn->exec("INSERT INTO messages (user_id, username, message) VALUES 
                (1, 'admin', 'Добро пожаловать в чат!'),
                (2, 'user1', 'Привет всем!'),
                (3, 'user2', 'Как дела?')
            ");
        }
    }
}

// Альтернативная функция для использования SQLite вместо MySQL
function getDatabaseConnection() {
    // Проверяем, доступен ли MySQL
    try {
        $mysql_db = new Database();
        $conn = $mysql_db->getConnection();
        if ($conn) {
            return $conn;
        }
    } catch (Exception $e) {
        // MySQL недоступен, используем SQLite
        $sqlite_db = new DatabaseSQLite();
        return $sqlite_db->getConnection();
    }
}

?>