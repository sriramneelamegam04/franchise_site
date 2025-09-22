<?php
require '../config/db.php';
require '../config/jwt.php';
header("Content-Type: application/json");

// ✅ Auth (both admin & normal users allowed)
$headers = getallheaders();
if (!isset($headers['Authorization'])) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Missing token"]);
    exit;
}
list(, $token) = explode(" ", $headers['Authorization']);
$userData = validate_jwt($token);
if (!$userData) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Invalid or expired token"]);
    exit;
}

// 🔑 Logic split for admin vs user
if ($userData['role'] === 'admin') {
    // Admin -> can view any franchise by id
    $id = $_GET['id'] ?? null;
    if (!$id) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Franchise ID required for admin"]);
        exit;
    }
    $stmt = $conn->prepare("SELECT * FROM franchise WHERE id=?");
    $stmt->execute([$id]);
} else {
    // Normal user -> auto fetch using user_id from token
    $userId = $userData['user_id'];
    $stmt = $conn->prepare("SELECT * FROM franchise WHERE user_id=?");
    $stmt->execute([$userId]);
}

$franchise = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$franchise) {
    http_response_code(404);
    echo json_encode(["success" => false, "message" => "Franchise not found"]);
} else {
    echo json_encode(["success" => true, "data" => $franchise]);
}
