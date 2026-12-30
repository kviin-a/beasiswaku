<section class="card">
    <div class="section-header mb-medium">
        <div>
            <h2>Riwayat &amp; Status Pengajuan</h2>
            <p class="muted">Lihat perkembangan pemeriksaan berkas dan hasil seleksi beasiswa.</p>
        </div>
        <a class="button" href="<?= e(url('programs')) ?>">Cari Beasiswa</a>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr><th>Program beasiswa</th><th>Periode</th><th>Tanggal</th><th>Dokumen</th><th>Status</th><th>Hasil seleksi</th></tr>
            </thead>
            <tbody>
            <?php if (!$data['pengajuan']): ?>
                <tr><td class="empty-row" colspan="6">Anda belum mengirim pengajuan beasiswa.</td></tr>
            <?php else: foreach ($data['pengajuan'] as $item): ?>
                <tr>
                    <td><span class="strong"><?= e($item['nama_program']) ?></span><br>
                        <span class="text-small muted"><?= e($item['jenis_bantuan']) ?></span></td>
                    <td><?= e($item['semester_akademik'] . ' ' . $item['tahun_akademik']) ?></td>
                    <td><?= e($item['tanggal_pengajuan']) ?></td>
                    <td>
                        <?php if ($item['path_file']): ?>
                            <a class="text-link" href="<?= e(url('document', ['id' => $item['id_dokumen']])) ?>"
                               target="_blank" rel="noopener">
                                <?= e($item['nama_dokumen']) ?>
                            </a>
                        <?php else: ?>Belum ada dokumen<?php endif; ?>
                    </td>
                    <td><span class="badge"><?= e(ucfirst(str_replace('_', ' ', $item['status']))) ?></span></td>
                    <td><?= e($item['keputusan'] ? ucfirst(str_replace('_', ' ', $item['keputusan'])) : 'Belum ada hasil') ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <?php pagination_links($data['total'], $pageNumber, 'applications'); ?>
</section>
