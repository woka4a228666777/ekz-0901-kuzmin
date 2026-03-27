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
        
        return false;
    }

    public function readAll() {
        $query = "SELECT m.id, m.user_id, m.username, m.message, m.created_at 
                  FROM " . $this->table_name . " m 
                  ORDER BY m.created_at ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt;
    }

    public function readLast($limit = 50) {
        $query = "SELECT m.id, m.user_id, m.username, m.message, m.created_at 
                  FROM " . $this->table_name . " m 
                  ORDER BY m.created_at DESC 
                  LIMIT :limit";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":limit", $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt;
    }

    public function getNewMessages($last_message_id) {
        $query = "SELECT m.id, m.user_id, m.username, m.message, m.created_at 
                  FROM " . $this->table_name . " m 
                  WHERE m.id > :last_message_id 
                  ORDER BY m.created_at ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":last_message_id", $last_message_id);
        $stmt->execute();
        
        return $stmt;
    }
}
?>