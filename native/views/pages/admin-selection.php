<section class="card">
    <h2>Peserta Tahap Seleksi</h2>
    <p class="muted">Hanya pengajuan yang lolos pemeriksaan administrasi yang dapat dinilai.
        Satu mahasiswa hanya dapat ditetapkan sebagai penerima satu beasiswa.</p>
    <div class="table-wrap" style="margin-top: 15px;">
        <table class="data-table">
            <thead><tr><th>Mahasiswa</th><th>Program</th><th>Nilai (0-100)</th><th>Keputusan</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php if (!$data['pengajuan']): ?>
                <tr><td class="empty-row" colspan="5">Belum ada pengajuan yang siap diseleksi.</td></tr>
            <?php else: foreach ($data['pengajuan'] as $item): ?>
                <tr>
                    <td><strong><?= e($item['nama']) ?></strong><br>NIM <?= e($item['nim']) ?></td>
                    <td><?= e($item['nama_program']) ?><br>Kuota <?= (int) $item['kuota'] ?></td>
                    <td colspan="3">
                        <form method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="selection-save">
                            <input type="hidden" name="id_pengajuan" value="<?= (int) $item['id_pengajuan'] ?>">
                            <div class="form-grid">
                                <div class="field">
                                    <label for="nilai-<?= (int) $item['id_pengajuan'] ?>">Nilai</label>
                                    <input id="nilai-<?= (int) $item['id_pengajuan'] ?>" name="nilai" type="number"
                                           min="0" max="100" step="0.01" value="<?= e($item['nilai'] ?? '') ?>" required>
                                </div>
                                <div class="field">
                                    <label for="keputusan-<?= (int) $item['id_pengajuan'] ?>">Keputusan</label>
                                    <select id="keputusan-<?= (int) $item['id_pengajuan'] ?>" name="keputusan" required>
                                        <?php foreach (['lolos' => 'Lolos', 'cadangan' => 'Cadangan', 'tidak_lolos' => 'Tidak lolos'] as $value => $label): ?>
                                            <option value="<?= e($value) ?>"
                                                <?= ($item['keputusan'] ?? 'cadangan') === $value ? 'selected' : '' ?>>
                                                <?= e($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <button class="button" type="submit" style="margin-top: 8px;">Simpan Hasil</button>
                            <?php if ($item['nilai'] !== null): ?>
                                <span class="badge">Hasil tersimpan: <?= number_format((float) $item['nilai'], 2) ?></span>
                            <?php endif; ?>
                        </form>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <?php pagination_links($data['total'], $pageNumber, 'admin-selection'); ?>
</section>
