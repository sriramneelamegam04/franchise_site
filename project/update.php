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

$id = $data['id'] ?? null;
if (!$id) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Project ID required"]);
    exit;
}

// 🔎 Check if project exists
$stmt = $conn->prepare("SELECT * FROM project WHERE id=?");
$stmt->execute([$id]);
$existing = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$existing) {
    http_response_code(404);
    echo json_encode(["success" => false, "message" => "Project not found"]);
    exit;
}

// Allowed values
$validTypes = ['digital_marketing','web_development','app_development','whatsapp_api','whatsapp_360','other'];
$validStatuses = ['pending','planned','ongoing','completed','cancelled'];

// Build dynamic update
$fields = [];
$values = [];
$updatedFields = [];

// ✅ Now including new fields
$updatableFields = [
    'partner_name','client_name','mobile','project_type','project_startdate',
    'deadline','status','project_value','total_price','partner_fee',
    'partial_amount','project_categories','total_reviews','completed_reviews'
];

foreach ($updatableFields as $f) {
    if (!isset($data[$f])) continue;

    $val = is_string($data[$f]) ? strtolower(trim($data[$f])) : $data[$f];

    // Validation
    if ($f === 'mobile' && !preg_match('/^\d{10,15}$/', $val)) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Invalid mobile number"]);
        exit;
    }
    if ($f === 'project_type' && !in_array($val, $validTypes)) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Invalid project type"]);
        exit;
    }
    if ($f === 'status' && !in_array($val, $validStatuses)) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Invalid status value"]);
        exit;
    }
    if (in_array($f, ['project_value','total_price','partner_fee','partial_amount','total_reviews','completed_reviews'])) {
        $val = (float)$val;
    }

    $fields[] = "$f=?";
    $values[] = $val;
    $updatedFields[$f] = $val; // 👈 store actual values for response
}

if (!$fields) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "No valid fields to update"]);
    exit;
}

$values[] = $id;
$sql = "UPDATE project SET " . implode(", ", $fields) . " WHERE id=?";
$stmt = $conn->prepare($sql);
$stmt->execute($values);

echo json_encode([
    "success" => true,
    "message" => "Project updated successfully",
    "updated_fields" => $updatedFields
]);
