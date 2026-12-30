<article class="auth-card">
    <section class="auth-intro" aria-label="Informasi pendaftaran">
        <div class="brand">
            <a class="brand-link" href="<?= e(url('register')) ?>">
                <span class="brand-mark" aria-hidden="true">B</span>
                <span class="brand-copy">
                    <span class="brand-title">Sistem Pengelolaan Beasiswa</span>
                    <span class="brand-subtitle">Direktorat Kemahasiswaan &amp; Alumni</span>
                </span>
            </a>
        </div>
        <div>
            <h1>Pendaftaran Akun Mahasiswa</h1>
            <p class="muted">Lengkapi data akun dan akademik untuk melihat program dan mengirim pengajuan.</p>
        </div>
        <div class="auth-intro-footer">
            <p class="no-margin">Tahun Akademik 2026/2027 Ganjil</p>
            <p class="muted">NIM dan email harus sesuai dengan data Anda.</p>
        </div>
    </section>
    <section class="auth-form" aria-labelledby="register-heading">
        <div>
            <h2 id="register-heading">Daftar Akun Mahasiswa</h2>
            <p class="muted">Kolom bertanda * wajib diisi dengan data yang valid.</p>
        </div>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="register">
            <div class="field">
                <label for="nama">Nama lengkap <span class="required">*</span></label>
                <input id="nama" name="nama" value="<?= old('nama') ?>" maxlength="100" required>
            </div>
            <div class="grid grid-2">
                <div class="field">
                    <label for="email">Email <span class="required">*</span></label>
                    <input id="email" name="email" type="email" value="<?= old('email') ?>"
                           maxlength="100" autocomplete="email" required>
                </div>
                <div class="field">
                    <label for="username">Username <span class="required">*</span></label>
                    <input id="username" name="username" value="<?= old('username') ?>"
                           maxlength="50" autocomplete="username" required>
                </div>
            </div>
            <div class="auth-section">
                <h3>Data akademik</h3>
                <div class="grid grid-2">
                    <div class="field">
                        <label for="nim">NIM <span class="required">*</span></label>
                        <input id="nim" name="nim" value="<?= old('nim') ?>" maxlength="30" required>
                    </div>
                    <div class="field">
                        <label for="program_studi">Program studi <span class="required">*</span></label>
                        <input id="program_studi" name="program_studi" value="<?= old('program_studi') ?>"
                               maxlength="100" required>
                    </div>
                    <div class="field">
                        <label for="semester">Semester <span class="required">*</span></label>
                        <input id="semester" name="semester" type="number" min="1" max="8"
                               value="<?= old('semester') ?>" required>
                    </div>
                    <div class="field">
                        <label for="ipk">IPK <span class="required">*</span></label>
                        <input id="ipk" name="ipk" type="number" min="0" max="4" step="0.01"
                               value="<?= old('ipk') ?>" required>
                    </div>
                </div>
            </div>
            <div class="grid grid-2">
                <div class="field">
                    <label for="password">Kata sandi <span class="required">*</span></label>
                    <input id="password" name="password" type="password" minlength="6"
                           autocomplete="new-password" required>
                </div>
                <div class="field">
                    <label for="password_confirmation">Ulangi kata sandi <span class="required">*</span></label>
                    <input id="password_confirmation" name="password_confirmation" type="password"
                           minlength="6" autocomplete="new-password" required>
                </div>
            </div>
            <button class="button" type="submit">Daftar Akun Mahasiswa</button>
        </form>
        <p class="auth-footer">Sudah memiliki akun?
            <a class="text-link" href="<?= e(url('login')) ?>">Masuk ke portal</a>
        </p>
    </section>
</article>
