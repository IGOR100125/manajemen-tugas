<?php
require_once __DIR__ . '/../config/database.php';

$method = $_SERVER['REQUEST_METHOD'];
$allowedExt = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'zip', 'rar', 'jpg', 'png'];

if ($method === 'GET') {
    $search = trim($_GET['search'] ?? '');
    $matkul = trim($_GET['mata_kuliah'] ?? '');

    $sql = "SELECT * FROM materi WHERE 1=1";
    $params = [];

    if ($search !== '') {
        $sql .= " AND (judul_materi LIKE ? OR deskripsi LIKE ? OR mata_kuliah LIKE ?)";
        $params[] = "%{$search}%";
        $params[] = "%{$search}%";
        $params[] = "%{$search}%";
    }
    if ($matkul !== '') {
        $sql .= " AND mata_kuliah = ?";
        $params[] = $matkul;
    }

    $sql .= " ORDER BY tgl_upload DESC, id DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    respond('success', 'Data materi dimuat.', $stmt->fetchAll());
}

if ($method === 'POST') {
    $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : null;
    $judul = trim($_POST['judul_materi'] ?? '');
    $matkul = trim($_POST['mata_kuliah'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $tglUpload = $_POST['tgl_upload'] ?: date('Y-m-d');

    if ($judul === '' || $matkul === '') {
        respond('error', 'Judul materi dan mata kuliah wajib diisi.', null, 400);
    }

    $uploadedPath = handleUpload('file', 'uploads/materi/', $allowedExt, 15);

    if ($id) {
        $oldStmt = $pdo->prepare("SELECT file_path FROM materi WHERE id = ?");
        $oldStmt->execute([$id]);
        $old = $oldStmt->fetch();
        if (!$old) respond('error', 'Materi tidak ditemukan.', null, 404);

        $filePath = $uploadedPath ?: $old['file_path'];
        if ($uploadedPath && $old['file_path']) {
            deletePhysicalFile($old['file_path']);
        }

        $stmt = $pdo->prepare("UPDATE materi SET judul_materi=?, mata_kuliah=?, deskripsi=?, file_path=?, tgl_upload=? WHERE id=?");
        $stmt->execute([$judul, $matkul, $deskripsi, $filePath, $tglUpload, $id]);
        respond('success', 'Materi berhasil diperbarui.');
    } else {
        $stmt = $pdo->prepare("INSERT INTO materi (judul_materi, mata_kuliah, deskripsi, file_path, tgl_upload) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$judul, $matkul, $deskripsi, $uploadedPath, $tglUpload]);
        respond('success', 'Materi berhasil ditambahkan.');
    }
}

if ($method === 'DELETE') {
    parse_str(file_get_contents('php://input'), $input);
    $id = (int) ($input['id'] ?? $_GET['id'] ?? 0);
    if (!$id) respond('error', 'ID materi tidak valid.', null, 400);

    $stmt = $pdo->prepare("SELECT file_path FROM materi WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if ($row && $row['file_path']) {
        deletePhysicalFile($row['file_path']);
    }

    $del = $pdo->prepare("DELETE FROM materi WHERE id = ?");
    $del->execute([$id]);
    respond('success', 'Materi dan file berhasil dihapus.');
}

respond('error', 'Method tidak diizinkan.', null, 405);