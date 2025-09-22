<?php
require '../config/db.php';
header("Content-Type: application/json");

// Read JSON body
$data = json_decode(file_get_contents("php://input"), true);
$name = strtolower(trim($data['name'] ?? ''));
$email = strtolower(trim($data['email'] ?? ''));
$password = $data['password'] ?? '';

$errors = [];

// Validation
if (empty($name) || empty($email) || empty($password)) {
    $errors[] = "All fields are required!";
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "Invalid email format!";
}
if (!preg_match('/^(?=.*[A-Za-z])(?=.*\d)(?=.*[@$!%*?&]).{8,}$/', $password)) {
    $errors[] = "Password must have 8 chars, 1 letter, 1 number, 1 special char.";
}

// Check duplicate email
$stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$email]);
if ($stmt->rowCount() > 0) {
    $errors[] = "Email already exists!";
}

if (!empty($errors)) {
    http_response_code(400);
    echo json_encode(["success" => false, "errors" => $errors]);
    exit;
}

$hashedPassword = password_hash($password, PASSWORD_DEFAULT);
$stmt = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
$stmt->execute([$name, $email, $hashedPassword]);

echo json_encode([
    "success" => true,
    "message" => "User created successfully",
    "data" => ["id" => $conn->lastInsertId(), "name" => $name, "email" => $email]
]);
