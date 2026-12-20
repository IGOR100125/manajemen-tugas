<?php
require_once __DIR__ . '/../config/database.php';

try {
    $tugasAktif = $pdo->query("SELECT COUNT(*) FROM tugas WHERE status = 'Belum Selesai'")->fetchColumn();
    $mendekatiDeadline = $pdo->query("
        SELECT COUNT(*) FROM tugas
        WHERE status = 'Belum Selesai'
          AND deadline >= NOW()
          AND deadline <= DATE_ADD(NOW(), INTERVAL 3 DAY)
    ")->fetchColumn();
    $totalMateri = $pdo->query("SELECT COUNT(*) FROM materi")->fetchColumn();

    respond('success', 'Ringkasan dashboard berhasil dimuat.', [
        'tugas_aktif' => (int) $tugasAktif,
        'mendekati_deadline' => (int) $mendekatiDeadline,
        'total_materi' => (int) $totalMateri
    ]);
} catch (Exception $e) {
    respond('error', 'Gagal memuat ringkasan dashboard.', null, 500);
}