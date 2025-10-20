<?php
session_start();
require 'db.php';

$user = $_SESSION['user'] ?? null;
if (!$user) {
    echo json_encode(['success'=>false,'message'=>'Unauthorized']);
    exit;
}

$clubId = (int)($_POST['club_id'] ?? 0);

// ✅ Only admin or assigned staff
if ($user['role'] !== 'admin') {
    $stmt = $pdo->prepare("SELECT 1 FROM account_clubs WHERE account_id=? AND club_id=? AND role='staff'");
    $stmt->execute([$user['id'], $clubId]);
    if (!$stmt->fetch()) {
        echo json_encode(['success'=>false,'message'=>'Permission denied']);
        exit;
    }
}

if (!isset($_FILES['file'])) {
    echo json_encode(['success'=>false,'message'=>'No file uploaded']);
    exit;
}

// ================================
// ✅ Always use consistent paths
// ================================
$file = $_FILES['file'];

$uploadDir = __DIR__ . "/uploads/clubs/$clubId/";   // server path (real folder)
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

$fileName = time() . "_" . basename($file['name']); // safer: prepend timestamp
$serverPath = $uploadDir . $fileName;               // full server path
$dbPath = "clubs/$clubId/$fileName";   // no "uploads/" prefix
              // stored in DB (relative path only!)

if (move_uploaded_file($file['tmp_name'], $serverPath)) {
    $stmt = $pdo->prepare("
        INSERT INTO club_files (club_id, uploaded_by, file_name, file_path) 
        VALUES (?,?,?,?)
    ");
    $stmt->execute([
        $clubId, 
        $user['id'], 
        $file['name'],  // original filename
        $dbPath         // clean relative path for DB
    ]);

    echo json_encode(['success'=>true, 'path'=>$dbPath]);
} else {
    echo json_encode(['success'=>false,'message'=>'Upload failed']);
}
?>
