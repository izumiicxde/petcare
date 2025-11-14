<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action'])) {
    $action = $_GET['action'];

    if ($action === 'create') {
        include('../controllers/createAppointment.php');
    } elseif ($action === 'update') {
        include('../controllers/updateAppointment.php');
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
    include('../controllers/readAppointments.php');
}
?>
