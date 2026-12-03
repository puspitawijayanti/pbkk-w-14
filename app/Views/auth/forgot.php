<?= $this->extend('layouts/auth') ?>
<?= $this->section('title') ?>Lupa Password<?= $this->endSection() ?>
<?= $this->section('content') ?>
<h4 class="fw-bold">Lupa password</h4>
<p class="text-muted small">Masukkan email akun Anda. Kami akan mengirim tautan untuk mengatur ulang password.</p>
<form method="post" action="<?= site_url('auth/forgot') ?>">
    <?= csrf_field() ?>
    <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required></div>
    <button class="btn btn-primary w-100 py-2">Kirim Tautan Reset</button>
</form>
<p class="text-center small mt-3 mb-0"><a href="<?= site_url('login') ?>">Kembali ke login</a></p>
<?= $this->endSection() ?>
