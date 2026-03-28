<?php

// CORS заголовки
header('Access-Control-Allow-Origin: http://127.0.0.1:8000');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Credentials: true');
header('Content-Type: application/json');

// Используем абсолютные пути для включения файлов
include_once __DIR__ . '/../config/database.php';
include_once __DIR__ . '/../models/User.php';

$database = new Database();
$db = $database->getConnection();

$user = new User($db);

$data = json_decode(file_get_contents("php://input"));

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    if(isset($data->action)) {
        
        if($data->action == 'register') {
            
            if(!empty($data->username) && !empty($data->password)) {
                $user->username = $data->username;
                $user->password = $data->password;
                
                if(!$user->usernameExists()) {
                    if($user->register()) {
                        if (session_status() === PHP_SESSION_NONE) {
                            session_start();
                        }
                        $_SESSION['user_id'] = $user->id;
                        $_SESSION['username'] = $user->username;
                        
                        echo json_encode(array(
                            "success" => true,
                            "message" => "User registered successfully",
                            "user" => array(
                                "id" => $user->id,
                                "username" => $user->username
                            )
                        ));
                    } else {
                        echo json_encode(array("success" => false, "message" => "Unable to register user"));
                    }
                } else {
                    echo json_encode(array("success" => false, "message" => "Username already exists"));
                }
            } else {
                echo json_encode(array("success" => false, "message" => "Username and password are required"));
            }
            
        } elseif($data->action == 'login') {
            
            if(!empty($data->username) && !empty($data->password)) {
                $user->username = $data->username;
                $user->password = $data->password;
                
                if($user->login()) {
                    if (session_status() === PHP_SESSION_NONE) {
                        session_start();
                    }
                    $_SESSION['user_id'] = $user->id;
                    $_SESSION['username'] = $user->username;
                    
                    echo json_encode(array(
                        "success" => true,
                        "message" => "Login successful",
                        "user" => array(
                            "id" => $user->id,
                            "username" => $user->username
                        )
                    ));
                } else {
                    echo json_encode(array("success" => false, "message" => "Invalid credentials"));
                }
            } else {
                echo json_encode(array("success" => false, "message" => "Username and password are required"));
            }
            
        } elseif($data->action == 'logout') {
            
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            session_unset();
            session_destroy();
            
            echo json_encode(array("success" => true, "message" => "Logged out successfully"));
            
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