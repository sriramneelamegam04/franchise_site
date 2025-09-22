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
if (!$decoded || ($decoded['role'] ?? 'user') !== 'admin') {
    http_response_code(403);
    echo json_encode(["success" => false, "message" => "Access denied"]);
    exit;
}

// 📥 Input
$search = strtolower(trim($_GET['search'] ?? ''));
$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 5;
$offset = ($page - 1) * $limit;

// 🔍 Count total
$countStmt = $conn->prepare("
    SELECT COUNT(*) 
    FROM users 
    WHERE LOWER(name) LIKE ? OR LOWER(email) LIKE ?
");
$countStmt->execute(["%$search%", "%$search%"]);
$total = (int)$countStmt->fetchColumn();
$pages = $total > 0 ? ceil($total / $limit) : 1;

// 📊 Fetch data
$stmt = $conn->prepare("
    SELECT id, name, email, created_at 
    FROM users 
    WHERE LOWER(name) LIKE ? OR LOWER(email) LIKE ?
    ORDER BY id DESC 
    LIMIT $limit OFFSET $offset
");
$stmt->execute(["%$search%", "%$search%"]);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ✅ Response
echo json_encode([
    "success" => true,
    "total"  => $total,
    "page"   => $page,
    "pages"  => $pages,
    "data"   => $users
]);
