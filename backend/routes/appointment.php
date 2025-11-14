<?php
// appointment.php - kept simple for legacy frontend that calls it
include_once "../config/db.php";

if (empty($_SESSION['owner_id'])) {
    http_response_code(401);
    echo json_encode(["status"=>"error","message"=>"Not logged in"]);
    exit;
}

if (($_SESSION['role'] ?? '') === 'admin') {
    $res = $conn->query("SELECT * FROM appointments ORDER BY appointment_date ASC, appointment_time ASC");
    $out = [];
    while ($r = $res->fetch_assoc()) $out[] = $r;
    echo json_encode($out);
    exit;
}

// owner: return own appts
$owner_id = $_SESSION['owner_id'];
$stmt = $conn->prepare("SELECT * FROM appointments WHERE owner_id = ? ORDER BY appointment_date ASC, appointment_time ASC");
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$res = $stmt->get_result();
$out = [];
while ($r = $res->fetch_assoc()) $out[] = $r;
echo json_encode($out);
?>
