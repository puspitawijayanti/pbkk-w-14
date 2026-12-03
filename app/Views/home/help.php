<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Bantuan<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container py-4" style="max-width:860px">
    <h3 class="section-title mb-4">Pusat Bantuan</h3>
    <div class="accordion" id="faq">
        <?php foreach ([
            ['Berapa lama batas waktu pembayaran?', 'Booking menunggu pembayaran selama ' . (int) setting('payment_expiry_minutes') . ' menit. Setelah itu booking kedaluwarsa dan tiket dikembalikan ke stok.'],
            ['Di mana saya bisa melihat e-ticket?', 'Masuk ke akun Anda, lalu buka menu Tiket Saya. Anda dapat melihat QR Code dan mengunduh PDF.'],
            ['Apakah tiket bisa dipakai dua kali?', 'Tidak. Setiap tiket memiliki QR unik dan hanya dapat digunakan untuk satu kali check-in.'],
            ['Pembayaran sudah dilakukan tetapi tiket belum muncul?', 'Tiket terbit setelah pembayaran terverifikasi (maksimal 1 menit). Jika lebih lama, hubungi ' . esc(setting('contact_email')) . ' dengan menyertakan kode booking.'],
            ['Metode pembayaran apa saja yang tersedia?', 'Virtual Account, QRIS, e-wallet, dan transfer bank.'],
            ['Lupa password?', 'Gunakan menu "Lupa password" di halaman login untuk mengatur ulang password.'],
        ] as $i => [$q, $a]): ?>
            <div class="accordion-item">
                <h2 class="accordion-header"><button class="accordion-button <?= $i ? 'collapsed' : '' ?>" data-bs-toggle="collapse" data-bs-target="#f<?= $i ?>"><?= $q ?></button></h2>
                <div id="f<?= $i ?>" class="accordion-collapse collapse <?= $i ? '' : 'show' ?>" data-bs-parent="#faq"><div class="accordion-body"><?= $a ?></div></div>
            </div>
        <?php endforeach ?>
    </div>
</div>
<?= $this->endSection() ?>
