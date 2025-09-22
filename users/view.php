<?php
require '../config/db.php';
require '../config/jwt.php';
header("Content-Type: application/json");

// 🔑 Auth check
$headers = getallheaders();
$authHeader = $headers['Authorization'] ?? '';
if (!$authHeader || !preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Authorization token required"]);
    exit;
}

$jwt = $matches[1];
$decoded = validate_jwt($jwt);
if (!$decoded) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Invalid or expired token"]);
    exit;
}

$userId = $decoded['user_id'];
$role   = $decoded['role'] ?? 'user';

// 📥 Get ID
$id = $_GET['id'] ?? null;

// If user is not admin → only allow own profile
if ($role !== 'admin') {
    if ($id !== null && $id != $userId) {
        http_response_code(403);
        echo json_encode(["success" => false, "message" => "Access denied"]);
        exit;
    }
    $id = $userId; // force to self
}

// 🔍 Fetch user
$stmt = $conn->prepare("SELECT id, name, email, created_at FROM users WHERE id=?");
$stmt->execute([$id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    http_response_code(404);
    echo json_encode(["success" => false, "message" => "User not found"]);
} else {
    echo json_encode([
        "success" => true,
        "data"   => $user
    ]);
}
