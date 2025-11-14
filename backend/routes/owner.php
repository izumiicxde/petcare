<?php
// owner.php
include_once "../config/db.php";

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    // registration
    $full_name = $_POST['full_name'] ?? '';
    $username = $_POST['username'] ?? '';
    $phone_no = $_POST['phone_no'] ?? '';
    $email = $_POST['email_id'] ?? '';
    $password = $_POST['password'] ?? '';

    if (!$full_name || !$username || !$email || !$password) {
        http_response_code(400);
        echo json_encode(["status"=>"error","message"=>"Missing required fields"]);
        exit;
    }

    // check existing
    $stmt = $conn->prepare("SELECT id FROM owners WHERE email_id = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        http_response_code(409);
        echo json_encode(["status"=>"error","message"=>"Email already registered"]);
        exit;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $role = 'owner';

    $ins = $conn->prepare("INSERT INTO owners (full_name, username, phone_no, email_id, password, role) VALUES (?,?,?,?,?,?)");
    $ins->bind_param("ssssss", $full_name, $username, $phone_no, $email, $hash, $role);
    if ($ins->execute()) {
        $owner_id = $ins->insert_id;
        // auto-login after registration
        $_SESSION['owner_id'] = $owner_id;
        $_SESSION['role'] = $role;
        $_SESSION['full_name'] = $full_name;

        echo json_encode(["status"=>"success","message"=>"Registered","owner_id"=>$owner_id,"role"=>$role]);
        exit;
    } else {
        http_response_code(500);
        echo json_encode(["status"=>"error","message"=>"DB error: ".$conn->error]);
        exit;
    }
}

// GET -> return current logged-in owner info
if ($method === 'GET') {
    if (empty($_SESSION['owner_id'])) {
        http_response_code(401);
        echo json_encode(["status"=>"error","message"=>"Not logged in"]);
        exit;
    }

    $id = (int)$_SESSION['owner_id'];
    $stmt = $conn->prepare("SELECT id, full_name, username, phone_no, email_id, role, created_at FROM owners WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    echo json_encode(["status"=>"success","owner"=>$res]);
    exit;
}

// other methods not allowed
http_response_code(405);
echo json_encode(["status"=>"error","message"=>"Method not allowed"]);
?>
