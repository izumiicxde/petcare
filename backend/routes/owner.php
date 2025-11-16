<?php
// owner.php
include_once "../config/db.php";

header("Content-Type: application/json");
$method = $_SERVER['REQUEST_METHOD'];

function respond($status, $message) {
    echo json_encode(["status" => $status, "message" => $message]);
    exit;
}

if ($method === 'POST') {

    // ---------- INPUT ----------
    $full_name = trim($_POST['full_name'] ?? '');
    $username  = trim($_POST['username'] ?? '');
    $phone_no  = trim($_POST['phone_no'] ?? '');
    $email     = strtolower(trim($_POST['email_id'] ?? ''));
    $password  = trim($_POST['password'] ?? '');

    // ---------------------------- REQUIRED FIELDS ----------------------------
    if (!$full_name || !$username || !$phone_no || !$email || !$password) {
        respond("error", "All fields are required.");
    }

    // ---------------------------- FULL NAME VALIDATION -----------------------
    if (!preg_match("/^[A-Za-z ]{3,}$/", $full_name)) {
        respond("error", "Full name must contain only letters and spaces (min 3 chars).");
    }

    // ---------------------------- USERNAME VALIDATION ------------------------
    if (!preg_match("/^[A-Za-z0-9_]{3,}$/", $username)) {
        respond("error", "Username must be at least 3 characters and contain only letters, numbers, or underscore.");
    }

    // Check if username already exists
    $checkUser = $conn->prepare("SELECT id FROM owners WHERE username = ?");
    $checkUser->bind_param("s", $username);
    $checkUser->execute();
    if ($checkUser->get_result()->num_rows > 0) {
        respond("error", "Username already taken. Choose another.");
    }

    // ---------------------------- PHONE VALIDATION ---------------------------
    if (!preg_match("/^[0-9]{10}$/", $phone_no)) {
        respond("error", "Phone number must be exactly 10 digits.");
    }

    // Disallowed patterns
    $invalidPhones = [
        "1234567890", "0000000000", "1111111111", "2222222222",
        "3333333333", "4444444444", "5555555555", "6666666666",
        "7777777777", "8888888888", "9999999999"
    ];

    if (in_array($phone_no, $invalidPhones)) {
        respond("error", "Phone number looks invalid. Please enter a real number.");
    }

    if ($phone_no[0] === "0") {
        respond("error", "Phone number cannot start with 0.");
    }

    // Unique phone check
    $checkPhone = $conn->prepare("SELECT id FROM owners WHERE phone_no = ?");
    $checkPhone->bind_param("s", $phone_no);
    $checkPhone->execute();
    if ($checkPhone->get_result()->num_rows > 0) {
        respond("error", "Phone number already registered.");
    }

    // ---------------------------- EMAIL VALIDATION ---------------------------
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        respond("error", "Enter a valid email address.");
    }

    // Check if email already exists
    $stmt = $conn->prepare("SELECT id FROM owners WHERE email_id = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        respond("error", "Email already registered.");
    }

    // ---------------------------- PASSWORD VALIDATION ------------------------
    if (strlen($password) < 4) {
        respond("error", "Password must be at least 4 characters long.");
    }

    // OPTIONAL stronger check:
    // if (!preg_match("/[A-Za-z]/", $password) || !preg_match("/[0-9]/", $password)) {
    //     respond("error", "Password must contain at least one letter and one number.");
    // }

    // ---------------------------- SAVE USER ---------------------------------
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $role = 'owner';

    $ins = $conn->prepare("INSERT INTO owners 
        (full_name, username, phone_no, email_id, password, role) 
        VALUES (?,?,?,?,?,?)"
    );
    $ins->bind_param("ssssss", $full_name, $username, $phone_no, $email, $hash, $role);

    if ($ins->execute()) {
        $owner_id = $ins->insert_id;

        // auto login after registration
        $_SESSION['owner_id'] = $owner_id;
        $_SESSION['role'] = $role;
        $_SESSION['full_name'] = $full_name;

        echo json_encode([
            "status" => "success",
            "message" => "Registration successful.",
            "owner_id" => $owner_id,
            "role" => $role
        ]);
        exit;
    } else {
        respond("error", "Database error: " . $conn->error);
    }
}

// ------------------------ GET LOGGED-IN OWNER ------------------------
if ($method === 'GET') {
    if (empty($_SESSION['owner_id'])) {
        respond("error", "Not logged in");
    }

    $id = (int)$_SESSION['owner_id'];
    $stmt = $conn->prepare("SELECT id, full_name, username, phone_no, email_id, role, created_at FROM owners WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();

    echo json_encode(["status" => "success", "owner" => $res]);
    exit;
}

respond("error", "Method not allowed");
?>
