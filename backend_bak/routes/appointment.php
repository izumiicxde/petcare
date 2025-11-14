<?php
// backend/routes/appointment.php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../config/db.php';

// Simple router by method
$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);

// For form-data POST (e.g., register), also read $_POST
if ($method === 'POST' && empty($input)) {
    $input = $_POST;
}

switch ($method) {
    case 'GET':
        require_once __DIR__ . '/../controllers/readAppointment.php';
        readAppointments($conn);
        break;
    case 'POST':
        require_once __DIR__ . '/../controllers/createAppointment.php';
        createAppointment($conn, $input);
        break;
    case 'PUT':
    case 'PATCH':
        require_once __DIR__ . '/../controllers/updateAppointment.php';
        updateAppointment($conn, $input);
        break;
    case 'DELETE':
        require_once __DIR__ . '/../controllers/deleteAppointment.php';
        deleteAppointment($conn, $input);
        break;
    default:
        http_response_code(405);
        echo json_encode(["status"=>"error","message"=>"Method not allowed"]);
        break;
}
