<?php
include_once "../config/db.php";
session_start();
session_unset();
session_destroy();

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: http://localhost");
header("Access-Control-Allow-Credentials: true");

echo json_encode(["status" => "success", "message" => "Logged out"]);
