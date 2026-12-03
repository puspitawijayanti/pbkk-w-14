<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Temukan Event Favoritmu<?= $this->endSection() ?>
<?= $this->section('content') ?>
<section class="tk-hero py-5">
    <div class="container py-lg-4">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <span class="badge rounded-pill text-bg-light mb-3 px-3 py-2"><i class="bi bi-stars text-warning me-1"></i>Platform Tiket Event Terpercaya</span>
                <h1 class="display-5 mb-3">Temukan Tiket, Pesan, dan Nikmati Berbagai <span class="hl">Event Favoritmu</span></h1>
                <p class="lead mb-4">Konser, seminar, workshop, festival, olahraga, dan berbagai acara menarik lainnya &mdash; lebih mudah, aman, dan 100% online di TIKETIN.</p>

                <form action="<?= site_url('events') ?>" method="get" class="search-pill mb-3">
                    <input type="text" name="q" class="form-control" placeholder="Cari event, artis, atau lokasi...">
                    <select name="category" class="form-select d-none d-md-block" style="max-width:190px">
                        <option value="">Semua Kategori</option>
                        <?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>"><?= esc($c['category_name']) ?></option><?php endforeach ?>
                    </select>
                    <button class="btn btn-accent px-4"><i class="bi bi-search me-1"></i>Cari</button>
                </form>
                <div class="d-flex flex-wrap gap-2 mb-4">
                    <a href="<?= site_url('events') ?>" class="btn btn-light btn-sm px-3 fw-semibold">Cari Event Sekarang</a>
                    <a href="<?= site_url('cara-beli') ?>" class="btn btn-outline-light btn-sm px-3">Cara Beli Tiket</a>
                </div>
                <div class="row g-2 feature-badges">
                    <div class="col-6 col-md-3"><div class="fb"><i class="bi bi-lightning-charge-fill"></i><span>Cepat &amp; Mudah<br><small class="opacity-75">Pesan dalam hitungan menit</small></span></div></div>
                    <div class="col-6 col-md-3"><div class="fb"><i class="bi bi-shield-check"></i><span>Aman &amp; Terpercaya<br><small class="opacity-75">Transaksi terlindungi</small></span></div></div>
                    <div class="col-6 col-md-3"><div class="fb"><i class="bi bi-qr-code"></i><span>E-Ticket QR<br><small class="opacity-75">Digital, praktis, anti-ganda</small></span></div></div>
                    <div class="col-6 col-md-3"><div class="fb"><i class="bi bi-headset"></i><span>Dukungan<br><small class="opacity-75">Siap membantu</small></span></div></div>
                </div>
            </div>
            <div class="col-lg-5 d-none d-lg-block">
                <div class="art">
                    <div class="ticket-card one"><div class="fw-bold">Music Fest 2026</div><div class="small opacity-75">Stadion &bull; 20.00 WIB</div><div class="qr"><i class="bi bi-qr-code"></i></div></div>
                    <div class="ticket-card two"><div class="fw-bold">Tech Conference</div><div class="small opacity-75">ICC Hall &bull; 09.00 WIB</div><div class="qr"><i class="bi bi-qr-code-scan"></i></div></div>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="container mt-4">
    <div class="d-flex gap-2 overflow-auto pb-2">
        <a class="cat-chip active" href="<?= site_url('events') ?>">Semua Event</a>
        <?php foreach ($categories as $c): ?>
            <a class="cat-chip" href="<?= site_url('events?category=' . $c['id']) ?>"><?= esc($c['category_name']) ?></a>
        <?php endforeach ?>
    </div>
</div>

<section class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="section-title mb-0">Event Populer</h4>
        <a href="<?= site_url('events') ?>" class="small text-decoration-none">Lihat Semua Event <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="row g-3">
        <?php foreach ($popular as $e): ?><div class="col-sm-6 col-lg-3"><?= view('events/_card', ['e' => $e]) ?></div><?php endforeach ?>
        <?php if (! $popular): ?><div class="col-12"><div class="panel text-center text-muted">Belum ada event yang dipublikasikan.</div></div><?php endif ?>
    </div>
</section>

<section class="container mt-5">
    <h4 class="section-title mb-3">Event Terbaru</h4>
    <div class="row g-3">
        <?php foreach ($latest as $e): ?><div class="col-sm-6 col-lg-3"><?= view('events/_card', ['e' => $e]) ?></div><?php endforeach ?>
    </div>
</section>

<section class="container mt-5">
    <div class="panel">
        <h4 class="section-title mb-4 text-center">Alur Pemesanan Tiket</h4>
        <div class="row g-3 text-center">
            <?php foreach ([['bi-search', 'Cari Event'], ['bi-ticket-perforated', 'Pilih Tiket'], ['bi-cart-check', 'Checkout'], ['bi-credit-card', 'Pembayaran'], ['bi-patch-check', 'Verifikasi'], ['bi-qr-code', 'Terima E-Ticket']] as $i => [$ic, $t]): ?>
                <div class="col-4 col-md-2"><div class="rounded-circle bg-primary-subtle text-primary d-inline-grid p-3 mb-2" style="display:inline-grid"><i class="bi <?= $ic ?> fs-4"></i></div><div class="small fw-semibold"><?= $i + 1 ?>. <?= $t ?></div></div>
            <?php endforeach ?>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
