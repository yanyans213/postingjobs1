<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

require_once 'config.php';
require_once 'auth.php';

checkAdminAuth();

$conn = getDbConnection();

$data = json_decode(file_get_contents("php://input"));

if (!empty($data->username) && !empty($data->password)) {
    $username = $conn->real_escape_string($data->username);
    $password = $data->password;
    $role = isset($data->role) ? $conn->real_escape_string($data->role) : 'user';
    
    // Validate role
    if (!in_array($role, ['admin', 'user'])) {
        $role = 'user';
    }
    
    // Basic password validation
    if (strlen($password) < 6) {
        http_response_code(400);
        echo json_encode(array("message" => "Password must be at least 6 characters long."));
        $conn->close();
        exit();
    }
    
    // Check if username already exists
    $checkSql = "SELECT id FROM users WHERE username = '$username'";
    $checkResult = $conn->query($checkSql);
    
    if ($checkResult === false) {
        http_response_code(500);
        echo json_encode(array("message" => "Database query failed.", "error" => $conn->error));
        $conn->close();
        exit();
    }
    
    if ($checkResult->num_rows > 0) {
        http_response_code(409);
        echo json_encode(array("message" => "Username already exists."));
        $conn->close();
        exit();
    }
    
    // Hash the password for security
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    
    $sql = "INSERT INTO users (username, password, role) VALUES ('$username', '$hashedPassword', '$role')";
    
    if ($conn->query($sql) === TRUE) {
        http_response_code(201);
        echo json_encode(array(
            "message" => "User created successfully.", 
            "username" => $username,
            "role" => $role
        ));
    } else {
        http_response_code(500);
        echo json_encode(array("message" => "Failed to create user.", "error" => $conn->error));
    }
} else {
    http_response_code(400);
    echo json_encode(array("message" => "Missing username or password."));
}

$conn->close();
?>
