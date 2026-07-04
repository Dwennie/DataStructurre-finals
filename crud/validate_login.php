<?php
// 1. MUST start the session before assigning any $_SESSION variables
session_start();

include "connection.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? "");
    $password = $_POST['password'] ?? "";

    // 2. Add a quick check to prevent empty submissions from hitting the database
    if (empty($email) || empty($password)) {
        loginFailed("Please fill in all fields.");
    }

    $stmt = $connection->prepare("SELECT user_id, first_name, password, user_type FROM Users WHERE email = ?");
    
    // Check if prepare() succeeded
    if ($stmt) {
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $stmt->bind_result($user_id, $first_name, $hashedPassword, $user_type);
            $stmt->fetch();

            if (password_verify($password, $hashedPassword)) {
                
                // 3. Crucial for robust session management: prevent session fixation attacks
                session_regenerate_id(true);
                
                $_SESSION["user_id"] = $user_id;
                $_SESSION["username"] = $first_name; // Using first_name for display
                $_SESSION["user_type"] = $user_type;
                
                // Redirect based on user type
                if ($user_type === 'admin') {
                    header("Location: dashboard.php");
                } else {
                    header("Location: student_dashboard.php"); // New student dashboard
                }
                exit(); // Always exit immediately after a header redirect
                
            } else {
                loginFailed("Incorrect credentials");
            }
        } else {
            loginFailed("Incorrect credentials");
        }

        $stmt->close();
    } else {
        // Handle database preparation error safely
        loginFailed("A system error occurred. Please try again later.");
    }
}

// 4. Helper function to keep your code DRY (Don't Repeat Yourself)
function loginFailed($message) {
    echo "<script>alert('" . addslashes($message) . "');</script>";
    echo "<script>window.location.href='/index.php';</script>";
    exit();
}
?>