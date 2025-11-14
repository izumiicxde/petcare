<?php
// readAppointment.php
include_once "../config/db.php";

if (empty($_SESSION['owner_id'])) {
    http_response_code(401);
    echo json_encode(["status" => "error", "message" => "Not logged in"]);
    exit;
}

$isAdmin = (($_SESSION['role'] ?? '') === 'admin');

if ($isAdmin) {

    // NEW: fetch by appointment ID
    if (!empty($_GET['id'])) {
        $id = intval($_GET['id']);

        $stmt = $conn->prepare("SELECT * FROM appointments WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $res = $stmt->get_result();

        $rows = [];
        while ($r = $res->fetch_assoc()) $rows[] = $r;

        echo json_encode(["status" => "success", "appointments" => $rows]);
        exit;
    }

    // EXISTING FILTERS: status, owner_id
    $status = $_GET['status'] ?? null;
    $owner_id = $_GET['owner_id'] ?? null;

    $conds = [];
    $params = [];
    $types = '';

    if ($status) { 
        $conds[] = "status = ?"; 
        $params[] = $status; 
        $types .= 's'; 
    }
    if ($owner_id) { 
        $conds[] = "owner_id = ?"; 
        $params[] = intval($owner_id); 
        $types .= 'i'; 
    }

    $sql = "SELECT * FROM appointments";
    if ($conds) $sql .= " WHERE " . implode(" AND ", $conds);
    $sql .= " ORDER BY appointment_date ASC, appointment_time ASC";

    $stmt = $conn->prepare($sql);
    if ($params) $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $res = $stmt->get_result();

    $out = [];
    while ($r = $res->fetch_assoc()) $out[] = $r;

    echo json_encode(["status" => "success", "appointments" => $out]);
    exit;
}

// OWNER — get ONLY their appointments
$owner_id = intval($_SESSION['owner_id']);

$stmt = $conn->prepare("SELECT * FROM appointments WHERE owner_id = ? ORDER BY appointment_date ASC, appointment_time ASC");
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$res = $stmt->get_result();

$out = [];
while ($r = $res->fetch_assoc()) $out[] = $r;

echo json_encode(["status" => "success", "appointments" => $out]);
?>
