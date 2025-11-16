<?php
// require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db.php';

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(["status" => "error", "message" => "Not logged in"]);
    exit;
}

$user_id = intval($_SESSION['user_id']);
$isAdmin = (($_SESSION['role'] ?? '') === 'admin');

if ($isAdmin) {

    if (!empty($_GET['id'])) {
        $id = intval($_GET['id']);
        $stmt = $conn->prepare("SELECT * FROM appointments WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $res = $stmt->get_result();

        echo json_encode([
            "status" => "success",
            "appointments" => $res->fetch_all(MYSQLI_ASSOC)
        ]);
        exit;
    }

    $status = $_GET['status'] ?? null;
    $owner = $_GET['owner_id'] ?? null;

    $conds = [];
    $params = [];
    $types = '';

    if ($status) {
        $conds[] = "status = ?";
        $params[] = $status;
        $types .= 's';
    }
    if ($owner) {
        $conds[] = "owner_id = ?";
        $params[] = intval($owner);
        $types .= 'i';
    }

    $sql = "SELECT * FROM appointments";
    if ($conds) $sql .= " WHERE " . implode(" AND ", $conds);
    $sql .= " ORDER BY appointment_date ASC, appointment_time ASC";

    $stmt = $conn->prepare($sql);
    if ($params) $stmt->bind_param($types, ...$params);
    $stmt->execute();

    echo json_encode([
        "status" => "success",
        "appointments" => $stmt->get_result()->fetch_all(MYSQLI_ASSOC)
    ]);
    exit;
}

// OWNER MODE
$stmt = $conn->prepare("
    SELECT * FROM appointments 
    WHERE owner_id = ? 
    ORDER BY appointment_date ASC, appointment_time ASC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();

echo json_encode([
    "status" => "success",
    "appointments" => $stmt->get_result()->fetch_all(MYSQLI_ASSOC)
]);
