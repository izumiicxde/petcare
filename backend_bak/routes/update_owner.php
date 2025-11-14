<?php
// backend/routes/update_owner.php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: PATCH, POST, OPTIONS");
header("Content-Type: application/json; charset=UTF-8");
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;
require_once __DIR__ . '/../config/db.php';

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) $input = $_POST;

$current_email = $input['current_email'] ?? '';
$email_id = $input['email_id'] ?? '';
$full_name = $input['full_name'] ?? '';
$username = $input['username'] ?? '';
$phone_no = $input['phone_no'] ?? '';

if (!$current_email || !$email_id) {
    http_response_code(400);
    echo json_encode(["status"=>"error","message"=>"current_email and email_id are required"]);
    exit;
}

$stmt = $conn->prepare("UPDATE owners SET email_id=?, full_name=?, username=?, phone_no=? WHERE email_id=?");
$stmt->bind_param("sssss", $email_id, $full_name, $username, $phone_no, $current_email);
if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        echo json_encode(["status"=>"success","message"=>"Owner updated"]);
    } else {
        echo json_encode(["status"=>"error","message"=>"No owner updated (maybe same data or owner not found)"]);
    }
} else {
    http_response_code(500);
    echo json_encode(["status"=>"error","message"=>"Database error: ".$stmt->error]);
}
$stmt->close();
