<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Checkout<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container py-4">
    <h3 class="section-title mb-3">Checkout</h3>
    <form method="post" action="<?= site_url('customer/bookings') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="event_id" value="<?= $event['id'] ?>">
        <?php foreach ($lines as $l): ?><input type="hidden" name="qty[<?= $l['tc']['id'] ?>]" value="<?= $l['qty'] ?>"><?php endforeach ?>
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="panel mb-3">
                    <h5 class="section-title">Data Pemesan</h5>
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label">Nama lengkap</label><input name="buyer_name" class="form-control" value="<?= old('buyer_name', $user['name']) ?>" required></div>
                        <div class="col-md-6"><label class="form-label">Email (e-ticket dikirim ke sini)</label><input type="email" name="buyer_email" class="form-control" value="<?= old('buyer_email', $user['email']) ?>" required></div>
                        <div class="col-md-6"><label class="form-label">No. HP</label><input name="buyer_phone" class="form-control" value="<?= old('buyer_phone', $user['phone']) ?>"></div>
                    </div>
                </div>
                <div class="panel">
                    <h5 class="section-title">Data Peserta</h5>
                    <p class="small text-muted">Kosongkan untuk memakai nama pemesan.</p>
                    <?php foreach ($lines as $l): ?>
                        <div class="fw-semibold mt-2"><?= esc($l['tc']['ticket_name']) ?></div>
                        <?php for ($i = 0; $i < $l['qty']; $i++): ?>
                            <input name="attendees[<?= $l['tc']['id'] ?>][]" class="form-control form-control-sm mb-2" placeholder="Nama peserta <?= $i + 1 ?>" maxlength="120">
                        <?php endfor ?>
                    <?php endforeach ?>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="panel position-sticky" style="top:90px">
                    <h5 class="section-title"><?= esc($event['event_name']) ?></h5>
                    <div class="small text-muted mb-3"><i class="bi bi-calendar-event"></i> <?= tgl_id($event['event_date']) ?> &middot; <i class="bi bi-geo-alt"></i> <?= esc($event['venue']) ?></div>
                    <?php foreach ($lines as $l): ?>
                        <div class="d-flex justify-content-between small mb-1"><span><?= esc($l['tc']['ticket_name']) ?> &times; <?= $l['qty'] ?></span><span><?= rupiah($l['subtotal']) ?></span></div>
                    <?php endforeach ?>
                    <hr>
                    <div class="d-flex justify-content-between small"><span>Subtotal</span><span><?= rupiah($sub) ?></span></div>
                    <div class="d-flex justify-content-between small"><span>Biaya admin</span><span><?= rupiah($fee) ?></span></div>
                    <div class="d-flex justify-content-between small"><span>Diskon</span><span>Rp0</span></div>
                    <div class="d-flex justify-content-between fw-bold fs-5 mt-2"><span>Total</span><span class="text-primary"><?= rupiah($total) ?></span></div>
                    <div class="alert alert-info small mt-3 mb-3"><i class="bi bi-info-circle me-1"></i>Stok ditahan selama <?= (int) setting('payment_expiry_minutes') ?> menit setelah booking dibuat.</div>
                    <button class="btn btn-accent w-100 py-2">Buat Pesanan</button>
                    <a href="<?= site_url('events/' . $event['slug']) ?>" class="btn btn-link w-100 mt-1">Ubah pilihan tiket</a>
                </div>
            </div>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
