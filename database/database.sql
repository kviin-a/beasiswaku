CREATE DATABASE IF NOT EXISTS db_beasiswa;                              -- Membuat database jika belum tersedia
USE db_beasiswa;                                                        -- Memilih database yang akan digunakan

CREATE TABLE pengguna (                                                 -- Menyimpan akun login mahasiswa dan admin
    id_pengguna   INT AUTO_INCREMENT PRIMARY KEY,                       -- ID akun unik yang bertambah otomatis
    username      VARCHAR(50) NOT NULL UNIQUE,                          -- Username wajib diisi dan tidak boleh sama
    email         VARCHAR(100) NOT NULL UNIQUE,                         -- Email wajib diisi dan tidak boleh sama
    password_hash VARCHAR(255) NOT NULL,                                -- Menyimpan hash kata sandi, bukan kata sandi asli
    role          ENUM('mahasiswa', 'admin') NOT NULL                   -- Peran akun dibatasi sebagai mahasiswa atau admin
);                                                                      -- Mengakhiri pembuatan tabel pengguna

CREATE TABLE mahasiswa (                                                -- Menyimpan profil dan data akademik mahasiswa
    id_mahasiswa  INT AUTO_INCREMENT PRIMARY KEY,                       -- ID mahasiswa unik yang bertambah otomatis
    id_pengguna   INT NOT NULL UNIQUE,                                  -- ID akun pengguna yang terhubung ke profil mahasiswa
    nim           VARCHAR(30) NOT NULL UNIQUE,                          -- NIM wajib diisi dan tidak boleh sama
    nama          VARCHAR(100) NOT NULL,                                -- Nama lengkap mahasiswa
    fakultas      VARCHAR(100),                                         -- Fakultas mahasiswa, dapat dilengkapi pada halaman profil
    program_studi VARCHAR(100) NOT NULL,                                -- Nama program studi mahasiswa
    semester      INT NOT NULL,                                         -- Semester mahasiswa saat ini, wajib diisi
    ipk           DECIMAL(3,2) NOT NULL,                                -- IPK mahasiswa, misalnya 3.75, wajib diisi
    nomor_hp      VARCHAR(20),                                          -- Nomor telepon aktif untuk pemberitahuan
    alamat        TEXT,                                                 -- Alamat domisili mahasiswa
    FOREIGN KEY (id_pengguna) REFERENCES pengguna(id_pengguna),         -- Menghubungkan profil ke akun pengguna
    CONSTRAINT chk_mahasiswa_semester CHECK (semester BETWEEN 1 AND 8), -- Membatasi semester dari 1 sampai 8
    CONSTRAINT chk_mahasiswa_ipk CHECK (ipk BETWEEN 0 AND 4)            -- Membatasi IPK dari 0 sampai 4
);                                                                      -- Mengakhiri pembuatan tabel mahasiswa

CREATE TABLE program_bantuan (                                          -- Menyimpan informasi program beasiswa
    id_program    INT AUTO_INCREMENT PRIMARY KEY,                       -- ID program unik yang bertambah otomatis
    nama_program  VARCHAR(100) NOT NULL,                                -- Nama program beasiswa
    jenis_bantuan VARCHAR(50),                                          -- Jenis, misalnya prestasi atau bantuan pendidikan
    penyelenggara VARCHAR(100),                                         -- Nama instansi penyelenggara beasiswa
    nominal       DECIMAL(12,2) NOT NULL,                               -- Nominal bantuan wajib diisi
    kuota         INT NOT NULL,                                         -- Jumlah mahasiswa yang dapat menerima bantuan
    CONSTRAINT chk_program_nominal CHECK (nominal >= 0),                -- Memastikan nominal bantuan tidak negatif
    CONSTRAINT chk_program_kuota CHECK (kuota >= 0)                     -- Memastikan kuota tidak negatif
);                                                                      -- Mengakhiri pembuatan tabel program_bantuan

CREATE TABLE periode (                                                  -- Menyimpan periode pendaftaran setiap program
    id_periode        INT AUTO_INCREMENT PRIMARY KEY,                   -- ID periode unik yang bertambah otomatis
    id_program        INT NOT NULL,                                     -- ID program beasiswa yang memiliki periode ini
    tahun_akademik    VARCHAR(20),                                      -- Tahun akademik, misalnya 2026/2027
    semester_akademik VARCHAR(20),                                      -- Semester akademik, misalnya Ganjil atau Genap
    tanggal_buka      DATE NOT NULL,                                    -- Tanggal pendaftaran mulai dibuka
    tanggal_tutup     DATE NOT NULL,                                    -- Tanggal pendaftaran ditutup
    status            ENUM('draft', 'buka', 'tutup', 'selesai')
                      NOT NULL DEFAULT 'draft',                         -- Status periode pendaftaran
    FOREIGN KEY (id_program) REFERENCES program_bantuan(id_program),    -- Menghubungkan periode ke program beasiswa
    CONSTRAINT chk_periode_tanggal CHECK (tanggal_tutup >= tanggal_buka) -- Memastikan tanggal tutup tidak sebelum tanggal buka
);                                                                      -- Mengakhiri pembuatan tabel periode

CREATE TABLE pengajuan (                                                -- Mencatat pengajuan beasiswa oleh mahasiswa
    id_pengajuan      INT AUTO_INCREMENT PRIMARY KEY,                   -- ID pengajuan unik yang bertambah otomatis
    id_mahasiswa      INT NOT NULL,                                     -- ID mahasiswa yang mengajukan beasiswa
    id_periode        INT NOT NULL,                                     -- ID periode beasiswa yang dipilih
    tanggal_pengajuan DATE,                                             -- Tanggal mahasiswa mengajukan beasiswa
    status            ENUM('diajukan', 'verifikasi', 'seleksi', 'diterima', 'ditolak')
                      NOT NULL DEFAULT 'diajukan',                      -- Status proses pengajuan
    FOREIGN KEY (id_mahasiswa) REFERENCES mahasiswa(id_mahasiswa),      -- Menghubungkan pengajuan ke mahasiswa
    FOREIGN KEY (id_periode) REFERENCES periode(id_periode),            -- Menghubungkan pengajuan ke periode
    UNIQUE (id_mahasiswa, id_periode)                                   -- Mencegah pengajuan ganda oleh mahasiswa pada periode yang sama
);                                                                      -- Mengakhiri pembuatan tabel pengajuan

CREATE TABLE dokumen (                                                  -- Menyimpan dokumen yang diunggah untuk pengajuan
    id_dokumen   INT AUTO_INCREMENT PRIMARY KEY,                        -- ID dokumen unik yang bertambah otomatis
    id_pengajuan INT NOT NULL,                                          -- ID pengajuan yang memiliki dokumen ini
    nama_dokumen VARCHAR(100),                                          -- Nama atau jenis dokumen yang diunggah
    path_file    VARCHAR(255),                                          -- Lokasi file dokumen di server
    FOREIGN KEY (id_pengajuan) REFERENCES pengajuan(id_pengajuan)       -- Menghubungkan dokumen ke pengajuan
);                                                                      -- Mengakhiri pembuatan tabel dokumen

CREATE TABLE verifikasi_dokumen (                                       -- Menyimpan hasil pemeriksaan dokumen oleh admin
    id_verifikasi      INT AUTO_INCREMENT PRIMARY KEY,                  -- ID verifikasi unik yang bertambah otomatis
    id_dokumen         INT NOT NULL,                                    -- ID dokumen yang sedang diperiksa
    id_admin           INT NOT NULL,                                    -- ID akun admin yang memeriksa dokumen
    status             ENUM('valid', 'revisi', 'ditolak') NOT NULL,     -- Hasil pemeriksaan dokumen
    catatan            TEXT,                                            -- Catatan atau alasan dari admin
    tanggal_verifikasi DATE,                                            -- Tanggal dokumen diperiksa
    FOREIGN KEY (id_dokumen) REFERENCES dokumen(id_dokumen),            -- Menghubungkan verifikasi ke dokumen
    FOREIGN KEY (id_admin) REFERENCES pengguna(id_pengguna)             -- Menghubungkan pemeriksa ke akun pengguna
);                                                                      -- Mengakhiri pembuatan tabel verifikasi_dokumen

CREATE TABLE seleksi (                                                  -- Menyimpan nilai dan keputusan seleksi beasiswa
    id_seleksi      INT AUTO_INCREMENT PRIMARY KEY,                     -- ID seleksi unik yang bertambah otomatis
    id_pengajuan    INT NOT NULL UNIQUE,                                -- ID pengajuan yang dinilai; satu hasil seleksi per pengajuan
    id_admin        INT NOT NULL,                                       -- ID akun admin yang melakukan seleksi
    nilai           DECIMAL(5,2) NOT NULL,                              -- Nilai seleksi antara 0 sampai 100
    keputusan       ENUM('lolos', 'cadangan', 'tidak_lolos') NOT NULL,  -- Keputusan akhir seleksi
    tanggal_seleksi DATE,                                               -- Tanggal seleksi dilakukan
    FOREIGN KEY (id_pengajuan) REFERENCES pengajuan(id_pengajuan),      -- Menghubungkan hasil seleksi ke pengajuan
    FOREIGN KEY (id_admin) REFERENCES pengguna(id_pengguna),            -- Menghubungkan penyeleksi ke akun pengguna
    CONSTRAINT chk_seleksi_nilai CHECK (nilai BETWEEN 0 AND 100)        -- Memastikan nilai seleksi dari 0 sampai 100
);                                                                      -- Mengakhiri pembuatan tabel seleksi

CREATE TABLE penerima (                                                 -- Menyimpan mahasiswa yang ditetapkan sebagai penerima beasiswa
    id_penerima       INT AUTO_INCREMENT PRIMARY KEY,                   -- ID penerima unik yang bertambah otomatis
    id_seleksi        INT NOT NULL UNIQUE,                              -- ID hasil seleksi yang menjadi dasar penetapan
    nominal_disetujui DECIMAL(12,2) NOT NULL,                           -- Jumlah bantuan yang disetujui
    tanggal_ditetapkan DATE,                                            -- Tanggal mahasiswa ditetapkan sebagai penerima
    FOREIGN KEY (id_seleksi) REFERENCES seleksi(id_seleksi),            -- Menghubungkan penerima ke hasil seleksi
    CONSTRAINT chk_penerima_nominal CHECK (nominal_disetujui >= 0)      -- Memastikan nominal yang disetujui tidak negatif
);                                                                      -- Mengakhiri pembuatan tabel penerima

CREATE TABLE penyaluran (                                               -- Menyimpan riwayat pencairan dana beasiswa
    id_penyaluran      INT AUTO_INCREMENT PRIMARY KEY,                  -- ID penyaluran unik yang bertambah otomatis
    id_penerima        INT NOT NULL,                                    -- ID penerima yang mendapatkan pencairan dana
    tahap              INT NOT NULL,                                    -- Tahap pencairan, misalnya tahap 1 atau tahap 2
    nominal            DECIMAL(12,2) NOT NULL,                          -- Jumlah dana yang dicairkan pada tahap ini
    tanggal_penyaluran DATE,                                            -- Tanggal dana disalurkan
    status             ENUM('pending', 'diproses', 'berhasil', 'gagal')
                       NOT NULL DEFAULT 'pending',                      -- Status pencairan dana
    FOREIGN KEY (id_penerima) REFERENCES penerima(id_penerima),         -- Menghubungkan penyaluran ke penerima
    CONSTRAINT chk_penyaluran_tahap CHECK (tahap >= 1),                 -- Memastikan nomor tahap minimal 1
    CONSTRAINT chk_penyaluran_nominal CHECK (nominal > 0),              -- Memastikan nominal pencairan lebih dari 0
    CONSTRAINT uq_penyaluran_tahap UNIQUE (id_penerima, tahap)          -- Mencegah tahap yang sama dicatat dua kali untuk penerima
);                                                                      -- Mengakhiri pembuatan tabel penyaluran

-- Catatan: CHECK ditegakkan mulai MySQL 8.0.16; MariaDB 10.4 juga mendukung CHECK
-- Catatan: Aplikasi memeriksa status penerima; trigger di bawah membatasi total penyaluran.

-- ==========================================================
-- CONTOH DML (DIJALANKAN MANUAL, TIDAK OTOMATIS SAAT IMPORT)
-- ==========================================================
-- DML adalah perintah untuk menambah, mengubah, dan menghapus data.
-- Contoh berikut dibungkus transaksi dan di-ROLLBACK agar data uji tidak tertinggal.
-- Untuk mencoba, salin blok ini ke SQL editor lalu hilangkan tanda "--" di depannya.
--
-- START TRANSACTION;
-- INSERT INTO program_bantuan
--     (nama_program, jenis_bantuan, penyelenggara, nominal, kuota)
-- VALUES
--     ('Contoh Uji DML', 'Prestasi', 'Kampus', 1000000, 5);
-- SET @id_program_uji = LAST_INSERT_ID();
-- UPDATE program_bantuan
-- SET nominal = 1200000
-- WHERE id_program = @id_program_uji;
-- DELETE FROM program_bantuan
-- WHERE id_program = @id_program_uji;
-- ROLLBACK;
-- INSERT menambah program contoh, UPDATE mengubah nominalnya, DELETE menghapusnya,
-- dan ROLLBACK membatalkan seluruh perubahan uji.

-- SELECT dengan WHERE dan ORDER BY: menampilkan program dengan nominal minimal 1 juta,
-- diurutkan dari nominal terbesar.
SELECT id_program, nama_program, nominal, kuota
FROM program_bantuan
WHERE nominal >= 1000000
ORDER BY nominal DESC;

-- JOIN: menggabungkan data program dengan periode pendaftarannya.
SELECT pb.nama_program, p.tahun_akademik, p.semester_akademik,
       p.tanggal_buka, p.tanggal_tutup, p.status
FROM program_bantuan AS pb
JOIN periode AS p ON p.id_program = pb.id_program
ORDER BY pb.nama_program, p.tanggal_buka;

-- GROUP BY: menghitung jumlah pengajuan pada setiap program.
-- LEFT JOIN memastikan program tanpa pengajuan tetap muncul dengan jumlah 0.
SELECT pb.id_program, pb.nama_program,
       COUNT(a.id_pengajuan) AS jumlah_pengajuan
FROM program_bantuan AS pb
LEFT JOIN periode AS p ON p.id_program = pb.id_program
LEFT JOIN pengajuan AS a ON a.id_periode = p.id_periode
GROUP BY pb.id_program, pb.nama_program
ORDER BY jumlah_pengajuan DESC, pb.nama_program;

-- ==========================================================
-- STORED PROCEDURE
-- ==========================================================
-- Procedure menampilkan ringkasan pengajuan untuk satu periode.
DROP PROCEDURE IF EXISTS sp_ringkasan_pengajuan_periode;
DELIMITER $$
CREATE PROCEDURE sp_ringkasan_pengajuan_periode(IN p_id_periode INT)
BEGIN
    SELECT pb.nama_program, p.tahun_akademik, p.semester_akademik,
           COUNT(a.id_pengajuan) AS jumlah_pengajuan
    FROM periode AS p
    JOIN program_bantuan AS pb ON pb.id_program = p.id_program
    LEFT JOIN pengajuan AS a ON a.id_periode = p.id_periode
    WHERE p.id_periode = p_id_periode
    GROUP BY p.id_periode, pb.nama_program,
             p.tahun_akademik, p.semester_akademik;
END$$
DELIMITER ;
-- Cara menjalankan setelah memasukkan ID periode yang tersedia:
-- CALL sp_ringkasan_pengajuan_periode(1);

-- ==========================================================
-- FUNCTION
-- ==========================================================
-- Function mengelompokkan IPK menjadi kategori sederhana menggunakan IF.
DROP FUNCTION IF EXISTS fn_kategori_ipk;
DELIMITER $$
CREATE FUNCTION fn_kategori_ipk(p_ipk DECIMAL(3,2))
RETURNS VARCHAR(30)
DETERMINISTIC
BEGIN
    IF p_ipk >= 3.50 THEN
        RETURN 'Tinggi';
    ELSEIF p_ipk >= 3.00 THEN
        RETURN 'Cukup';
    ELSE
        RETURN 'Perlu ditinjau';
    END IF;
END$$
DELIMITER ;
-- Contoh pemakaian: SELECT nama, ipk, fn_kategori_ipk(ipk) FROM mahasiswa;

-- ==========================================================
-- TRIGGER
-- ==========================================================
-- Trigger menolak penyaluran jika total dana melebihi nominal yang disetujui.
DROP TRIGGER IF EXISTS trg_penyaluran_batas_nominal_insert;
DELIMITER $$
CREATE TRIGGER trg_penyaluran_batas_nominal_insert
BEFORE INSERT ON penyaluran
FOR EACH ROW
BEGIN
    DECLARE v_nominal_disetujui DECIMAL(12,2);
    DECLARE v_total_tersalurkan DECIMAL(12,2);

    SELECT nominal_disetujui
    INTO v_nominal_disetujui
    FROM penerima
    WHERE id_penerima = NEW.id_penerima;

    SELECT COALESCE(SUM(nominal), 0)
    INTO v_total_tersalurkan
    FROM penyaluran
    WHERE id_penerima = NEW.id_penerima;

    IF v_total_tersalurkan + NEW.nominal > v_nominal_disetujui THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Total penyaluran melebihi nominal yang disetujui';
    END IF;
END$$
DELIMITER ;

-- Trigger ini menerapkan aturan yang sama saat data penyaluran diubah.
DROP TRIGGER IF EXISTS trg_penyaluran_batas_nominal_update;
DELIMITER $$
CREATE TRIGGER trg_penyaluran_batas_nominal_update
BEFORE UPDATE ON penyaluran
FOR EACH ROW
BEGIN
    DECLARE v_nominal_disetujui DECIMAL(12,2);
    DECLARE v_total_tersalurkan DECIMAL(12,2);

    SELECT nominal_disetujui
    INTO v_nominal_disetujui
    FROM penerima
    WHERE id_penerima = NEW.id_penerima;

    SELECT COALESCE(SUM(nominal), 0)
    INTO v_total_tersalurkan
    FROM penyaluran
    WHERE id_penerima = NEW.id_penerima
      AND id_penyaluran <> OLD.id_penyaluran;

    IF v_total_tersalurkan + NEW.nominal > v_nominal_disetujui THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Total penyaluran melebihi nominal yang disetujui';
    END IF;
END$$
DELIMITER ;
-- Pengujian trigger: masukkan/ubah penyaluran hingga totalnya melebihi nominal penerima.
-- Database akan menolak perintah dan menampilkan pesan bahwa nominal terlampaui.
-- Periksa batas dan jumlah yang sudah disalurkan sebelum pengujian:
-- SELECT r.id_penerima, r.nominal_disetujui,
--        COALESCE(SUM(p.nominal), 0) AS total_tersalurkan
-- FROM penerima AS r
-- LEFT JOIN penyaluran AS p ON p.id_penerima = r.id_penerima
-- GROUP BY r.id_penerima, r.nominal_disetujui;
-- Lalu coba INSERT penyaluran dengan id_penerima yang ada dan nominal lebih besar
-- dari sisa nominal. Trigger akan menolak INSERT tersebut.