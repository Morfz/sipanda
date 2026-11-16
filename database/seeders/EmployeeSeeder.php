<?php

namespace Database\Seeders;

use App\Models\Employee;
use Illuminate\Database\Seeder;

class EmployeeSeeder extends Seeder
{
    /**
     * Jalankan seeder 30 pegawai dummy Lapas Narkotika Kelas IIA Banjarmasin.
     */
    public function run(): void
    {
        // Hindari seeding data dummy pada lingkungan produksi
        if (app()->isProduction()) {
            return;
        }

        $employees = [
            // KPLP (Kesatuan Pengamanan Lembaga Pemasyarakatan)
            [
                'nip' => '198205142006041001',
                'full_name' => 'Bambang Irawan, S.H.',
                'position' => 'Kepala KPLP',
                'unit' => 'KPLP',
                'phone_number' => '081234567801',
                'is_active' => true,
            ],
            [
                'nip' => '198803122010121002',
                'full_name' => 'Fajar Nugroho, S.Tr.Pas',
                'position' => 'Staf KPLP',
                'unit' => 'KPLP',
                'phone_number' => '081234567802',
                'is_active' => true,
            ],
            [
                'nip' => '199011052012011003',
                'full_name' => 'Dedi Kurniawan, A.Md.P.',
                'position' => 'Komandan Regu Pengamanan I',
                'unit' => 'KPLP',
                'phone_number' => '081234567803',
                'is_active' => true,
            ],
            [
                'nip' => '199207192015031004',
                'full_name' => 'Hendro Prasetyo',
                'position' => 'Anggota Regu Pengamanan I',
                'unit' => 'KPLP',
                'phone_number' => '081234567804',
                'is_active' => true,
            ],
            [
                'nip' => '199402282017121005',
                'full_name' => 'Rizky Firmansyah',
                'position' => 'Petugas Pintu Utama (P2U)',
                'unit' => 'KPLP',
                'phone_number' => '081234567805',
                'is_active' => true,
            ],
            [
                'nip' => '199508152018011006',
                'full_name' => 'Aris Munandar',
                'position' => 'Petugas Pintu Utama (P2U)',
                'unit' => 'KPLP',
                'phone_number' => '081234567806',
                'is_active' => true,
            ],
            [
                'nip' => '199104102014021007',
                'full_name' => 'Wahyu Hidayat',
                'position' => 'Komandan Regu Pengamanan II',
                'unit' => 'KPLP',
                'phone_number' => '081234567807',
                'is_active' => true,
            ],
            [
                'nip' => '199612012019011008',
                'full_name' => 'Gilang Pratama',
                'position' => 'Anggota Regu Pengamanan II',
                'unit' => 'KPLP',
                'phone_number' => '081234567808',
                'is_active' => true,
            ],

            // Kamtib (Seksi Administrasi Keamanan dan Tata Tertib)
            [
                'nip' => '198007222005011002',
                'full_name' => 'Agus Priyanto, S.Sos.',
                'position' => 'Kasi Kamtib',
                'unit' => 'Kamtib',
                'phone_number' => '081398765401',
                'is_active' => true,
            ],
            [
                'nip' => '198609182009121001',
                'full_name' => 'Surya Saputra, S.H.',
                'position' => 'Kasubsi Keamanan',
                'unit' => 'Kamtib',
                'phone_number' => '081398765402',
                'is_active' => true,
            ],
            [
                'nip' => '198901252012012002',
                'full_name' => 'Dewi Anggraeni, A.Md.P.',
                'position' => 'Kasubsi Portatib',
                'unit' => 'Kamtib',
                'phone_number' => '081398765403',
                'is_active' => true,
            ],
            [
                'nip' => '199306142016021001',
                'full_name' => 'Bayu Wicaksono',
                'position' => 'Staf Pelaporan Kamtib',
                'unit' => 'Kamtib',
                'phone_number' => '081398765404',
                'is_active' => true,
            ],
            [
                'nip' => '199503202018011002',
                'full_name' => 'Ilham Maulana',
                'position' => 'Petugas Pengawas Senjata & Borgol',
                'unit' => 'Kamtib',
                'phone_number' => '081398765405',
                'is_active' => true,
            ],
            [
                'nip' => '199411082017122003',
                'full_name' => 'Ratna Juwita, S.H.',
                'position' => 'Staf Tata Tertib Narapidana',
                'unit' => 'Kamtib',
                'phone_number' => '081398765406',
                'is_active' => false, // Nonaktif untuk testing filter
            ],

            // Binadik (Seksi Bimbingan Narapidana / Anak Didik)
            [
                'nip' => '198302192007011001',
                'full_name' => 'Dr. H. Ahmad Fauzi, M.Si.',
                'position' => 'Kasi Binadik',
                'unit' => 'Binadik',
                'phone_number' => '085211223301',
                'is_active' => true,
            ],
            [
                'nip' => '198710302010121003',
                'full_name' => 'Indra Gunawan, S.Pd.',
                'position' => 'Kasubsi Bimbingan Kemasyarakatan',
                'unit' => 'Binadik',
                'phone_number' => '085211223302',
                'is_active' => true,
            ],
            [
                'nip' => '199004152014022001',
                'full_name' => 'Siti Nurhaliza, S.Psi.',
                'position' => 'Pembimbing Kepribadian & Konseling',
                'unit' => 'Binadik',
                'phone_number' => '085211223303',
                'is_active' => true,
            ],
            [
                'nip' => '198908122012012001',
                'full_name' => 'dr. Maya Rosdiana',
                'position' => 'Dokter Pertama Lapas',
                'unit' => 'Binadik',
                'phone_number' => '085211223304',
                'is_active' => true,
            ],
            [
                'nip' => '199201102015032002',
                'full_name' => 'Nia Daniati, S.Kep.Ners',
                'position' => 'Perawat Mahir',
                'unit' => 'Binadik',
                'phone_number' => '085211223305',
                'is_active' => true,
            ],
            [
                'nip' => '199605222019011001',
                'full_name' => 'Taufik Rahman',
                'position' => 'Staf Registrasi & SDP',
                'unit' => 'Binadik',
                'phone_number' => '085211223306',
                'is_active' => true,
            ],

            // Giatja (Seksi Kegiatan Kerja)
            [
                'nip' => '198109042006041002',
                'full_name' => 'Joko Susilo, S.T.',
                'position' => 'Kasi Giatja',
                'unit' => 'Giatja',
                'phone_number' => '087855667701',
                'is_active' => true,
            ],
            [
                'nip' => '198806202011011001',
                'full_name' => 'Yudi Purwanto',
                'position' => 'Kasubsi Bimbingan Kerja & Pengelolaan Hasil Kerja',
                'unit' => 'Giatja',
                'phone_number' => '087855667702',
                'is_active' => true,
            ],
            [
                'nip' => '199108152014021002',
                'full_name' => 'Hendra Setiawan',
                'position' => 'Instruktur Pengelasan & Bengkel',
                'unit' => 'Giatja',
                'phone_number' => '087855667703',
                'is_active' => true,
            ],
            [
                'nip' => '199312252016022001',
                'full_name' => 'Tri Wahyuni',
                'position' => 'Instruktur Tata Boga & Bakery',
                'unit' => 'Giatja',
                'phone_number' => '087855667704',
                'is_active' => true,
            ],
            [
                'nip' => '199701142020011001',
                'full_name' => 'Farhan Ramadhan',
                'position' => 'Staf Administrasi Hasil Kerja',
                'unit' => 'Giatja',
                'phone_number' => '087855667705',
                'is_active' => true,
            ],

            // Tata Usaha (Subbagian Tata Usaha)
            [
                'nip' => '197904122003121001',
                'full_name' => 'Drs. Supriyadi, M.M.',
                'position' => 'Kasubbag Tata Usaha',
                'unit' => 'Tata Usaha',
                'phone_number' => '081122334401',
                'is_active' => true,
            ],
            [
                'nip' => '198603092009122001',
                'full_name' => 'Rina Marlina, S.E.',
                'position' => 'Bendahara Pengeluaran',
                'unit' => 'Tata Usaha',
                'phone_number' => '081122334402',
                'is_active' => true,
            ],
            [
                'nip' => '199002182012011004',
                'full_name' => 'Danang Suhendra, S.Kom.',
                'position' => 'Pranata Komputer / Pengelola TI',
                'unit' => 'Tata Usaha',
                'phone_number' => '081122334403',
                'is_active' => true,
            ],
            [
                'nip' => '199210042015032001',
                'full_name' => 'Anisa Rahmawati, S.A.P.',
                'position' => 'Analis Kepegawaian',
                'unit' => 'Tata Usaha',
                'phone_number' => '081122334404',
                'is_active' => true,
            ],
            [
                'nip' => '199407112017121001',
                'full_name' => 'Bagus Wicaksono',
                'position' => 'Pengadministrasi Umum & Persuratan',
                'unit' => 'Tata Usaha',
                'phone_number' => '081122334405',
                'is_active' => false, // Nonaktif untuk testing filter
            ],
        ];

        foreach ($employees as $data) {
            Employee::updateOrCreate(
                ['nip' => $data['nip']],
                $data
            );
        }
    }
}
