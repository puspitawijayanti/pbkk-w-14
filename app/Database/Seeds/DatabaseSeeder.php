<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        $now = date('Y-m-d H:i:s');

        foreach ([
            ['admin', 'Akses penuh terhadap pengguna, acara, transaksi, konfigurasi, dan laporan.'],
            ['organizer', 'Mengelola acara, kategori tiket, kuota, peserta, dan laporan miliknya.'],
            ['officer', 'Memindai QR Code dan memvalidasi tiket.'],
            ['customer', 'Mencari acara, memesan tiket, membayar, dan mengunduh e-ticket.'],
        ] as [$name, $desc]) {
            $this->db->table('roles')->insert(['role_name' => $name, 'description' => $desc]);
        }
        $roles = array_column($this->db->table('roles')->get()->getResultArray(), 'id', 'role_name');

        $pw = password_hash('password123', PASSWORD_DEFAULT);
        foreach ([
            ['admin', 'Super Admin', 'admin@tiketin.test'],
            ['organizer', 'Event Organizer', 'organizer@tiketin.test'],
            ['officer', 'Petugas Tiket', 'officer@tiketin.test'],
            ['customer', 'Budi Customer', 'customer@tiketin.test'],
        ] as [$role, $name, $email]) {
            $this->db->table('users')->insert([
                'role_id' => $roles[$role], 'name' => $name, 'email' => $email, 'password' => $pw,
                'phone' => '0812345678' . $roles[$role], 'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
        $uid = array_column($this->db->table('users')->get()->getResultArray(), 'id', 'email');

        $cats = ['Musik & Konser', 'Seminar & Workshop', 'Festival & Pameran', 'Olahraga', 'Pendidikan', 'Komunitas'];
        foreach ($cats as $c) {
            $this->db->table('event_categories')->insert(['category_name' => $c, 'created_at' => $now, 'updated_at' => $now]);
        }
        $cid = array_column($this->db->table('event_categories')->get()->getResultArray(), 'id', 'category_name');

        $events = [
            ['Music Fest 2026', 'music-fest-2026', 'Musik & Konser', '+45 days', '16:00', '23:00', 'Stadion Gelora Pancasila', 'Jl. Indragiri, Surabaya',
                'Festival musik terbesar tahun ini dengan lineup musisi papan atas nasional dan internasional.',
                [['Early Bird', 150000, 100, 4], ['Regular', 250000, 400, 6], ['VIP', 500000, 50, 4]]],
            ['Tech Conference 2026', 'tech-conference-2026', 'Seminar & Workshop', '+30 days', '09:00', '17:00', 'ICC Convention Hall', 'Jl. Raya Darmo, Surabaya',
                'Konferensi teknologi dengan pembicara dari industri: AI, cloud, dan pengembangan web modern.',
                [['Regular', 75000, 300, 5], ['Workshop Pass', 150000, 60, 2]]],
            ['Food Festival Jatim', 'food-festival-jatim', 'Festival & Pameran', '+20 days', '10:00', '22:00', 'Taman Bungkul', 'Jl. Raya Darmo, Surabaya',
                'Pameran kuliner khas Jawa Timur dengan ratusan tenant makanan dan minuman.',
                [['Reguler', 25000, 1000, 10]]],
            ['Liga Pelajar 2026', 'liga-pelajar-2026', 'Olahraga', '+60 days', '13:00', '18:00', 'Stadion Delta Sidoarjo', 'Jl. Pahlawan, Sidoarjo',
                'Final turnamen sepak bola antar pelajar se-Jawa Timur.',
                [['Tribun Umum', 30000, 800, 8], ['Tribun VIP', 100000, 100, 4]]],
            ['Workshop UI/UX untuk Pemula', 'workshop-ui-ux-pemula', 'Seminar & Workshop', '+14 days', '13:00', '16:00', 'Co-Working Space Kota', 'Jl. Basuki Rahmat, Surabaya',
                'Belajar dasar riset pengguna, wireframe, dan prototyping bersama praktisi.',
                [['Peserta', 50000, 40, 2]]],
            ['Pameran Seni Kampus', 'pameran-seni-kampus', 'Komunitas', '+25 days', '10:00', '20:00', 'Galeri Kampus', 'Kampus Utama',
                'Pameran karya mahasiswa seni rupa dan desain, terbuka untuk umum.',
                [['Tiket Masuk', 15000, 500, 10]]],
        ];

        foreach ($events as [$name, $slug, $cat, $when, $st, $en, $venue, $addr, $desc, $tickets]) {
            $this->db->table('events')->insert([
                'organizer_id' => $uid['organizer@tiketin.test'], 'category_id' => $cid[$cat],
                'event_name' => $name, 'slug' => $slug, 'description' => $desc,
                'event_date' => date('Y-m-d', strtotime($when)), 'start_time' => $st, 'end_time' => $en,
                'venue' => $venue, 'address' => $addr, 'status' => 'published', 'created_at' => $now, 'updated_at' => $now,
            ]);
            $eid = $this->db->insertID();
            foreach ($tickets as [$tn, $price, $quota, $max]) {
                $this->db->table('ticket_categories')->insert([
                    'event_id' => $eid, 'ticket_name' => $tn, 'price' => $price, 'quota' => $quota,
                    'max_per_order' => $max, 'sale_start' => date('Y-m-d H:i:s', strtotime('-1 day')),
                    'sale_end' => date('Y-m-d 23:59:59', strtotime($when)), 'status' => 'active',
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
            $this->db->table('event_officers')->insert([
                'event_id' => $eid, 'officer_id' => $uid['officer@tiketin.test'], 'assigned_at' => $now,
            ]);
        }
    }
}
