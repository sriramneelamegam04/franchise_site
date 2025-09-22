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
if (!$userData) {
    http_response_code(401);
    echo json_encode(["success"=>false,"message"=>"Invalid or expired token"]);
    exit;
}

$role = $userData['role'] ?? 'user';
$userId = $userData['user_id'];

// 📥 Input (filters)
$data = json_decode(file_get_contents("php://input"), true);

$status       = strtolower(trim($data['status'] ?? ''));
$project_type = strtolower(trim($data['project_type'] ?? ''));
$from_date    = $data['from_date'] ?? '';
$to_date      = $data['to_date'] ?? '';
$page         = max(1, (int)($data['page'] ?? 1));
$limit        = 5;
$offset       = ($page - 1) * $limit;

// Base query
$where = [];
$params = [];

// Role-based restriction
if ($role === 'user') {
    $stmt = $conn->prepare("SELECT id FROM franchise WHERE user_id=?");
    $stmt->execute([$userId]);
    $franchise = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$franchise) {
        echo json_encode(["success"=>false,"message"=>"Franchise not found for this user"]);
        exit;
    }
    $where[] = "franchise_id=?";
    $params[] = $franchise['id'];
}

// Filters
if ($status) {
    $where[] = "status=?";
    $params[] = $status;
}
if ($project_type) {
    $where[] = "project_type=?";
    $params[] = $project_type;
}
if ($from_date && $to_date) {
    $where[] = "project_startdate BETWEEN ? AND ?";
    $params[] = $from_date;
    $params[] = $to_date;
}

$whereSQL = $where ? "WHERE " . implode(" AND ", $where) : "";

// Count total
$countStmt = $conn->prepare("SELECT COUNT(*) FROM project $whereSQL");
$countStmt->execute($params);
$total = $countStmt->fetchColumn();
$pages = ceil($total / $limit);

// Fetch projects
$sql = "SELECT * FROM project $whereSQL ORDER BY id DESC LIMIT $limit OFFSET $offset";
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Response
echo json_encode([
    "success" => true,
    "page"   => $page,
    "pages"  => $pages,
    "total"  => $total,
    "data"   => $projects
]);
