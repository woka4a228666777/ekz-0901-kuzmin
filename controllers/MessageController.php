<?php

header('Content-Type: application/json');

include_once '../config/database.php';
include_once '../models/Message.php';

session_start();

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
            
            $stmt = $message->readAll();
            $messages_arr = array();
            
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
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
            
            echo json_encode(array(
                "success" => true,
                "messages" => $messages_arr
            ));
            
        } elseif($_GET['action'] == 'get_new') {
            
            if(isset($_GET['last_id'])) {
                $last_message_id = $_GET['last_id'];
                $stmt = $message->getNewMessages($last_message_id);
                $messages_arr = array();
                
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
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