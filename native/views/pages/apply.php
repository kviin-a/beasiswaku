<div class="content-stack narrow-content">
    <section class="card">
        <div class="section-header section-heading">
            <div><h2>A. Informasi Mahasiswa</h2><p class="muted">Data diri dan akademik dari profil Anda.</p></div>
            <a class="text-link" href="<?= e(url('profile')) ?>">Perbarui profil</a>
        </div>
        <dl class="profile-summary">
            <?php foreach ([
                'Nama' => $data['mahasiswa']['nama'],
                'NIM' => $data['mahasiswa']['nim'],
                'Fakultas' => $data['mahasiswa']['fakultas'] ?: '-',
                'Program studi' => $data['mahasiswa']['program_studi'],
                'Semester' => $data['mahasiswa']['semester'],
                'IPK' => number_format((float) $data['mahasiswa']['ipk'], 2),
                'Email' => $data['mahasiswa']['email'],
                'Nomor HP' => $data['mahasiswa']['nomor_hp'] ?: '-',
            ] as $label => $value): ?>
                <div><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd></div>
            <?php endforeach; ?>
        </dl>
    </section>
    <section class="card">
        <div class="section-heading">
            <h2>B. Pilihan Program Beasiswa</h2>
            <p class="muted">Pastikan program dan periode sudah sesuai sebelum mengirim.</p>
        </div>
        <div class="program-summary">
            <p class="program-name"><?= e($data['periode']['nama_program']) ?></p>
            <p class="muted"><?= e($data['periode']['jenis_bantuan']) ?> &middot; <?= e($data['periode']['penyelenggara']) ?></p>
            <p class="muted">
                <?= e($data['periode']['semester_akademik'] . ' ' . $data['periode']['tahun_akademik']) ?> |
                <?= money($data['periode']['nominal']) ?> |
                Kuota <?= (int) $data['periode']['kuota'] ?>
            </p>
        </div>
        <form method="post" enctype="multipart/form-data" class="form-layout">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="application-create">
            <input type="hidden" name="id_periode" value="<?= (int) $data['periode']['id_periode'] ?>">
            <div class="field">
                <label for="dokumen">Dokumen pendukung *</label>
                <input id="dokumen" name="dokumen" type="file" accept=".pdf,.jpg,.jpeg,.png" required>
                <p class="form-help">Format PDF atau gambar (JPG, JPEG, PNG), maksimal 2 MB.</p>
            </div>
            <div class="action-row">
                <a class="button button-light" href="<?= e(url('programs')) ?>">Kembali ke daftar</a>
                <button class="button" type="submit">Kirim Pengajuan</button>
            </div>
        </form>
    </section>
</div>
