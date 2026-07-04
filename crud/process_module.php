<?php
session_start();
include 'connection.php';

// Ensure user is logged in (and ideally is an admin)
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

// Helper function to handle file uploads
function handle_upload($file) {
    // --- FIX: Point to the 'uploads' directory in the project root ---
    $upload_dir = '../uploads/';
    $db_path_prefix = 'uploads/'; // The path to store in the database, relative to the project root
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    // Check for errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['error' => 'File upload error. Please try again.'];
    }

    // Basic security check for file type
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if ($mime !== 'application/pdf') {
        return ['error' => 'Invalid file type. Only PDF files are allowed.'];
    }

    // Create a unique filename to prevent overwriting
    $filename = uniqid() . '-' . basename($file['name']);
    $target_path = $upload_dir . $filename; // Full path for move_uploaded_file()

    if (move_uploaded_file($file['tmp_name'], $target_path)) {
        return ['filepath' => $db_path_prefix . $filename]; // Return the path relative to the root for DB storage
    } else {
        return ['error' => 'Failed to move uploaded file.'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    $action = $_POST['action'];

    // --- ACTION: ADD NEW MODULE ---
    if ($action === 'add') {
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $file_path = null;

        // Handle file upload if a file is provided
        if (isset($_FILES['module_file']) && $_FILES['module_file']['error'] == UPLOAD_ERR_OK) {
            $upload_result = handle_upload($_FILES['module_file']);
            if (isset($upload_result['error'])) {
                $_SESSION['error_msg'] = $upload_result['error'];
                header("Location: dashboard.php");
                exit();
            }
            $file_path = $upload_result['filepath'];
        }

        if (!empty($title)) {
            $stmt = $connection->prepare("INSERT INTO Modules (title, description, file_path) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $title, $description, $file_path);
            if ($stmt->execute()) {
                $_SESSION['success_msg'] = "Module added successfully!";
            } else {
                $_SESSION['error_msg'] = "Error adding module.";
            }
            $stmt->close();
        } else {
            $_SESSION['error_msg'] = "Module title cannot be empty.";
        }
    }

    // --- ACTION: EDIT MODULE ---
    elseif ($action === 'edit') {
        $module_id = (int)($_POST['module_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');

        // Handle file upload if a new file is provided
        if (isset($_FILES['module_file']) && $_FILES['module_file']['error'] == UPLOAD_ERR_OK) {
            $upload_result = handle_upload($_FILES['module_file']);
            if (isset($upload_result['error'])) {
                $_SESSION['error_msg'] = $upload_result['error'];
                header("Location: dashboard.php");
                exit();
            }
            $file_path = $upload_result['filepath'];

            // Update file path in DB
            $stmt = $connection->prepare("UPDATE Modules SET file_path = ? WHERE module_id = ?");
            $stmt->bind_param("si", $file_path, $module_id);
            $stmt->execute();
            $stmt->close();
        }

        if (!empty($title) && $module_id > 0) {
            $stmt = $connection->prepare("UPDATE Modules SET title = ?, description = ? WHERE module_id = ?");
            $stmt->bind_param("ssi", $title, $description, $module_id);
            if ($stmt->execute()) {
                $_SESSION['success_msg'] = "Module updated successfully!";
            } else {
                $_SESSION['error_msg'] = "Error updating module.";
            }
            $stmt->close();
        } else {
            $_SESSION['error_msg'] = "Invalid data for module update.";
        }
    }

    // --- ACTION: DELETE MODULE ---
    elseif ($action === 'delete') {
        $module_id = (int)($_POST['module_id'] ?? 0);

        // --- FIX: Also delete the associated PDF file from the server ---
        if ($module_id > 0) {
            // 1. Get the file path before deleting the record.
            $stmt = $connection->prepare("SELECT file_path FROM Modules WHERE module_id = ?");
            $stmt->bind_param("i", $module_id);
            $stmt->execute();
            $stmt->bind_result($file_path);
            $stmt->fetch();
            $stmt->close();

            // 2. Delete the module from the database.
            $stmt = $connection->prepare("DELETE FROM Modules WHERE module_id = ?");
            $stmt->bind_param("i", $module_id);
            $stmt->execute();
            $stmt->close();

            // 3. If a file path exists, delete the file from the uploads directory.
            if (!empty($file_path) && file_exists('../' . $file_path)) {
                unlink('../' . $file_path);
            }
            $_SESSION['success_msg'] = "Module and its associated file deleted successfully.";
        }
    }
}

$connection->close();
header("Location: dashboard.php");
exit();