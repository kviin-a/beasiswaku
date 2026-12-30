<?php
$programGroups = [];
foreach ($data['programs'] as $row) {
    $programId = (int) $row['id_program'];
    if (!isset($programGroups[$programId])) {
        $programGroups[$programId] = [
            'id_program' => $programId,
            'nama_program' => $row['nama_program'],
            'jenis_bantuan' => $row['jenis_bantuan'],
            'penyelenggara' => $row['penyelenggara'],
            'nominal' => $row['nominal'],
            'kuota' => $row['kuota'],
            'periods' => [],
        ];
    }
    if ($row['id_periode'] !== null) {
        $programGroups[$programId]['periods'][] = $row;
    }
}
$statuses = ['draft' => 'Draft', 'buka' => 'Buka', 'tutup' => 'Tutup', 'selesai' => 'Selesai'];
?>
<details class="card details-card">
    <summary>Tambah Program Beasiswa</summary>
    <p class="muted mt-small">Program dan periode pendaftaran dibuat bersamaan.</p>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="program-create">
        <div class="form-grid mt-medium">
            <div class="field"><label for="nama_program">Nama program *</label>
                <input id="nama_program" name="nama_program" value="<?= old('nama_program') ?>" maxlength="100" required></div>
            <div class="field"><label for="jenis_bantuan">Jenis bantuan *</label>
                <input id="jenis_bantuan" name="jenis_bantuan" value="<?= old('jenis_bantuan') ?>" maxlength="50" required></div>
            <div class="field"><label for="penyelenggara">Penyelenggara *</label>
                <input id="penyelenggara" name="penyelenggara" value="<?= old('penyelenggara') ?>" maxlength="100" required></div>
            <div class="field"><label for="nominal">Nominal bantuan (Rp) *</label>
                <input id="nominal" name="nominal" type="number" min="0" step="1000" value="<?= old('nominal') ?>" required></div>
            <div class="field"><label for="kuota">Kuota penerima *</label>
                <input id="kuota" name="kuota" type="number" min="1" value="<?= old('kuota') ?>" required></div>
            <div class="field"><label for="tahun_akademik">Tahun akademik *</label>
                <input id="tahun_akademik" name="tahun_akademik" value="<?= old('tahun_akademik', '2026/2027') ?>"
                       maxlength="20" required></div>
            <div class="field"><label for="semester_akademik">Semester akademik *</label>
                <select id="semester_akademik" name="semester_akademik" required>
                    <?php foreach (['Ganjil', 'Genap'] as $semester): ?>
                        <option value="<?= e($semester) ?>" <?= old('semester_akademik', 'Ganjil') === $semester ? 'selected' : '' ?>>
                            <?= e($semester) ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div class="field"><label for="status">Status pendaftaran *</label>
                <select id="status" name="status" required>
                    <?php foreach ($statuses as $value => $label): ?>
                        <option value="<?= e($value) ?>" <?= old('status', 'draft') === $value ? 'selected' : '' ?>>
                            <?= e($label) ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div class="field"><label for="tanggal_buka">Tanggal buka *</label>
                <input id="tanggal_buka" name="tanggal_buka" type="date"
                       value="<?= old('tanggal_buka', today_date()) ?>" required></div>
            <div class="field"><label for="tanggal_tutup">Tanggal tutup *</label>
                <input id="tanggal_tutup" name="tanggal_tutup" type="date" value="<?= old('tanggal_tutup') ?>" required></div>
        </div>
        <button class="button mt-medium" type="submit">Simpan Program</button>
    </form>
</details>
<section class="card">
    <h2>Daftar Program</h2>
    <p class="muted">Program dengan periode berstatus buka dapat diajukan mahasiswa.</p>
    <div class="table-wrap mt-medium">
        <table class="data-table">
            <thead><tr><th>Program</th><th>Jenis</th><th>Nominal</th><th>Kuota</th><th>Periode pendaftaran</th><th>Atur status</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php if (!$programGroups): ?>
                <tr><td class="empty-row" colspan="7">Belum ada program beasiswa.</td></tr>
            <?php else: foreach ($programGroups as $program): ?>
                <tr>
                    <td><strong><?= e($program['nama_program']) ?></strong><br><?= e($program['penyelenggara']) ?></td>
                    <td><?= e($program['jenis_bantuan']) ?></td>
                    <td><?= money($program['nominal']) ?></td>
                    <td><?= (int) $program['kuota'] ?></td>
                    <td>
                        <?php if (!$program['periods']): ?>Belum ada periode
                        <?php else: foreach ($program['periods'] as $period): ?>
                            <span class="badge"><?= e($period['tahun_akademik'] . ' ' . $period['semester_akademik'] . ' - ' . ucfirst($period['status'])) ?></span><br>
                            <?= e($period['tanggal_buka']) ?> s.d. <?= e($period['tanggal_tutup']) ?><br>
                        <?php endforeach; endif; ?>
                    </td>
                    <td>
                        <?php foreach ($program['periods'] as $period): ?>
                            <form method="post" style="margin-bottom: 8px;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="period-status">
                                <input type="hidden" name="id_periode" value="<?= (int) $period['id_periode'] ?>">
                                <select name="status" aria-label="Status periode <?= e($period['tahun_akademik']) ?>">
                                    <?php foreach ($statuses as $value => $label): ?>
                                        <option value="<?= e($value) ?>" <?= $period['status'] === $value ? 'selected' : '' ?>>
                                            <?= e($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="button button-light" type="submit">Ubah</button>
                            </form>
                        <?php endforeach; ?>
                    </td>
                    <td>
                        <a class="button button-light" href="<?= e(url('admin-program-edit', ['id' => $program['id_program']])) ?>">Edit</a>
                        <form method="post" style="margin-top: 8px;"
                              onsubmit="return confirm('Hapus program beasiswa <?= e($program['nama_program']) ?>?')">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="program-delete">
                            <input type="hidden" name="id_program" value="<?= (int) $program['id_program'] ?>">
                            <button class="button button-danger" type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</section>
