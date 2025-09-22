<?php
require '../config/db.php';
require '../config/jwt.php';
header("Content-Type: application/json");

// ✅ Admin only
$headers = getallheaders();
if (!isset($headers['Authorization'])) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Missing token"]);
    exit;
}
list(, $token) = explode(" ", $headers['Authorization']);
$userData = validate_jwt($token);
if (!$userData || $userData['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(["success" => false, "message" => "Admin access only"]);
    exit;
}

$search = strtolower(trim($_GET['search'] ?? ''));
$page = (int)($_GET['page'] ?? 1);
$limit = 5;
$offset = ($page - 1) * $limit;

// Count total
$countStmt = $conn->prepare("SELECT COUNT(*) FROM franchise 
    WHERE name LIKE ? OR mobile LIKE ? OR email LIKE ? OR business_name LIKE ?");
$countStmt->execute(["%$search%", "%$search%", "%$search%", "%$search%"]);
$total = $countStmt->fetchColumn();
$pages = ceil($total / $limit);

// Fetch data
$stmt = $conn->prepare("SELECT id, name, mobile, email, business_name, created_at FROM franchise
                        WHERE name LIKE ? OR mobile LIKE ? OR email LIKE ? OR business_name LIKE ?
                        ORDER BY id DESC
                        LIMIT $limit OFFSET $offset");
$stmt->execute(["%$search%", "%$search%", "%$search%", "%$search%"]);
$franchises = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    "success" => true,
    "total" => $total,
    "page" => $page,
    "pages" => $pages,
    "data" => $franchises
]);
