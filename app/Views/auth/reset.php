<?= $this->extend('layouts/auth') ?>
<?= $this->section('title') ?>Reset Password<?= $this->endSection() ?>
<?= $this->section('content') ?>
<h4 class="fw-bold">Atur password baru</h4>
<form method="post" action="<?= site_url('auth/reset') ?>" class="mt-3">
    <?= csrf_field() ?>
    <input type="hidden" name="token" value="<?= esc($token) ?>">
    <div class="mb-3"><label class="form-label">Password baru</label><input type="password" name="password" class="form-control" minlength="8" required></div>
    <div class="mb-3"><label class="form-label">Ulangi password</label><input type="password" name="password_confirm" class="form-control" required></div>
    <button class="btn btn-primary w-100 py-2">Simpan Password</button>
</form>
<?= $this->endSection() ?>
