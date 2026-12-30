<?php

verify_csrf();

$action = post_value('action');
$user = current_user();

switch ($action) {
    case 'login':
        $username = post_value('username');
        $password = (string) ($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            redirect_error('login', 'Username dan kata sandi wajib diisi.');
        }

        $statement = db()->prepare('SELECT * FROM pengguna WHERE username = ? LIMIT 1');
        $statement->execute([$username]);
        $account = $statement->fetch();

        if (!$account || !password_verify($password, $account['password_hash'])) {
            redirect_error('login', 'Username atau kata sandi salah.');
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = $account['id_pengguna'];
        redirect(url($account['role'] === 'admin' ? 'admin-dashboard' : 'student-dashboard'));

    case 'register':
        $data = [
            'nama' => post_value('nama'),
            'nim' => post_value('nim'),
            'program_studi' => post_value('program_studi'),
            'semester' => post_value('semester'),
            'ipk' => post_value('ipk'),
            'email' => post_value('email'),
            'username' => post_value('username'),
            'password' => (string) ($_POST['password'] ?? ''),
            'password_confirmation' => (string) ($_POST['password_confirmation'] ?? ''),
        ];

        if (
            $data['nama'] === '' || strlen($data['nama']) > 100
            || $data['nim'] === '' || strlen($data['nim']) > 30
            || $data['program_studi'] === '' || strlen($data['program_studi']) > 100
            || !filter_var($data['email'], FILTER_VALIDATE_EMAIL) || strlen($data['email']) > 100
            || $data['username'] === '' || strlen($data['username']) > 50
            || !filter_var($data['semester'], FILTER_VALIDATE_INT)
            || (int) $data['semester'] < 1 || (int) $data['semester'] > 8
            || !is_numeric($data['ipk']) || (float) $data['ipk'] < 0 || (float) $data['ipk'] > 4
            || strlen($data['password']) < 6
            || $data['password'] !== $data['password_confirmation']
        ) {
            redirect_error('register', 'Periksa kembali data pendaftaran. Kata sandi minimal 6 karakter dan harus sama.');
        }

        $statement = db()->prepare(
            'SELECT username FROM pengguna WHERE username = ? OR email = ?
             UNION SELECT nim FROM mahasiswa WHERE nim = ?'
        );
        $statement->execute([$data['username'], $data['email'], $data['nim']]);
        if ($statement->fetch()) {
            redirect_error('register', 'Username, email, atau NIM sudah digunakan.');
        }

        db()->beginTransaction();
        $statement = db()->prepare(
            "INSERT INTO pengguna (username, email, password_hash, role)
             VALUES (?, ?, ?, 'mahasiswa')"
        );
        $statement->execute([
            $data['username'],
            $data['email'],
            password_hash($data['password'], PASSWORD_DEFAULT),
        ]);
        $userId = (int) db()->lastInsertId();

        $statement = db()->prepare(
            'INSERT INTO mahasiswa (id_pengguna, nim, nama, program_studi, semester, ipk)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $statement->execute([
            $userId,
            $data['nim'],
            $data['nama'],
            $data['program_studi'],
            (int) $data['semester'],
            $data['ipk'],
        ]);
        db()->commit();

        session_regenerate_id(true);
        $_SESSION['user_id'] = $userId;
        redirect(url('student-dashboard'));

    case 'logout':
        if ($user === null) {
            redirect(url('login'));
        }
        $_SESSION = [];
        session_regenerate_id(true);
        redirect(url('login'));

    case 'profile-create':
    case 'profile-update':
        $user = require_role('mahasiswa');
        $profile = [
            'nama' => post_value('nama'),
            'nim' => post_value('nim'),
            'fakultas' => post_value('fakultas'),
            'program_studi' => post_value('program_studi'),
            'semester' => post_value('semester'),
            'ipk' => post_value('ipk'),
            'nomor_hp' => post_value('nomor_hp'),
            'alamat' => post_value('alamat'),
        ];
        $isUpdate = $action === 'profile-update';
        $email = post_value('email');

        if (
            $profile['nama'] === '' || strlen($profile['nama']) > 100
            || $profile['nim'] === '' || strlen($profile['nim']) > 30
            || $profile['program_studi'] === '' || strlen($profile['program_studi']) > 100
            || strlen($profile['fakultas']) > 100 || strlen($profile['nomor_hp']) > 20
            || strlen($profile['alamat']) > 500
            || !filter_var($profile['semester'], FILTER_VALIDATE_INT)
            || (int) $profile['semester'] < 1 || (int) $profile['semester'] > 8
            || !is_numeric($profile['ipk']) || (float) $profile['ipk'] < 0 || (float) $profile['ipk'] > 4
            || ($isUpdate && (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100))
        ) {
            redirect_error('profile', 'Periksa kembali data profil yang wajib diisi.');
        }

        $profileId = $user['id_mahasiswa'] ?? null;
        $statement = db()->prepare(
            'SELECT id_mahasiswa FROM mahasiswa WHERE nim = ? AND id_mahasiswa <> ?'
        );
        $statement->execute([$profile['nim'], $profileId ?: 0]);
        if ($statement->fetch()) {
            redirect_error('profile', 'NIM tersebut sudah digunakan mahasiswa lain.');
        }

        if ($isUpdate) {
            $statement = db()->prepare('SELECT id_pengguna FROM pengguna WHERE email = ? AND id_pengguna <> ?');
            $statement->execute([$email, $user['id_pengguna']]);
            if ($statement->fetch()) {
                redirect_error('profile', 'Email tersebut sudah digunakan akun lain.');
            }
        } elseif ($profileId) {
            redirect_error('profile', 'Profil mahasiswa sudah tersedia.');
        }

        db()->beginTransaction();
        if ($isUpdate) {
            $statement = db()->prepare(
                'UPDATE mahasiswa
                 SET nim = ?, nama = ?, fakultas = ?, program_studi = ?, semester = ?, ipk = ?, nomor_hp = ?, alamat = ?
                 WHERE id_mahasiswa = ?'
            );
            $statement->execute([
                $profile['nim'], $profile['nama'], $profile['fakultas'] ?: null,
                $profile['program_studi'], (int) $profile['semester'], $profile['ipk'],
                $profile['nomor_hp'] ?: null, $profile['alamat'] ?: null, $profileId,
            ]);
            $statement = db()->prepare('UPDATE pengguna SET email = ? WHERE id_pengguna = ?');
            $statement->execute([$email, $user['id_pengguna']]);
        } else {
            $statement = db()->prepare(
                'INSERT INTO mahasiswa
                 (id_pengguna, nim, nama, fakultas, program_studi, semester, ipk, nomor_hp, alamat)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $statement->execute([
                $user['id_pengguna'], $profile['nim'], $profile['nama'],
                $profile['fakultas'] ?: null, $profile['program_studi'],
                (int) $profile['semester'], $profile['ipk'],
                $profile['nomor_hp'] ?: null, $profile['alamat'] ?: null,
            ]);
        }
        db()->commit();
        redirect_success($isUpdate ? 'profile' : 'student-dashboard', 'Profil berhasil disimpan.');

    case 'student-update':
        $user = require_role('admin');
        $id = (int) ($_POST['id_mahasiswa'] ?? 0);
        $accountId = (int) ($_POST['id_pengguna'] ?? 0);
        $data = [
            'nama' => post_value('nama'),
            'nim' => post_value('nim'),
            'fakultas' => post_value('fakultas'),
            'program_studi' => post_value('program_studi'),
            'semester' => post_value('semester'),
            'ipk' => post_value('ipk'),
            'nomor_hp' => post_value('nomor_hp'),
            'alamat' => post_value('alamat'),
            'username' => post_value('username'),
            'email' => post_value('email'),
            'password' => (string) ($_POST['password'] ?? ''),
            'password_confirmation' => (string) ($_POST['password_confirmation'] ?? ''),
        ];

        if (
            $id < 1 || $accountId < 1 || $data['nama'] === '' || strlen($data['nama']) > 100
            || $data['nim'] === '' || strlen($data['nim']) > 30
            || $data['program_studi'] === '' || strlen($data['program_studi']) > 100
            || strlen($data['fakultas']) > 100 || strlen($data['nomor_hp']) > 20
            || strlen($data['alamat']) > 500 || $data['username'] === '' || strlen($data['username']) > 50
            || !filter_var($data['email'], FILTER_VALIDATE_EMAIL) || strlen($data['email']) > 100
            || !filter_var($data['semester'], FILTER_VALIDATE_INT)
            || (int) $data['semester'] < 1 || (int) $data['semester'] > 8
            || !is_numeric($data['ipk']) || (float) $data['ipk'] < 0 || (float) $data['ipk'] > 4
            || ($data['password'] !== '' && (
                strlen($data['password']) < 8 || $data['password'] !== $data['password_confirmation']
            ))
        ) {
            redirect_error('admin-student-edit', 'Periksa kembali data mahasiswa.', ['id' => $id]);
        }

        $statement = db()->prepare(
            'SELECT m.id_mahasiswa FROM mahasiswa m
             JOIN pengguna p ON p.id_pengguna = m.id_pengguna
             WHERE m.id_mahasiswa = ? AND p.id_pengguna = ?'
        );
        $statement->execute([$id, $accountId]);
        if (!$statement->fetch()) {
            redirect_error('admin-students', 'Data mahasiswa tidak ditemukan.');
        }

        $statement = db()->prepare(
            'SELECT id_mahasiswa FROM mahasiswa WHERE nim = ? AND id_mahasiswa <> ?'
        );
        $statement->execute([$data['nim'], $id]);
        $nimExists = $statement->fetch();
        $statement = db()->prepare(
            'SELECT id_pengguna FROM pengguna
             WHERE (username = ? OR email = ?) AND id_pengguna <> ?'
        );
        $statement->execute([$data['username'], $data['email'], $accountId]);
        if ($nimExists || $statement->fetch()) {
            redirect_error('admin-student-edit', 'NIM, username, atau email sudah digunakan.', ['id' => $id]);
        }

        db()->beginTransaction();
        $statement = db()->prepare(
            'UPDATE mahasiswa
             SET nama = ?, nim = ?, fakultas = ?, program_studi = ?, semester = ?, ipk = ?, nomor_hp = ?, alamat = ?
             WHERE id_mahasiswa = ?'
        );
        $statement->execute([
            $data['nama'], $data['nim'], $data['fakultas'] ?: null,
            $data['program_studi'], (int) $data['semester'], $data['ipk'],
            $data['nomor_hp'] ?: null, $data['alamat'] ?: null, $id,
        ]);
        $statement = db()->prepare('UPDATE pengguna SET username = ?, email = ? WHERE id_pengguna = ?');
        $statement->execute([$data['username'], $data['email'], $accountId]);
        if ($data['password'] !== '') {
            $statement = db()->prepare('UPDATE pengguna SET password_hash = ? WHERE id_pengguna = ?');
            $statement->execute([password_hash($data['password'], PASSWORD_DEFAULT), $accountId]);
        }
        db()->commit();
        redirect_success('admin-students', 'Data mahasiswa berhasil diperbarui.');

    case 'student-delete':
        require_role('admin');
        $id = (int) ($_POST['id_mahasiswa'] ?? 0);
        $statement = db()->prepare('SELECT id_pengguna FROM mahasiswa WHERE id_mahasiswa = ?');
        $statement->execute([$id]);
        $student = $statement->fetch();
        if (!$student) {
            redirect_error('admin-students', 'Data mahasiswa tidak ditemukan.');
        }

        $statement = db()->prepare(
            'SELECT d.id_dokumen, d.path_file FROM dokumen d
             JOIN pengajuan a ON a.id_pengajuan = d.id_pengajuan
             WHERE a.id_mahasiswa = ?'
        );
        $statement->execute([$id]);
        $documents = $statement->fetchAll();
        db()->beginTransaction();
        $statement = db()->prepare(
            'DELETE vd FROM verifikasi_dokumen vd
             JOIN dokumen d ON d.id_dokumen = vd.id_dokumen
             JOIN pengajuan a ON a.id_pengajuan = d.id_pengajuan
             WHERE a.id_mahasiswa = ?'
        );
        $statement->execute([$id]);
        $statement = db()->prepare(
            'DELETE p FROM penyaluran p
             JOIN penerima r ON r.id_penerima = p.id_penerima
             JOIN seleksi s ON s.id_seleksi = r.id_seleksi
             JOIN pengajuan a ON a.id_pengajuan = s.id_pengajuan
             WHERE a.id_mahasiswa = ?'
        );
        $statement->execute([$id]);
        $statement = db()->prepare(
            'DELETE r FROM penerima r
             JOIN seleksi s ON s.id_seleksi = r.id_seleksi
             JOIN pengajuan a ON a.id_pengajuan = s.id_pengajuan
             WHERE a.id_mahasiswa = ?'
        );
        $statement->execute([$id]);
        $statement = db()->prepare(
            'DELETE s FROM seleksi s JOIN pengajuan a ON a.id_pengajuan = s.id_pengajuan
             WHERE a.id_mahasiswa = ?'
        );
        $statement->execute([$id]);
        $statement = db()->prepare(
            'DELETE d FROM dokumen d JOIN pengajuan a ON a.id_pengajuan = d.id_pengajuan
             WHERE a.id_mahasiswa = ?'
        );
        $statement->execute([$id]);
        $statement = db()->prepare('DELETE FROM pengajuan WHERE id_mahasiswa = ?');
        $statement->execute([$id]);
        $statement = db()->prepare('DELETE FROM mahasiswa WHERE id_mahasiswa = ?');
        $statement->execute([$id]);
        $statement = db()->prepare('DELETE FROM pengguna WHERE id_pengguna = ?');
        $statement->execute([$student['id_pengguna']]);
        db()->commit();

        $cleanupFailed = false;
        foreach ($documents as $document) {
            $path = $document['path_file'];
            if (is_string($path) && str_starts_with($path, 'uploads/')) {
                $file = __DIR__ . '/uploads/' . basename($path);
            } elseif (is_string($path) && str_starts_with($path, 'pengajuan/')) {
                $file = dirname(__DIR__) . '/storage/app/public/pengajuan/' . basename($path);
            } else {
                continue;
            }
            if (is_file($file)) {
                if (!unlink($file)) {
                    $cleanupFailed = true;
                }
            }
        }
        if ($cleanupFailed) {
            error_log('One or more uploaded files could not be removed after deleting a student.');
            flash('error', 'Data mahasiswa berhasil dihapus, tetapi ada dokumen yang gagal dihapus dari folder uploads.');
            redirect(url('admin-students'));
        }
        redirect_success('admin-students', 'Data mahasiswa berhasil dihapus.');

    case 'program-create':
    case 'program-update':
        require_role('admin');
        $id = (int) ($_POST['id_program'] ?? 0);
        $data = [
            'nama_program' => post_value('nama_program'),
            'jenis_bantuan' => post_value('jenis_bantuan'),
            'penyelenggara' => post_value('penyelenggara'),
            'nominal' => post_value('nominal'),
            'kuota' => post_value('kuota'),
            'tahun_akademik' => post_value('tahun_akademik'),
            'semester_akademik' => post_value('semester_akademik'),
            'tanggal_buka' => post_value('tanggal_buka'),
            'tanggal_tutup' => post_value('tanggal_tutup'),
            'status' => post_value('status'),
        ];
        $states = ['draft', 'buka', 'tutup', 'selesai'];
        if (
            $data['nama_program'] === '' || strlen($data['nama_program']) > 100
            || $data['jenis_bantuan'] === '' || strlen($data['jenis_bantuan']) > 50
            || $data['penyelenggara'] === '' || strlen($data['penyelenggara']) > 100
            || !is_numeric($data['nominal']) || (float) $data['nominal'] < 0
            || !filter_var($data['kuota'], FILTER_VALIDATE_INT) || (int) $data['kuota'] < 1
            || $data['tahun_akademik'] === '' || strlen($data['tahun_akademik']) > 20
            || !in_array($data['semester_akademik'], ['Ganjil', 'Genap'], true)
            || !valid_date($data['tanggal_buka']) || !valid_date($data['tanggal_tutup'])
            || $data['tanggal_tutup'] < $data['tanggal_buka']
            || !in_array($data['status'], $states, true)
        ) {
            redirect_error(
                $action === 'program-create' ? 'admin-programs' : 'admin-program-edit',
                'Periksa kembali data program dan periode.',
                $action === 'program-update' ? ['id' => $id] : []
            );
        }

        if ($action === 'program-update') {
            $statement = db()->prepare('SELECT id_program FROM program_bantuan WHERE id_program = ?');
            $statement->execute([$id]);
            if (!$statement->fetch()) {
                redirect_error('admin-programs', 'Program beasiswa tidak ditemukan.');
            }
        }

        db()->beginTransaction();
        if ($action === 'program-create') {
            $statement = db()->prepare(
                'INSERT INTO program_bantuan (nama_program, jenis_bantuan, penyelenggara, nominal, kuota)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $statement->execute([
                $data['nama_program'], $data['jenis_bantuan'], $data['penyelenggara'],
                $data['nominal'], (int) $data['kuota'],
            ]);
            $id = (int) db()->lastInsertId();
            $statement = db()->prepare(
                'INSERT INTO periode
                 (id_program, tahun_akademik, semester_akademik, tanggal_buka, tanggal_tutup, status)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $statement->execute([
                $id, $data['tahun_akademik'], $data['semester_akademik'],
                $data['tanggal_buka'], $data['tanggal_tutup'], $data['status'],
            ]);
        } else {
            $statement = db()->prepare(
                'UPDATE program_bantuan
                 SET nama_program = ?, jenis_bantuan = ?, penyelenggara = ?, nominal = ?, kuota = ?
                 WHERE id_program = ?'
            );
            $statement->execute([
                $data['nama_program'], $data['jenis_bantuan'], $data['penyelenggara'],
                $data['nominal'], (int) $data['kuota'], $id,
            ]);
            $statement = db()->prepare('SELECT id_periode FROM periode WHERE id_program = ? ORDER BY id_periode LIMIT 1');
            $statement->execute([$id]);
            $period = $statement->fetch();
            if ($period) {
                $statement = db()->prepare(
                    'UPDATE periode
                     SET tahun_akademik = ?, semester_akademik = ?, tanggal_buka = ?, tanggal_tutup = ?, status = ?
                     WHERE id_periode = ?'
                );
                $statement->execute([
                    $data['tahun_akademik'], $data['semester_akademik'],
                    $data['tanggal_buka'], $data['tanggal_tutup'], $data['status'],
                    $period['id_periode'],
                ]);
            } else {
                $statement = db()->prepare(
                    'INSERT INTO periode
                     (id_program, tahun_akademik, semester_akademik, tanggal_buka, tanggal_tutup, status)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $statement->execute([
                    $id, $data['tahun_akademik'], $data['semester_akademik'],
                    $data['tanggal_buka'], $data['tanggal_tutup'], $data['status'],
                ]);
            }
        }
        db()->commit();
        redirect_success('admin-programs', $action === 'program-create'
            ? 'Program beasiswa berhasil ditambahkan.'
            : 'Program beasiswa berhasil diperbarui.');

    case 'period-status':
        require_role('admin');
        $periodId = (int) ($_POST['id_periode'] ?? 0);
        $status = post_value('status');
        if (!in_array($status, ['draft', 'buka', 'tutup', 'selesai'], true)) {
            redirect_error('admin-programs', 'Status periode tidak valid.');
        }
        $statement = db()->prepare('SELECT id_periode FROM periode WHERE id_periode = ?');
        $statement->execute([$periodId]);
        if (!$statement->fetch()) {
            redirect_error('admin-programs', 'Periode pendaftaran tidak ditemukan.');
        }
        $statement = db()->prepare('UPDATE periode SET status = ? WHERE id_periode = ?');
        $statement->execute([$status, $periodId]);
        redirect_success('admin-programs', 'Status periode berhasil diperbarui.');

    case 'program-delete':
        require_role('admin');
        $programId = (int) ($_POST['id_program'] ?? 0);
        db()->beginTransaction();
        $statement = db()->prepare('SELECT id_program FROM program_bantuan WHERE id_program = ? FOR UPDATE');
        $statement->execute([$programId]);
        if (!$statement->fetch()) {
            db()->rollBack();
            redirect_error('admin-programs', 'Program beasiswa tidak ditemukan.');
        }
        $statement = db()->prepare('SELECT id_periode FROM periode WHERE id_program = ? FOR UPDATE');
        $statement->execute([$programId]);
        $statement->fetchAll();
        $statement = db()->prepare(
            'SELECT COUNT(*) FROM pengajuan a JOIN periode p ON p.id_periode = a.id_periode
             WHERE p.id_program = ?'
        );
        $statement->execute([$programId]);
        if ((int) $statement->fetchColumn() > 0) {
            db()->rollBack();
            redirect_error('admin-programs', 'Program tidak dapat dihapus karena sudah memiliki pengajuan.');
        }
        $statement = db()->prepare('DELETE FROM periode WHERE id_program = ?');
        $statement->execute([$programId]);
        $statement = db()->prepare('DELETE FROM program_bantuan WHERE id_program = ?');
        $statement->execute([$programId]);
        db()->commit();
        redirect_success('admin-programs', 'Program beasiswa berhasil dihapus.');

    case 'application-review':
        $user = require_role('admin');
        $applicationId = (int) ($_POST['id_pengajuan'] ?? 0);
        $result = post_value('hasil');
        $note = post_value('catatan');
        if (!in_array($result, ['seleksi', 'ditolak'], true) || strlen($note) > 500) {
            redirect_error('admin-applications', 'Hasil pemeriksaan atau catatan tidak valid.');
        }
        $statement = db()->prepare('SELECT status FROM pengajuan WHERE id_pengajuan = ?');
        $statement->execute([$applicationId]);
        $application = $statement->fetch();
        if (!$application || !in_array($application['status'], ['diajukan', 'verifikasi'], true)) {
            redirect_error('admin-applications', 'Pengajuan ini sudah melewati pemeriksaan administrasi.');
        }
        $statement = db()->prepare('SELECT id_dokumen FROM dokumen WHERE id_pengajuan = ?');
        $statement->execute([$applicationId]);
        $documents = $statement->fetchAll();
        if (!$documents) {
            redirect_error('admin-applications', 'Pengajuan belum memiliki dokumen untuk diperiksa.');
        }

        db()->beginTransaction();
        $statement = db()->prepare(
            'INSERT INTO verifikasi_dokumen
             (id_dokumen, id_admin, status, catatan, tanggal_verifikasi)
             VALUES (?, ?, ?, ?, ?)'
        );
        foreach ($documents as $document) {
            $statement->execute([
                $document['id_dokumen'],
                $user['id_pengguna'],
                $result === 'seleksi' ? 'valid' : 'ditolak',
                $note !== '' ? $note : null,
                today_date(),
            ]);
        }
        $statement = db()->prepare('UPDATE pengajuan SET status = ? WHERE id_pengajuan = ?');
        $statement->execute([$result, $applicationId]);
        db()->commit();
        redirect_success('admin-applications', 'Status pengajuan berhasil diperbarui.');

    case 'selection-save':
        $user = require_role('admin');
        $applicationId = (int) ($_POST['id_pengajuan'] ?? 0);
        $score = post_value('nilai');
        $decision = post_value('keputusan');
        if (!is_numeric($score) || (float) $score < 0 || (float) $score > 100
            || !in_array($decision, ['lolos', 'cadangan', 'tidak_lolos'], true)) {
            redirect_error('admin-selection', 'Nilai harus 0-100 dan keputusan harus dipilih.');
        }

        db()->beginTransaction();
        $statement = db()->prepare(
            'SELECT a.id_pengajuan, a.id_mahasiswa, a.status, p.id_program,
                    pb.nominal, pb.kuota, s.id_seleksi
             FROM pengajuan a
             JOIN periode p ON p.id_periode = a.id_periode
             JOIN program_bantuan pb ON pb.id_program = p.id_program
             LEFT JOIN seleksi s ON s.id_pengajuan = a.id_pengajuan
             WHERE a.id_pengajuan = ? FOR UPDATE'
        );
        $statement->execute([$applicationId]);
        $application = $statement->fetch();
        if (!$application || $application['status'] !== 'seleksi') {
            db()->rollBack();
            redirect_error('admin-selection', 'Pengajuan ini belum siap atau sudah selesai diseleksi.');
        }

        if ($decision === 'lolos') {
            $statement = db()->prepare('SELECT id_program FROM program_bantuan WHERE id_program = ? FOR UPDATE');
            $statement->execute([$application['id_program']]);
            $statement = db()->prepare(
                "SELECT COUNT(*) FROM penerima r
                 JOIN seleksi s ON s.id_seleksi = r.id_seleksi
                 JOIN pengajuan a ON a.id_pengajuan = s.id_pengajuan
                 WHERE a.id_mahasiswa = ? AND a.id_pengajuan <> ?"
            );
            $statement->execute([$application['id_mahasiswa'], $applicationId]);
            if ((int) $statement->fetchColumn() > 0) {
                db()->rollBack();
                redirect_error('admin-selection', 'Mahasiswa ini sudah ditetapkan sebagai penerima beasiswa lain.');
            }

            $statement = db()->prepare(
                "SELECT COUNT(*) FROM penerima r
                 JOIN seleksi s ON s.id_seleksi = r.id_seleksi
                 JOIN pengajuan a ON a.id_pengajuan = s.id_pengajuan
                 JOIN periode p ON p.id_periode = a.id_periode
                 WHERE p.id_program = ?"
            );
            $statement->execute([$application['id_program']]);
            if ((int) $statement->fetchColumn() >= (int) $application['kuota']) {
                db()->rollBack();
                redirect_error('admin-selection', 'Kuota program beasiswa ini sudah terpenuhi.');
            }
        }

        if ($application['id_seleksi']) {
            $statement = db()->prepare(
                'UPDATE seleksi SET id_admin = ?, nilai = ?, keputusan = ?, tanggal_seleksi = ?
                 WHERE id_seleksi = ?'
            );
            $statement->execute([
                $user['id_pengguna'], $score, $decision, today_date(), $application['id_seleksi'],
            ]);
            $selectionId = (int) $application['id_seleksi'];
        } else {
            $statement = db()->prepare(
                'INSERT INTO seleksi (id_pengajuan, id_admin, nilai, keputusan, tanggal_seleksi)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $statement->execute([
                $applicationId, $user['id_pengguna'], $score, $decision, today_date(),
            ]);
            $selectionId = (int) db()->lastInsertId();
        }

        if ($decision === 'lolos') {
            $statement = db()->prepare('SELECT id_penerima FROM penerima WHERE id_seleksi = ?');
            $statement->execute([$selectionId]);
            if (!$statement->fetch()) {
                $statement = db()->prepare(
                    'INSERT INTO penerima (id_seleksi, nominal_disetujui, tanggal_ditetapkan)
                     VALUES (?, ?, ?)'
                );
                $statement->execute([$selectionId, $application['nominal'], today_date()]);
            }
            $statement = db()->prepare("UPDATE pengajuan SET status = 'diterima' WHERE id_pengajuan = ?");
            $statement->execute([$applicationId]);
        } elseif ($decision === 'tidak_lolos') {
            $statement = db()->prepare("UPDATE pengajuan SET status = 'ditolak' WHERE id_pengajuan = ?");
            $statement->execute([$applicationId]);
        }
        db()->commit();
        redirect_success('admin-selection', 'Hasil seleksi berhasil disimpan.');

    case 'disbursement-create':
        require_role('admin');
        $recipientId = (int) ($_POST['id_penerima'] ?? 0);
        $stage = post_value('tahap');
        $amount = post_value('nominal');
        $date = post_value('tanggal_penyaluran');
        $status = post_value('status');
        if (
            $recipientId < 1 || !filter_var($stage, FILTER_VALIDATE_INT) || (int) $stage < 1
            || !filter_var($amount, FILTER_VALIDATE_INT) || (int) $amount < 1
            || !valid_date($date)
            || !in_array($status, ['pending', 'diproses', 'berhasil', 'gagal'], true)
        ) {
            redirect_error('admin-disbursement', 'Periksa kembali data penyaluran.');
        }

        db()->beginTransaction();
        $statement = db()->prepare('SELECT nominal_disetujui FROM penerima WHERE id_penerima = ? FOR UPDATE');
        $statement->execute([$recipientId]);
        $recipient = $statement->fetch();
        if (!$recipient) {
            db()->rollBack();
            redirect_error('admin-disbursement', 'Data penerima tidak ditemukan.');
        }
        $statement = db()->prepare(
            'SELECT COUNT(*) FROM penyaluran WHERE id_penerima = ? AND tahap = ?'
        );
        $statement->execute([$recipientId, (int) $stage]);
        if ((int) $statement->fetchColumn() > 0) {
            db()->rollBack();
            redirect_error('admin-disbursement', 'Tahap penyaluran tersebut sudah tercatat untuk penerima ini.');
        }
        $statement = db()->prepare('SELECT COALESCE(SUM(nominal), 0) FROM penyaluran WHERE id_penerima = ?');
        $statement->execute([$recipientId]);
        $used = (float) $statement->fetchColumn();
        if ($used + (float) $amount > (float) $recipient['nominal_disetujui']) {
            db()->rollBack();
            redirect_error('admin-disbursement', 'Total penyaluran tidak boleh melebihi nominal yang disetujui.');
        }
        $statement = db()->prepare(
            'INSERT INTO penyaluran (id_penerima, tahap, nominal, tanggal_penyaluran, status)
             VALUES (?, ?, ?, ?, ?)'
        );
        $statement->execute([$recipientId, (int) $stage, (int) $amount, $date, $status]);
        db()->commit();
        redirect_success('admin-disbursement', 'Penyaluran dana berhasil dicatat.');

    case 'application-create':
        $user = require_role('mahasiswa');
        if (!has_student_profile($user)) {
            redirect_error('profile', 'Lengkapi profil mahasiswa untuk melanjutkan.');
        }
        $periodId = (int) ($_POST['id_periode'] ?? 0);
        $file = $_FILES['dokumen'] ?? null;
        if (!$file || $file['error'] !== UPLOAD_ERR_OK || $file['size'] > 2 * 1024 * 1024) {
            redirect_error('apply', 'Pilih dokumen PDF atau gambar dengan ukuran maksimal 2 MB.', ['id' => $periodId]);
        }
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $allowed = [
            'pdf' => ['application/pdf'],
            'jpg' => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'png' => ['image/png'],
        ];
        if (!isset($allowed[$extension]) || !in_array($mime, $allowed[$extension], true)) {
            redirect_error('apply', 'Format dokumen harus PDF, JPG, JPEG, atau PNG.', ['id' => $periodId]);
        }

        $statement = db()->prepare(
            'SELECT id_periode FROM periode
             WHERE id_periode = ? AND ' . active_period_condition()
        );
        $statement->execute([$periodId]);
        if (!$statement->fetch()) {
            redirect_error('programs', 'Periode pendaftaran ini tidak sedang dibuka.');
        }
        $statement = db()->prepare(
            'SELECT id_pengajuan FROM pengajuan WHERE id_mahasiswa = ? AND id_periode = ?'
        );
        $statement->execute([$user['id_mahasiswa'], $periodId]);
        if ($statement->fetch()) {
            redirect_error('applications', 'Anda sudah mengajukan beasiswa pada periode ini.');
        }

        $uploadDirectory = __DIR__ . '/uploads';
        if (!is_dir($uploadDirectory)
            && !mkdir($uploadDirectory, 0755, true)
            && !is_dir($uploadDirectory)) {
            redirect_error('apply', 'Folder penyimpanan dokumen tidak dapat dibuat.', ['id' => $periodId]);
        }
        $fileName = bin2hex(random_bytes(20)) . '.' . $extension;
        $relativePath = 'uploads/' . $fileName;
        if (!move_uploaded_file($file['tmp_name'], $uploadDirectory . '/' . $fileName)) {
            redirect_error('apply', 'Dokumen gagal disimpan. Silakan coba lagi.', ['id' => $periodId]);
        }

        try {
            db()->beginTransaction();
            $statement = db()->prepare(
                "INSERT INTO pengajuan (id_mahasiswa, id_periode, tanggal_pengajuan, status)
                 VALUES (?, ?, ?, 'diajukan')"
            );
            $statement->execute([$user['id_mahasiswa'], $periodId, today_date()]);
            $applicationId = (int) db()->lastInsertId();
            $statement = db()->prepare(
                'INSERT INTO dokumen (id_pengajuan, nama_dokumen, path_file) VALUES (?, ?, ?)'
            );
            $statement->execute([
                $applicationId,
                mb_substr(basename($file['name']), 0, 100),
                $relativePath,
            ]);
            db()->commit();
        } catch (PDOException $exception) {
            if (db()->inTransaction()) {
                db()->rollBack();
            }
            if (is_file($uploadDirectory . '/' . $fileName)) {
                unlink($uploadDirectory . '/' . $fileName);
            }
            throw $exception;
        }
        redirect_success('applications', 'Pengajuan beasiswa berhasil dikirim.');

    default:
        http_response_code(400);
        exit('Aksi tidak dikenal.');
}
