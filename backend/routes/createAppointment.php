<?php
// createAppointment.php
include_once "../config/db.php";

$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'POST') {
    http_response_code(405);
    echo json_encode(["status"=>"error","message"=>"Use POST"]);
    exit;
}

// accept JSON or form-data
$input = json_decode(file_get_contents('php://input'), true);
$owner_id = $input['owner_id'] ?? $_POST['owner_id'] ?? null;
$pet_name = $input['pet_name'] ?? $_POST['pet_name'] ?? '';
$pet_type = $input['pet_type'] ?? $_POST['pet_type'] ?? '';
$pet_age = $input['pet_age'] ?? $_POST['pet_age'] ?? null;
$appointment_date = $input['appointment_date'] ?? $_POST['appointment_date'] ?? '';
$appointment_time = $input['appointment_time'] ?? $_POST['appointment_time'] ?? '';
$reason = $input['reason'] ?? $_POST['reason'] ?? '';
$doctor = $input['doctor'] ?? $_POST['doctor'] ?? '';

if (empty($_SESSION['owner_id'])) {
    http_response_code(401);
    echo json_encode(["status"=>"error","message"=>"Login required"]);
    exit;
}

// if owner is not admin and owner_id was provided, enforce owner_id = session owner
if (($_SESSION['role'] ?? '') !== 'admin') {
    $owner_id = $_SESSION['owner_id'];
}

// fetch owner_name
$stmt = $conn->prepare("SELECT full_name FROM owners WHERE id = ?");
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows === 0) {
    http_response_code(400);
    echo json_encode(["status"=>"error","message"=>"Owner not found"]);
    exit;
}
$owner = $res->fetch_assoc();
$owner_name = $owner['full_name'];

// basic validation
if (!$pet_name || !$appointment_date || !$appointment_time) {
    http_response_code(400);
    echo json_encode(["status"=>"error","message"=>"Missing required fields"]);
    exit;
}

$ins = $conn->prepare("INSERT INTO appointments (owner_id, owner_name, pet_name, pet_type, pet_age, appointment_date, appointment_time, reason, doctor, status) VALUES (?,?,?,?,?,?,?,?,?,?)");
$status = 'pending';
$ins->bind_param("isssisssss", $owner_id, $owner_name, $pet_name, $pet_type, $pet_age, $appointment_date, $appointment_time, $reason, $doctor, $status);

if ($ins->execute()) {
    echo json_encode(["status"=>"success","message"=>"Appointment created","appointment_id"=>$ins->insert_id]);
} else {
    http_response_code(500);
    echo json_encode(["status"=>"error","message"=>"DB error: ".$ins->error]);
}
?>
