<?php
// ===== SESSION + CORS =====
header("Access-Control-Allow-Origin: http://localhost");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/db.php';

// ===== METHOD CHECK =====
$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'POST' && $method !== 'PATCH') {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Use POST/PATCH"]);
    exit;
}

// ===== INPUT PARSING =====
$raw = file_get_contents('php://input');
$input = json_decode($raw, true);
if (!is_array($input)) {
    $input = $_POST ?? [];
}

$appointment_id = $input['id'] ?? $_POST['id'] ?? null;
$appointment_id = $appointment_id ? intval($appointment_id) : null;

if (!$appointment_id) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "appointment id required"]);
    exit;
}

// ===== FETCH APPOINTMENT =====
$stmt = $conn->prepare("SELECT * FROM appointments WHERE id = ?");
$stmt->bind_param("i", $appointment_id);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {
    http_response_code(404);
    echo json_encode(["status" => "error", "message" => "Appointment not found"]);
    exit;
}

$appt = $res->fetch_assoc();

// ===== UTILS =====
function has_key($arr, $k) {
    return array_key_exists($k, $arr);
}

$allowed_statuses = ['pending', 'approved', 'cancelled'];

// ===================================================
// ADMIN MODE (FULL CONTROL)
// ===================================================
if (($_SESSION['role'] ?? '') === 'admin') {

    $fields = [];
    $params = [];
    $types = '';

    if (has_key($input, 'appointment_date')) {
        $fields[] = "appointment_date = ?";
        $params[] = $input['appointment_date'];
        $types .= 's';
    }

    if (has_key($input, 'appointment_time')) {
        $fields[] = "appointment_time = ?";
        $params[] = $input['appointment_time'];
        $types .= 's';
    }

    if (has_key($input, 'doctor')) {
        $fields[] = "doctor = ?";
        $params[] = $input['doctor'];
        $types .= 's';
    }

    if (has_key($input, 'status')) {
        $s = $input['status'];
        if (!in_array($s, $allowed_statuses, true)) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Invalid status"]);
            exit;
        }
        $fields[] = "status = ?";
        $params[] = $s;
        $types .= 's';
    }

    if (has_key($input, 'reason')) {
        $fields[] = "reason = ?";
        $params[] = $input['reason'];
        $types .= 's';
    }

    if (empty($fields)) {
        echo json_encode(["status" => "error", "message" => "No fields to update"]);
        exit;
    }

    // where id = ?
    $params[] = $appointment_id;
    $types .= 'i';

    $sql = "UPDATE appointments SET " . implode(", ", $fields) . " WHERE id = ?";
    $stmt = $conn->prepare($sql);

    $bind = array_merge([$types], $params);
    $refs = [];
    foreach ($bind as $i => $val) {
        $refs[$i] = &$bind[$i];
    }
    call_user_func_array([$stmt, "bind_param"], $refs);

    if ($stmt->execute()) {
        echo json_encode(["status" => "success", "message" => "Appointment updated"]);
    } else {
        echo json_encode(["status" => "error", "message" => "DB error: " . $stmt->error]);
    }
    exit;
}

// ===================================================
// OWNER MODE (limited)
// ===================================================

// SESSION KEY FIX: this was *owner_id* before (wrong)
if (empty($_SESSION['user_id']) || intval($_SESSION['user_id']) !== intval($appt['owner_id'])) {
    http_response_code(403);
    echo json_encode(["status" => "error", "message" => "Forbidden"]);
    exit;
}

$allowed = [];
$params = [];
$types = '';

if (has_key($input, 'status') && $input['status'] === 'cancelled') {
    $allowed[] = "status = ?";
    $params[] = "cancelled";
    $types .= 's';
}

if (has_key($input, 'reason')) {
    $allowed[] = "reason = ?";
    $params[] = $input['reason'];
    $types .= 's';
}

if (empty($allowed)) {
    echo json_encode(["status" => "error", "message" => "No permitted fields for owner"]);
    exit;
}

$params[] = $appointment_id;
$types .= 'i';

$sql = "UPDATE appointments SET " . implode(", ", $allowed) . " WHERE id = ?";
$stmt = $conn->prepare($sql);

$bind = array_merge([$types], $params);
$refs = [];
foreach ($bind as $i => $val) {
    $refs[$i] = &$bind[$i];
}
call_user_func_array([$stmt, "bind_param"], $refs);

if ($stmt->execute()) {
    echo json_encode(["status" => "success", "message" => "Appointment updated"]);
} else {
    echo json_encode(["status" => "error", "message" => "DB error: " . $stmt->error]);
}
?>
