<section class="card">
    <h2><?= e($data['mahasiswa']['nama']) ?></h2>
    <p class="muted mt-small">Perbarui data profil dan akun mahasiswa.</p>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="student-update">
        <input type="hidden" name="id_mahasiswa" value="<?= (int) $data['mahasiswa']['id_mahasiswa'] ?>">
        <input type="hidden" name="id_pengguna" value="<?= (int) $data['mahasiswa']['id_pengguna'] ?>">
        <div class="form-grid mt-medium">
            <?php foreach ([
                ['nama', 'Nama lengkap', 'text', 100],
                ['nim', 'NIM', 'text', 30],
                ['email', 'Email', 'email', 100],
                ['username', 'Username', 'text', 50],
                ['fakultas', 'Fakultas', 'text', 100],
                ['program_studi', 'Program studi', 'text', 100],
            ] as [$name, $label, $type, $length]): ?>
                <div class="field">
                    <label for="<?= e($name) ?>"><?= e($label) ?> *</label>
                    <input id="<?= e($name) ?>" name="<?= e($name) ?>" type="<?= e($type) ?>"
                           value="<?= old($name, $data['mahasiswa'][$name] ?? '') ?>"
                           maxlength="<?= (int) $length ?>" required>
                </div>
            <?php endforeach; ?>
            <div class="field">
                <label for="semester">Semester *</label>
                <input id="semester" name="semester" type="number" min="1" max="8"
                       value="<?= old('semester', $data['mahasiswa']['semester']) ?>" required>
            </div>
            <div class="field">
                <label for="ipk">IPK *</label>
                <input id="ipk" name="ipk" type="number" min="0" max="4" step="0.01"
                       value="<?= old('ipk', $data['mahasiswa']['ipk']) ?>" required>
            </div>
            <div class="field">
                <label for="nomor_hp">Nomor HP</label>
                <input id="nomor_hp" name="nomor_hp" value="<?= old('nomor_hp', $data['mahasiswa']['nomor_hp']) ?>"
                       maxlength="20">
            </div>
            <div class="field">
                <label for="alamat">Alamat</label>
                <input id="alamat" name="alamat" value="<?= old('alamat', $data['mahasiswa']['alamat']) ?>"
                       maxlength="500">
            </div>
            <div class="field">
                <label for="password">Password baru</label>
                <input id="password" name="password" type="password" minlength="8" autocomplete="new-password">
                <small class="muted">Kosongkan jika tidak ingin mengubah password.</small>
            </div>
            <div class="field">
                <label for="password_confirmation">Konfirmasi password baru</label>
                <input id="password_confirmation" name="password_confirmation" type="password"
                       minlength="8" autocomplete="new-password">
            </div>
        </div>
        <button class="button mt-medium" type="submit">Simpan Perubahan</button>
        <a class="button button-light mt-medium" href="<?= e(url('admin-students')) ?>">Batal</a>
    </form>
</section>
