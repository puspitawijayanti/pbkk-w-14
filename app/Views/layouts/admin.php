<?php
$role = session()->get('role');
$path = trim(service('uri')->getPath(), '/');
$menu = [
    ['admin/dashboard', 'bi-speedometer2', 'Dashboard', ['admin', 'organizer', 'officer']],
    ['admin/users', 'bi-people', 'Data Users', ['admin']],
    ['admin/event-categories', 'bi-tags', 'Event Categories', ['admin']],
    ['admin/events', 'bi-calendar-event', 'Events', ['admin', 'organizer']],
    ['admin/bookings', 'bi-receipt', 'Bookings', ['admin', 'organizer']],
    ['admin/payments', 'bi-credit-card', 'Payments', ['admin', 'organizer']],
    ['admin/e-tickets', 'bi-ticket-perforated', 'E-Tickets', ['admin', 'organizer']],
    ['admin/checkin', 'bi-qr-code-scan', 'Check-in', ['admin', 'organizer', 'officer']],
    ['admin/reports', 'bi-file-earmark-bar-graph', 'Reports', ['admin', 'organizer']],
    ['admin/activity-logs', 'bi-clock-history', 'Activity Logs', ['admin']],
    ['admin/settings', 'bi-gear', 'Settings', ['admin']],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($this->renderSection('title')) ?> | TIKETIN Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/tiketin.css') ?>" rel="stylesheet">
</head>
<body>
<div class="d-flex">
    <aside class="adm-sidebar p-3" id="sb">
        <a class="tk-brand mb-4 d-flex" href="<?= site_url('/') ?>"><span class="logo"><i class="bi bi-ticket-perforated-fill"></i></span>TIKETIN</a>
        <div class="small text-uppercase opacity-50 mb-2">Menu <?= esc(ucfirst($role)) ?></div>
        <nav class="nav flex-column gap-1">
            <?php foreach ($menu as [$url, $icon, $label, $roles]): if (! in_array($role, $roles, true)) continue; ?>
                <a class="nav-link <?= $path === $url || str_starts_with($path, $url . '/') ? 'active' : '' ?>" href="<?= site_url($url) ?>"><i class="bi <?= $icon ?>"></i><?= $label ?></a>
            <?php endforeach ?>
            <hr class="border-secondary">
            <a class="nav-link" href="<?= site_url('/') ?>"><i class="bi bi-house"></i>Lihat Situs</a>
        </nav>
    </aside>
    <div class="adm-main">
        <header class="adm-top d-flex justify-content-between align-items-center px-3 py-2">
            <button class="btn btn-light d-lg-none" onclick="document.getElementById('sb').classList.toggle('show')"><i class="bi bi-list"></i></button>
            <h5 class="mb-0 fw-bold text-primary d-none d-lg-block"><?= esc($this->renderSection('title')) ?></h5>
            <div class="dropdown ms-auto">
                <button class="btn btn-outline-primary btn-sm dropdown-toggle" data-bs-toggle="dropdown"><i class="bi bi-person-circle me-1"></i><?= esc(session()->get('name')) ?></button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="<?= site_url('customer/profile') ?>">Profil</a></li>
                    <li><form method="post" action="<?= site_url('logout') ?>"><?= csrf_field() ?><button class="dropdown-item text-danger">Keluar</button></form></li>
                </ul>
            </div>
        </header>
        <?= view('layouts/_flash') ?>
        <div class="p-3 p-lg-4"><?= $this->renderSection('content') ?></div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script>$('table.dt').DataTable({ paging: false, info: false, language: { search: 'Cari:', zeroRecords: 'Tidak ada data' } });</script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
