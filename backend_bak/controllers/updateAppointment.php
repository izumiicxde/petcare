<?php
// backend/controllers/updateAppointment.php
function updateAppointment($conn, $data) {
    $id = isset($data['id']) ? intval($data['id']) : 0;
    if (!$id) {
        http_response_code(400);
        echo json_encode(["status"=>"error","message"=>"id is required"]);
        return;
    }

    $fields = [];
    $params = [];
    $types = "";

    if (isset($data['owner_id'])) { $fields[] = "owner_id = ?"; $params[] = intval($data['owner_id']); $types .= "i"; }
    if (isset($data['owner_name'])) { $fields[] = "owner_name = ?"; $params[] = $data['owner_name']; $types .= "s"; }
    if (isset($data['pet_name'])) { $fields[] = "pet_name = ?"; $params[] = $data['pet_name']; $types .= "s"; }
    if (isset($data['appointment_date'])) { $fields[] = "appointment_date = ?"; $params[] = $data['appointment_date']; $types .= "s"; }
    if (isset($data['appointment_time'])) { $fields[] = "appointment_time = ?"; $params[] = $data['appointment_time']; $types .= "s"; }
    if (isset($data['reason'])) { $fields[] = "reason = ?"; $params[] = $data['reason']; $types .= "s"; }

    if (empty($fields)) {
        http_response_code(400);
        echo json_encode(["status"=>"error","message"=>"No fields to update"]);
        return;
    }

    $fields[] = "updated_at = NOW()";
    $sql = "UPDATE appointments SET " . implode(", ", $fields) . " WHERE id = ?";
    $types .= "i";
    $params[] = $id;

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            echo json_encode(["status"=>"success","message"=>"Appointment updated"]);
        } else {
            echo json_encode(["status"=>"error","message"=>"No change or appointment not found"]);
        }
    } else {
        http_response_code(500);
        echo json_encode(["status"=>"error","message"=>"Database error: ".$stmt->error]);
    }
    $stmt->close();
}
