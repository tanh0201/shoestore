<?php
ob_start();
session_start();
ob_clean();
header('Content-Type: application/json');

$logged_in = isset($_SESSION['user']) && !empty($_SESSION['user']);

echo json_encode(['logged_in' => $logged_in]);
