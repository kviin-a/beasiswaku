<section class="card">
    <div class="section-header mb-medium">
        <div>
            <h2>Daftar Akun Mahasiswa</h2>
            <p class="muted">Jumlah hasil: <?= (int) $data['total'] ?></p>
        </div>
        <form action="<?= e(url('admin-students')) ?>" method="get" class="search-form">
            <div class="field">
                <label for="search">Cari nama, NIM, email, atau program studi</label>
                <input id="search" type="text" name="search" value="<?= e($data['search']) ?>"
                       placeholder="Masukkan kata pencarian">
            </div>
            <button class="button" type="submit">Cari</button>
            <?php if ($data['search'] !== ''): ?>
                <a class="button button-light" href="<?= e(url('admin-students')) ?>">Hapus filter</a>
            <?php endif; ?>
        </form>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>No.</th><th>Nama Mahasiswa</th><th>NIM</th><th>Email</th><th>Program Studi</th><th>Semester</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php if (!$data['mahasiswa']): ?>
                <tr><td class="empty-row" colspan="7">Data mahasiswa tidak ditemukan.</td></tr>
            <?php else: foreach ($data['mahasiswa'] as $index => $student): ?>
                <tr>
                    <td><?= $offset + $index + 1 ?></td>
                    <td><?= e($student['nama']) ?></td>
                    <td><?= e($student['nim']) ?></td>
                    <td><?= e($student['email']) ?></td>
                    <td><?= e($student['program_studi']) ?></td>
                    <td><?= (int) $student['semester'] ?></td>
                    <td>
                        <a class="button button-light" href="<?= e(url('admin-student-edit', ['id' => $student['id_mahasiswa']])) ?>">Edit</a>
                        <form method="post" style="margin-top: 8px;"
                              onsubmit="return confirm('Hapus data mahasiswa <?= e($student['nama']) ?> beserta akunnya?')">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="student-delete">
                            <input type="hidden" name="id_mahasiswa" value="<?= (int) $student['id_mahasiswa'] ?>">
                            <button class="button button-danger" type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <?php pagination_links($data['total'], $pageNumber, 'admin-students',
        $data['search'] !== '' ? ['search' => $data['search']] : []); ?>
</section>
