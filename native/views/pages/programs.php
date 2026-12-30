<div class="content-stack">
    <section>
        <h2 class="section-title">Program yang Sedang Dibuka</h2>
        <p class="muted">Lihat informasi bantuan dan pilih periode untuk mulai mengajukan.</p>
    </section>
    <?php if (!$data['periods']): ?>
        <section class="card"><p class="muted">Belum ada pendaftaran beasiswa yang dibuka saat ini.</p></section>
    <?php else: foreach ($data['periods'] as $item):
        $alreadyApplied = in_array((int) $item['id_periode'], $data['appliedPeriods'], true);
    ?>
        <section class="card">
            <div class="section-header">
                <div>
                    <div class="section-header program-heading">
                        <h2><?= e($item['nama_program']) ?></h2>
                        <span class="badge"><?= e($item['jenis_bantuan']) ?></span>
                    </div>
                    <p class="muted"><?= e($item['penyelenggara']) ?></p>
                </div>
                <div>
                    <?php if ($alreadyApplied): ?>
                        <span class="badge">Sudah diajukan pada periode ini</span>
                    <?php else: ?>
                        <a class="button" href="<?= e(url('apply', ['id' => $item['id_periode']])) ?>">Ajukan Beasiswa</a>
                    <?php endif; ?>
                </div>
            </div>
            <dl class="profile-summary program-meta">
                <div><dt>Nominal bantuan</dt><dd><?= money($item['nominal']) ?></dd></div>
                <div><dt>Kuota penerima</dt><dd><?= (int) $item['kuota'] ?> mahasiswa</dd></div>
                <div><dt>Periode akademik</dt>
                    <dd><?= e($item['semester_akademik'] . ' ' . $item['tahun_akademik']) ?></dd></div>
            </dl>
            <p class="muted mt-medium">Pendaftaran: <?= e($item['tanggal_buka']) ?> sampai <?= e($item['tanggal_tutup']) ?></p>
        </section>
    <?php endforeach; endif; ?>
</div>
