<section class="card">
    <h2>Catat Penyaluran Dana</h2>
    <p class="muted">Total penyaluran tidak boleh melebihi nominal yang disetujui.</p>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="disbursement-create">
        <div class="form-grid" style="margin-top: 15px;">
            <div class="field field-full">
                <label for="id_penerima">Penerima beasiswa *</label>
                <select id="id_penerima" name="id_penerima" required>
                    <option value="">Pilih penerima</option>
                    <?php foreach ($data['penerima'] as $item): ?>
                        <option value="<?= (int) $item['id_penerima'] ?>"
                            <?= old('id_penerima') == $item['id_penerima'] ? 'selected' : '' ?>>
                            <?= e($item['nama'] . ' - ' . $item['nama_program']) ?>
                            (Disetujui <?= money($item['nominal_disetujui']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field"><label for="tahap">Tahap *</label>
                <input id="tahap" name="tahap" type="number" min="1" value="<?= old('tahap', '1') ?>" required></div>
            <div class="field"><label for="nominal">Nominal penyaluran (Rp) *</label>
                <input id="nominal" name="nominal" type="number" min="1" step="1" value="<?= old('nominal') ?>" required></div>
            <div class="field"><label for="tanggal_penyaluran">Tanggal *</label>
                <input id="tanggal_penyaluran" name="tanggal_penyaluran" type="date"
                       value="<?= old('tanggal_penyaluran', today_date()) ?>" required></div>
            <div class="field"><label for="status">Status *</label>
                <select id="status" name="status" required>
                    <?php foreach (['pending' => 'Pending', 'diproses' => 'Diproses', 'berhasil' => 'Berhasil', 'gagal' => 'Gagal'] as $value => $label): ?>
                        <option value="<?= e($value) ?>" <?= old('status', 'pending') === $value ? 'selected' : '' ?>>
                            <?= e($label) ?></option>
                    <?php endforeach; ?>
                </select></div>
        </div>
        <button class="button" type="submit" style="margin-top: 15px;">Simpan Penyaluran</button>
    </form>
</section>
<section class="card">
    <h2>Daftar Penerima dan Penyaluran</h2>
    <div class="table-wrap" style="margin-top: 15px;">
        <table class="data-table">
            <thead><tr><th>Mahasiswa</th><th>Program</th><th>Disetujui</th><th>Sudah disalurkan</th><th>Sisa</th></tr></thead>
            <tbody>
            <?php if (!$data['penerima']): ?>
                <tr><td class="empty-row" colspan="5">Belum ada penerima beasiswa yang ditetapkan.</td></tr>
            <?php else: foreach ($data['penerima'] as $item):
                $remaining = max(0, (float) $item['nominal_disetujui'] - (float) $item['nominal_terpakai']);
            ?>
                <tr>
                    <td><?= e($item['nama']) ?></td>
                    <td><?= e($item['nama_program']) ?></td>
                    <td><?= money($item['nominal_disetujui']) ?></td>
                    <td><?= money($item['nominal_terpakai']) ?></td>
                    <td><?= money($remaining) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</section>
<section class="card">
    <h2>Riwayat Penyaluran</h2>
    <div class="table-wrap" style="margin-top: 15px;">
        <table class="data-table">
            <thead><tr><th>Mahasiswa</th><th>Tahap</th><th>Nominal</th><th>Tanggal</th><th>Status</th></tr></thead>
            <tbody>
            <?php if (!$data['penyaluran']): ?>
                <tr><td class="empty-row" colspan="5">Belum ada penyaluran dana.</td></tr>
            <?php else: foreach ($data['penyaluran'] as $item): ?>
                <tr>
                    <td><?= e($item['nama']) ?></td>
                    <td><?= (int) $item['tahap'] ?></td>
                    <td><?= money($item['nominal']) ?></td>
                    <td><?= e($item['tanggal_penyaluran']) ?></td>
                    <td><span class="badge"><?= e(ucfirst($item['status'])) ?></span></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <?php pagination_links($data['total'], $pageNumber, 'admin-disbursement'); ?>
</section>
