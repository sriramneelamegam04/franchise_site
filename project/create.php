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

// 📥 Input (RAW JSON)
$data = json_decode(file_get_contents("php://input"), true);
$franchise_id       = $data['franchise_id'] ?? null;
$partner_name       = strtolower(trim($data['partner_name'] ?? ''));
$client_name        = strtolower(trim($data['client_name'] ?? ''));
$mobile             = trim($data['mobile'] ?? '');
$project_type       = strtolower(trim($data['project_type'] ?? 'other'));
$startdate          = $data['project_startdate'] ?? '';
$deadline           = $data['deadline'] ?? '';
$status             = strtolower(trim($data['status'] ?? 'pending'));
$project_value      = $data['project_value'] ?? 0.00;
$total_price        = $data['total_price'] ?? 0.00;
$partner_fee        = $data['partner_fee'] ?? 0.00;
$partial_amount     = $data['partial_amount'] ?? 0.00;
$project_categories = $data['project_categories'] ?? null;
$total_reviews      = $data['total_reviews'] ?? 0;
$completed_reviews  = $data['completed_reviews'] ?? 0;

// 🔍 Validation
$errors = [];
if (!$franchise_id || !$partner_name || !$client_name || !$mobile || !$startdate || !$deadline) {
    $errors[] = "All required fields must be filled";
}
if (!preg_match('/^\d{10,15}$/', $mobile)) {
    $errors[] = "Invalid mobile number";
}
$validTypes = ['digital_marketing','web_development','app_development','whatsapp_api','whatsapp_360','other'];
if (!in_array($project_type, $validTypes)) {
    $errors[] = "Invalid project type";
}

// ✅ Check franchise exists
if ($franchise_id) {
    $check = $conn->prepare("SELECT id FROM franchise WHERE id = ?");
    $check->execute([$franchise_id]);
    if ($check->rowCount() === 0) {
        $errors[] = "Invalid franchise_id (franchise not found)";
    }
}

if ($errors) {
    http_response_code(400);
    echo json_encode(["success" => false, "errors" => $errors]);
    exit;
}

// ✅ Insert into DB
$stmt = $conn->prepare("INSERT INTO project 
    (franchise_id, partner_name, client_name, mobile, project_type, project_startdate, deadline, status, 
     project_value, total_price, partner_fee, partial_amount, project_categories, total_reviews, completed_reviews)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

$stmt->execute([
    $franchise_id, $partner_name, $client_name, $mobile, $project_type, $startdate, $deadline, $status,
    $project_value, $total_price, $partner_fee, $partial_amount, $project_categories, $total_reviews, $completed_reviews
]);

echo json_encode([
    "success" => true,
    "message" => "Project created successfully",
    "id" => $conn->lastInsertId()
]);
