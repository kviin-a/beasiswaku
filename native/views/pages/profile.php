<?php
$isComplete = !empty($data['mahasiswa']);
$student = $data['mahasiswa'] ?? [];
?>
<div class="content-stack narrow-content">
    <?php if (!$isComplete): ?>
        <section class="card">
            <div class="section-heading">
                <h2>Data profil belum tersedia</h2>
                <p class="muted">Akun ini belum memiliki data mahasiswa. Lengkapi formulir berikut untuk melanjutkan.</p>
                <p class="muted">Email akun: <?= e($user['email']) ?></p>
            </div>
        </section>
    <?php else:
        $profileValues = [
            $student['nama'], $user['email'], $student['nomor_hp'], $student['alamat'],
            $student['nim'], $student['fakultas'], $student['program_studi'],
            $student['semester'], $student['ipk'],
        ];
        $completedFields = count(array_filter($profileValues, static fn ($value) => $value !== null && $value !== ''));
        $completion = (int) round($completedFields / count($profileValues) * 100);
    ?>
        <section class="card completion-card">
            <div>
                <h2>Status Kelengkapan Profil</h2>
                <p class="muted">Lengkapi data pribadi dan akademik agar proses pengajuan lebih mudah diperiksa.</p>
            </div>
            <div class="completion-count">
                <span class="badge"><?= $completedFields === count($profileValues) ? 'Lengkap' : 'Belum lengkap' ?>
                    (<?= $completion ?>%)</span>
                <span><?= $completedFields ?> / <?= count($profileValues) ?> kolom</span>
            </div>
        </section>
    <?php endif; ?>

    <form method="post" class="form-layout">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $isComplete ? 'profile-update' : 'profile-create' ?>">
        <?php if ($isComplete): ?>
            <section class="card">
                <div class="section-heading">
                    <h2>Data Pribadi &amp; Kontak</h2>
                    <p class="muted">Informasi identitas diri dan kontak aktif.</p>
                </div>
                <div class="form-grid">
                    <div class="field field-full">
                        <label for="nama">Nama lengkap *</label>
                        <input id="nama" name="nama" value="<?= old('nama', $student['nama']) ?>" maxlength="100" required>
                    </div>
                    <div class="field">
                        <label for="email">Email *</label>
                        <input id="email" name="email" type="email" value="<?= old('email', $user['email']) ?>"
                               maxlength="100" required>
                    </div>
                    <div class="field">
                        <label for="nomor_hp">Nomor HP</label>
                        <input id="nomor_hp" name="nomor_hp" type="tel"
                               value="<?= old('nomor_hp', $student['nomor_hp']) ?>" maxlength="20">
                    </div>
                    <div class="field field-full">
                        <label for="alamat">Alamat</label>
                        <textarea id="alamat" name="alamat" rows="2" maxlength="500"><?= old('alamat', $student['alamat']) ?></textarea>
                    </div>
                </div>
            </section>
        <?php endif; ?>

        <section class="card">
            <div class="section-heading">
                <h2>Data Akademik</h2>
                <p class="muted">Data kemahasiswaan yang digunakan sebagai syarat administrasi beasiswa.</p>
            </div>
            <div class="form-grid">
                <?php if (!$isComplete): ?>
                    <div class="field field-full">
                        <label for="nama">Nama lengkap *</label>
                        <input id="nama" name="nama" value="<?= old('nama') ?>" maxlength="100" required>
                    </div>
                    <div class="field">
                        <label for="nomor_hp">Nomor HP</label>
                        <input id="nomor_hp" name="nomor_hp" type="tel" value="<?= old('nomor_hp') ?>" maxlength="20">
                    </div>
                    <div class="field field-full">
                        <label for="alamat">Alamat</label>
                        <textarea id="alamat" name="alamat" rows="2" maxlength="500"><?= old('alamat') ?></textarea>
                    </div>
                <?php endif; ?>
                <div class="field">
                    <label for="nim">NIM *</label>
                    <input id="nim" name="nim" value="<?= old('nim', $student['nim'] ?? '') ?>" maxlength="30" required>
                </div>
                <div class="field">
                    <label for="fakultas">Fakultas</label>
                    <input id="fakultas" name="fakultas" value="<?= old('fakultas', $student['fakultas'] ?? '') ?>"
                           maxlength="100">
                </div>
                <div class="field">
                    <label for="program_studi">Program studi *</label>
                    <input id="program_studi" name="program_studi"
                           value="<?= old('program_studi', $student['program_studi'] ?? '') ?>"
                           maxlength="100" required>
                </div>
                <div class="field">
                    <label for="semester">Semester saat ini *</label>
                    <select id="semester" name="semester" required>
                        <option value="">Pilih semester</option>
                        <?php for ($semester = 1; $semester <= 8; $semester++): ?>
                            <?php $selected = (int) old('semester', $student['semester'] ?? 0) === $semester; ?>
                            <option value="<?= $semester ?>" <?= $selected ? 'selected' : '' ?>>Semester <?= $semester ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="ipk">IPK *</label>
                    <input id="ipk" name="ipk" type="number" step="0.01" min="0" max="4"
                           value="<?= old('ipk', $student['ipk'] ?? '') ?>" required>
                </div>
            </div>
        </section>
        <div class="action-row action-end">
            <button class="button" type="submit"><?= $isComplete ? 'Simpan Perubahan' : 'Simpan Profil' ?></button>
        </div>
    </form>
</div>
