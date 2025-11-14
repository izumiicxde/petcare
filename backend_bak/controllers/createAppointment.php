<?php
// backend/controllers/createAppointment.php

function createAppointment($conn, $data) {
    // Extract and sanitize inputs
    $owner_id = isset($data['owner_id']) ? intval($data['owner_id']) : null;
    $pet_name = trim($data['pet_name'] ?? '');
    $pet_type = trim($data['pet_type'] ?? '');
    $pet_age = isset($data['pet_age']) ? intval($data['pet_age']) : null;
    $appointment_date = $data['appointment_date'] ?? null;
    $appointment_time = $data['appointment_time'] ?? null;
    $reason = trim($data['reason'] ?? '');
    $doctor = trim($data['doctor'] ?? '');

    // --- Validate required fields ---
    if (empty($owner_id)) {
        http_response_code(400);
        echo json_encode([
            "status" => "error",
            "message" => "Owner ID is required."
        ]);
        return;
    }

    if (empty($pet_name) || empty($pet_type)) {
        http_response_code(400);
        echo json_encode([
            "status" => "error",
            "message" => "Pet name and pet type are required."
        ]);
        return;
    }

    if (empty($appointment_date) || empty($appointment_time)) {
        http_response_code(400);
        echo json_encode([
            "status" => "error",
            "message" => "Appointment date and time are required."
        ]);
        return;
    }

    // --- Fetch owner name from DB using owner_id ---
    $owner_query = $conn->prepare("SELECT full_name FROM owners WHERE id = ?");
    $owner_query->bind_param("i", $owner_id);
    $owner_query->execute();
    $owner_result = $owner_query->get_result();

    if ($owner_result->num_rows === 0) {
        http_response_code(404);
        echo json_encode([
            "status" => "error",
            "message" => "Owner not found. Please register again."
        ]);
        $owner_query->close();
        return;
    }

    $owner_row = $owner_result->fetch_assoc();
    $owner_name = $owner_row['full_name'];
    $owner_query->close();

    // --- Insert appointment ---
    $stmt = $conn->prepare("
        INSERT INTO appointments 
        (owner_id, owner_name, pet_name, pet_type, pet_age, appointment_date, appointment_time, reason )
        VALUES (?, ?, ?, ?, ?, ?, ?, ? )
    ");

    if (!$stmt) {
        http_response_code(500);
        echo json_encode([
            "status" => "error",
            "message" => "Failed to prepare SQL statement: " . $conn->error
        ]);
        return;
    }

    $stmt->bind_param(
        "isssisss",
        $owner_id,
        $owner_name,
        $pet_name,
        $pet_type,
        $pet_age,
        $appointment_date,
        $appointment_time,
        $reason,
    );

    if ($stmt->execute()) {
        http_response_code(201);
        echo json_encode([
            "status" => "success",
            "message" => "Appointment created successfully.",
            "data" => [
                "id" => $stmt->insert_id,
                "owner_id" => $owner_id,
                "owner_name" => $owner_name,
                "pet_name" => $pet_name,
                "pet_type" => $pet_type,
                "appointment_date" => $appointment_date,
                "appointment_time" => $appointment_time,
                "reason" => $reason,
                "doctor" => $doctor
            ]
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            "status" => "error",
            "message" => "Database error: " . $stmt->error
        ]);
    }

    $stmt->close();
}
