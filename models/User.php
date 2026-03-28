<?php

class User {
    private $conn;
    private $table_name = "users";

    public $id;
    public $username;
    public $password;
    public $created_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function register() {
        // Проверяем тип соединения
        if ($this->conn instanceof \PDO) {
            // Используем PDO методы
            $query = "INSERT INTO " . $this->table_name . " SET username=:username, password=:password";
            
            $stmt = $this->conn->prepare($query);
            
            $this->username = htmlspecialchars(strip_tags($this->username));
            $this->password = htmlspecialchars(strip_tags($this->password));
            
            $hashed_password = password_hash($this->password, PASSWORD_DEFAULT);
            
            $stmt->bindParam(":username", $this->username);
            $stmt->bindParam(":password", $hashed_password);
            
            if($stmt->execute()) {
                return true;
            }
        } else {
            // Используем DatabaseFallback методы
            $this->username = htmlspecialchars(strip_tags($this->username));
            $this->password = htmlspecialchars(strip_tags($this->password));
            
            $hashed_password = password_hash($this->password, PASSWORD_DEFAULT);
            
            // Проверяем, существует ли пользователь
            if ($this->usernameExists()) {
                return false;
            }
            
            // Добавляем пользователя через DatabaseFallback
            $user_data = [
                'username' => $this->username,
                'password' => $hashed_password
            ];
            
            $result = $this->conn->addUser($user_data);
            if ($result) {
                $this->id = $result['id'];
                return true;
            }
        }
        
        return false;
    }

    public function login() {
        // Проверяем тип соединения
        if ($this->conn instanceof \PDO) {
            // Используем PDO методы
            $query = "SELECT id, username, password FROM " . $this->table_name . " WHERE username = :username LIMIT 1";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":username", $this->username);
            $stmt->execute();
            
            if($stmt->rowCount() > 0) {
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if(password_verify($this->password, $row['password'])) {
                    $this->id = $row['id'];
                    $this->username = $row['username'];
                    return true;
                }
            }
        } else {
            // Используем DatabaseFallback методы
            $user = $this->conn->findUserByUsername($this->username);
            
            if ($user && password_verify($this->password, $user['password'])) {
                $this->id = $user['id'];
                $this->username = $user['username'];
                return true;
            }
        }
        
        return false;
    }

    public function usernameExists() {
        // Проверяем тип соединения
        if ($this->conn instanceof \PDO) {
            // Используем PDO методы
            $query = "SELECT id FROM " . $this->table_name . " WHERE username = :username";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":username", $this->username);
            $stmt->execute();
            
            return $stmt->rowCount() > 0;
        } else {
            // Используем DatabaseFallback методы
            $user = $this->conn->findUserByUsername($this->username);
            return $user !== null;
        }
    }
}
?>