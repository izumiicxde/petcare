<?php
// ===== HEADERS =====
header("Access-Control-Allow-Origin: http://localhost");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: DELETE, OPTIONS");
header("Content-Type: application/json");


// ===== DB =====
require_once __DIR__ . '/../config/db.php';

// ===== ONLY DELETE METHOD =====
if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    http_response_code(405);
    echo json_encode([
        "status" => "error",
        "message" => "Use DELETE method"
    ]);
    exit;
}

// ===== READ RAW INPUT =====
$raw = file_get_contents("php://input");
$input = json_decode($raw, true);

if (!isset($input['id']) || empty($input['id'])) {
    http_response_code(400);
    echo json_encode([
        "status" => "error",
        "message" => "Appointment ID required"
    ]);
    exit;
}

$appointment_id = intval($input['id']);

// ===== ADMIN CHECK =====
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode([
        "status" => "error",
        "message" => "Admins only"
    ]);
    exit;
}

// ===== DELETE QUERY =====
$stmt = $conn->prepare("DELETE FROM appointments WHERE id = ?");
$stmt->bind_param("i", $appointment_id);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        echo json_encode([
            "status" => "success",
            "message" => "Appointment deleted successfully"
        ]);
    } else {
        echo json_encode([
            "status" => "error",
            "message" => "Appointment not found"
        ]);
    }
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Database error: " . $stmt->error
    ]);
}
?>
