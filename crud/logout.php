<?php
    session_start();
    if ($_SERVER["REQUEST_METHOD"] == "POST" ) {
        session_unset(); // void
        session_destroy(); // e destroy ang session
        header("Location: /index.php");
        exit();
    }
?>