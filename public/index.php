<?php
header("Content-Type: application/json");

$request = $_SERVER['REQUEST_URI'];

// Cek apakah URL mengandung "/users"
if (strpos($request, '/users') !== false) {
    include __DIR__ . '/../src/users.php';
    exit;
}

echo json_encode(["message" => "Endpoint not found"]);
?>
