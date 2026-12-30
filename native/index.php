<?php

session_start();
require __DIR__ . '/functions.php';

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require __DIR__ . '/actions.php';
    }

    $page = (string) ($_GET['page'] ?? '');
    $user = current_user();

    if ($page === 'document') {
        if ($user === null) {
            redirect(url('login'));
        }
        $documentId = (int) ($_GET['id'] ?? 0);
        $statement = db()->prepare(
            'SELECT d.path_file, d.nama_dokumen, a.id_mahasiswa
             FROM dokumen d
             JOIN pengajuan a ON a.id_pengajuan = d.id_pengajuan
             WHERE d.id_dokumen = ?'
        );
        $statement->execute([$documentId]);
        $document = $statement->fetch();
        if (!$document || ($user['role'] === 'mahasiswa'
            && (int) $document['id_mahasiswa'] !== (int) $user['id_mahasiswa'])) {
            http_response_code(404);
            exit('Dokumen tidak ditemukan.');
        }

        $path = $document['path_file'];
        $baseName = is_string($path) ? basename($path) : '';
        if (is_string($path) && str_starts_with($path, 'uploads/')) {
            $file = __DIR__ . '/uploads/' . $baseName;
        } elseif (is_string($path) && str_starts_with($path, 'pengajuan/')) {
            $file = dirname(__DIR__) . '/storage/app/public/pengajuan/' . $baseName;
        } else {
            http_response_code(404);
            exit('Dokumen tidak ditemukan.');
        }

        if (!is_file($file) || !is_readable($file)) {
            http_response_code(404);
            exit('Dokumen tidak ditemukan.');
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file);
        if (!in_array($mime, ['application/pdf', 'image/jpeg', 'image/png'], true)) {
            http_response_code(404);
            exit('Dokumen tidak ditemukan.');
        }
        header('Content-Type: ' . $mime);
        header("Content-Disposition: inline; filename=\"document\"; filename*=UTF-8''" . rawurlencode($baseName));
        header('X-Content-Type-Options: nosniff');
        header('Content-Length: ' . filesize($file));
        readfile($file);
        exit;
    }

    if ($page === '') {
        redirect(url($user === null
            ? 'login'
            : ($user['role'] === 'admin' ? 'admin-dashboard' : 'student-dashboard')));
    }

    if (in_array($page, ['login', 'register'], true)) {
        if ($user !== null) {
            redirect(url($user['role'] === 'admin' ? 'admin-dashboard' : 'student-dashboard'));
        }
    } else {
        $adminPages = [
            'admin-dashboard', 'admin-students', 'admin-student-edit',
            'admin-programs', 'admin-program-edit', 'admin-applications',
            'admin-selection', 'admin-disbursement',
        ];
        $studentPages = ['student-dashboard', 'profile', 'programs', 'apply', 'applications'];

        if (in_array($page, $adminPages, true)) {
            $user = require_role('admin');
        } elseif (in_array($page, $studentPages, true)) {
            $user = require_role('mahasiswa');
            if (!has_student_profile($user) && $page !== 'profile') {
                flash('error', 'Lengkapi profil mahasiswa untuk melanjutkan.');
                redirect(url('profile'));
            }
        } else {
            redirect(url($user === null
                ? 'login'
                : ($user['role'] === 'admin' ? 'admin-dashboard' : 'student-dashboard')));
        }
    }

    $data = [];
    $pageNumber = page_number();
    $offset = page_offset($pageNumber);

    switch ($page) {
        case 'admin-dashboard':
            $data['totalMahasiswa'] = (int) db()->query('SELECT COUNT(*) FROM mahasiswa')->fetchColumn();
            $data['totalProgram'] = (int) db()->query('SELECT COUNT(*) FROM program_bantuan')->fetchColumn();
            $data['programAktif'] = (int) db()->query(
                'SELECT COUNT(*) FROM periode WHERE ' . active_period_condition()
            )->fetchColumn();
            $data['totalPengajuan'] = (int) db()->query('SELECT COUNT(*) FROM pengajuan')->fetchColumn();
            $data['menungguVerifikasi'] = (int) db()->query(
                "SELECT COUNT(*) FROM pengajuan WHERE status = 'diajukan'"
            )->fetchColumn();
            $data['pengajuanTerbaru'] = db()->query(
                'SELECT a.id_pengajuan, a.tanggal_pengajuan, a.status, m.nama, m.nim, pb.nama_program
                 FROM pengajuan a
                 JOIN mahasiswa m ON m.id_mahasiswa = a.id_mahasiswa
                 JOIN periode p ON p.id_periode = a.id_periode
                 JOIN program_bantuan pb ON pb.id_program = p.id_program
                 ORDER BY a.id_pengajuan DESC LIMIT 5'
            )->fetchAll();
            break;

        case 'student-dashboard':
            $studentId = (int) $user['id_mahasiswa'];
            $statement = db()->prepare('SELECT nim, program_studi, semester FROM mahasiswa WHERE id_mahasiswa = ?');
            $statement->execute([$studentId]);
            $data['profilRingkas'] = $statement->fetch();
            $user = array_merge($user, $data['profilRingkas']);
            $statement = db()->prepare(
                'SELECT COUNT(*) FROM periode WHERE ' . active_period_condition()
            );
            $statement->execute();
            $data['programAktif'] = (int) $statement->fetchColumn();
            $statement = db()->prepare('SELECT COUNT(*) FROM pengajuan WHERE id_mahasiswa = ?');
            $statement->execute([$studentId]);
            $data['totalPengajuan'] = (int) $statement->fetchColumn();
            $statement = db()->prepare(
                "SELECT COUNT(*) FROM pengajuan WHERE id_mahasiswa = ? AND status = 'diterima'"
            );
            $statement->execute([$studentId]);
            $data['totalDiterima'] = (int) $statement->fetchColumn();
            $statement = db()->prepare(
                "SELECT pb.nama_program, pny.tahap, pny.nominal, pny.tanggal_penyaluran, pny.status
                 FROM pengajuan a
                 JOIN periode p ON p.id_periode = a.id_periode
                 JOIN program_bantuan pb ON pb.id_program = p.id_program
                 JOIN seleksi s ON s.id_pengajuan = a.id_pengajuan
                 JOIN penerima r ON r.id_seleksi = s.id_seleksi
                 LEFT JOIN penyaluran pny ON pny.id_penerima = r.id_penerima
                 WHERE a.id_mahasiswa = ? AND a.status = 'diterima'
                 ORDER BY pny.tahap"
            );
            $statement->execute([$studentId]);
            $data['penyaluran'] = $statement->fetchAll();
            $statement = db()->prepare(
                'SELECT pb.nama_program, a.tanggal_pengajuan, a.status, s.keputusan
                 FROM pengajuan a
                 JOIN periode p ON p.id_periode = a.id_periode
                 JOIN program_bantuan pb ON pb.id_program = p.id_program
                 LEFT JOIN seleksi s ON s.id_pengajuan = a.id_pengajuan
                 WHERE a.id_mahasiswa = ?
                 ORDER BY a.tanggal_pengajuan DESC, a.id_pengajuan DESC LIMIT 5'
            );
            $statement->execute([$studentId]);
            $data['pengajuanTerbaru'] = $statement->fetchAll();
            break;

        case 'profile':
            if (has_student_profile($user)) {
                $statement = db()->prepare('SELECT * FROM mahasiswa WHERE id_mahasiswa = ?');
                $statement->execute([$user['id_mahasiswa']]);
                $data['mahasiswa'] = $statement->fetch();
            }
            break;

        case 'programs':
            $statement = db()->query(
                'SELECT p.id_periode, p.tahun_akademik, p.semester_akademik, p.tanggal_buka, p.tanggal_tutup,
                        pb.id_program, pb.nama_program, pb.jenis_bantuan, pb.penyelenggara, pb.nominal, pb.kuota
                 FROM periode p
                 JOIN program_bantuan pb ON pb.id_program = p.id_program
                 WHERE ' . active_period_condition() . '
                 ORDER BY p.tanggal_tutup'
            );
            $data['periods'] = $statement->fetchAll();
            $statement = db()->prepare('SELECT id_periode FROM pengajuan WHERE id_mahasiswa = ?');
            $statement->execute([$user['id_mahasiswa']]);
            $data['appliedPeriods'] = array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
            break;

        case 'apply':
            $periodId = (int) ($_GET['id'] ?? 0);
            $statement = db()->prepare(
                'SELECT p.*, pb.nama_program, pb.jenis_bantuan, pb.penyelenggara, pb.nominal, pb.kuota
                 FROM periode p
                 JOIN program_bantuan pb ON pb.id_program = p.id_program
                 WHERE p.id_periode = ? AND ' . active_period_condition()
            );
            $statement->execute([$periodId]);
            $data['periode'] = $statement->fetch();
            if (!$data['periode']) {
                flash('error', 'Periode pendaftaran ini tidak sedang dibuka.');
                redirect(url('programs'));
            }
            $statement = db()->prepare(
                'SELECT m.*, p.email FROM mahasiswa m
                 JOIN pengguna p ON p.id_pengguna = m.id_pengguna
                 WHERE m.id_mahasiswa = ?'
            );
            $statement->execute([$user['id_mahasiswa']]);
            $data['mahasiswa'] = $statement->fetch();
            break;

        case 'applications':
            $statement = db()->prepare('SELECT COUNT(*) FROM pengajuan WHERE id_mahasiswa = ?');
            $statement->execute([$user['id_mahasiswa']]);
            $data['total'] = (int) $statement->fetchColumn();
            $statement = db()->prepare(
                'SELECT a.id_pengajuan, a.tanggal_pengajuan, a.status, p.tahun_akademik, p.semester_akademik,
                        pb.nama_program, pb.jenis_bantuan, d.id_dokumen, d.nama_dokumen, d.path_file, s.keputusan
                 FROM pengajuan a
                 JOIN periode p ON p.id_periode = a.id_periode
                 JOIN program_bantuan pb ON pb.id_program = p.id_program
                 LEFT JOIN dokumen d ON d.id_pengajuan = a.id_pengajuan
                 LEFT JOIN seleksi s ON s.id_pengajuan = a.id_pengajuan
                 WHERE a.id_mahasiswa = ?
                 ORDER BY a.tanggal_pengajuan DESC, a.id_pengajuan DESC
                 LIMIT 10 OFFSET ?'
            );
            $statement->bindValue(1, $user['id_mahasiswa'], PDO::PARAM_INT);
            $statement->bindValue(2, $offset, PDO::PARAM_INT);
            $statement->execute();
            $data['pengajuan'] = $statement->fetchAll();
            break;

        case 'admin-students':
            $search = trim((string) ($_GET['search'] ?? ''));
            $where = '';
            $parameters = [];
            if ($search !== '') {
                $where = 'WHERE m.nim LIKE ? OR m.nama LIKE ? OR m.program_studi LIKE ? OR p.email LIKE ?';
                $like = '%' . $search . '%';
                $parameters = [$like, $like, $like, $like];
            }
            $statement = db()->prepare(
                'SELECT COUNT(*) FROM mahasiswa m JOIN pengguna p ON p.id_pengguna = m.id_pengguna ' . $where
            );
            $statement->execute($parameters);
            $data['total'] = (int) $statement->fetchColumn();
            $statement = db()->prepare(
                'SELECT m.*, p.email FROM mahasiswa m
                 JOIN pengguna p ON p.id_pengguna = m.id_pengguna
                 ' . $where . '
                 ORDER BY m.nama LIMIT 10 OFFSET ?'
            );
            foreach ($parameters as $index => $parameter) {
                $statement->bindValue($index + 1, $parameter);
            }
            $statement->bindValue(count($parameters) + 1, $offset, PDO::PARAM_INT);
            $statement->execute();
            $data['mahasiswa'] = $statement->fetchAll();
            $data['search'] = $search;
            break;

        case 'admin-student-edit':
            $statement = db()->prepare(
                'SELECT m.*, p.username, p.email, p.id_pengguna
                 FROM mahasiswa m
                 JOIN pengguna p ON p.id_pengguna = m.id_pengguna
                 WHERE m.id_mahasiswa = ?'
            );
            $statement->execute([(int) ($_GET['id'] ?? 0)]);
            $data['mahasiswa'] = $statement->fetch();
            if (!$data['mahasiswa']) {
                flash('error', 'Data mahasiswa tidak ditemukan.');
                redirect(url('admin-students'));
            }
            break;

        case 'admin-programs':
            $data['programs'] = db()->query(
                'SELECT pb.*, p.id_periode, p.tahun_akademik, p.semester_akademik,
                        p.tanggal_buka, p.tanggal_tutup, p.status
                 FROM program_bantuan pb
                 LEFT JOIN periode p ON p.id_program = pb.id_program
                 ORDER BY pb.id_program DESC, p.id_periode'
            )->fetchAll();
            break;

        case 'admin-program-edit':
            $programId = (int) ($_GET['id'] ?? 0);
            $statement = db()->prepare('SELECT * FROM program_bantuan WHERE id_program = ?');
            $statement->execute([$programId]);
            $data['program'] = $statement->fetch();
            $statement = db()->prepare('SELECT * FROM periode WHERE id_program = ? ORDER BY id_periode LIMIT 1');
            $statement->execute([$programId]);
            $data['periode'] = $statement->fetch() ?: null;
            if (!$data['program']) {
                flash('error', 'Program beasiswa tidak ditemukan.');
                redirect(url('admin-programs'));
            }
            break;

        case 'admin-applications':
            $data['total'] = (int) db()->query('SELECT COUNT(*) FROM pengajuan')->fetchColumn();
            $statement = db()->prepare(
                'SELECT a.id_pengajuan, a.id_mahasiswa, a.tanggal_pengajuan, a.status,
                        m.nama, m.nim, pb.nama_program, d.id_dokumen, d.nama_dokumen, d.path_file
                 FROM pengajuan a
                 JOIN mahasiswa m ON m.id_mahasiswa = a.id_mahasiswa
                 JOIN periode p ON p.id_periode = a.id_periode
                 JOIN program_bantuan pb ON pb.id_program = p.id_program
                 LEFT JOIN dokumen d ON d.id_pengajuan = a.id_pengajuan
                 ORDER BY a.id_pengajuan DESC LIMIT 10 OFFSET ?'
            );
            $statement->bindValue(1, $offset, PDO::PARAM_INT);
            $statement->execute();
            $data['pengajuan'] = $statement->fetchAll();
            break;

        case 'admin-selection':
            $data['total'] = (int) db()->query(
                "SELECT COUNT(*) FROM pengajuan WHERE status = 'seleksi'"
            )->fetchColumn();
            $statement = db()->prepare(
                "SELECT a.id_pengajuan, m.nama, m.nim, pb.nama_program, pb.kuota,
                        s.nilai, s.keputusan
                 FROM pengajuan a
                 JOIN mahasiswa m ON m.id_mahasiswa = a.id_mahasiswa
                 JOIN periode p ON p.id_periode = a.id_periode
                 JOIN program_bantuan pb ON pb.id_program = p.id_program
                 LEFT JOIN seleksi s ON s.id_pengajuan = a.id_pengajuan
                 WHERE a.status = 'seleksi'
                 ORDER BY a.tanggal_pengajuan LIMIT 10 OFFSET ?"
            );
            $statement->bindValue(1, $offset, PDO::PARAM_INT);
            $statement->execute();
            $data['pengajuan'] = $statement->fetchAll();
            break;

        case 'admin-disbursement':
            $data['penerima'] = db()->query(
                'SELECT r.id_penerima, r.nominal_disetujui, m.nama, pb.nama_program,
                        COALESCE(SUM(pny.nominal), 0) AS nominal_terpakai
                 FROM penerima r
                 JOIN seleksi s ON s.id_seleksi = r.id_seleksi
                 JOIN pengajuan a ON a.id_pengajuan = s.id_pengajuan
                 JOIN mahasiswa m ON m.id_mahasiswa = a.id_mahasiswa
                 JOIN periode p ON p.id_periode = a.id_periode
                 JOIN program_bantuan pb ON pb.id_program = p.id_program
                 LEFT JOIN penyaluran pny ON pny.id_penerima = r.id_penerima
                 GROUP BY r.id_penerima, r.nominal_disetujui, m.nama, pb.nama_program
                 ORDER BY r.id_penerima DESC'
            )->fetchAll();
            $data['total'] = (int) db()->query('SELECT COUNT(*) FROM penyaluran')->fetchColumn();
            $statement = db()->prepare(
                'SELECT pny.*, m.nama
                 FROM penyaluran pny
                 JOIN penerima r ON r.id_penerima = pny.id_penerima
                 JOIN seleksi s ON s.id_seleksi = r.id_seleksi
                 JOIN pengajuan a ON a.id_pengajuan = s.id_pengajuan
                 JOIN mahasiswa m ON m.id_mahasiswa = a.id_mahasiswa
                 ORDER BY pny.id_penyaluran DESC LIMIT 10 OFFSET ?'
            );
            $statement->bindValue(1, $offset, PDO::PARAM_INT);
            $statement->execute();
            $data['penyaluran'] = $statement->fetchAll();
            break;
    }

    $titles = [
        'login' => 'Masuk',
        'register' => 'Daftar Akun Mahasiswa',
        'admin-dashboard' => 'Dasbor',
        'student-dashboard' => 'Beranda Mahasiswa',
        'profile' => has_student_profile($user ?? []) ? 'Profil Saya' : 'Lengkapi Profil',
        'programs' => 'Program Beasiswa',
        'apply' => 'Pengajuan Beasiswa',
        'applications' => 'Riwayat Pengajuan',
        'admin-students' => 'Data Mahasiswa',
        'admin-student-edit' => 'Edit Data Mahasiswa',
        'admin-programs' => 'Program Beasiswa',
        'admin-program-edit' => 'Edit Program Beasiswa',
        'admin-applications' => 'Pengajuan Beasiswa',
        'admin-selection' => 'Seleksi Beasiswa',
        'admin-disbursement' => 'Penyaluran Dana',
    ];
    $title = $titles[$page] ?? 'Sistem Beasiswa';
    $errors = take_errors();
    $message = take_flash();
    $viewPages = [
        'login', 'register', 'admin-dashboard', 'student-dashboard',
        'profile', 'programs', 'apply', 'applications', 'admin-students',
        'admin-student-edit', 'admin-programs', 'admin-program-edit',
        'admin-applications', 'admin-selection', 'admin-disbursement',
    ];
    if (!in_array($page, $viewPages, true)) {
        redirect(url('login'));
    }

    require __DIR__ . '/views/layout.php';
} catch (PDOException $exception) {
    error_log('Native beasiswa database error: ' . $exception->getMessage());
    http_response_code(500);
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Koneksi database gagal</title>
        <link rel="stylesheet" href="../public/css/portal.css">
    </head>
    <body>
        <main class="auth-page">
            <section class="card auth-card">
                <h1>Koneksi database gagal</h1>
                <p class="muted">Pastikan MySQL aktif, database <strong>db_beasiswa</strong> sudah dibuat, dan pengaturan di <code>native/config.php</code> sesuai.</p>
                <p>Detail teknis sudah dicatat ke error log PHP.</p>
            </section>
        </main>
    </body>
    </html>
    <?php
}
