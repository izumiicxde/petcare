<?php
function getAllAppointments($conn) {
    $sql = "SELECT * FROM appointments ORDER BY id DESC";
    $result = $conn->query($sql);

    $appointments = [];
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $appointments[] = $row;
        }
    }
    return $appointments;
}

function updateAppointment($conn, $id, $date, $time, $reason) {
    $sql = "UPDATE appointments 
            SET appointment_date='$date', appointment_time='$time', reason='$reason'
            WHERE id=$id";

    if ($conn->query($sql)) {
        return ["status" => "success", "message" => "Appointment updated successfully!"];
    } else {
        return ["status" => "error", "message" => $conn->error];
    }
}
?>
