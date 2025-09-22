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

// 📥 Input (raw JSON)
$data = json_decode(file_get_contents("php://input"), true);

// 🔎 Review ID validation
$id = $data['id'] ?? null;
if (!$id) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Review ID required"]);
    exit;
}

// 🔍 Check if review exists
$stmt = $conn->prepare("SELECT * FROM project_reviews WHERE id=?");
$stmt->execute([$id]);
$existing = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$existing) {
    http_response_code(404);
    echo json_encode(["success" => false, "message" => "Review not found"]);
    exit;
}

// ✅ Allowed fields & validation
$validStatuses = ['pending','ongoing','completed','cancelled'];
$updatableFields = ['title','description','review_content','status','rating'];

$fields = [];
$values = [];
$errors = [];

foreach ($updatableFields as $f) {
    if (!array_key_exists($f, $data)) continue;

    $val = $data[$f];

    // String clean → lowercase + trim
    if (is_string($val)) {
        $val = strtolower(trim($val));
    }

    // Validation rules
    if ($f === 'status' && !in_array($val, $validStatuses)) {
        $errors[] = "Invalid status value";
    }
    if ($f === 'rating') {
        if (!is_numeric($val) || $val < 0 || $val > 5) {
            $errors[] = "Rating must be between 0 and 5";
        } else {
            $val = (int)$val;
        }
    }

    $fields[] = "$f=?";
    $values[] = $val;
}

if ($errors) {
    http_response_code(400);
    echo json_encode(["success" => false, "errors" => $errors]);
    exit;
}

if (!$fields) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "No valid fields to update"]);
    exit;
}

// Always update updated_at
$fields[] = "updated_at=NOW()";

$values[] = $id;
$sql = "UPDATE project_reviews SET " . implode(", ", $fields) . " WHERE id=?";
$stmt = $conn->prepare($sql);
$stmt->execute($values);

// ✅ Return updated review
$stmt = $conn->prepare("SELECT * FROM project_reviews WHERE id=?");
$stmt->execute([$id]);
$updatedReview = $stmt->fetch(PDO::FETCH_ASSOC);

echo json_encode([
    "success" => true,
    "message" => "Review updated successfully",
    "data" => $updatedReview
]);
