<?php
// updateAppointment.php
include_once "../config/db.php";

$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'POST' && $method !== 'PATCH') {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Use POST/PATCH"]);
    exit;
}

// Robust input parsing: JSON body preferred, fallback to $_POST
$raw = file_get_contents('php://input');
$input = json_decode($raw, true);
if (!is_array($input)) {
    $input = $_POST ?? [];
}

// Normalize input keys
$appointment_id = isset($input['id']) ? $input['id'] : (isset($_POST['id']) ? $_POST['id'] : null);
$appointment_id = $appointment_id !== null ? intval($appointment_id) : null;

if (!$appointment_id) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "appointment id required"]);
    exit;
}

// fetch appointment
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

// Helper: check whether a key exists in the parsed input (even if empty string)
function has_key($arr, $k) {
    return array_key_exists($k, $arr);
}

// Allowed statuses
$allowed_statuses = ['pending', 'approved', 'cancelled'];

// ADMIN: wide updates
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
        $statusVal = $input['status'];
        if (!in_array($statusVal, $allowed_statuses, true)) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Invalid status value"]);
            exit;
        }
        $fields[] = "status = ?";
        $params[] = $statusVal;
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

    // add id param
    $params[] = $appointment_id;
    $types .= 'i';

    $sql = "UPDATE appointments SET " . implode(", ", $fields) . " WHERE id = ?";
    $stmt = $conn->prepare($sql);
    // bind_param requires variables; using splat is fine on modern PHP
    if ($stmt === false) {
        http_response_code(500);
        echo json_encode(["status" => "error", "message" => "Prepare failed: " . $conn->error]);
        exit;
    }

    $bindNames = array_merge([$types], $params);
    // Bind dynamically
    $refs = [];
    foreach ($bindNames as $i => $value) {
        $refs[$i] = &$bindNames[$i];
    }
    call_user_func_array([$stmt, 'bind_param'], $refs);

    if ($stmt->execute()) {
        echo json_encode(["status" => "success", "message" => "Appointment updated"]);
    } else {
        http_response_code(500);
        echo json_encode(["status" => "error", "message" => "DB error: " . $stmt->error]);
    }
    exit;
}

// OWNER flow: can only cancel their own appointment or update reason
if (empty($_SESSION['owner_id']) || intval($_SESSION['owner_id']) !== intval($appt['owner_id'])) {
    http_response_code(403);
    echo json_encode(["status" => "error", "message" => "Forbidden"]);
    exit;
}

$allowed = [];
$params = [];
$types = '';

if (has_key($input, 'status') && $input['status'] === 'cancelled') {
    $allowed[] = "status = ?";
    $params[] = 'cancelled';
    $types .= 's';
}

if (has_key($input, 'reason')) {
    $allowed[] = "reason = ?";
    $params[] = $input['reason'];
    $types .= 's';
}

if (empty($allowed)) {
    echo json_encode(["status" => "error", "message" => "No permitted fields to update"]);
    exit;
}

$params[] = $appointment_id;
$types .= 'i';
$sql = "UPDATE appointments SET " . implode(", ", $allowed) . " WHERE id = ?";
$stmt = $conn->prepare($sql);
if ($stmt === false) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Prepare failed: " . $conn->error]);
    exit;
}

$bindNames = array_merge([$types], $params);
$refs = [];
foreach ($bindNames as $i => $value) {
    $refs[$i] = &$bindNames[$i];
}
call_user_func_array([$stmt, 'bind_param'], $refs);

if ($stmt->execute()) {
    echo json_encode(["status" => "success", "message" => "Appointment updated"]);
} else {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "DB error: " . $stmt->error]);
}
?>
