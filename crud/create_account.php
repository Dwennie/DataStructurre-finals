<?php
include "connection.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Collect and sanitize inputs
    $first_name = trim($_POST['new_account_firstname_input'] ?? "");
    $last_name = trim($_POST['new_account_lastname_input'] ?? "");
    $email = trim($_POST['new_account_email_input'] ?? "");
    $password = $_POST['new_account_password_input'] ?? "";
    
    // Check if any users exist to determine the role.
    $userCountResult = $connection->query("SELECT COUNT(*) as user_count FROM Users");
    $userCount = $userCountResult->fetch_assoc()['user_count'];

    if ($userCount == 0) {
        // First user becomes an admin
        $user_type = "admin";
    } else {
        $user_type = "user";
    }
    // 2. Validate inputs
    if (empty($first_name) || empty($last_name) || empty($email) || empty($password)) {
        echo "<script>alert('Please fill in all fields.'); window.location.href='/index.php';</script>";
        exit();
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo "<script>alert('Please enter a valid email address.'); window.location.href='/index.php';</script>";
        exit();
    }

    // 3. Hash the password for security
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    // 4. Check if email exists using a Prepared Statement
    $checkStmt = $connection->prepare("SELECT user_id FROM Users WHERE email = ?");
    $checkStmt->bind_param("s", $email);
    $checkStmt->execute();
    $checkStmt->store_result();

    if ($checkStmt->num_rows > 0) {
        echo "<script>alert('An account with this email already exists!'); window.location.href='/index.php';</script>";
        $checkStmt->close();
    } else {
        $checkStmt->close();

        // 5. Insert new user using a Prepared Statement (assuming you add password and user_type columns)
        $insertStmt = $connection->prepare("INSERT INTO Users (first_name, last_name, email, password, user_type) VALUES (?, ?, ?, ?, ?)");
        $insertStmt->bind_param("sssss", $first_name, $last_name, $email, $hashedPassword, $user_type);

        if ($insertStmt->execute()) {
            echo "<script>alert('Account created successfully!'); window.location.href='/index.php';</script>";
        } else {
           
            echo "<script>alert('Error creating account. Please try again later.'); window.location.href='/index.php';</script>";
        }
        $insertStmt->close();
    }
    $connection->close();
}
?>