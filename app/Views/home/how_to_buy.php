<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Cara Beli<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container py-4" style="max-width:860px">
    <h3 class="section-title mb-4">Cara Membeli Tiket</h3>
    <?php foreach ([
        ['Cari Event', 'Jelajahi event di beranda atau gunakan pencarian dan filter kategori, tanggal, serta harga.'],
        ['Pilih Tiket', 'Buka detail event, pilih kategori tiket (Early Bird, Regular, VIP) dan jumlahnya. Sisa tiket ditampilkan langsung.'],
        ['Checkout', 'Isi data pemesan dan nama peserta. Sistem menghitung total otomatis dan menahan stok tiket selama ' . (int) setting('payment_expiry_minutes') . ' menit.'],
        ['Pembayaran', 'Pilih Virtual Account, QRIS, e-wallet, atau transfer bank, lalu selesaikan pembayaran sebelum batas waktu.'],
        ['Verifikasi', 'Sistem menerima notifikasi dari payment gateway dan memverifikasi pembayaran Anda secara otomatis.'],
        ['Terima E-Ticket', 'E-ticket dengan QR Code terbit otomatis di menu Tiket Saya dan dapat diunduh dalam format PDF.'],
        ['Check-in', 'Tunjukkan QR Code kepada petugas di lokasi. Satu tiket hanya berlaku untuk satu kali check-in.'],
    ] as $i => [$t, $d]): ?>
        <div class="panel mb-3 d-flex gap-3">
            <div class="rounded-circle bg-primary text-white fw-bold d-grid" style="width:42px;height:42px;place-items:center;flex-shrink:0"><?= $i + 1 ?></div>
            <div><h6 class="fw-bold mb-1"><?= $t ?></h6><p class="mb-0 text-muted"><?= $d ?></p></div>
        </div>
    <?php endforeach ?>
</div>
<?= $this->endSection() ?>
