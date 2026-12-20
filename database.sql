CREATE TABLE IF NOT EXISTS jadwal_kuliah (
    id INT AUTO_INCREMENT PRIMARY KEY,
    mata_kuliah VARCHAR(150) NOT NULL,
    hari ENUM('Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu') NOT NULL,
    jam_mulai TIME NOT NULL,
    jam_selesai TIME NOT NULL,
    ruangan VARCHAR(100) NOT NULL,
    dosen VARCHAR(150) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tugas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_tugas VARCHAR(200) NOT NULL,
    deskripsi TEXT,
    tgl_pengumpulan DATE DEFAULT NULL,
    deadline DATETIME NOT NULL,
    file_path VARCHAR(255) DEFAULT NULL,
    status ENUM('Belum Selesai','Sudah Dikumpulkan') NOT NULL DEFAULT 'Belum Selesai',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS materi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    judul_materi VARCHAR(200) NOT NULL,
    mata_kuliah VARCHAR(150) NOT NULL,
    deskripsi TEXT,
    file_path VARCHAR(255) DEFAULT NULL,
    tgl_upload DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;