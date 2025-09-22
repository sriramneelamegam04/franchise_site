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
    echo json_encode(["success" => false, "message" => "Admin access only"]);
    exit;
}

// 📥 Search & Pagination
$search = strtolower(trim($_GET['search'] ?? ''));
$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 5;
$offset = ($page - 1) * $limit;

// 🔍 Count query
$countStmt = $conn->prepare("SELECT COUNT(*) FROM project 
    WHERE LOWER(partner_name) LIKE ? 
       OR LOWER(client_name) LIKE ? 
       OR mobile LIKE ? 
       OR LOWER(project_type) LIKE ? 
       OR deadline LIKE ? 
       OR CAST(project_value AS CHAR) LIKE ? 
       OR CAST(total_price AS CHAR) LIKE ? 
       OR CAST(partner_fee AS CHAR) LIKE ? 
       OR CAST(partial_amount AS CHAR) LIKE ?
       OR LOWER(project_categories) LIKE ?
       OR CAST(total_reviews AS CHAR) LIKE ?
       OR CAST(completed_reviews AS CHAR) LIKE ?");
$countStmt->execute([
    "%$search%", "%$search%", "%$search%", "%$search%", "%$search%",
    "%$search%", "%$search%", "%$search%", "%$search%", "%$search%",
    "%$search%", "%$search%"
]);
$total = $countStmt->fetchColumn();
$pages = $total > 0 ? ceil($total/$limit) : 1;

// 🔍 Fetch query
$stmt = $conn->prepare("SELECT * FROM project 
    WHERE LOWER(partner_name) LIKE ? 
       OR LOWER(client_name) LIKE ? 
       OR mobile LIKE ? 
       OR LOWER(project_type) LIKE ? 
       OR deadline LIKE ? 
       OR CAST(project_value AS CHAR) LIKE ? 
       OR CAST(total_price AS CHAR) LIKE ? 
       OR CAST(partner_fee AS CHAR) LIKE ? 
       OR CAST(partial_amount AS CHAR) LIKE ?
       OR LOWER(project_categories) LIKE ?
       OR CAST(total_reviews AS CHAR) LIKE ?
       OR CAST(completed_reviews AS CHAR) LIKE ?
    ORDER BY id DESC LIMIT $limit OFFSET $offset");
$stmt->execute([
    "%$search%", "%$search%", "%$search%", "%$search%", "%$search%",
    "%$search%", "%$search%", "%$search%", "%$search%", "%$search%",
    "%$search%", "%$search%"
]);
$projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ✅ Response
echo json_encode([
    "success" => true,
    "total"  => $total,
    "page"   => $page,
    "pages"  => $pages,
    "data"   => $projects
]);
