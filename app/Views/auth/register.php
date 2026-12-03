<?= $this->extend('layouts/auth') ?>
<?= $this->section('title') ?>Daftar<?= $this->endSection() ?>
<?= $this->section('content') ?>
<h4 class="fw-bold">Buat akun TIKETIN</h4>
<p class="text-muted small">Daftar gratis dan mulai pesan tiket event favoritmu.</p>
<form method="post" action="<?= site_url('auth/register') ?>">
    <?= csrf_field() ?>
    <div class="mb-3"><label class="form-label">Nama lengkap</label><input name="name" value="<?= old('name') ?>" class="form-control" required></div>
    <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" value="<?= old('email') ?>" class="form-control" required></div>
    <div class="mb-3"><label class="form-label">No. HP <span class="text-muted">(opsional)</span></label><input name="phone" value="<?= old('phone') ?>" class="form-control"></div>
    <div class="mb-3"><label class="form-label">Password</label><input type="password" name="password" class="form-control" minlength="8" required><div class="form-text">Minimal 8 karakter.</div></div>
    <div class="mb-3"><label class="form-label">Ulangi password</label><input type="password" name="password_confirm" class="form-control" required></div>
    <button class="btn btn-primary w-100 py-2">Daftar</button>
</form>
<p class="text-center small mt-3 mb-0">Sudah punya akun? <a href="<?= site_url('login') ?>">Masuk</a></p>
<?= $this->endSection() ?>
