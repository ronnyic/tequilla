<?php
require_once 'auth.php';

if ($_SESSION['rol'] !== 'admin') {
    header("Location: ../empleado/dashboard.php");
    exit();
}
?>