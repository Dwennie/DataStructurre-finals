<?php

session_start(); // host user password db

// --- FIX: Update the database name to your new database ---
$connection = new mysqli("localhost", "root", "", "learning_module");

// Check for connection errors
if($connection->connect_error) {
    // For production, you might want to log this error instead of showing it to the user.
    die("Connection Failed: " . $connection->connect_error);
}

// Set the character set to utf8mb4 for full Unicode support.
$connection->set_charset("utf8mb4");
?>