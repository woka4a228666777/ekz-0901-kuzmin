<?php

// CORS заголовки для разрешения кросс-доменных запросов
header('Access-Control-Allow-Origin: http://127.0.0.1:8000');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Credentials: true');

// Обработка preflight OPTIONS запросов
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

session_start();

// Получаем путь запроса
$request_uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$script_name = $_SERVER['SCRIPT_NAME'];

// Убираем путь к скрипту из URI
$base_path = dirname($script_name);
if ($base_path === '/') $base_path = '';
$path = substr($request_uri, strlen($base_path));
$path = trim($path, '/');

// Разделяем путь на части
$path_parts = explode('/', $path);

// Обработка статических файлов (CSS, JS, изображения)
$static_extensions = ['css', 'js', 'png', 'jpg', 'jpeg', 'gif', 'ico', 'svg'];
if (!empty($path_parts[0])) {
    $file_extension = pathinfo($path_parts[0], PATHINFO_EXTENSION);
    
    if (in_array($file_extension, $static_extensions)) {
        // Это статический файл - пытаемся его отдать
        $file_path = __DIR__ . '/' . $path_parts[0];
        
        if (file_exists($file_path) && is_file($file_path)) {
            // Определяем MIME тип
            $mime_types = [
                'css' => 'text/css',
                'js' => 'application/javascript',
                'png' => 'image/png',
                'jpg' => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'gif' => 'image/gif',
                'ico' => 'image/x-icon',
                'svg' => 'image/svg+xml'
            ];
            
            $mime_type = $mime_types[$file_extension] ?? 'application/octet-stream';
            
            header('Content-Type: ' . $mime_type);
            readfile($file_path);
            exit;
        } else {
            http_response_code(404);
            echo "File not found";
            exit;
        }
    }
}

// Обработка API маршрутов
if ($path_parts[0] === 'api') {
    header('Content-Type: application/json');
    
    if (isset($path_parts[1])) {
        switch ($path_parts[1]) {
            case 'auth':
                include 'controllers/AuthController.php';
                break;
            case 'messages':
                include 'controllers/MessageController.php';
                break;
            default:
                http_response_code(404);
                echo json_encode(array("success" => false, "message" => "API endpoint not found"));
                break;
        }
    } else {
        http_response_code(404);
        echo json_encode(array("success" => false, "message" => "API endpoint not specified"));
    }
    exit;
}

// Главная страница - показываем HTML интерфейс
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DevChat | Server Side Project TSPK</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
</head>
<body>

    <div class="chat-container">
        <!-- Сайдбар со списком пользователей (визуальный) -->
        <aside class="sidebar">
            <div class="logo">DevChat TSPK</div>
            <div class="user-profile">
                <div class="avatar">
                    <?php echo isset($_SESSION['username']) ? substr($_SESSION['username'], 0, 2) : 'GU' ; ?>
                </div>
                <span><?php echo isset($_SESSION['username']) ? $_SESSION['username'] : 'Гость' ; ?></span>
            </div>
            <div class="users-list">
                <div class="user-item active">
                    <div class="status-dot"></div>
                    <span>Общий чат</span>
                </div>
                <div class="user-item">
                    <div class="status-dot offline"></div>
                    <span>Преподаватель</span>
                </div>
            </div>
        </aside>

        <!-- Основная область чата -->
        <main class="chat-area">
            <header class="chat-header">
                <h3># общий-чат</h3>
                <?php if(isset($_SESSION['user_id'])): ?>
                    <button class="btn-logout" onclick="logout()">Выйти</button>
                <?php else: ?>
                    <div class="auth-buttons">
                        <button class="btn-login" onclick="showLogin()">Вход</button>
                        <button class="btn-register" onclick="showRegister()">Регистрация</button>
                    </div>
                <?php endif; ?>
            </header>

            <!-- Сюда будут подгружаться сообщения -->
            <div class="messages-box" id="messagesBox">
                <?php if(!isset($_SESSION['user_id'])): ?>
                    <div class="welcome-message">
                        <div class="message incoming">
                            <div class="message-info">
                                <span class="author">System</span>
                                <span class="time"><?php echo date('H:i'); ?></span>
                            </div>
                            <div class="text">Добро пожаловать в чат! Пожалуйста, войдите или зарегистрируйтесь.</div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Форма отправки -->
            <?php if(isset($_SESSION['user_id'])): ?>
                <form class="input-area" id="chatForm">
                    <input type="text" name="message" placeholder="Введите сообщение..." required autocomplete="off">
                    <button type="submit">➤</button>
                </form>
            <?php endif; ?>
        </main>
    </div>

    <!-- Модальные окна для авторизации -->
    <div class="modal" id="authModal" style="display: none;">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h3 id="modalTitle">Авторизация</h3>
            <form id="authForm">
                <input type="text" id="username" name="username" placeholder="Логин" required>
                <input type="password" id="password" name="password" placeholder="Пароль" required>
                <button type="submit" id="authSubmit">Войти</button>
            </form>
            <p id="authSwitch"></p>
        </div>
    </div>

    <script src="app.js"></script>
    
    <style>
    
        :root {
            --bg-color: #0f172a;
            --sidebar-bg: #1e293b;
            --chat-bg: #0f172a;
            --msg-incoming: #334155;
            --msg-outgoing: #3b82f6;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-color);
            color: var(--text-main);
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .chat-container {
            width: 90%;
            max-width: 1200px;
            height: 85vh;
            background: rgba(30, 41, 59, 0.7);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            display: flex;
            overflow: hidden;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
        }

        /* Sidebar */
        .sidebar {
            width: 280px;
            background: rgba(15, 23, 42, 0.5);
            border-right: 1px solid rgba(255, 255, 255, 0.05);
            padding: 20px;
            display: flex;
            flex-direction: column;
        }

        .logo { font-size: 1.5rem; font-weight: 700; color: var(--msg-outgoing); margin-bottom: 30px; }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 10px;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 20px;
        }

        .avatar {
            width: 40px; height: 40px;
            background: var(--msg-outgoing);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 0.8rem; font-weight: bold;
        }

        .users-list .user-item {
            padding: 10px;
            border-radius: 8px;
            cursor: pointer;
            display: flex; align-items: center; gap: 10px;
            color: var(--text-muted);
            transition: 0.3s;
        }

        .users-list .user-item:hover, .users-list .user-item.active {
            background: rgba(255,255,255,0.05);
            color: var(--text-main);
        }

        .status-dot { width: 8px; height: 8px; border-radius: 50%; background: #22c55e; }
        .status-dot.offline { background: #64748b; }

        /* Chat Area */
        .chat-area {
            flex: 1;
            display: flex;
            flex-direction: column;
            background: rgba(15, 23, 42, 0.3);
        }

        .chat-header {
            padding: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            display: flex; justify-content: space-between; align-items: center;
        }

        .btn-logout {
            background: transparent; border: 1px solid #ef4444; color: #ef4444;
            padding: 5px 15px; border-radius: 5px; cursor: pointer;
        }

        .auth-buttons {
            display: flex;
            gap: 10px;
        }

        .btn-login, .btn-register {
            background: transparent; border: 1px solid #3b82f6; color: #3b82f6;
            padding: 5px 15px; border-radius: 5px; cursor: pointer;
        }

        .btn-register {
            border-color: #10b981; color: #10b981;
        }

        /* Messages */
        .messages-box {
            flex: 1;
            padding: 20px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        /* Скроллбар */
        .messages-box::-webkit-scrollbar { width: 6px; }
        .messages-box::-webkit-scrollbar-thumb { background: #334155; border-radius: 3px; }

        .message {
            max-width: 70%;
            padding: 12px 16px;
            border-radius: 12px;
            font-size: 0.95rem;
            line-height: 1.4;
            position: relative;
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

        .message.incoming {
            align-self: flex-start;
            background: var(--msg-incoming);
            border-bottom-left-radius: 2px;
        }

        .message.outgoing {
            align-self: flex-end;
            background: var(--msg-outgoing);
            border-bottom-right-radius: 2px;
        }

        .message-info {
            font-size: 0.75rem;
            color: rgba(255,255,255,0.6);
            margin-bottom: 4px;
            display: flex; justify-content: space-between; gap: 10px;
        }

        /* Input Area */
        .input-area {
            padding: 20px;
            background: rgba(15, 23, 42, 0.5);
            display: flex;
            gap: 10px;
        }

        .input-area input {
            flex: 1;
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.1);
            padding: 12px 20px;
            border-radius: 25px;
            color: white;
            outline: none;
        }

        .input-area input:focus { border-color: var(--msg-outgoing); }

        .input-area button {
            background: var(--msg-outgoing);
            border: none;
            width: 45px; height: 45px;
            border-radius: 50%;
            color: white;
            font-size: 1.2rem;
            cursor: pointer;
            transition: 0.2s;
        }

        .input-area button:hover { transform: scale(1.1); }

        /* Modal */
        .modal {
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.7);
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .modal-content {
            background: var(--sidebar-bg);
            padding: 30px;
            border-radius: 15px;
            width: 90%;
            max-width: 400px;
            position: relative;
        }

        .close {
            position: absolute;
            top: 15px;
            right: 15px;
            font-size: 24px;
            cursor: pointer;
        }

        .modal-content h3 {
            margin-bottom: 20px;
            text-align: center;
        }

        .modal-content form {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .modal-content input {
            padding: 12px;
            border-radius: 8px;
            border: 1px solid rgba(255,255,255,0.1);
            background: rgba(255,255,255,0.05);
            color: white;
        }

        .modal-content button {
            background: var(--msg-outgoing);
            color: white;
            border: none;
            padding: 12px;
            border-radius: 8px;
            cursor: pointer;
        }

        .modal-content p {
            text-align: center;
            margin-top: 15px;
            color: var(--text-muted);
            cursor: pointer;
        }

        /* Mobile */
        @media (max-width: 768px) {
            .sidebar { display: none; }
            .chat-container { width: 100%; height: 100vh; border-radius: 0; border: none; }
        }
    
    </style>
    
</body>
</html>
<?php
?>