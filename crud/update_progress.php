<?php
session_start();
include 'connection.php';

// 1. Ensure the user is logged in.
if (!isset($_SESSION['user_id'])) {
    http_response_code(403); // Forbidden
    echo json_encode(['error' => 'User not authenticated.']);
    exit();
}

// 2. Ensure we are receiving a POST request.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); // Method Not Allowed
    echo json_encode(['error' => 'Invalid request method.']);
    exit();
}

// 3. Get and validate the module ID from the request body.
$data = json_decode(file_get_contents('php://input'), true);
$module_id = filter_var($data['moduleId'] ?? null, FILTER_VALIDATE_INT);

if (!$module_id) {
    http_response_code(400); // Bad Request
    echo json_encode(['error' => 'Invalid or missing module ID.']);
    exit();
}

$user_id = $_SESSION['user_id'];
$status = 'completed';
$completion_percentage = 100.00;

// 4. Use INSERT ... ON DUPLICATE KEY UPDATE to create or update the progress record.
// This is an efficient way to handle both new and existing progress entries.
$query = "
    INSERT INTO User_Progress (user_id, module_id, status, completion_percentage, last_accessed_at)
    VALUES (?, ?, ?, ?, NOW())
    ON DUPLICATE KEY UPDATE status = VALUES(status), completion_percentage = VALUES(completion_percentage), last_accessed_at = NOW()
";

$stmt = $connection->prepare($query);
$stmt->bind_param("iisd", $user_id, $module_id, $status, $completion_percentage);
$stmt->execute();

if ($stmt->affected_rows >= 0) {
    echo json_encode(['success' => 'Progress updated successfully.']);
} else {
    http_response_code(500); // Internal Server Error
    echo json_encode(['error' => 'Failed to update progress.']);
}

$stmt->close();
$connection->close();
?>