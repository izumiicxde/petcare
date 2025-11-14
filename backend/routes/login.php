<?php
include_once "../config/db.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["status"=>"error","message"=>"Use POST"]);
    exit;
}

// READ ONLY FROM POST (form-data). Never from JSON here.
$email = $_POST['email_id'] ?? '';
$password = $_POST['password'] ?? '';

if (!$email || !$password) {
    http_response_code(400);
    echo json_encode(["status"=>"error","message"=>"Email and password required"]);
    exit;
}

$stmt = $conn->prepare("SELECT id, password, role, full_name FROM owners WHERE email_id = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {
    http_response_code(401);
    echo json_encode(["status"=>"error","message"=>"Invalid credentials"]);
    exit;
}

$user = $res->fetch_assoc();

if (!password_verify($password, $user['password'])) {
    http_response_code(401);
    echo json_encode(["status"=>"error","message"=>"Invalid credentials"]);
    exit;
}

// SUCCESS → SET SESSION
$_SESSION['owner_id'] = (int)$user['id'];
$_SESSION['role'] = $user['role'];
$_SESSION['full_name'] = $user['full_name'];

echo json_encode([
    "status"=>"success",
    "message"=>"Logged in",
    "owner_id"=>$_SESSION['owner_id'],
    "role"=>$_SESSION['role'],
    "full_name"=>$_SESSION['full_name']
]);
?>
