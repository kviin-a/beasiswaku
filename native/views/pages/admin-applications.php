<section class="card">
    <h2>Daftar Pengajuan Masuk</h2>
    <p class="muted">Periksa dokumen mahasiswa, lalu teruskan pengajuan ke seleksi atau tolak.</p>
    <div class="table-wrap" style="margin-top: 15px;">
        <table class="data-table">
            <thead><tr><th>Mahasiswa</th><th>Program</th><th>Tanggal</th><th>Dokumen</th><th>Status</th><th>Pemeriksaan</th></tr></thead>
            <tbody>
            <?php if (!$data['pengajuan']): ?>
                <tr><td class="empty-row" colspan="6">Belum ada pengajuan beasiswa.</td></tr>
            <?php else: foreach ($data['pengajuan'] as $item): ?>
                <tr>
                    <td><strong><?= e($item['nama']) ?></strong><br>NIM <?= e($item['nim']) ?></td>
                    <td><?= e($item['nama_program']) ?></td>
                    <td><?= e($item['tanggal_pengajuan']) ?></td>
                    <td>
                        <?php if ($item['path_file']): ?>
                            <a href="<?= e(url('document', ['id' => $item['id_dokumen']])) ?>"
                               target="_blank" rel="noopener"><?= e($item['nama_dokumen']) ?></a>
                        <?php else: ?>Tidak ada dokumen<?php endif; ?>
                    </td>
                    <td><span class="badge"><?= e(ucfirst($item['status'])) ?></span></td>
                    <td>
                        <?php if (in_array($item['status'], ['diajukan', 'verifikasi'], true)): ?>
                            <form method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="application-review">
                                <input type="hidden" name="id_pengajuan" value="<?= (int) $item['id_pengajuan'] ?>">
                                <div class="field">
                                    <label for="hasil-<?= (int) $item['id_pengajuan'] ?>">Keputusan berkas</label>
                                    <select id="hasil-<?= (int) $item['id_pengajuan'] ?>" name="hasil" required>
                                        <option value="seleksi">Lolos administrasi</option>
                                        <option value="ditolak">Tolak pengajuan</option>
                                    </select>
                                </div>
                                <div class="field" style="margin-top: 8px;">
                                    <label for="catatan-<?= (int) $item['id_pengajuan'] ?>">Catatan (opsional)</label>
                                    <input id="catatan-<?= (int) $item['id_pengajuan'] ?>" name="catatan" maxlength="500">
                                </div>
                                <button class="button" type="submit" style="margin-top: 8px;">Simpan</button>
                            </form>
                        <?php else: ?>Pemeriksaan selesai<?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <?php pagination_links($data['total'], $pageNumber, 'admin-applications'); ?>
</section>
