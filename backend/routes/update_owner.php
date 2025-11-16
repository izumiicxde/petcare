<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: PATCH, POST, OPTIONS");
header("Content-Type: application/json; charset=UTF-8");
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["status" => "error", "message" => "Not logged in."]);
    exit;
}

$user_id = $_SESSION['user_id'];

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) $input = $_POST;

$email_id = $input['email_id'] ?? '';
$full_name = $input['full_name'] ?? '';
$username = $input['username'] ?? '';
$phone_no = $input['phone_no'] ?? '';

$stmt = $conn->prepare(
    "UPDATE owners SET email_id=?, full_name=?, username=?, phone_no=? WHERE id=?"
);
$stmt->bind_param("ssssi", $email_id, $full_name, $username, $phone_no, $user_id);

if ($stmt->execute()) {
    echo json_encode(["status" => "success", "message" => "Owner updated"]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Database error: ".$stmt->error
    ]);
}

$stmt->close();
