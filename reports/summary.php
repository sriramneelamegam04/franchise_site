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

// 🔎 For Admin
if ($role === 'admin') {
    $stats = [];

    $stats['total_franchises'] = $conn->query("SELECT COUNT(*) FROM franchise")->fetchColumn();
    $stats['total_projects']   = $conn->query("SELECT COUNT(*) FROM project")->fetchColumn();
    $stats['completed_projects'] = $conn->query("SELECT COUNT(*) FROM project WHERE status='completed'")->fetchColumn();
    $stats['pending_projects']   = $conn->query("SELECT COUNT(*) FROM project WHERE status='pending'")->fetchColumn();
    $stats['total_revenue']    = $conn->query("SELECT SUM(total_price) FROM project")->fetchColumn();

    echo json_encode(["success"=>"success","role"=>"admin","data"=>$stats]);
    exit;
}

// 🔎 For Franchise Partner
$stmt = $conn->prepare("SELECT id FROM franchise WHERE user_id=?");
$stmt->execute([$userId]);
$franchise = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$franchise) {
    echo json_encode(["success"=>false,"message"=>"Franchise not found"]);
    exit;
}

$fid = $franchise['id'];

$stats = [];
$stats['my_projects']  = $conn->query("SELECT COUNT(*) FROM project WHERE franchise_id=$fid")->fetchColumn();
$stats['completed']    = $conn->query("SELECT COUNT(*) FROM project WHERE franchise_id=$fid AND status='completed'")->fetchColumn();
$stats['pending']      = $conn->query("SELECT COUNT(*) FROM project WHERE franchise_id=$fid AND status='pending'")->fetchColumn();
$stats['my_revenue']   = $conn->query("SELECT SUM(total_price) FROM project WHERE franchise_id=$fid")->fetchColumn();

echo json_encode(["success"=>true,"role"=>"user","data"=>$stats]);
