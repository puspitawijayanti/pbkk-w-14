<?= $this->extend('layouts/auth') ?>
<?= $this->section('title') ?>Masuk<?= $this->endSection() ?>
<?= $this->section('content') ?>
<h4 class="fw-bold">Selamat datang kembali</h4>
<p class="text-muted small">Masuk untuk memesan tiket atau mengelola acara.</p>
<form method="post" action="<?= site_url('auth/login') ?>">
    <?= csrf_field() ?>
    <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" value="<?= old('email') ?>" class="form-control" required autofocus></div>
    <div class="mb-2"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required></div>
    <div class="text-end mb-3"><a class="small" href="<?= site_url('forgot-password') ?>">Lupa password?</a></div>
    <button class="btn btn-primary w-100 py-2">Masuk</button>
</form>
<p class="text-center small mt-3 mb-0">Belum punya akun? <a href="<?= site_url('register') ?>">Daftar</a></p>
<?php if (ENVIRONMENT === 'development'): ?>
<hr><div class="small text-muted"><strong>Akun demo</strong> (password: <code>password123</code>)<br>admin@tiketin.test &middot; organizer@tiketin.test<br>officer@tiketin.test &middot; customer@tiketin.test</div>
<?php endif ?>
<?= $this->endSection() ?>
