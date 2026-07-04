<?php
session_start();
// NOTE: This script provides a secure, authenticated way to stream files.
// The current implementation in student_dashboard.php bypasses this for a simpler, direct URL approach.
include 'connection.php';

// 1. Check if a user is logged in to prevent direct access to files.
if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    die('Access Denied. Please log in.');
}

// 2. Get the module ID from the URL and validate it.
$module_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$module_id) {
    http_response_code(400);
    die('Invalid Module ID provided.');
}

// 3. Fetch the file path from the database using a prepared statement.
$stmt = $connection->prepare("SELECT file_path FROM Modules WHERE module_id = ?");
$stmt->bind_param("i", $module_id);
$stmt->execute();
$stmt->bind_result($file_path);

if (!$stmt->fetch()) {
    http_response_code(404);
    die('Module not found.');
}
$stmt->close();
$connection->close();

// The file path from the DB is relative to the project root (e.g., "uploads/file.pdf").
// This script is in the 'crud' subdirectory, so we need to go up one level.
$full_file_path = '../' . $file_path;

// 4. Check if the file exists on the server.
if (empty($file_path) || !file_exists($full_file_path)) {
    http_response_code(404);
    die('The file for this module is not available.');
}

// 5. Set headers to instruct the browser to display the PDF inline.
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="' . basename($full_file_path) . '"');
header('Content-Length: ' . filesize($full_file_path));
readfile($full_file_path);
exit();