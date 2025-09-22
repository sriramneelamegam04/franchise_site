<?php
require '../config/db.php';
require '../config/jwt.php';
header("Content-Type: application/json");

// ✅ Auth check for admin
$headers = getallheaders();
if (!isset($headers['Authorization'])) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Missing token"]);
    exit;
}
list(, $token) = explode(" ", $headers['Authorization']);
$userData = validate_jwt($token);
if (!$userData || $userData['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(["success" => false, "message" => "Admin access only"]);
    exit;
}

// 📥 Collect inputs from form-data
$user_id = $_POST['user_id'] ?? null; // 👈 user_id required (linked to users table)
$name = trim($_POST['name'] ?? '');
$mobile = trim($_POST['mobile'] ?? '');
$address = trim($_POST['address'] ?? '');
$email = strtolower(trim($_POST['email'] ?? '')); // only email should be lowercased
$business_name = trim($_POST['business_name'] ?? '');
$business_address = trim($_POST['business_address'] ?? '');
$gst_num = trim($_POST['gst_num'] ?? '');
$bank_holder = trim($_POST['bankaccount_holdername'] ?? '');
$acc_num = trim($_POST['acc_num'] ?? '');
$bank_details = trim($_POST['bank_details'] ?? '');

$errors = [];

// ✅ Validation
if (empty($user_id) || empty($name) || empty($mobile) || empty($address) || empty($email) || empty($business_name)) {
    $errors[] = "All required fields (including user_id) must be filled!";
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "Invalid email format!";
}

// ✅ Check if user exists in `users` table
$checkUser = $conn->prepare("SELECT id FROM users WHERE id=?");
$checkUser->execute([$user_id]);
if ($checkUser->rowCount() === 0) {
    $errors[] = "Invalid user_id!";
}

// ✅ Check duplicate email in `franchise`
$stmt = $conn->prepare("SELECT id FROM franchise WHERE email = ?");
$stmt->execute([$email]);
if ($stmt->rowCount() > 0) {
    $errors[] = "Franchise email already exists!";
}

// ✅ Check duplicate user_id in `franchise`
$stmt = $conn->prepare("SELECT id FROM franchise WHERE user_id = ?");
$stmt->execute([$user_id]);
if ($stmt->rowCount() > 0) {
    $errors[] = "This user_id is already linked to another franchise!";
}

// ✅ Handle image upload
$logo_img_path = null;
if (isset($_FILES['logo_img']) && $_FILES['logo_img']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = "../uploads/";
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    $fileTmp = $_FILES['logo_img']['tmp_name'];
    $fileName = time() . "_" . basename($_FILES['logo_img']['name']);
    $targetPath = $uploadDir . $fileName;

    if (move_uploaded_file($fileTmp, $targetPath)) {
        $logo_img_path = "uploads/" . $fileName; // save relative path in DB
    } else {
        $errors[] = "Failed to upload logo image!";
    }
}

if (!empty($errors)) {
    http_response_code(400);
    echo json_encode(["success" => false, "errors" => $errors]);
    exit;
}

// ✅ Insert into DB (with user_id)
$stmt = $conn->prepare("INSERT INTO franchise 
    (user_id, name, mobile, address, email, logo_img, business_name, business_address, gst_num, bankaccount_holdername, acc_num, bank_details) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
$stmt->execute([$user_id, $name, $mobile, $address, $email, $logo_img_path, $business_name, $business_address, $gst_num, $bank_holder, $acc_num, $bank_details]);

echo json_encode([
    "success" => true,
    "message" => "Franchise created successfully",
    "id" => $conn->lastInsertId()
]);
