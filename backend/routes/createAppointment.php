<?php
// require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["status"=>"error","message"=>"Use POST"]);
    exit;
}

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(["status"=>"error","message"=>"Login required"]);
    exit;
}

$user_id = intval($_SESSION['user_id']);
$role    = $_SESSION['role'] ?? 'owner';

$input = json_decode(file_get_contents("php://input"), true) ?: $_POST;

$pet_name = $input['pet_name'] ?? "";
$pet_type = $input['pet_type'] ?? "";
$pet_age = $input['pet_age'] ?? null;
$date = $input['appointment_date'] ?? "";
$time = $input['appointment_time'] ?? "";
$reason = $input['reason'] ?? "";
$doctor = $input['doctor'] ?? "";

if ($role !== 'admin') {
    $owner_id = $user_id;
} else {
    $owner_id = intval($input['owner_id'] ?? $user_id);
}

// fetch owner_name
$stmt = $conn->prepare("SELECT full_name FROM owners WHERE id = ?");
$stmt->bind_param("i", $owner_id);
$stmt->execute();

$owner_name = $stmt->get_result()->fetch_assoc()['full_name'];

if (!$pet_name || !$date || !$time) {
    echo json_encode(["status"=>"error", "message"=>"Missing required fields"]);
    exit;
}

$stmt = $conn->prepare("
INSERT INTO appointments 
(owner_id, owner_name, pet_name, pet_type, pet_age, appointment_date, appointment_time, reason, doctor, status)
VALUES (?,?,?,?,?,?,?,?,?,?)
");

$status = "pending";

$stmt->bind_param("isssisssss",
    $owner_id, $owner_name, $pet_name, $pet_type, $pet_age,
    $date, $time, $reason, $doctor, $status
);

if ($stmt->execute()) {
    echo json_encode(["status"=>"success","appointment_id"=>$stmt->insert_id]);
} else {
    echo json_encode(["status"=>"error","message"=>"DB error"]);
}
