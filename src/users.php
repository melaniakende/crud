<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

require_once __DIR__ . '/../config/koneksi.php';

use Src\Config\Database;

$conn = Database::conn();
$method = $_SERVER['REQUEST_METHOD'];

$request = $_SERVER['REQUEST_URI'];
$path = explode('/', trim(parse_url($request, PHP_URL_PATH), '/'));
$id = null;

if (count($path) >= 3 && is_numeric(end($path))) {
    $id = intval(end($path));
}

function sendResponse($data, $status = 200)
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

switch ($method) {
    case 'GET':
        if ($id) {
            $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$id]);
            $data = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($data) {
                sendResponse($data);
            } else {
                sendResponse(["message" => "User tidak ditemukan"], 404);
            }
        } else {
            $stmt = $conn->query("SELECT * FROM users");
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            sendResponse($data);
        }
        break;

    case 'POST':
        $input = json_decode(file_get_contents('php://input'), true);

        if (!isset($input['name'], $input['email'], $input['password'])) {
            sendResponse(["error" => "Semua field wajib diisi (name, email, password)"], 400);
        }

        $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
        $stmt->execute([
            $input['name'],
            $input['email'],
            password_hash($input['password'], PASSWORD_DEFAULT),
            $input['role'] ?? 'user'
        ]);

        $newId = $conn->lastInsertId();
        $stmt = $conn->prepare("SELECT id, name, email, role FROM users WHERE id = ?");
        $stmt->execute([$newId]);
        $newUser = $stmt->fetch(PDO::FETCH_ASSOC);

        sendResponse([
            "message" => "User berhasil ditambahkan",
            "data" => $newUser
        ], 201);
        break;

    case 'PUT':
        if (!$id) {
            sendResponse(["error" => "ID user tidak ditemukan di URL"], 400);
        }

        $input = json_decode(file_get_contents('php://input'), true);
        $fields = [];
        $values = [];

        foreach (['name', 'email', 'password', 'role'] as $field) {
            if (isset($input[$field])) {
                $fields[] = "$field = ?";
                $values[] = ($field === 'password')
                    ? password_hash($input[$field], PASSWORD_DEFAULT)
                    : $input[$field];
            }
        }

        if (empty($fields)) {
            sendResponse(["error" => "Tidak ada field yang diperbarui"], 400);
        }

        $values[] = $id;
        $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute($values);

        // Ambil data terbaru setelah update
        $stmt = $conn->prepare("SELECT id, name, email, role FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $updatedUser = $stmt->fetch(PDO::FETCH_ASSOC);

        sendResponse([
            "message" => "User berhasil diperbarui",
            "data" => $updatedUser
        ]);
        break;

    case 'DELETE':
        if (!$id) {
            sendResponse(["error" => "ID user tidak ditemukan di URL"], 400);
        }

        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$id]);

        sendResponse(["message" => "User berhasil dihapus"]);
        break;

    case 'OPTIONS':
        http_response_code(204);
        exit;

    default:
        sendResponse(["error" => "Metode tidak diizinkan"], 405);
        break;
}
