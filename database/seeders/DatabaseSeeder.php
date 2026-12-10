<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\Invitation;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $superAdmin = User::create([
            'username' => 'admin',
            'name' => 'Administrator Utama',
            'email' => 'admin@ticketinvite.local',
            'password' => Hash::make('admin123'),
            'role' => 'super_admin',
            'is_active' => true,
            'last_login' => now()->subMinutes(14),
        ]);

        $admin = User::create([
            'username' => 'panitia',
            'name' => 'Nadia Kusuma',
            'email' => 'nadia@ticketinvite.local',
            'password' => Hash::make('admin123'),
            'role' => 'admin',
            'is_active' => true,
            'last_login' => now()->subHours(2),
        ]);

        $operator = User::create([
            'username' => 'scanner',
            'name' => 'Raka Pratama',
            'email' => 'raka@ticketinvite.local',
            'password' => Hash::make('admin123'),
            'role' => 'operator',
            'is_active' => true,
            'last_login' => now()->subHours(5),
        ]);

        $eventsData = [
            [
                'event_name' => 'Konferensi Arsitektur Web Nusantara 2026',
                'slug' => 'konferensi-arsitektur-web-nusantara-2026',
                'category' => 'Konferensi',
                'organizer' => 'Komunitas Rekayasa Perangkat Lunak ID',
                'event_date' => now()->addDays(5)->toDateString(),
                'event_time' => '09:00:00',
                'event_end_time' => '16:30:00',
                'event_location' => 'Auditorium Balai Kartini, Jakarta Selatan',
                'event_description' => 'Pertemuan tahunan praktisi web, engineer, dan desainer produk membahas performa aplikasi modern, sistem desain, dan keamanan web skala besar.',
                'quota' => 250,
                'status' => 'active',
                'registration_open' => true,
                'created_by' => $superAdmin->id,
            ],
            [
                'event_name' => 'Workshop Sistem Desain & Aksesibilitas UI',
                'slug' => 'workshop-sistem-desain-aksesibilitas-ui',
                'category' => 'Workshop',
                'organizer' => 'Studio Antarmuka Bandung',
                'event_date' => now()->addDays(12)->toDateString(),
                'event_time' => '13:00:00',
                'event_end_time' => '17:00:00',
                'event_location' => 'Ruang Karya Lt. 3, Co-Working Dago, Bandung',
                'event_description' => 'Sesi praktik langsung membangun pustaka komponen React yang konsisten, ramah keyboard, dan memenuhi standar kontras WCAG.',
                'quota' => 60,
                'status' => 'active',
                'registration_open' => true,
                'created_by' => $admin->id,
            ],
            [
                'event_name' => 'Forum Mitra & Peluncuran Produk Q4',
                'slug' => 'forum-mitra-peluncuran-produk-q4',
                'category' => 'Forum Eksekutif',
                'organizer' => 'Divisi Kemitraan Strategis',
                'event_date' => now()->subDays(2)->toDateString(),
                'event_time' => '18:30:00',
                'event_end_time' => '21:30:00',
                'event_location' => 'Ballroom Hotel Hermitage, Menteng',
                'event_description' => 'Jamuan makan malam khusus mitra utama beserta sesi pemaparan peta jalan produk dan laporan capaian tahunan.',
                'quota' => 120,
                'status' => 'completed',
                'registration_open' => false,
                'created_by' => $superAdmin->id,
            ],
        ];

        $events = [];
        foreach ($eventsData as $item) {
            $events[] = Event::create($item);
        }

        $guestPool = [
            ['Budi Santoso', 'budi.santoso@example.id', '081234567801', 'PT Nusantara Digital', 'VIP', 'confirmed'],
            ['Siti Rahmawati', 'siti.rahma@example.id', '081234567802', 'Studio Karsa', 'Pembicara', 'confirmed'],
            ['Dimas Anggara', 'dimas.anggara@example.id', '081234567803', 'Teknologi Mandiri', 'Reguler', 'confirmed'],
            ['Ayu Lestari', 'ayu.lestari@example.id', '081234567804', 'Universitas Indonesia', 'Reguler', 'pending'],
            ['Fajar Nugroho', 'fajar.nugroho@example.id', '081234567805', 'Karya Awan Indonesia', 'VIP', 'confirmed'],
            ['Citra Dewi', 'citra.dewi@example.id', '081234567806', 'Media Kreasi', 'Reguler', 'confirmed'],
            ['Hendra Wijaya', 'hendra.wijaya@example.id', '081234567807', 'Bank Daerah Digital', 'VIP', 'declined'],
            ['Lina Marlina', 'lina.marlina@example.id', '081234567808', 'Komunitas UX Jakarta', 'Panitia', 'confirmed'],
        ];

        foreach ($events as $eventIndex => $event) {
            foreach ($guestPool as $gIndex => $guest) {
                $code = sprintf('INV-%02d%02d-%s', $event->id, $gIndex + 1, strtoupper(substr(md5($event->id.$guest[0]), 0, 5)));
                $invitation = Invitation::create([
                    'event_id' => $event->id,
                    'invitation_code' => $code,
                    'guest_name' => $guest[0],
                    'guest_email' => $guest[1],
                    'guest_phone' => $guest[2],
                    'guest_organization' => $guest[3],
                    'ticket_tier' => $guest[4],
                    'rsvp_status' => $guest[5],
                    'email_sent_at' => now()->subDays(3),
                ]);

                $shouldCheckIn = ($eventIndex === 2 && $gIndex < 7)
                    || ($eventIndex === 0 && $gIndex < 4)
                    || ($eventIndex === 1 && $gIndex < 2);

                if ($shouldCheckIn) {
                    Attendance::create([
                        'event_id' => $event->id,
                        'invitation_id' => $invitation->id,
                        'source' => 'invitation',
                        'scanned_code' => $invitation->invitation_code,
                        'guest_name' => $invitation->guest_name,
                        'scanned_by' => $operator->id,
                        'scan_time' => now()->subDays(($eventIndex + $gIndex) % 6)->subHours(($gIndex * 2) % 9),
                    ]);
                }
            }
        }

        $registrationsData = [
            [
                'event_id' => $events[0]->id,
                'name' => 'Gita Savitri',
                'email' => 'gita.savitri@example.id',
                'phone' => '081398761101',
                'organization' => 'Bina Informatika',
                'address' => 'Jl. Kemang Raya No. 14, Jakarta Selatan',
                'status' => 'approved',
                'registered_at' => now()->subDays(4),
                'approved_at' => now()->subDays(3),
                'approved_by' => $admin->id,
                'qr_code' => 'REG-01-GITA88',
                'invitation_sent' => true,
            ],
            [
                'event_id' => $events[0]->id,
                'name' => 'Reza Mahendra',
                'email' => 'reza.mahendra@example.id',
                'phone' => '081398761102',
                'organization' => 'Sinar Kode Labs',
                'address' => 'Jl. Tebet Barat Dalam No. 8, Jakarta',
                'status' => 'pending',
                'registered_at' => now()->subHours(7),
                'notes' => 'Tertarik mengikuti sesi arsitektur frontend.',
            ],
            [
                'event_id' => $events[0]->id,
                'name' => 'Putri Wulandari',
                'email' => 'putri.wulandari@example.id',
                'phone' => '081398761103',
                'organization' => 'Politeknik Negeri Jakarta',
                'address' => 'Depok, Jawa Barat',
                'status' => 'pending',
                'registered_at' => now()->subHours(3),
            ],
            [
                'event_id' => $events[1]->id,
                'name' => 'Bagas Kurniawan',
                'email' => 'bagas.k@example.id',
                'phone' => '081398761104',
                'organization' => 'Karya Visual Bandung',
                'address' => 'Jl. Riau No. 45, Bandung',
                'status' => 'approved',
                'registered_at' => now()->subDays(2),
                'approved_at' => now()->subDay(),
                'approved_by' => $superAdmin->id,
                'qr_code' => 'REG-02-BAGAS9',
                'invitation_sent' => true,
            ],
            [
                'event_id' => $events[1]->id,
                'name' => 'Taufik Hidayat',
                'email' => 'taufik.h@example.id',
                'phone' => '081398761105',
                'organization' => 'Freelance Designer',
                'address' => 'Cimahi, Jawa Barat',
                'status' => 'rejected',
                'registered_at' => now()->subDays(3),
                'rejection_reason' => 'Data kontak tidak lengkap saat verifikasi.',
            ],
        ];

        foreach ($registrationsData as $regData) {
            $reg = Registration::create($regData);

            if ($reg->status === 'approved' && $reg->qr_code === 'REG-01-GITA88') {
                Attendance::create([
                    'event_id' => $reg->event_id,
                    'registration_id' => $reg->id,
                    'source' => 'registration',
                    'scanned_code' => $reg->qr_code,
                    'guest_name' => $reg->name,
                    'scanned_by' => $operator->id,
                    'scan_time' => now()->subDay()->subHours(2),
                ]);
            }
        }

        $logs = [
            [$superAdmin->id, 'event.create', 'Membuat acara Konferensi Arsitektur Web Nusantara 2026', '127.0.0.1'],
            [$admin->id, 'registration.approve', 'Menyetujui pendaftaran Gita Savitri dan menerbitkan tiket QR REG-01-GITA88', '127.0.0.1'],
            [$operator->id, 'attendance.checkin', 'Check-in tamu Budi Santoso (INV-0101)', '127.0.0.1'],
            [$admin->id, 'invitation.bulk_import', 'Mengimpor 8 data undangan untuk Workshop Sistem Desain & Aksesibilitas UI', '127.0.0.1'],
            [$superAdmin->id, 'auth.login', 'Login berhasil ke panel admin', '127.0.0.1'],
        ];

        foreach ($logs as $i => $log) {
            ActivityLog::create([
                'user_id' => $log[0],
                'action' => $log[1],
                'description' => $log[2],
                'ip_address' => $log[3],
                'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
                'created_at' => now()->subHours(($i + 1) * 2),
            ]);
        }
    }
}
