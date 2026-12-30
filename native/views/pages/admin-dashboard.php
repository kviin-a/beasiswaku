<div class="content-stack">
    <section>
        <h2 class="section-title">Ringkasan Pengelolaan Beasiswa</h2>
        <p class="muted">Pantau program, mahasiswa, pengajuan, dan proses seleksi dari satu halaman.</p>
    </section>
    <section class="grid grid-4" aria-label="Ringkasan data beasiswa">
        <?php foreach ([
            ['Program aktif', $data['programAktif']],
            ['Total mahasiswa', $data['totalMahasiswa']],
            ['Total pengajuan', $data['totalPengajuan']],
            ['Menunggu verifikasi', $data['menungguVerifikasi']],
        ] as [$label, $value]): ?>
            <article class="card stat-card">
                <p class="muted"><?= e($label) ?></p>
                <p class="stat-value"><?= (int) $value ?></p>
            </article>
        <?php endforeach; ?>
    </section>
    <section class="card">
        <div class="section-header mb-medium">
            <div>
                <h2>Pengajuan Terbaru</h2>
                <p class="muted">Lanjutkan pemeriksaan berkas yang baru dikirim mahasiswa.</p>
            </div>
            <a class="button button-light" href="<?= e(url('admin-applications')) ?>">Lihat pengajuan</a>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Mahasiswa</th><th>Program beasiswa</th><th>Tanggal</th><th>Status</th></tr></thead>
                <tbody>
                <?php if (!$data['pengajuanTerbaru']): ?>
                    <tr><td class="empty-row" colspan="4">Belum ada pengajuan beasiswa.</td></tr>
                <?php else: foreach ($data['pengajuanTerbaru'] as $item): ?>
                    <tr>
                        <td><?= e($item['nama']) ?><br><span class="text-small muted"><?= e($item['nim']) ?></span></td>
                        <td><?= e($item['nama_program']) ?></td>
                        <td><?= e($item['tanggal_pengajuan']) ?></td>
                        <td><span class="badge"><?= e(ucfirst($item['status'])) ?></span></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
