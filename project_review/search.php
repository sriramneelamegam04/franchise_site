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

// 📥 Input params
$search = strtolower(trim($_GET['search'] ?? ''));
$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = max(1, (int)($_GET['limit'] ?? 5));
$offset = ($page - 1) * $limit;

// 🔎 Count total
$countStmt = $conn->prepare("
    SELECT COUNT(*) 
    FROM project_reviews
    WHERE LOWER(title) LIKE ? 
       OR LOWER(description) LIKE ?
       OR LOWER(status) LIKE ?
       OR LOWER(review_content) LIKE ?
");
$countStmt->execute(["%$search%", "%$search%", "%$search%", "%$search%"]);
$total = $countStmt->fetchColumn();
$pages = $total > 0 ? ceil($total / $limit) : 1;

// 📂 Fetch data
$stmt = $conn->prepare("
    SELECT pr.*, p.partner_name, p.client_name
    FROM project_reviews pr
    JOIN project p ON pr.project_id = p.id
    WHERE LOWER(pr.title) LIKE ? 
       OR LOWER(pr.description) LIKE ?
       OR LOWER(pr.status) LIKE ?
       OR LOWER(pr.review_content) LIKE ?
    ORDER BY pr.id DESC
    LIMIT $limit OFFSET $offset
");
$stmt->execute(["%$search%", "%$search%", "%$search%", "%$search%"]);
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    "success" => true,
    "total"  => (int)$total,
    "page"   => $page,
    "pages"  => $pages,
    "limit"  => $limit,
    "data"   => $reviews
]);
