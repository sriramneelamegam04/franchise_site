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

// 📥 Input
$data = json_decode(file_get_contents("php://input"), true);

// Extract fields (always store lowercase strings)
$project_id     = $data['project_id'] ?? null;
$title          = strtolower(trim($data['title'] ?? ''));
$description    = strtolower(trim($data['description'] ?? ''));
$review_content = strtolower(trim($data['review_content'] ?? ''));
$status         = strtolower(trim($data['status'] ?? 'pending'));
$rating         = $data['rating'] ?? null;

// 🔍 Validation
$errors = [];

// project_id required
if (!$project_id) {
    $errors[] = "Project ID is required";
} else {
    $check = $conn->prepare("SELECT id FROM project WHERE id = ?");
    $check->execute([$project_id]);
    if ($check->rowCount() === 0) {
        $errors[] = "Invalid project_id (project not found)";
    }
}

// title required
if (!$title) {
    $errors[] = "Title is required";
}

// description required
if (!$description) {
    $errors[] = "Description is required";
}

// review_content required
if (!$review_content) {
    $errors[] = "Review content is required";
}

// status validation
$validStatuses = ['pending','ongoing','completed','cancelled'];
if (!in_array($status, $validStatuses)) {
    $errors[] = "Invalid status value";
}

// rating validation
if ($rating !== null) {
    if (!is_numeric($rating) || $rating < 0 || $rating > 5) {
        $errors[] = "Rating must be between 0 and 5";
    } else {
        $rating = (int)$rating;
    }
} else {
    $rating = 0; // default
}

// if errors found → return
if ($errors) {
    http_response_code(400);
    echo json_encode(["success" => false, "errors" => $errors]);
    exit;
}

// ✅ Insert (include review_content also)
$stmt = $conn->prepare("INSERT INTO project_reviews 
    (project_id, title, description, review_content, status, rating, created_at, updated_at) 
    VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())");
$stmt->execute([$project_id, $title, $description, $review_content, $status, $rating]);

echo json_encode([
    "success" => true,
    "message" => "Review created successfully",
    "id" => $conn->lastInsertId()
]);
