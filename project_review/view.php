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
$userId = $decoded['user_id'] ?? null;

$reviewId   = $_GET['id'] ?? null;
$projectId  = $_GET['project_id'] ?? null;

try {
    if ($role === 'admin') {
        // ✅ Admin can see everything
        if ($reviewId) {
            $stmt = $conn->prepare("SELECT * FROM project_reviews WHERE id=?");
            $stmt->execute([$reviewId]);
            $review = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$review) {
                http_response_code(404);
                echo json_encode(["success" => false, "message" => "Review not found"]);
                exit;
            }
            echo json_encode(["success" => true, "data" => $review]);
        } elseif ($projectId) {
            $stmt = $conn->prepare("SELECT * FROM project_reviews WHERE project_id=? ORDER BY id DESC");
            $stmt->execute([$projectId]);
            $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode(["success" => true, "reviews" => $reviews]);
        } else {
            $stmt = $conn->query("SELECT * FROM project_reviews ORDER BY id DESC");
            $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode(["success" => true, "reviews" => $reviews]);
        }
    } else {
        // ✅ Normal user → allowed only reviews from their franchise projects
        $stmt = $conn->prepare("SELECT id FROM franchise WHERE user_id=?");
        $stmt->execute([$userId]);
        $franchise = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$franchise) {
            http_response_code(403);
            echo json_encode(["success" => false, "message" => "Franchise not found for this user"]);
            exit;
        }

        $franchiseId = $franchise['id'];

        if ($reviewId) {
            $stmt = $conn->prepare("
                SELECT r.* FROM project_reviews r
                JOIN project p ON r.project_id = p.id
                WHERE r.id=? AND p.franchise_id=?
            ");
            $stmt->execute([$reviewId, $franchiseId]);
            $review = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$review) {
                http_response_code(404);
                echo json_encode(["success" => false, "message" => "Review not found"]);
                exit;
            }
            echo json_encode(["success" => true, "data" => $review]);
        } elseif ($projectId) {
            $stmt = $conn->prepare("
                SELECT r.* FROM project_reviews r
                JOIN project p ON r.project_id = p.id
                WHERE r.project_id=? AND p.franchise_id=?
                ORDER BY r.id DESC
            ");
            $stmt->execute([$projectId, $franchiseId]);
            $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode(["success" => true, "reviews" => $reviews]);
        } else {
            $stmt = $conn->prepare("
                SELECT r.* FROM project_reviews r
                JOIN project p ON r.project_id = p.id
                WHERE p.franchise_id=?
                ORDER BY r.id DESC
            ");
            $stmt->execute([$franchiseId]);
            $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode(["success" => true, "reviews" => $reviews]);
        }
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}
