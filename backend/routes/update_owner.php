<?php
// update_owner.php
include_once "../config/db.php";

$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'PATCH' && $method !== 'POST') { // allow clients that don't support PATCH
    http_response_code(405);
    echo json_encode(["status"=>"error","message"=>"Use PATCH/POST"]);
    exit;
}

if (empty($_SESSION['owner_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(["status"=>"error","message"=>"Admin only"]);
    exit;
}

$input = json_decode(file_get_contents("php://input"), true);
if (!$input) parse_str(file_get_contents("php://input"), $input); // fallback

$owner_id = $input['id'] ?? null;
if (!$owner_id) {
    http_response_code(400);
    echo json_encode(["status"=>"error","message"=>"owner id required"]);
    exit;
}

$full_name = $input['full_name'] ?? null;
$username = $input['username'] ?? null;
$phone_no = $input['phone_no'] ?? null;
$email_id = $input['email_id'] ?? null;
$role = $input['role'] ?? null;

$fields = [];
$params = [];
$types = '';

if ($full_name !== null) { $fields[] = "full_name = ?"; $params[] = $full_name; $types .= 's'; }
if ($username !== null) { $fields[] = "username = ?"; $params[] = $username; $types .= 's'; }
if ($phone_no !== null) { $fields[] = "phone_no = ?"; $params[] = $phone_no; $types .= 's'; }
if ($email_id !== null) { $fields[] = "email_id = ?"; $params[] = $email_id; $types .= 's'; }
if ($role !== null) { $fields[] = "role = ?"; $params[] = $role; $types .= 's'; }

if (empty($fields)) {
    echo json_encode(["status"=>"error","message"=>"No fields to update"]);
    exit;
}

$params[] = $owner_id;
$types .= 'i';
$sql = "UPDATE owners SET " . implode(", ", $fields) . " WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);

if ($stmt->execute()) {
    echo json_encode(["status"=>"success","message"=>"Owner updated"]);
} else {
    http_response_code(500);
    echo json_encode(["status"=>"error","message"=>"DB error: ".$stmt->error]);
}
?>
