<article class="auth-card">
    <section class="auth-intro" aria-label="Identitas sistem">
        <div class="brand">
            <a class="brand-link" href="<?= e(url('login')) ?>">
                <span class="brand-mark" aria-hidden="true">B</span>
                <span class="brand-copy">
                    <span class="brand-title">Sistem Pengelolaan Beasiswa</span>
                    <span class="brand-subtitle">Direktorat Kemahasiswaan &amp; Alumni</span>
                </span>
            </a>
        </div>
        <div>
            <h1>Portal Beasiswa</h1>
            <p class="muted">Portal untuk pengajuan berkas beasiswa, pemeriksaan administrasi, dan pemantauan status seleksi.</p>
        </div>
        <div class="auth-intro-footer">
            <p class="no-margin">Tahun Akademik 2026/2027 Ganjil</p>
            <p class="muted">Gunakan akun yang telah terdaftar untuk masuk.</p>
        </div>
    </section>
    <section class="auth-form" aria-labelledby="login-heading">
        <div>
            <h2 id="login-heading">Masuk ke Portal</h2>
            <p class="muted">Masukkan username dan kata sandi akun mahasiswa atau administrator.</p>
        </div>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="login">
            <div class="field">
                <label for="username">Username <span class="required">*</span></label>
                <input id="username" name="username" value="<?= old('username') ?>"
                       autocomplete="username" required autofocus>
            </div>
            <div class="field">
                <label for="password">Kata sandi <span class="required">*</span></label>
                <input id="password" name="password" type="password"
                       autocomplete="current-password" required>
            </div>
            <button class="button" type="submit">Masuk</button>
        </form>
        <p class="auth-footer">Belum memiliki akun mahasiswa?
            <a class="text-link" href="<?= e(url('register')) ?>">Daftar akun</a>
        </p>
    </section>
</article>
