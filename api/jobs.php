<?php
ob_start();
error_reporting(0);
ini_set('display_errors', 0);

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

require_once 'config.php';
require_once 'auth.php'; // auth.php now starts the session

try {
    ob_clean();
    
    checkAuth(); // Ensure user is authenticated for all job operations

    $conn = getDbConnection();
    if (!$conn) {
        ob_clean();
        http_response_code(500);
        echo json_encode(array("message" => "Database connection failed."));
        exit;
    }
    
    $method = $_SERVER['REQUEST_METHOD'];

    // Define the upload directory
    $upload_dir = __DIR__ . "/../uploads/pdfs/";
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true); // Create directory if it doesn't exist
    }

    // Handle method spoofing for PUT requests
    if ($method === 'POST' && isset($_POST['_method']) && $_POST['_method'] === 'PUT') {
        $method = 'PUT'; // Treat this POST request as a PUT
    }

    ob_clean();

    switch ($method) {
        case 'GET':
            handleGetRequest($conn);
            break;
        case 'POST':
            handlePostRequest($conn, $upload_dir);
            break;
        case 'PUT': // This case will now be hit for spoofed PUT requests
            handlePutRequest($conn, $upload_dir);
            break;
        case 'DELETE':
            handleDeleteRequest($conn, $upload_dir);
            break;
        default:
            http_response_code(405);
            echo json_encode(array("message" => "Method not allowed."));
            break;
    }

    $conn->close();
} catch (Exception $e) {
    ob_clean();
    http_response_code(500);
    echo json_encode(array("message" => "Server error occurred.", "error" => $e->getMessage()));
}

ob_end_flush();

function handleGetRequest($conn) {
    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    $action = isset($_GET['action']) ? $_GET['action'] : '';

    if ($id > 0) {
        if ($action === 'get_private_remarks') {
            $passcode = isset($_GET['passcode']) ? $_GET['passcode'] : '';
            $stmt = $conn->prepare("SELECT private_remarks FROM jobs WHERE id = ? AND private_remarks_passcode = ?");
            if ($stmt === false) {
                http_response_code(500);
                echo json_encode(array("message" => "Failed to prepare statement for private remarks GET.", "error" => $conn->error));
                return;
            }
            $stmt->bind_param("is", $id, $passcode);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                http_response_code(200);
                echo json_encode(array("private_remarks" => $result->fetch_assoc()['private_remarks']));
            } else {
                http_response_code(401);
                echo json_encode(array("message" => "Invalid passcode or job not found."));
            }
            $stmt->close();
        } else {
            $sql = "SELECT j.id, j.job_date, j.color, j.port, j.status, j.section, j.entry_no, j.container_no, j.container_size, j.remarks, j.pdf_file_path, j.created_at, j.updated_at, 
                           creator.username as created_by_username, editor.username as edited_by_username 
                    FROM jobs j 
                    LEFT JOIN users creator ON j.created_by = creator.id 
                    LEFT JOIN users editor ON j.edited_by = editor.id 
                    WHERE j.id = $id";
            $result = $conn->query($sql);
            if ($result && $result->num_rows > 0) {
                http_response_code(200);
                echo json_encode(array("job" => $result->fetch_assoc()));
            } else {
                http_response_code(404);
                echo json_encode(array("message" => "Job not found."));
            }
        }
    } else {
        $table_check = $conn->query("SELECT COUNT(*) as count FROM jobs");
        if (!$table_check) {
            http_response_code(500);
            echo json_encode(array("message" => "Failed to access jobs table.", "error" => $conn->error));
            return;
        }
        
        $total_jobs = $table_check->fetch_assoc()['count'];
        
        $where_clauses = [];
        $params = [];
        $types = '';

        if (isset($_GET['date_start']) && !empty($_GET['date_start'])) {
            $where_clauses[] = "j.job_date >= ?";
            $params[] = $_GET['date_start'];
            $types .= 's';
        }
        if (isset($_GET['date_end']) && !empty($_GET['date_end'])) {
            $where_clauses[] = "j.job_date <= ?";
            $params[] = $_GET['date_end'];
            $types .= 's';
        }
        if (isset($_GET['color']) && !empty($_GET['color'])) {
            $where_clauses[] = "j.color = ?";
            $params[] = $_GET['color'];
            $types .= 's';
        }
        if (isset($_GET['status']) && !empty($_GET['status'])) {
            $where_clauses[] = "j.status = ?";
            $params[] = $_GET['status'];
            $types .= 's';
        }
        if (isset($_GET['port']) && !empty($_GET['port'])) {
            $where_clauses[] = "j.port LIKE ?";
            $params[] = '%' . $_GET['port'] . '%';
            $types .= 's';
        }
        if (isset($_GET['section']) && !empty($_GET['section'])) {
            $where_clauses[] = "j.section = ?";
            $params[] = $_GET['section'];
            $types .= 's';
        }
        if (isset($_GET['entry_no']) && !empty($_GET['entry_no'])) {
            $where_clauses[] = "j.entry_no LIKE ?";
            $params[] = '%' . $_GET['entry_no'] . '%';
            $types .= 's';
        }
        if (isset($_GET['container_size']) && !empty($_GET['container_size'])) {
            $where_clauses[] = "j.container_size = ?";
            $params[] = $_GET['container_size'];
            $types .= 's';
        }

        $sql = "SELECT j.id, j.job_date, j.color, j.port, j.status, j.section, j.entry_no, j.container_no, j.container_size, j.remarks, j.pdf_file_path";
        
        $columns_check = $conn->query("SHOW COLUMNS FROM jobs LIKE 'created_at'");
        if ($columns_check && $columns_check->num_rows > 0) {
            $sql .= ", j.created_at";
        }
        
        $columns_check = $conn->query("SHOW COLUMNS FROM jobs LIKE 'updated_at'");
        if ($columns_check && $columns_check->num_rows > 0) {
            $sql .= ", j.updated_at";
        }
        
        $columns_check = $conn->query("SHOW COLUMNS FROM jobs LIKE 'created_by'");
        if ($columns_check && $columns_check->num_rows > 0) {
            $sql .= ", creator.username as created_by_username";
            $sql .= " FROM jobs j LEFT JOIN users creator ON j.created_by = creator.id";
        } else {
            $sql .= " FROM jobs j";
        }

        if (!empty($where_clauses)) {
            $sql .= " WHERE " . implode(" AND ", $where_clauses);
        }
        $sql .= " ORDER BY j.id DESC";

        if (!empty($params)) {
            $stmt = $conn->prepare($sql);
            if ($stmt === false) {
                http_response_code(500);
                echo json_encode(array("message" => "Failed to prepare statement for GET.", "error" => $conn->error));
                return;
            }
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            $result = $conn->query($sql);
            if (!$result) {
                http_response_code(500);
                echo json_encode(array("message" => "Failed to execute query.", "error" => $conn->error));
                return;
            }
        }

        $jobs = [];
        while ($row = $result->fetch_assoc()) {
            $jobs[] = $row;
        }
        
        http_response_code(200);
        echo json_encode(array(
            "jobs" => $jobs,
            "total_jobs_in_db" => $total_jobs,
            "filtered_count" => count($jobs),
            "message" => count($jobs) === 0 ? "No jobs found. Database has $total_jobs total jobs." : "Jobs loaded successfully."
        ));
    }
}

function handlePostRequest($conn, $upload_dir) {
    $data = (object)$_POST; // Cast $_POST to an object for consistent access

    $required_fields = ['date', 'color', 'port', 'status', 'section', 'entryNo', 'containerNo'];
    $missing_fields = [];

    foreach ($required_fields as $field) {
        if (!isset($data->$field) || empty($data->$field)) {
            $missing_fields[] = $field;
        }
    }

    if (!empty($missing_fields)) {
        http_response_code(400);
        echo json_encode(array("message" => "Missing required fields: " . implode(', ', $missing_fields), "received_data" => $data));
        return;
    }

    $pdf_file_path = null;
    if (isset($_FILES['pdfFile']) && $_FILES['pdfFile']['error'] == UPLOAD_ERR_OK) {
        $file_tmp_name = $_FILES['pdfFile']['tmp_name'];
        $file_name = $_FILES['pdfFile']['name'];
        $file_type = $_FILES['pdfFile']['type'];
        $file_size = $_FILES['pdfFile']['size'];

        if ($file_type != 'application/pdf') {
            http_response_code(400);
            echo json_encode(array("message" => "Invalid file type. Only PDF files are allowed."));
            return;
        }

        $new_file_name = uniqid('pdf_', true) . '.' . pathinfo($file_name, PATHINFO_EXTENSION);
        $destination = $upload_dir . $new_file_name;

        if (move_uploaded_file($file_tmp_name, $destination)) {
            $pdf_file_path = "uploads/pdfs/" . $new_file_name;
        } else {
            http_response_code(500);
            echo json_encode(array("message" => "Failed to upload PDF file."));
            return;
        }
    }

    $remarks = isset($data->remarks) ? $data->remarks : '';
    $private_remarks = isset($data->privateRemarks) ? $data->privateRemarks : '';
    $private_remarks_passcode = isset($data->privateRemarksPasscode) ? $data->privateRemarksPasscode : '';
    $container_size = isset($data->containerSize) ? $data->containerSize : '';

    $created_by = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;

    $columns_check = $conn->query("SHOW COLUMNS FROM jobs LIKE 'created_by'");
    $has_created_by = $columns_check->num_rows > 0;

    if ($has_created_by && $created_by) {
        $stmt = $conn->prepare("INSERT INTO jobs (job_date, color, port, status, section, entry_no, container_no, container_size, remarks, private_remarks, private_remarks_passcode, pdf_file_path, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        if ($stmt === false) {
            http_response_code(500);
            echo json_encode(array("message" => "Failed to prepare statement for POST.", "error" => $conn->error));
            return;
        }

        $stmt->bind_param(
            "ssssssssssssi",
            $data->date,
            $data->color,
            $data->port,
            $data->status,
            $data->section,
            $data->entryNo,
            $data->containerNo,
            $container_size,
            $remarks,
            $private_remarks,
            $private_remarks_passcode,
            $pdf_file_path,
            $created_by
        );
    } else {
        $stmt = $conn->prepare("INSERT INTO jobs (job_date, color, port, status, section, entry_no, container_no, container_size, remarks, private_remarks, private_remarks_passcode, pdf_file_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        if ($stmt === false) {
            http_response_code(500);
            echo json_encode(array("message" => "Failed to prepare statement for POST.", "error" => $conn->error));
            return;
        }

        $stmt->bind_param(
            "ssssssssssss",
            $data->date,
            $data->color,
            $data->port,
            $data->status,
            $data->section,
            $data->entryNo,
            $data->containerNo,
            $container_size,
            $remarks,
            $private_remarks,
            $private_remarks_passcode,
            $pdf_file_path
        );
    }

    if ($stmt->execute()) {
        http_response_code(201);
        echo json_encode(array("message" => "Job created successfully.", "id" => $conn->insert_id));
    } else {
        http_response_code(500);
        echo json_encode(array("message" => "Failed to create job.", "error" => $stmt->error, "sql_state" => $stmt->sqlstate));
    }
    $stmt->close();
}

function handlePutRequest($conn, $upload_dir) {
    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    $data = (object)$_POST; // Cast $_POST to an object for consistent access

    $required_fields = ['date', 'color', 'port', 'status', 'section', 'entryNo', 'containerNo'];
    $missing_fields = [];

    foreach ($required_fields as $field) {
        if (!isset($data->$field) || empty($data->$field)) {
            $missing_fields[] = $field;
        }
    }

    if ($id <= 0 || !empty($missing_fields)) {
        http_response_code(400);
        echo json_encode(array("message" => "Missing ID or required fields: " . implode(', ', $missing_fields), "received_data" => $data, "id" => $id));
        return;
    }

    $current_pdf_path = null;
    $stmt_fetch_pdf = $conn->prepare("SELECT pdf_file_path FROM jobs WHERE id = ?");
    if ($stmt_fetch_pdf) {
        $stmt_fetch_pdf->bind_param("i", $id);
        $stmt_fetch_pdf->execute();
        $result_fetch_pdf = $stmt_fetch_pdf->get_result();
        if ($result_fetch_pdf->num_rows > 0) {
            $current_pdf_path = $result_fetch_pdf->fetch_assoc()['pdf_file_path'];
        }
        $stmt_fetch_pdf->close();
    }

    $pdf_file_path = $current_pdf_path;
    if (isset($_FILES['pdfFile']) && $_FILES['pdfFile']['error'] == UPLOAD_ERR_OK) {
        $file_tmp_name = $_FILES['pdfFile']['tmp_name'];
        $file_name = $_FILES['pdfFile']['name'];
        $file_type = $_FILES['pdfFile']['type'];

        if ($file_type != 'application/pdf') {
            http_response_code(400);
            echo json_encode(array("message" => "Invalid file type. Only PDF files are allowed."));
            return;
        }

        $new_file_name = uniqid('pdf_', true) . '.' . pathinfo($file_name, PATHINFO_EXTENSION);
        $destination = $upload_dir . $new_file_name;

        if (move_uploaded_file($file_tmp_name, $destination)) {
            if ($current_pdf_path && file_exists(__DIR__ . "/../" . $current_pdf_path)) {
                unlink(__DIR__ . "/../" . $current_pdf_path);
            }
            $pdf_file_path = "uploads/pdfs/" . $new_file_name;
        } else {
            http_response_code(500);
            echo json_encode(array("message" => "Failed to upload new PDF file."));
            return;
        }
    } else if (isset($data->removePdf) && $data->removePdf === 'true') {
        if ($current_pdf_path && file_exists(__DIR__ . "/../" . $current_pdf_path)) {
            unlink(__DIR__ . "/../" . $current_pdf_path);
        }
        $pdf_file_path = null;
    }

    $remarks = isset($data->remarks) ? $data->remarks : '';
    $private_remarks = isset($data->privateRemarks) ? $data->privateRemarks : '';
    $private_remarks_passcode = isset($data->privateRemarksPasscode) ? $data->privateRemarksPasscode : '';
    $container_size = isset($data->containerSize) ? $data->containerSize : '';

    $edited_by = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;

    $columns_check = $conn->query("SHOW COLUMNS FROM jobs LIKE 'edited_by'");
    $has_edited_by = $columns_check->num_rows > 0;

    $sql = "UPDATE jobs SET job_date = ?, color = ?, port = ?, status = ?, section = ?, entry_no = ?, container_no = ?, container_size = ?, remarks = ?, private_remarks = ?, pdf_file_path = ?";
    $types = "sssssssssss";
    $params = [
        $data->date,
        $data->color,
        $data->port,
        $data->status,
        $data->section,
        $data->entryNo,
        $data->containerNo,
        $container_size,
        $remarks,
        $private_remarks,
        $pdf_file_path
    ];

    if ($has_edited_by && $edited_by) {
        $sql .= ", edited_by = ?";
        $types .= "i";
        $params[] = $edited_by;
    }

    if (!empty($private_remarks_passcode)) {
        $sql .= ", private_remarks_passcode = ?";
        $types .= "s";
        $params[] = $private_remarks_passcode;
    }
    $sql .= " WHERE id = ?";
    $types .= "i";
    $params[] = $id;

    $stmt = $conn->prepare($sql);

    if ($stmt === false) {
        http_response_code(500);
        echo json_encode(array("message" => "Failed to prepare statement for PUT.", "error" => $conn->error));
        return;
    }

    $stmt->bind_param($types, ...$params);

    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            http_response_code(200);
            echo json_encode(array("message" => "Job updated successfully."));
        } else {
            http_response_code(200);
            echo json_encode(array("message" => "Job found, but no changes were made or job ID did not exist."));
        }
    } else {
        http_response_code(500);
        echo json_encode(array("message" => "Failed to update job.", "error" => $stmt->error, "sql_state" => $stmt->sqlstate));
    }
    $stmt->close();
}

function handleDeleteRequest($conn, $upload_dir) {
    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;

    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(array("message" => "Missing job ID."));
        return;
    }

    $pdf_to_delete = null;
    $stmt_fetch_pdf = $conn->prepare("SELECT pdf_file_path FROM jobs WHERE id = ?");
    if ($stmt_fetch_pdf) {
        $stmt_fetch_pdf->bind_param("i", $id);
        $stmt_fetch_pdf->execute();
        $result_fetch_pdf = $stmt_fetch_pdf->get_result();
        if ($result_fetch_pdf->num_rows > 0) {
            $pdf_to_delete = $result_fetch_pdf->fetch_assoc()['pdf_file_path'];
        }
        $stmt_fetch_pdf->close();
    }

    $stmt = $conn->prepare("DELETE FROM jobs WHERE id = ?");
    if ($stmt === false) {
        http_response_code(500);
        echo json_encode(array("message" => "Failed to prepare statement for DELETE.", "error" => $conn->error));
        return;
    }
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            if ($pdf_to_delete && file_exists(__DIR__ . "/../" . $pdf_to_delete)) {
                unlink(__DIR__ . "/../" . $pdf_to_delete);
            }
            http_response_code(200);
            echo json_encode(array("message" => "Job deleted successfully."));
        } else {
            http_response_code(404);
            echo json_encode(array("message" => "Job not found."));
        }
    } else {
        http_response_code(500);
        echo json_encode(array("message" => "Failed to delete job.", "error" => $stmt->error, "sql_state" => $stmt->sqlstate));
    }
    $stmt->close();
}
?>
