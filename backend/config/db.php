<?php

session_start();

// Enable CORS for local dev (adjust origin for production)
header("Access-Control-Allow-Origin: http://localhost");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");

$DB_HOST = "localhost";
$DB_USER = "root";
$DB_PASS = "root";
$DB_NAME = "petcare";

$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS);

// create database if not exists
if ($conn->connect_errno) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "DB connect error: " . $conn->connect_error]);
    exit;
}

if (!$conn->select_db($DB_NAME)) {
    $createSql = "CREATE DATABASE IF NOT EXISTS $DB_NAME CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
    if (!$conn->query($createSql)) {
        http_response_code(500);
        echo json_encode(["status" => "error", "message" => "Failed to create DB: " . $conn->error]);
        exit;
    }
    $conn->select_db($DB_NAME);
}

// ensure tables exist (safe to run repeatedly)
$ownersTable = "
CREATE TABLE IF NOT EXISTS owners (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL,
    phone_no VARCHAR(20),
    email_id VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'owner',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
";

$appointmentsTable = "
CREATE TABLE IF NOT EXISTS appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    owner_id INT NOT NULL,
    owner_name VARCHAR(100) NOT NULL,
    pet_name VARCHAR(100) NOT NULL,
    pet_type VARCHAR(50) DEFAULT '',
    pet_age INT DEFAULT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    reason TEXT,
    doctor VARCHAR(100) DEFAULT '',
    status VARCHAR(20) DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (owner_id) REFERENCES owners(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
";

if (!$conn->query($ownersTable)) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Table owners error: " . $conn->error]);
    exit;
}

if (!$conn->query($appointmentsTable)) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Table appointments error: " . $conn->error]);
    exit;
}
?>
