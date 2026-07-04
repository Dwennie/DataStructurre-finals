<?php
// bookings.php

if (!isset($pdo)) {
    $host = 'localhost';
    $dbname = 'car_rental_db'; 
    $user = 'root';            
    $pass = '';                
    
    try {
        $pdo = new PDO("mysql:host=$host;dbname=$dbname", $user, $pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    } catch (PDOException $e) {
        die("Database connection failed in bookings.php: " . $e->getMessage());
    }
}

// NEW: Added b.vehicle_id to the SELECT query
$stmtBookings = $pdo->query("
    SELECT b.id, b.vehicle_id, b.customer, b.mobile, b.start_date, b.return_date, b.total_price, b.status, v.name as vehicle_name 
    FROM bookings b 
    JOIN vehicles v ON b.vehicle_id = v.id 
    ORDER BY b.id DESC 
    LIMIT 10
");

$bookings = $stmtBookings->fetchAll(PDO::FETCH_ASSOC);
?>