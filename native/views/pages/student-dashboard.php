<div class="content-stack">
    <section class="card">
        <p class="caption mb-small">Portal Beasiswa</p>
        <h2>Selamat datang, <?= e($user['nama']) ?></h2>
        <p class="muted">Lihat program yang sedang dibuka dan pantau proses pengajuan Anda.</p>
    </section>
    <section class="grid grid-3" aria-label="Ringkasan mahasiswa">
        <?php foreach ([
            ['Program sedang dibuka', $data['programAktif']],
            ['Pengajuan saya', $data['totalPengajuan']],
            ['Beasiswa diterima', $data['totalDiterima']],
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
                <h2>Profil Mahasiswa</h2>
                <p class="muted">NIM <?= e($user['nim']) ?> &middot; <?= e($user['program_studi']) ?>
                    &middot; Semester <?= (int) $user['semester'] ?></p>
            </div>
            <a class="button button-light" href="<?= e(url('profile')) ?>">Lihat Profil</a>
        </div>
        <div class="action-row">
            <a class="button" href="<?= e(url('programs')) ?>">Lihat Program Beasiswa</a>
            <a class="button button-light" href="<?= e(url('applications')) ?>">Riwayat Pengajuan</a>
        </div>
    </section>
    <section class="card">
        <h2>Pemberitahuan Penyaluran Dana</h2>
        <p class="muted">Pantau jadwal dan status penyaluran untuk beasiswa yang Anda terima.</p>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Program beasiswa</th><th>Tahap</th><th>Nominal</th><th>Tanggal</th><th>Status</th></tr></thead>
                <tbody>
                <?php if (!$data['penyaluran']): ?>
                    <tr><td class="empty-row" colspan="5">Belum ada beasiswa atau penyaluran dana.</td></tr>
                <?php else: foreach ($data['penyaluran'] as $item): ?>
                    <tr>
                        <td><?= e($item['nama_program']) ?></td>
                        <td><?= $item['tahap'] ? 'Tahap ' . (int) $item['tahap'] : 'Belum dijadwalkan' ?></td>
                        <td><?= $item['nominal'] !== null ? money($item['nominal']) : '-' ?></td>
                        <td><?= e($item['tanggal_penyaluran'] ?: 'Belum dijadwalkan') ?></td>
                        <td><?= $item['status'] ? '<span class="badge">' . e(ucfirst($item['status'])) . '</span>' : '-' ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </section>
    <section class="card">
        <div class="section-header mb-medium">
            <div><h2>Pengajuan Terbaru</h2><p class="muted">Periksa status pengajuan beasiswa Anda.</p></div>
            <a class="text-link" href="<?= e(url('applications')) ?>">Lihat semua</a>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Program beasiswa</th><th>Tanggal</th><th>Status</th><th>Hasil seleksi</th></tr></thead>
                <tbody>
                <?php if (!$data['pengajuanTerbaru']): ?>
                    <tr><td class="empty-row" colspan="4">Belum ada pengajuan beasiswa.</td></tr>
                <?php else: foreach ($data['pengajuanTerbaru'] as $item): ?>
                    <tr>
                        <td><?= e($item['nama_program']) ?></td>
                        <td><?= e($item['tanggal_pengajuan']) ?></td>
                        <td><span class="badge"><?= e(ucfirst($item['status'])) ?></span></td>
                        <td><?= e($item['keputusan'] ? ucfirst(str_replace('_', ' ', $item['keputusan'])) : 'Belum ada') ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
