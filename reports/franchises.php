<?php
require '../config/db.php';
require '../config/jwt.php';
header("Content-Type: application/json");

// 🔑 Auth
$headers = getallheaders();
$authHeader = $headers['Authorization'] ?? '';
if (!$authHeader || !preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
    http_response_code(401);
    echo json_encode(["success"=>false,"message"=>"Authorization token required"]);
    exit;
}
$jwt = $matches[1];
$userData = validate_jwt($jwt);
if (!$userData || ($userData['role'] ?? 'user') !== 'admin') {
    http_response_code(403);
    echo json_encode(["success"=>false,"message"=>"Admin access only"]);
    exit;
}

// 📥 Pagination
$data = json_decode(file_get_contents("php://input"), true);
$page  = max(1, (int)($data['page'] ?? 1));
$limit = 5;
$offset = ($page - 1) * $limit;

// Count total
$total = $conn->query("SELECT COUNT(*) FROM franchise")->fetchColumn();
$pages = ceil($total / $limit);

// Fetch franchises with stats
$sql = "
    SELECT f.id, f.name, f.email, f.business_name,
           COUNT(p.id) AS total_projects,
           SUM(CASE WHEN p.status='completed' THEN 1 ELSE 0 END) AS completed_projects,
           COALESCE(SUM(p.total_price), 0) AS total_revenue
    FROM franchise f
    LEFT JOIN project p ON f.id = p.franchise_id
    GROUP BY f.id
    ORDER BY f.id DESC
    LIMIT $limit OFFSET $offset
";
$stmt = $conn->prepare($sql);
$stmt->execute();
$franchises = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ✅ Response
echo json_encode([
    "success" => true,
    "page"   => $page,
    "pages"  => $pages,
    "total"  => $total,
    "data"   => $franchises
]);
