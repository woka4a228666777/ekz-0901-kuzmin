<?php

class DatabaseFallback {
    private $data_dir = __DIR__ . '/../data/';
    private $users_file = 'users.json';
    private $messages_file = 'messages.json';

    public function __construct() {
        // Создаем директорию для данных если ее нет
        if (!file_exists($this->data_dir)) {
            mkdir($this->data_dir, 0777, true);
        }
        
        // Инициализируем файлы данных если их нет
        $this->initializeDataFiles();
    }

    private function initializeDataFiles() {
        // Файл пользователей
        if (!file_exists($this->data_dir . $this->users_file)) {
            $initial_users = [
                [
                    'id' => 1,
                    'username' => 'admin',
                    'password' => password_hash('password', PASSWORD_DEFAULT),
                    'created_at' => date('Y-m-d H:i:s')
                ],
                [
                    'id' => 2,
                    'username' => 'user1',
                    'password' => password_hash('password', PASSWORD_DEFAULT),
                    'created_at' => date('Y-m-d H:i:s')
                ],
                [
                    'id' => 3,
                    'username' => 'user2',
                    'password' => password_hash('password', PASSWORD_DEFAULT),
                    'created_at' => date('Y-m-d H:i:s')
                ]
            ];
            file_put_contents($this->data_dir . $this->users_file, json_encode($initial_users, JSON_PRETTY_PRINT));
        }

        // Файл сообщений
        if (!file_exists($this->data_dir . $this->messages_file)) {
            $initial_messages = [
                [
                    'id' => 1,
                    'user_id' => 1,
                    'username' => 'admin',
                    'message' => 'Добро пожаловать в чат!',
                    'created_at' => date('Y-m-d H:i:s')
                ],
                [
                    'id' => 2,
                    'user_id' => 2,
                    'username' => 'user1',
                    'message' => 'Привет всем!',
                    'created_at' => date('Y-m-d H:i:s')
                ],
                [
                    'id' => 3,
                    'user_id' => 3,
                    'username' => 'user2',
                    'message' => 'Как дела?',
                    'created_at' => date('Y-m-d H:i:s')
                ]
            ];
            file_put_contents($this->data_dir . $this->messages_file, json_encode($initial_messages, JSON_PRETTY_PRINT));
        }
    }

    public function getConnection() {
        // Возвращаем этот объект как "connection"
        return $this;
    }

    // Методы для работы с пользователями
    public function getUsers() {
        $data = file_get_contents($this->data_dir . $this->users_file);
        return json_decode($data, true);
    }

    public function saveUsers($users) {
        file_put_contents($this->data_dir . $this->users_file, json_encode($users, JSON_PRETTY_PRINT));
    }

    public function findUserByUsername($username) {
        $users = $this->getUsers();
        foreach ($users as $user) {
            if ($user['username'] === $username) {
                return $user;
            }
        }
        return null;
    }

    public function addUser($user_data) {
        $users = $this->getUsers();
        
        // Генерируем новый ID
        $new_id = 1;
        if (!empty($users)) {
            $new_id = max(array_column($users, 'id')) + 1;
        }
        
        $user_data['id'] = $new_id;
        $user_data['created_at'] = date('Y-m-d H:i:s');
        
        $users[] = $user_data;
        $this->saveUsers($users);
        
        return $user_data;
    }

    // Методы для работы с сообщениями
    public function getMessages() {
        $data = file_get_contents($this->data_dir . $this->messages_file);
        return json_decode($data, true);
    }

    public function saveMessages($messages) {
        file_put_contents($this->data_dir . $this->messages_file, json_encode($messages, JSON_PRETTY_PRINT));
    }

    public function addMessage($message_data) {
        $messages = $this->getMessages();
        
        // Генерируем новый ID
        $new_id = 1;
        if (!empty($messages)) {
            $new_id = max(array_column($messages, 'id')) + 1;
        }
        
        $message_data['id'] = $new_id;
        $message_data['created_at'] = date('Y-m-d H:i:s');
        
        $messages[] = $message_data;
        $this->saveMessages($messages);
        
        return $message_data;
    }

    public function getNewMessages($last_message_id) {
        $messages = $this->getMessages();
        $new_messages = [];
        
        foreach ($messages as $message) {
            if ($message['id'] > $last_message_id) {
                $new_messages[] = $message;
            }
        }
        
        return $new_messages;
    }
}

?>