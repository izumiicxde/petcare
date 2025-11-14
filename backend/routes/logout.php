<?php
include_once "../config/db.php";

session_unset();
session_destroy();

echo json_encode(["status"=>"success","message"=>"Logged out"]);
?>
