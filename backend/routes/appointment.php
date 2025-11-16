<?php
// require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db.php';

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(["status" => "error", "message" => "Not logged in"]);
    exit;
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'] ?? 'owner';

// Admin → return all appointments
if ($role === 'admin') {
    $res = $conn->query("SELECT * FROM appointments ORDER BY appointment_date ASC, appointment_time ASC");
    $out = [];
    while ($r = $res->fetch_assoc()) $out[] = $r;
    echo json_encode($out);
    exit;
}

// Owner → return only their appointments
$stmt = $conn->prepare("SELECT * FROM appointments WHERE owner_id = ? ORDER BY appointment_date ASC, appointment_time ASC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();

$out = [];
while ($r = $res->fetch_assoc()) $out[] = $r;

echo json_encode($out);
