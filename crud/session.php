<?php

include "connection.php";

if(!isset($_SESSION['user_id'])) {
header("Location:index.php");
exit;
}
$current_user = $_SESSION["username"];
$current_user_type = $_SESSION["user_type"];
?>