<?php
/**
 * Тестовый скрипт для проверки подключения к базе данных
 * Запуск: php test_connection.php
 */

// Проверяем, установлен ли PHP
if (!extension_loaded('pdo_mysql')) {
    die("Ошибка: Расширение PDO MySQL не установлено.\n");
}

// Подключаем конфигурацию базы данных
include_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

if ($db) {
    echo "✅ Успешное подключение к базе данных!\n";
    echo "🔗 Соединение: " . $db->getAttribute(PDO::ATTR_CONNECTION_STATUS) . "\n";
    
    // Проверяем существование таблиц
    try {
        $tables = $db->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
        
        if (empty($tables)) {
            echo "⚠️ Таблицы не найдены. Запустите database/setup.sql в MySQL\n";
        } else {
            echo "📊 Найдены таблицы: " . implode(', ', $tables) . "\n";
            
            // Проверяем таблицу пользователей
            $users = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
            echo "👥 Пользователей в базе: " . $users . "\n";
            
            // Проверяем таблицу сообщений
            $messages = $db->query("SELECT COUNT(*) FROM messages")->fetchColumn();
            echo "💬 Сообщений в базе: " . $messages . "\n";
        }
        
    } catch (PDOException $e) {
        echo "❌ Ошибка при проверке таблиц: " . $e->getMessage() . "\n";
        echo "💡 Запустите: mysql -u root -p < database/setup.sql\n";
    }
    
} else {
    echo "❌ Не удалось подключиться к базе данных\n";
    echo "Проверьте:\n";
    echo "1. Запущен ли MySQL сервер\n";
    echo "2. Правильность настроек в config/database.php\n";
    echo "3. Существует ли база данных 'chat_app'\n";
}

// Проверяем поддержку сессий
if (function_exists('session_start')) {
    echo "✅ Поддержка сессий доступна\n";
} else {
    echo "❌ Поддержка сессий недоступна\n";
}

// Проверяем необходимые функции безопасности
$functions = ['password_hash', 'password_verify', 'htmlspecialchars'];
foreach ($functions as $func) {
    if (function_exists($func)) {
        echo "✅ Функция $func доступна\n";
    } else {
        echo "❌ Функция $func недоступна\n";
    }
}

echo "\n🎯 Для запуска сервера выполните: php -S localhost:8000\n";
?>