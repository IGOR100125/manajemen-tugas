<?php
require_once __DIR__ . '/../config/database.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $hariOrder = "FIELD(hari, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu')";
    $stmt = $pdo->query("SELECT * FROM jadwal_kuliah ORDER BY {$hariOrder}, jam_mulai ASC");
    respond('success', 'Data jadwal dimuat.', $stmt->fetchAll());
}

if ($method === 'POST') {
    $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : null;
    $mataKuliah = trim($_POST['mata_kuliah'] ?? '');
    $hari = trim($_POST['hari'] ?? '');
    $jamMulai = trim($_POST['jam_mulai'] ?? '');
    $jamSelesai = trim($_POST['jam_selesai'] ?? '');
    $ruangan = trim($_POST['ruangan'] ?? '');
    $dosen = trim($_POST['dosen'] ?? '');

    if ($mataKuliah === '' || $hari === '' || $jamMulai === '' || $jamSelesai === '') {
        respond('error', 'Mata kuliah, hari, dan jam wajib diisi.', null, 400);
    }

    if ($id) {
        $stmt = $pdo->prepare("UPDATE jadwal_kuliah SET mata_kuliah=?, hari=?, jam_mulai=?, jam_selesai=?, ruangan=?, dosen=? WHERE id=?");
        $stmt->execute([$mataKuliah, $hari, $jamMulai, $jamSelesai, $ruangan, $dosen, $id]);
        respond('success', 'Jadwal kuliah berhasil diperbarui.');
    } else {
        $stmt = $pdo->prepare("INSERT INTO jadwal_kuliah (mata_kuliah, hari, jam_mulai, jam_selesai, ruangan, dosen) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$mataKuliah, $hari, $jamMulai, $jamSelesai, $ruangan, $dosen]);
        respond('success', 'Jadwal kuliah berhasil ditambahkan.');
    }
}

if ($method === 'DELETE') {
    parse_str(file_get_contents('php://input'), $input);
    $id = (int) ($input['id'] ?? $_GET['id'] ?? 0);
    if (!$id) respond('error', 'ID jadwal tidak valid.', null, 400);

    $stmt = $pdo->prepare("DELETE FROM jadwal_kuliah WHERE id = ?");
    $stmt->execute([$id]);
    respond('success', 'Jadwal kuliah berhasil dihapus.');
}

respond('error', 'Method tidak diizinkan.', null, 405);