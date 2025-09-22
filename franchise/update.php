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
$id = $_POST['id'] ?? null;
if (!$id) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Franchise ID required"]);
    exit;
}

// 🔎 Fetch existing record
$stmt = $conn->prepare("SELECT * FROM franchise WHERE id=?");
$stmt->execute([$id]);
$existing = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$existing) {
    http_response_code(404);
    echo json_encode(["success" => false, "message" => "Franchise not found"]);
    exit;
}

// ✅ Merge new values with old
$updateData = [
    'name'              => $_POST['name']              ?? $existing['name'],
    'mobile'            => $_POST['mobile']            ?? $existing['mobile'],
    'address'           => $_POST['address']           ?? $existing['address'],
    'email'             => $_POST['email']             ?? $existing['email'],
    'business_name'     => $_POST['business_name']     ?? $existing['business_name'],
    'business_address'  => $_POST['business_address']  ?? $existing['business_address'],
    'gst_num'           => $_POST['gst_num']           ?? $existing['gst_num'],
    'bankaccount_holdername' => $_POST['bankaccount_holdername'] ?? $existing['bankaccount_holdername'],
    'acc_num'           => $_POST['acc_num']           ?? $existing['acc_num'],
    'bank_details'      => $_POST['bank_details']      ?? $existing['bank_details'],
    'logo_img'          => $existing['logo_img'] // default keep old
];

// ✅ Handle file upload (optional new logo)
if (isset($_FILES['logo_img']) && $_FILES['logo_img']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = "../uploads/";
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    $fileTmp = $_FILES['logo_img']['tmp_name'];
    $fileName = time() . "_" . basename($_FILES['logo_img']['name']);
    $targetPath = $uploadDir . $fileName;

    if (move_uploaded_file($fileTmp, $targetPath)) {
        $updateData['logo_img'] = "uploads/" . $fileName;
    }
}

// ✅ Update query
$sql = "UPDATE franchise SET 
    name=?, mobile=?, address=?, email=?, logo_img=?, 
    business_name=?, business_address=?, gst_num=?, 
    bankaccount_holdername=?, acc_num=?, bank_details=? 
    WHERE id=?";
$stmt = $conn->prepare($sql);
$stmt->execute([
    $updateData['name'],
    $updateData['mobile'],
    $updateData['address'],
    $updateData['email'],
    $updateData['logo_img'],
    $updateData['business_name'],
    $updateData['business_address'],
    $updateData['gst_num'],
    $updateData['bankaccount_holdername'],
    $updateData['acc_num'],
    $updateData['bank_details'],
    $id
]);

echo json_encode(["success" => true, "message" => "Franchise updated successfully"]);
