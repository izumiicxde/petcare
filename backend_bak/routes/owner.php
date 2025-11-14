<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

include_once "../config/db.php";

if ($_SERVER['REQUEST_METHOD'] === "POST") {
    $full_name = $_POST['full_name'] ?? '';
    $username  = $_POST['username'] ?? '';
    $phone_no  = $_POST['phone_no'] ?? '';
    $email_id  = $_POST['email_id'] ?? '';
    $password  = password_hash($_POST['password'] ?? '', PASSWORD_DEFAULT);

    $sql = "INSERT INTO owners (full_name, username, phone_no, email_id, password)
            VALUES ('$full_name', '$username', '$phone_no', '$email_id', '$password')";

    if ($conn->query($sql) === TRUE) {
        $owner_id = $conn->insert_id;
        echo json_encode([
            "status" => "success",
            "message" => "Owner registered successfully!",
            "owner_id" => $owner_id
        ]);
    } else {
        echo json_encode([
            "status" => "error",
            "message" => $conn->error
      ]);
}
}
?>