<?php
require '../config/db.php';
require '../config/jwt.php';
header("Content-Type: application/json");

// 📥 Read JSON input
$data = json_decode(file_get_contents("php://input"), true);
$email = strtolower(trim($data['email'] ?? ''));
$password = $data['password'] ?? '';

if (empty($email) || empty($password)) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Email & Password are required"]);
    exit;
}

// 🔍 Check user
$stmt = $conn->prepare("SELECT * FROM users WHERE email=?");
$stmt->execute([$email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || !password_verify($password, $user['password'])) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Invalid email or password"]);
    exit;
}

// ✅ Build JWT payload (include role but don't show it in response)
$payload = [
    "user_id" => $user['id'],
    "email"   => strtolower($user['email']),
    "role"    => $user['role'] ?? 'user' // default user if not set
];

// 🔑 Generate JWT token
$token = generate_jwt($payload);

echo json_encode([
    "success"  => true,
    "message" => "Login successful",
    "token"   => $token
    // ❌ role not exposed here, only inside JWT
]);
