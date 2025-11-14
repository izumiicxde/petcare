<?php
// backend/controllers/readAppointment.php
function readAppointments($conn) {
    // Optional: allow ?id= or ?owner_id=
    if (isset($_GET['id'])) {
        $id = intval($_GET['id']);
        $stmt = $conn->prepare("SELECT * FROM appointments WHERE id = ?");
        $stmt->bind_param("i", $id);
    } elseif (isset($_GET['owner_id'])) {
        $owner_id = intval($_GET['owner_id']);
        $stmt = $conn->prepare("SELECT * FROM appointments WHERE owner_id = ? ORDER BY appointment_date, appointment_time");
        $stmt->bind_param("i", $owner_id);
    } else {
        $stmt = $conn->prepare("SELECT * FROM appointments ORDER BY appointment_date, appointment_time");
    }

    $stmt->execute();
    $res = $stmt->get_result();
    $rows = [];
    while ($row = $res->fetch_assoc()) {
        $rows[] = $row;
    }
    echo json_encode($rows);
    $stmt->close();
}
