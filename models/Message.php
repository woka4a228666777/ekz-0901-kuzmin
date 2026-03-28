<?php

class Message {
    private $conn;
    private $table_name = "messages";

    public $id;
    public $user_id;
    public $username;
    public $message;
    public $created_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create() {
        // Проверяем тип соединения
        if ($this->conn instanceof \PDO) {
            // Используем PDO методы
            $query = "INSERT INTO " . $this->table_name . " SET user_id=:user_id, username=:username, message=:message";
            
            $stmt = $this->conn->prepare($query);
            
            $this->user_id = htmlspecialchars(strip_tags($this->user_id));
            $this->username = htmlspecialchars(strip_tags($this->username));
            $this->message = htmlspecialchars(strip_tags($this->message));
            
            $stmt->bindParam(":user_id", $this->user_id);
            $stmt->bindParam(":username", $this->username);
            $stmt->bindParam(":message", $this->message);
            
            if($stmt->execute()) {
                return true;
            }
        } else {
            // Используем DatabaseFallback методы
            $this->user_id = htmlspecialchars(strip_tags($this->user_id));
            $this->username = htmlspecialchars(strip_tags($this->username));
            $this->message = htmlspecialchars(strip_tags($this->message));
            
            // Добавляем сообщение через DatabaseFallback
            $message_data = [
                'user_id' => $this->user_id,
                'username' => $this->username,
                'message' => $this->message
            ];
            
            $result = $this->conn->addMessage($message_data);
            if ($result) {
                $this->id = $result['id'];
                return true;
            }
        }
        
        return false;
    }

    public function readAll() {
        // Проверяем тип соединения
        if ($this->conn instanceof \PDO) {
            // Используем PDO методы
            $query = "SELECT m.id, m.user_id, m.username, m.message, m.created_at 
                      FROM " . $this->table_name . " m 
                      ORDER BY m.created_at ASC";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            return $stmt;
        } else {
            // Используем DatabaseFallback методы
            $messages = $this->conn->getMessages();
            
            // Сортируем сообщения по времени создания
            usort($messages, function($a, $b) {
                return strtotime($a['created_at']) - strtotime($b['created_at']);
            });
            
            return $messages;
        }
    }

    public function readLast($limit = 50) {
        // Проверяем тип соединения
        if ($this->conn instanceof \PDO) {
            // Используем PDO методы
            $query = "SELECT m.id, m.user_id, m.username, m.message, m.created_at 
                      FROM " . $this->table_name . " m 
                      ORDER BY m.created_at DESC 
                      LIMIT :limit";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":limit", $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt;
        } else {
            // Используем DatabaseFallback методы
            $messages = $this->conn->getMessages();
            
            // Сортируем сообщения по времени создания (новые сначала)
            usort($messages, function($a, $b) {
                return strtotime($b['created_at']) - strtotime($a['created_at']);
            });
            
            // Берем первые $limit сообщений
            return array_slice($messages, 0, $limit);
        }
    }

    public function getNewMessages($last_message_id) {
        // Проверяем тип соединения
        if ($this->conn instanceof \PDO) {
            // Используем PDO методы
            $query = "SELECT m.id, m.user_id, m.username, m.message, m.created_at 
                      FROM " . $this->table_name . " m 
                      WHERE m.id > :last_message_id 
                      ORDER BY m.created_at ASC";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":last_message_id", $last_message_id);
            $stmt->execute();
            
            return $stmt;
        } else {
            // Используем DatabaseFallback методы
            return $this->conn->getNewMessages($last_message_id);
        }
    }
}
?>