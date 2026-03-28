<?php

// CORS заголовки
header('Access-Control-Allow-Origin: http://127.0.0.1:8000');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Credentials: true');
header('Content-Type: application/json');

// Используем абсолютные пути для включения файлов
include_once __DIR__ . '/../config/database.php';
include_once __DIR__ . '/../models/Message.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if(!isset($_SESSION['user_id'])) {
    echo json_encode(array("success" => false, "message" => "Unauthorized"));
    exit();
}

$database = new Database();
$db = $database->getConnection();

$message = new Message($db);

$data = json_decode(file_get_contents("php://input"));

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    if(isset($data->action)) {
        
        if($data->action == 'send') {
            
            if(!empty($data->message)) {
                $message->user_id = $_SESSION['user_id'];
                $message->username = $_SESSION['username'];
                $message->message = $data->message;
                
                if($message->create()) {
                    echo json_encode(array(
                        "success" => true,
                        "message" => "Message sent successfully",
                        "data" => array(
                            "id" => $message->id,
                            "username" => $message->username,
                            "message" => $message->message,
                            "created_at" => date('H:i')
                        )
                    ));
                } else {
                    echo json_encode(array("success" => false, "message" => "Unable to send message"));
                }
            } else {
                echo json_encode(array("success" => false, "message" => "Message content is required"));
            }
            
        } else {
            echo json_encode(array("success" => false, "message" => "Invalid action"));
        }
        
    } else {
        echo json_encode(array("success" => false, "message" => "Action parameter is required"));
    }
    
} elseif($_SERVER['REQUEST_METHOD'] == 'GET') {
    
    if(isset($_GET['action'])) {
        
        if($_GET['action'] == 'get_all') {
            
            $result = $message->readAll();
            $messages_arr = array();
            
            // Обрабатываем результат в зависимости от типа
            if ($result instanceof \PDOStatement) {
                // PDO результат
                while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
                    extract($row);
                    $message_item = array(
                        "id" => $id,
                        "user_id" => $user_id,
                        "username" => $username,
                        "message" => $message,
                        "created_at" => date('H:i', strtotime($created_at)),
                        "is_own" => ($user_id == $_SESSION['user_id'])
                    );
                    array_push($messages_arr, $message_item);
                }
            } else {
                // DatabaseFallback результат (массив)
                foreach ($result as $row) {
                    $message_item = array(
                        "id" => $row['id'],
                        "user_id" => $row['user_id'],
                        "username" => $row['username'],
                        "message" => $row['message'],
                        "created_at" => date('H:i', strtotime($row['created_at'])),
                        "is_own" => ($row['user_id'] == $_SESSION['user_id'])
                    );
                    array_push($messages_arr, $message_item);
                }
            }
            
            echo json_encode(array(
                "success" => true,
                "messages" => $messages_arr
            ));
            
        } elseif($_GET['action'] == 'get_new') {
            
            if(isset($_GET['last_id'])) {
                $last_message_id = $_GET['last_id'];
                $result = $message->getNewMessages($last_message_id);
                $messages_arr = array();
                
                // Обрабатываем результат в зависимости от типа
                if ($result instanceof \PDOStatement) {
                    // PDO результат
                    while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
                        extract($row);
                        $message_item = array(
                            "id" => $id,
                            "user_id" => $user_id,
                            "username" => $username,
                            "message" => $message,
                            "created_at" => date('H:i', strtotime($created_at)),
                            "is_own" => ($user_id == $_SESSION['user_id'])
                        );
                        array_push($messages_arr, $message_item);
                    }
                } else {
                    // DatabaseFallback результат (массив)
                    foreach ($result as $row) {
                        $message_item = array(
                            "id" => $row['id'],
                            "user_id" => $row['user_id'],
                            "username" => $row['username'],
                            "message" => $row['message'],
                            "created_at" => date('H:i', strtotime($row['created_at'])),
                            "is_own" => ($row['user_id'] == $_SESSION['user_id'])
                        );
                        array_push($messages_arr, $message_item);
                    }
                }
                
                echo json_encode(array(
                    "success" => true,
                    "messages" => $messages_arr
                ));
            } else {
                echo json_encode(array("success" => false, "message" => "Last message ID is required"));
            }
            
        } else {
            echo json_encode(array("success" => false, "message" => "Invalid action"));
        }
        
    } else {
        echo json_encode(array("success" => false, "message" => "Action parameter is required"));
    }
    
} else {
    echo json_encode(array("success" => false, "message" => "Invalid request method"));
}

?>