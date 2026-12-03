<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Profil<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container py-4">
    <h3 class="section-title mb-3">Profil Saya</h3>
    <div class="row g-4">
        <div class="col-lg-6">
            <form method="post" action="<?= site_url('customer/profile') ?>" class="panel mb-3">
                <?= csrf_field() ?><h5 class="section-title">Data Akun</h5>
                <div class="mb-3"><label class="form-label">Email</label><input class="form-control" value="<?= esc($user['email']) ?>" disabled></div>
                <div class="mb-3"><label class="form-label">Nama</label><input name="name" class="form-control" value="<?= old('name', $user['name']) ?>" required></div>
                <div class="mb-3"><label class="form-label">No. HP</label><input name="phone" class="form-control" value="<?= old('phone', $user['phone']) ?>"></div>
                <button class="btn btn-primary">Simpan</button>
            </form>
            <form method="post" action="<?= site_url('customer/profile/password') ?>" class="panel">
                <?= csrf_field() ?><h5 class="section-title">Ubah Password</h5>
                <div class="mb-3"><label class="form-label">Password saat ini</label><input type="password" name="current_password" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Password baru</label><input type="password" name="password" class="form-control" minlength="8" required></div>
                <div class="mb-3"><label class="form-label">Ulangi password baru</label><input type="password" name="password_confirm" class="form-control" required></div>
                <button class="btn btn-primary">Ubah Password</button>
            </form>
        </div>
        <div class="col-lg-6">
            <div class="panel">
                <h5 class="section-title">Riwayat Aktivitas</h5>
                <?php foreach ($logs as $l): ?>
                    <div class="border-bottom py-2 small"><strong><?= esc($l['activity']) ?></strong> <span class="text-muted">&middot; <?= tgl_id($l['created_at'], true) ?></span><br><span class="text-muted"><?= esc($l['description']) ?></span></div>
                <?php endforeach ?>
                <?php if (! $logs): ?><p class="text-muted mb-0">Belum ada aktivitas.</p><?php endif ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
