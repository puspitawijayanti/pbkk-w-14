<?php $uri = service('uri'); $seg = $uri->getTotalSegments() ? $uri->getSegment(1) : ''; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($this->renderSection('title') ?: 'TIKETIN') ?> | <?= esc(setting('app_name', 'TIKETIN')) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/tiketin.css') ?>" rel="stylesheet">
    <?= $this->renderSection('head') ?>
</head>
<body class="tk-public">
<nav class="navbar navbar-expand-lg tk-nav sticky-top">
    <div class="container">
        <a class="tk-brand" href="<?= site_url('/') ?>"><span class="logo"><i class="bi bi-ticket-perforated-fill"></i></span>TIKETIN</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="nav">
            <ul class="navbar-nav mx-lg-auto mb-2 mb-lg-0">
                <li class="nav-item"><a class="nav-link <?= $seg === '' ? 'active' : '' ?>" href="<?= site_url('/') ?>">Beranda</a></li>
                <li class="nav-item"><a class="nav-link <?= $seg === 'events' ? 'active' : '' ?>" href="<?= site_url('events') ?>">Event</a></li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Kategori</a>
                    <ul class="dropdown-menu">
                        <?php foreach ((new \App\Models\EventCategoryModel())->orderBy('category_name')->findAll() as $c): ?>
                            <li><a class="dropdown-item" href="<?= site_url('events?category=' . $c['id']) ?>"><?= esc($c['category_name']) ?></a></li>
                        <?php endforeach ?>
                    </ul>
                </li>
                <li class="nav-item"><a class="nav-link <?= $seg === 'cara-beli' ? 'active' : '' ?>" href="<?= site_url('cara-beli') ?>">Cara Beli</a></li>
                <li class="nav-item"><a class="nav-link <?= $seg === 'bantuan' ? 'active' : '' ?>" href="<?= site_url('bantuan') ?>">Bantuan</a></li>
            </ul>
            <div class="d-flex gap-2 align-items-center">
                <?php if ($u = current_user()): ?>
                    <div class="dropdown">
                        <button class="btn btn-outline-primary btn-sm dropdown-toggle" data-bs-toggle="dropdown"><i class="bi bi-person-circle me-1"></i><?= esc($u['name']) ?></button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <?php if ($u['role'] === 'customer'): ?>
                                <li><a class="dropdown-item" href="<?= site_url('customer/dashboard') ?>">Dashboard</a></li>
                                <li><a class="dropdown-item" href="<?= site_url('customer/bookings') ?>">Pesanan Saya</a></li>
                                <li><a class="dropdown-item" href="<?= site_url('customer/tickets') ?>">Tiket Saya</a></li>
                                <li><a class="dropdown-item" href="<?= site_url('customer/profile') ?>">Profil</a></li>
                            <?php else: ?>
                                <li><a class="dropdown-item" href="<?= site_url('admin/dashboard') ?>">Panel Pengelola</a></li>
                                <li><a class="dropdown-item" href="<?= site_url('customer/bookings') ?>">Pesanan Saya</a></li>
                                <li><a class="dropdown-item" href="<?= site_url('customer/profile') ?>">Profil</a></li>
                            <?php endif ?>
                            <li><hr class="dropdown-divider"></li>
                            <li><form method="post" action="<?= site_url('logout') ?>"><?= csrf_field() ?><button class="dropdown-item text-danger">Keluar</button></form></li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a href="<?= site_url('login') ?>" class="btn btn-outline-primary btn-sm px-3">Masuk</a>
                    <a href="<?= site_url('register') ?>" class="btn btn-primary btn-sm px-3">Daftar</a>
                <?php endif ?>
            </div>
        </div>
    </div>
</nav>

<?= view('layouts/_flash') ?>

<main><?= $this->renderSection('content') ?></main>

<footer class="footer mt-5 py-4">
    <div class="container d-flex flex-column flex-md-row justify-content-between gap-2 small">
        <div><strong class="text-white">TIKETIN</strong> &middot; Online Ticket Booking &amp; Management System</div>
        <div class="d-flex gap-3"><a href="<?= site_url('cara-beli') ?>">Cara Beli</a><a href="<?= site_url('bantuan') ?>">Bantuan</a><a href="mailto:<?= esc(setting('contact_email')) ?>"><?= esc(setting('contact_email')) ?></a></div>
        <div>&copy; <?= date('Y') ?> TIKETIN</div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
