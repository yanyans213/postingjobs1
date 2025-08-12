<?php
ob_start();
error_reporting(0);
ini_set('display_errors', 0);

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, PUT, DELETE");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");
header("Access-Control-Allow-Credentials: true");

ob_clean();

require_once 'config.php';
require_once 'auth.php';

try {
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
    
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        ob_clean();
        http_response_code(403);
        echo json_encode(array("message" => "Admin access required"));
        exit();
    }
} catch (Exception $e) {
    ob_clean();
    http_response_code(500);
    echo json_encode(array("message" => "Authentication error: " . $e->getMessage()));
    exit();
}

try {
    $conn = getDbConnection();
    
    // Check if users table exists and create if needed
    $tableCheck = $conn->query("SHOW TABLES LIKE 'users'");
    if ($tableCheck->num_rows == 0) {
        // Create users table
        $createTable = "CREATE TABLE users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            role ENUM('admin', 'user') DEFAULT 'user'
        )";
        
        if ($conn->query($createTable)) {
            // Create default admin user
            $defaultPassword = password_hash('admin123', PASSWORD_DEFAULT);
            $insertAdmin = "INSERT INTO users (username, password, role) VALUES ('admin', '$defaultPassword', 'admin')";
            $conn->query($insertAdmin);
        }
    }
    
    // Check if users table is empty and create default admin
    $userCount = $conn->query("SELECT COUNT(*) as count FROM users");
    if ($userCount && $userCount->fetch_assoc()['count'] == 0) {
        $defaultPassword = password_hash('admin123', PASSWORD_DEFAULT);
        $insertAdmin = "INSERT INTO users (username, password, role) VALUES ('admin', '$defaultPassword', 'admin')";
        $conn->query($insertAdmin);
    }
    
} catch (Exception $e) {
    ob_clean();
    http_response_code(500);
    echo json_encode(array("message" => "Database connection failed: " . $e->getMessage()));
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];

ob_clean();

switch ($method) {
    case 'GET':
        try {
            $stmt = $conn->prepare("SELECT id, username, role FROM users ORDER BY id ASC");
            if (!$stmt) {
                throw new Exception("Failed to prepare statement: " . $conn->error);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            $users = array();
            while ($row = $result->fetch_assoc()) {
                $users[] = $row;
            }
            
            $stmt->close();
            
            http_response_code(200);
            echo json_encode($users);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(array("message" => "Failed to load users: " . $e->getMessage()));
        }
        break;
        
    case 'PUT':
        try {
            $data = json_decode(file_get_contents("php://input"));
            
            if (!isset($data->id) || empty($data->username)) {
                http_response_code(400);
                echo json_encode(array("message" => "Missing user ID or username."));
                break;
            }
            
            $userId = (int)$data->id;
            $username = $data->username;
            $role = isset($data->role) ? $data->role : 'user';
            
            // Validate role
            if (!in_array($role, ['admin', 'user'])) {
                $role = 'user';
            }
            
            $checkStmt = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
            $checkStmt->bind_param("si", $username, $userId);
            $checkStmt->execute();
            $checkResult = $checkStmt->get_result();
            
            if ($checkResult->num_rows > 0) {
                $checkStmt->close();
                http_response_code(409);
                echo json_encode(array("message" => "Username already exists."));
                break;
            }
            $checkStmt->close();
            
            if (!empty($data->password)) {
                if (strlen($data->password) < 6) {
                    http_response_code(400);
                    echo json_encode(array("message" => "Password must be at least 6 characters long."));
                    break;
                }
                $hashedPassword = password_hash($data->password, PASSWORD_DEFAULT);
                $updateStmt = $conn->prepare("UPDATE users SET username = ?, role = ?, password = ? WHERE id = ?");
                $updateStmt->bind_param("sssi", $username, $role, $hashedPassword, $userId);
            } else {
                $updateStmt = $conn->prepare("UPDATE users SET username = ?, role = ? WHERE id = ?");
                $updateStmt->bind_param("ssi", $username, $role, $userId);
            }
            
            if ($updateStmt->execute()) {
                if ($updateStmt->affected_rows > 0) {
                    http_response_code(200);
                    echo json_encode(array(
                        "message" => "User updated successfully.",
                        "username" => $username,
                        "role" => $role
                    ));
                } else {
                    http_response_code(404);
                    echo json_encode(array("message" => "User not found."));
                }
            } else {
                http_response_code(500);
                echo json_encode(array("message" => "Failed to update user.", "error" => $updateStmt->error));
            }
            $updateStmt->close();
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(array("message" => "Update error: " . $e->getMessage()));
        }
        break;
        
    case 'DELETE':
        try {
            $data = json_decode(file_get_contents("php://input"));
            
            if (!isset($data->id)) {
                http_response_code(400);
                echo json_encode(array("message" => "Missing user ID."));
                break;
            }
            
            $userId = (int)$data->id;
            
            // Prevent deleting the current admin user
            if (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $userId) {
                http_response_code(403);
                echo json_encode(array("message" => "Cannot delete your own account."));
                break;
            }
            
            $deleteStmt = $conn->prepare("DELETE FROM users WHERE id = ?");
            $deleteStmt->bind_param("i", $userId);
            
            if ($deleteStmt->execute()) {
                if ($deleteStmt->affected_rows > 0) {
                    http_response_code(200);
                    echo json_encode(array("message" => "User deleted successfully."));
                } else {
                    http_response_code(404);
                    echo json_encode(array("message" => "User not found."));
                }
            } else {
                http_response_code(500);
                echo json_encode(array("message" => "Failed to delete user.", "error" => $deleteStmt->error));
            }
            $deleteStmt->close();
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(array("message" => "Delete error: " . $e->getMessage()));
        }
        break;
        
    default:
        http_response_code(405);
        echo json_encode(array("message" => "Method not allowed."));
        break;
}

$conn->close();
?>
