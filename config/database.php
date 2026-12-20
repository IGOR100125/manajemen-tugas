<?php
header('Content-Type: application/json; charset=utf-8');

define('DB_HOST', 'sql211.infinityfree.com'); 
define('DB_NAME', 'if0_43481310_db_tugas');   
define('DB_USER', 'if0_43481310');             
define('DB_PASS', 'UdwoiBMx8yRMK');          

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Koneksi database gagal.']);
    exit;
}

function respond($status, $message, $data = null, $code = 200) {
    http_response_code($code);
    echo json_encode([
        'status' => $status,
        'message' => $message,
        'data' => $data
    ]);
    exit;
}

function handleUpload($fileKey, $targetDir, $allowedExt, $maxSizeMB = 10) {
    if (!isset($_FILES[$fileKey]) || $_FILES[$fileKey]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $file = $_FILES[$fileKey];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        respond('error', 'Terjadi kesalahan saat mengunggah file.', null, 400);
    }

    $maxBytes = $maxSizeMB * 1024 * 1024;
    if ($file['size'] > $maxBytes) {
        respond('error', "Ukuran file melebihi batas maksimal {$maxSizeMB}MB.", null, 400);
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt, true)) {
        respond('error', 'Format file tidak didukung. Diizinkan: ' . implode(', ', $allowedExt), null, 400);
    }

    $dirPath = __DIR__ . '/../' . $targetDir;
    if (!is_dir($dirPath)) {
        mkdir($dirPath, 0755, true);
    }

    $uniqueName = date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
    $destination = $dirPath . $uniqueName;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        respond('error', 'Gagal menyimpan file ke server.', null, 500);
    }

    return $targetDir . $uniqueName;
}

function deletePhysicalFile($relativePath) {
    if ($relativePath) {
        $fullPath = __DIR__ . '/../' . $relativePath;
        if (is_file($fullPath)) {
            unlink($fullPath);
        }
    }
}