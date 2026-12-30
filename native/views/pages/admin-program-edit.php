<?php
$program = $data['program'];
$period = $data['periode'] ?? [];
$statuses = ['draft' => 'Draft', 'buka' => 'Buka', 'tutup' => 'Tutup', 'selesai' => 'Selesai'];
?>
<section class="card">
    <h2><?= e($program['nama_program']) ?></h2>
    <p class="muted mt-small">Perbarui informasi program dan periode pendaftarannya.</p>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="program-update">
        <input type="hidden" name="id_program" value="<?= (int) $program['id_program'] ?>">
        <div class="form-grid mt-medium">
            <?php foreach ([
                ['nama_program', 'Nama program', $program['nama_program'], 100],
                ['jenis_bantuan', 'Jenis bantuan', $program['jenis_bantuan'], 50],
                ['penyelenggara', 'Penyelenggara', $program['penyelenggara'], 100],
            ] as [$name, $label, $value, $length]): ?>
                <div class="field"><label for="<?= e($name) ?>"><?= e($label) ?> *</label>
                    <input id="<?= e($name) ?>" name="<?= e($name) ?>" value="<?= old($name, $value) ?>"
                           maxlength="<?= (int) $length ?>" required></div>
            <?php endforeach; ?>
            <div class="field"><label for="nominal">Nominal bantuan (Rp) *</label>
                <input id="nominal" name="nominal" type="number" min="0" step="1000"
                       value="<?= old('nominal', $program['nominal']) ?>" required></div>
            <div class="field"><label for="kuota">Kuota penerima *</label>
                <input id="kuota" name="kuota" type="number" min="1"
                       value="<?= old('kuota', $program['kuota']) ?>" required></div>
            <div class="field"><label for="tahun_akademik">Tahun akademik *</label>
                <input id="tahun_akademik" name="tahun_akademik"
                       value="<?= old('tahun_akademik', $period['tahun_akademik'] ?? '2026/2027') ?>"
                       maxlength="20" required></div>
            <div class="field"><label for="semester_akademik">Semester akademik *</label>
                <select id="semester_akademik" name="semester_akademik" required>
                    <?php foreach (['Ganjil', 'Genap'] as $semester): ?>
                        <option value="<?= e($semester) ?>"
                            <?= old('semester_akademik', $period['semester_akademik'] ?? 'Ganjil') === $semester ? 'selected' : '' ?>>
                            <?= e($semester) ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div class="field"><label for="status">Status pendaftaran *</label>
                <select id="status" name="status" required>
                    <?php foreach ($statuses as $value => $label): ?>
                        <option value="<?= e($value) ?>"
                            <?= old('status', $period['status'] ?? 'draft') === $value ? 'selected' : '' ?>>
                            <?= e($label) ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div class="field"><label for="tanggal_buka">Tanggal buka *</label>
                <input id="tanggal_buka" name="tanggal_buka" type="date"
                       value="<?= old('tanggal_buka', $period['tanggal_buka'] ?? today_date()) ?>" required></div>
            <div class="field"><label for="tanggal_tutup">Tanggal tutup *</label>
                <input id="tanggal_tutup" name="tanggal_tutup" type="date"
                       value="<?= old('tanggal_tutup', $period['tanggal_tutup'] ?? today_date()) ?>" required></div>
        </div>
        <button class="button mt-medium" type="submit">Simpan Perubahan</button>
        <a class="button button-light mt-medium" href="<?= e(url('admin-programs')) ?>">Batal</a>
    </form>
</section>
