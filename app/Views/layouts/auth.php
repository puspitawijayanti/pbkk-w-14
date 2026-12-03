<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($this->renderSection('title')) ?> | TIKETIN</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/tiketin.css') ?>" rel="stylesheet">
</head>
<body>
<div class="auth-wrap">
    <div class="auth-card">
        <a class="tk-brand mb-3" href="<?= site_url('/') ?>"><span class="logo"><i class="bi bi-ticket-perforated-fill"></i></span>TIKETIN</a>
        <?= view('layouts/_flash') ?>
        <?= $this->renderSection('content') ?>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
