<?php
session_start();

function checkAuth() {
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(array("message" => "Unauthorized access. Please log in."));
        exit();
    }
}

function checkAdminAuth() {
    checkAuth();
    if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(array("message" => "Access denied. Admin privileges required."));
        exit();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    header('Content-Type: application/json');
    
    if (isset($_SESSION['user_id']) && isset($_SESSION['username']) && isset($_SESSION['user_role'])) {
        // Verify session is still valid
        if (!empty($_SESSION['user_id']) && !empty($_SESSION['username'])) {
            echo json_encode(array(
                "authenticated" => true,
                "username" => $_SESSION['username'],
                "role" => $_SESSION['user_role'],
                "user_id" => $_SESSION['user_id']
            ));
        } else {
            http_response_code(401);
            echo json_encode(array(
                "authenticated" => false,
                "message" => "Invalid session data"
            ));
        }
    } else {
        http_response_code(401);
        echo json_encode(array(
            "authenticated" => false,
            "message" => "No active session"
        ));
    }
}
?>
