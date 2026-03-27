<?php
// Простой тестовый скрипт для проверки PHP
echo "✅ PHP работает правильно!\n";
echo "Версия PHP: " . PHP_VERSION . "\n";
echo "Текущая директория: " . __DIR__ . "\n";

// Проверяем необходимые расширения
$extensions = ['pdo', 'pdo_sqlite', 'session', 'json'];
foreach ($extensions as $ext) {
    if (extension_loaded($ext)) {
        echo "✅ Расширение $ext доступно\n";
    } else {
        echo "❌ Расширение $ext недоступно\n";
    }
}

// Проверяем возможность создания файлов
try {
    file_put_contents('test_write.txt', 'test');
    unlink('test_write.txt');
    echo "✅ Запись файлов доступна\n";
} catch (Exception $e) {
    echo "❌ Ошибка записи файлов: " . $e->getMessage() . "\n";
}

echo "🎯 Для запуска сервера используйте: C:\\PHP\\php.exe -S localhost:8000\n";
?>git init