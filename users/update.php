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

// 📥 Input
$data   = json_decode(file_get_contents("php://input"), true);
$name   = strtolower(trim($data['name'] ?? ''));
$email  = strtolower(trim($data['email'] ?? ''));
$password = $data['password'] ?? '';

$errors = [];

// 🔍 Validation
if (empty($name) || empty($email)) {
    $errors[] = "Name & Email are required!";
}

$stmt = $conn->prepare("SELECT id FROM users WHERE email=? AND id!=?");
$stmt->execute([$email, $userId]);
if ($stmt->rowCount() > 0) {
    $errors[] = "Email already exists!";
}

if (!empty($errors)) {
    http_response_code(400);
    echo json_encode(["success" => false, "errors" => $errors]);
    exit;
}

// ✅ Update query
if (!empty($password)) {
    // Strong password check
    if (!preg_match('/^(?=.*[A-Za-z])(?=.*\d)(?=.*[@$!%*?&]).{8,}$/', $password)) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Weak password"]);
        exit;
    }

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("UPDATE users SET name=?, email=?, password=? WHERE id=?");
    $stmt->execute([$name, $email, $hashedPassword, $userId]);
} else {
    $stmt = $conn->prepare("UPDATE users SET name=?, email=? WHERE id=?");
    $stmt->execute([$name, $email, $userId]);
}

echo json_encode([
    "success" => true,
    "message" => "Profile updated successfully"
]);
