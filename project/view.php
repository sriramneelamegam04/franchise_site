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
if (!$decoded) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Invalid or expired token"]);
    exit;
}

$role = $decoded['role'] ?? 'user';
$projectId = $_GET['id'] ?? null;

// 📝 Project fields list (explicit instead of SELECT *)
$projectFields = "id, franchise_id, partner_name, client_name, mobile, project_type, 
                  project_startdate, deadline, status, project_value, total_price, partner_fee,
                  partial_amount, project_categories, total_reviews, completed_reviews, 
                  created_at, updated_at";

if ($role === 'admin') {
    // ✅ Admin can view any project by ID
    if (!$projectId) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Project ID required for admin"]);
        exit;
    }

    $stmt = $conn->prepare("SELECT $projectFields FROM project WHERE id=?");
    $stmt->execute([$projectId]);
    $project = $stmt->fetch(PDO::FETCH_ASSOC);

} else {
    // ✅ Normal user → get franchise_id from their user_id
    $userId = $decoded['user_id'];
    $stmt = $conn->prepare("SELECT id FROM franchise WHERE user_id=?");
    $stmt->execute([$userId]);
    $franchise = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$franchise) {
        http_response_code(404);
        echo json_encode(["success" => false, "message" => "Franchise not found for this user"]);
        exit;
    }

    // User can view only their own franchise projects
    if ($projectId) {
        $stmt = $conn->prepare("SELECT $projectFields FROM project WHERE id=? AND franchise_id=?");
        $stmt->execute([$projectId, $franchise['id']]);
        $project = $stmt->fetch(PDO::FETCH_ASSOC);
    } else {
        // Optional: return all projects if no ID given
        $stmt = $conn->prepare("SELECT $projectFields FROM project WHERE franchise_id=? ORDER BY id DESC");
        $stmt->execute([$franchise['id']]);
        $projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(["success" => true, "projects" => $projects]);
        exit;
    }
}

// ✅ Response
if (!$project) {
    http_response_code(404);
    echo json_encode(["success" => false, "message" => "Project not found"]);
} else {
    echo json_encode(["success" => true, "data" => $project]);
}
