<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;

class UserGuideService
{
    /**
     * Menentukan tab panduan default berdasarkan role & position user yang login.
     */
    public function resolveDefaultRoleKey(?User $user): string
    {
        if (! $user) {
            return 'admin';
        }

        if ($user->role === UserRole::Admin->value) {
            return 'admin';
        }

        return match ($user->position) {
            'child' => 'child',
            default => 'wife',
        };
    }

    /**
     * Mengembalikan seluruh panduan untuk 3 peran utama keluarga.
     *
     * @return array<string, array<string, mixed>>
     */
    public function getGuides(): array
    {
        return [
            'admin' => [
                'key'         => 'admin',
                'title'       => 'Role Admin (Suami / Kepala Keluarga)',
                'short_title' => 'Admin (Suami)',
                'badge'       => 'Akses Penuh • Pengelola Utama',
                'icon'        => 'bi-shield-check',
                'color'       => '#198754',
                'bg'          => '#d1e7dd',
                'summary'     => 'Admin bertugas mengelola pemasukan utama keluarga, menyetujui atau menolak pengeluaran serta pengajuan dana dari anggota keluarga, mengelola akun pengguna, dan memantau laporan keuangan global.',
                'highlights'  => [
                    'Mencatat, mengubah, dan menghapus pemasukan (Gaji, Bonus, Lainnya).',
                    'Meninjau bukti struk dan menyetujui/menolak Pengeluaran anggota.',
                    'Menyetujui Pengajuan Dana — saldo otomatis tercatat ke Pemasukan.',
                    'Mengelola akun anggota keluarga (Istri & Anak) melalui menu Kelola Pengguna.',
                    'Melihat laporan seluruh keluarga dan mengunduh PDF atau Excel Pivot.',
                ],
                'workflows'   => [
                    [
                        'step'  => '1',
                        'title' => 'Pantau Dashboard & Notifikasi Pending',
                        'desc'  => 'Buka menu Dashboard untuk melihat Total Saldo Keluarga, Pemasukan & Pengeluaran bulan berjalan, grafik 12 bulan terakhir, serta banner kuning jika ada pengeluaran atau pengajuan dana menunggu persetujuan.',
                    ],
                    [
                        'step'  => '2',
                        'title' => 'Catat Pemasukan Rutin',
                        'desc'  => 'Masuk ke menu Pemasukan → klik "Tambah" → isi jumlah, kategori (Gaji, Bonus, Lainnya), tanggal, dan deskripsi. Pemasukan hasil pencairan Pengajuan Dana tercatat otomatis dan terkunci agar saldo tetap akurat.',
                    ],
                    [
                        'step'  => '3',
                        'title' => 'Verifikasi Pengeluaran & Bukti Struk',
                        'desc'  => 'Buka menu Pengeluaran → klik tombol "Lihat" pada kolom Bukti untuk memeriksa foto/PDF struk (tersimpan aman di private storage) → klik ikon Centang (Setujui) atau Silang (Tolak). Sistem otomatis mengirim notifikasi ke pengaju.',
                    ],
                    [
                        'step'  => '4',
                        'title' => 'Proses Permintaan Dana Anggota',
                        'desc'  => 'Buka menu Permintaan Dana → tinjau nominal, bulan, dan alasan pengajuan → klik Setujui untuk mencairkan dana (otomatis masuk ke tabel Pemasukan kategori Pengajuan Dana) atau Tolak.',
                    ],
                    [
                        'step'  => '5',
                        'title' => 'Kelola Pengguna & Export Laporan Pivot',
                        'desc'  => 'Gunakan menu Kelola Pengguna untuk menambah/mengedit akun Istri atau Anak. Buka menu Laporan, pilih tab (Ringkasan, Pemasukan, Pengeluaran, Pengajuan Dana), lalu klik Export untuk mengunduh PDF atau Excel Pivot modern.',
                    ],
                ],
                'tips'        => [
                    'Selalu periksa bukti struk sebelum menyetujui pengeluaran agar laporan bulanan akurat.',
                    'Gunakan export Excel Pivot di akhir bulan untuk mengevaluasi rasio pengeluaran per anggota keluarga.',
                    'Jangan bagikan kredensial akun Admin; buat akun terpisah untuk Istri dan Anak.',
                ],
            ],

            'wife' => [
                'key'         => 'wife',
                'title'       => 'Role User (Istri / Wife)',
                'short_title' => 'User (Istri)',
                'badge'       => 'Pengelola Kebutuhan Rumah Tangga',
                'icon'        => 'bi-heart-pulse',
                'color'       => '#0d6efd',
                'bg'          => '#cfe2ff',
                'summary'     => 'Role User (Istri) digunakan untuk mencatat pengeluaran rumah tangga beserta bukti struk, mengajukan dana bulanan kepada Admin (Suami), serta memantau laporan dan saldo pribadi.',
                'highlights'  => [
                    'Mencatat pengeluaran harian/bulanan rumah tangga lengkap dengan upload struk (JPG, PNG, PDF maks. 2 MB).',
                    'Mengedit atau menghapus pengeluaran sendiri selama status masih Pending.',
                    'Mengajukan Dana Bulanan (uang belanja, kebutuhan rumah, dll.) ke Admin.',
                    'Menerima notifikasi langsung saat pengeluaran atau pengajuan dana disetujui/ditolak.',
                    'Melihat dan mengunduh Laporan Pengeluaran & Pengajuan Dana pribadi (PDF / Excel Pivot).',
                ],
                'workflows'   => [
                    [
                        'step'  => '1',
                        'title' => 'Ajukan Dana Bulanan di Awal Bulan',
                        'desc'  => 'Masuk ke menu Pengajuan Dana Saya → klik "Ajukan Dana" → masukkan nominal, bulan yang diajukan, dan alasan kebutuhan → simpan. Admin akan menerima notifikasi untuk menyetujui pencairan.',
                    ],
                    [
                        'step'  => '2',
                        'title' => 'Catat Setiap Pengeluaran + Upload Struk',
                        'desc'  => 'Masuk ke menu Pengeluaran Saya → klik "Tambah" → isi jumlah, tanggal, deskripsi belanja, dan unggah foto/PDF struk. Struk disimpan secara privat dan hanya bisa dilihat oleh Anda dan Admin.',
                    ],
                    [
                        'step'  => '3',
                        'title' => 'Koreksi Data Selama Status Pending',
                        'desc'  => 'Jika ada salah ketik nominal atau bukti kurang jelas, Anda masih dapat mengedit atau menghapus data selama status masih Pending. Setelah Disetujui/Ditolak, data otomatis terkunci.',
                    ],
                    [
                        'step'  => '4',
                        'title' => 'Pantau Saldo & Laporan Pribadi',
                        'desc'  => 'Buka menu Dashboard untuk memantau sisa saldo dana Anda, atau buka menu Laporan untuk menyaring pengeluaran berdasarkan rentang bulan dan mengunduh PDF / Excel Pivot.',
                    ],
                ],
                'tips'        => [
                    'Foto struk belanja segera setelah transaksi agar tidak lupa atau hilang.',
                    'Tulis deskripsi yang jelas (misal: "Belanja sembako mingguan - Superindo") agar mudah dicari di DataTable.',
                    'Ajukan dana 2–3 hari sebelum awal bulan agar Admin punya waktu verifikasi.',
                ],
            ],

            'child' => [
                'key'         => 'child',
                'title'       => 'Role User (Anak / Child)',
                'short_title' => 'User (Anak)',
                'badge'       => 'Uang Saku & Kebutuhan Sekolah',
                'icon'        => 'bi-mortarboard',
                'color'       => '#6f42c1',
                'bg'          => '#e2d9f3',
                'summary'     => 'Role User (Anak) membantu anak belajar mengelola uang saku dan kebutuhan sekolah secara transparan: mengajukan dana ke orang tua, mencatat pengeluaran dengan bukti, dan melihat sisa saldo pribadi.',
                'highlights'  => [
                    'Mengajukan uang saku atau biaya kebutuhan sekolah/kuliah secara terstruktur.',
                    'Mencatat pengeluaran pribadi beserta foto nota/struk pembelian.',
                    'Memantau status persetujuan (Pending, Disetujui, Ditolak) secara transparan.',
                    'Melihat ringkasan saldo & riwayat transaksi pribadi di Dashboard dan Laporan.',
                ],
                'workflows'   => [
                    [
                        'step'  => '1',
                        'title' => 'Ajukan Dana Uang Saku / Kebutuhan Sekolah',
                        'desc'  => 'Buka menu Pengajuan Dana Saya → klik "Ajukan Dana" → tuliskan alasan spesifik (misal: "Beli buku paket & alat tulis") beserta nominal dan bulan → kirim ke Admin (Orang Tua).',
                    ],
                    [
                        'step'  => '2',
                        'title' => 'Catat Pengeluaran & Lampirkan Bukti',
                        'desc'  => 'Setelah berbelanja, buka menu Pengeluaran Saya → klik "Tambah" → isi jumlah, tanggal, keterangan, dan unggah foto struk/nota. Status awal adalah Pending sampai diperiksa Admin.',
                    ],
                    [
                        'step'  => '3',
                        'title' => 'Cek Notifikasi & Sisa Saldo',
                        'desc'  => 'Klik ikon lonceng di pojok kanan atas untuk melihat update persetujuan. Cek Dashboard untuk melihat sisa saldo pribadi agar tidak melebihi uang saku.',
                    ],
                    [
                        'step'  => '4',
                        'title' => 'Unduh Rekap Pribadi',
                        'desc'  => 'Buka menu Laporan → pilih tab Laporan Pengeluaran atau Pengajuan Dana → gunakan kolom pencarian DataTable atau klik Export PDF / Excel untuk menyimpan catatan bulanan.',
                    ],
                ],
                'tips'        => [
                    'Biasakan mencatat pengeluaran di hari yang sama agar tidak ada transaksi terlewat.',
                    'Simpan nota pembelian buku, transportasi, atau kegiatan sekolah untuk dilampirkan.',
                    'Jika status masih Pending dan ada kesalahan nominal, segera edit sebelum disetujui Admin.',
                ],
            ],
        ];
    }

    /**
     * Mengambil 1 panduan spesifik atau semua panduan sekaligus (untuk PDF).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getGuidesForPdf(string $role = 'all'): array
    {
        $all = $this->getGuides();

        if ($role !== 'all' && isset($all[$role])) {
            return [$all[$role]];
        }

        return array_values($all);
    }

    /**
     * Matriks perbandingan hak akses antar role.
     *
     * @return array<int, array<string, string>>
     */
    public function getPermissionMatrix(): array
    {
        return [
            ['fitur' => 'Dashboard Ringkasan & Grafik', 'admin' => 'Global Keluarga', 'wife' => 'Pribadi', 'child' => 'Pribadi'],
            ['fitur' => 'Kelola Pemasukan (CRUD)', 'admin' => 'Ya (Penuh)', 'wife' => 'Tidak', 'child' => 'Tidak'],
            ['fitur' => 'Catat Pengeluaran + Bukti Struk', 'admin' => 'Baca Saja', 'wife' => 'Ya (Milik Sendiri)', 'child' => 'Ya (Milik Sendiri)'],
            ['fitur' => 'Approve / Reject Pengeluaran', 'admin' => 'Ya', 'wife' => 'Tidak', 'child' => 'Tidak'],
            ['fitur' => 'Ajukan Dana Bulanan', 'admin' => 'Baca & Proses', 'wife' => 'Ya', 'child' => 'Ya'],
            ['fitur' => 'Approve / Reject Pengajuan Dana', 'admin' => 'Ya (Auto Pemasukan)', 'wife' => 'Tidak', 'child' => 'Tidak'],
            ['fitur' => 'Laporan Tab & Export PDF / Excel Pivot', 'admin' => 'Semua Anggota', 'wife' => 'Data Pribadi', 'child' => 'Data Pribadi'],
            ['fitur' => 'Kelola Pengguna Keluarga', 'admin' => 'Ya', 'wife' => 'Tidak', 'child' => 'Tidak'],
            ['fitur' => 'Panduan Pengguna (User Guide + PDF)', 'admin' => 'Ya', 'wife' => 'Ya', 'child' => 'Ya'],
        ];
    }
}
