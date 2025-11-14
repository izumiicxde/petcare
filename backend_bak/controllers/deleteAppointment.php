<?php
// backend/controllers/deleteAppointment.php
function deleteAppointment($conn, $data) {
    $id = isset($data['id']) ? intval($data['id']) : 0;
    if (!$id) {
        http_response_code(400);
        echo json_encode(["status"=>"error","message"=>"id is required for delete"]);
        return;
    }
    $stmt = $conn->prepare("DELETE FROM appointments WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            echo json_encode(["status"=>"success","message"=>"Appointment deleted"]);
        } else {
            echo json_encode(["status"=>"error","message"=>"Appointment not found"]);
        }
    } else {
        http_response_code(500);
        echo json_encode(["status"=>"error","message"=>"Database error: ".$stmt->error]);
    }
    $stmt->close();
}
