<?php
// read_owners.php


include_once "../config/db.php";

error_log("OWNER SESSION: " . print_r($_SESSION, true));

// ADMIN CHECK (corrected)
if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(["status"=>"error","message"=>"Admin only"]);
    exit;
}

$sql = "SELECT id, full_name, username, phone_no, email_id, role, created_at 
        FROM owners 
        ORDER BY id DESC";

$res = $conn->query($sql);

$owners = [];
while ($row = $res->fetch_assoc()) {
    $owners[] = $row;
}

echo json_encode(["status"=>"success","owners"=>$owners]);
?>
