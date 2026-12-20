<?php
require_once __DIR__ . '/../config/database.php';

$method = $_SERVER['REQUEST_METHOD'];
$allowedExt = ['pdf', 'doc', 'docx', 'zip', 'rar', 'jpg', 'jpeg', 'png', 'xlsx', 'pptx'];

if ($method === 'GET') {
    $search = trim($_GET['search'] ?? '');
    $status = trim($_GET['status'] ?? '');

    $sql = "SELECT * FROM tugas WHERE 1=1";
    $params = [];

    if ($search !== '') {
        $sql .= " AND (nama_tugas LIKE ? OR deskripsi LIKE ?)";
        $params[] = "%{$search}%";
        $params[] = "%{$search}%";
    }
    if ($status !== '' && in_array($status, ['Belum Selesai', 'Sudah Dikumpulkan'], true)) {
        $sql .= " AND status = ?";
        $params[] = $status;
    }

    $sql .= " ORDER BY deadline ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    respond('success', 'Data tugas dimuat.', $stmt->fetchAll());
}

if ($method === 'POST') {
    $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : null;
    $namaTugas = trim($_POST['nama_tugas'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $tglPengumpulan = $_POST['tgl_pengumpulan'] ?: null;
    $deadline = trim($_POST['deadline'] ?? '');
    $status = ($_POST['status'] ?? 'Belum Selesai') === 'Sudah Dikumpulkan' ? 'Sudah Dikumpulkan' : 'Belum Selesai';

    if ($namaTugas === '' || $deadline === '') {
        respond('error', 'Nama tugas dan deadline wajib diisi.', null, 400);
    }

    $uploadedPath = handleUpload('file', 'uploads/tugas/', $allowedExt, 10);

    if ($id) {
        $oldStmt = $pdo->prepare("SELECT file_path FROM tugas WHERE id = ?");
        $oldStmt->execute([$id]);
        $old = $oldStmt->fetch();
        if (!$old) respond('error', 'Tugas tidak ditemukan.', null, 404);

        $filePath = $uploadedPath ?: $old['file_path'];
        if ($uploadedPath && $old['file_path']) {
            deletePhysicalFile($old['file_path']);
        }

        $stmt = $pdo->prepare("UPDATE tugas SET nama_tugas=?, deskripsi=?, tgl_pengumpulan=?, deadline=?, file_path=?, status=? WHERE id=?");
        $stmt->execute([$namaTugas, $deskripsi, $tglPengumpulan, $deadline, $filePath, $status, $id]);
        respond('success', 'Tugas berhasil diperbarui.');
    } else {
        $stmt = $pdo->prepare("INSERT INTO tugas (nama_tugas, deskripsi, tgl_pengumpulan, deadline, file_path, status) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$namaTugas, $deskripsi, $tglPengumpulan, $deadline, $uploadedPath, $status]);
        respond('success', 'Tugas berhasil ditambahkan.');
    }
}

if ($method === 'DELETE') {
    parse_str(file_get_contents('php://input'), $input);
    $id = (int) ($input['id'] ?? $_GET['id'] ?? 0);
    if (!$id) respond('error', 'ID tugas tidak valid.', null, 400);

    $stmt = $pdo->prepare("SELECT file_path FROM tugas WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if ($row && $row['file_path']) {
        deletePhysicalFile($row['file_path']);
    }

    $del = $pdo->prepare("DELETE FROM tugas WHERE id = ?");
    $del->execute([$id]);
    respond('success', 'Tugas dan file berhasil dihapus.');
}

respond('error', 'Method tidak diizinkan.', null, 405);