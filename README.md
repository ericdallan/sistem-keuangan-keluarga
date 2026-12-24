<p align="center">
  <img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo">
</p>

<h1 align="center">Sistem Keuangan Keluarga</h1>

<p align="center">
  Aplikasi manajemen keuangan keluarga dengan sistem approval workflow.<br>
  <strong>Technical Interview Project - Full Stack Developer</strong><br>
  PT. Niramas Utama (INACO)
</p>

<p align="center">
  <img src="https://img.shields.io/badge/Laravel-13-FF2D20?style=for-the-badge&logo=laravel&logoColor=white">
  <img src="https://img.shields.io/badge/PHP-8.3-777BB4?style=for-the-badge&logo=php&logoColor=white">
  <img src="https://img.shields.io/badge/Livewire-3-4F46E5?style=for-the-badge&logo=livewire&logoColor=white">
  <img src="https://img.shields.io/badge/Bootstrap-5-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white">
  <img src="https://img.shields.io/badge/DataTables-2-198754?style=for-the-badge&logo=datatables&logoColor=white">
  <img src="https://img.shields.io/badge/Tests-18%20Passed-0A5C36?style=for-the-badge&logo=phpunit&logoColor=white">
</p>

---

## About

Sistem Keuangan Keluarga adalah aplikasi berbasis Laravel yang digunakan untuk mengelola pemasukan, pengeluaran, serta pengajuan dana dalam lingkup keluarga secara terstruktur dan transparan.

Aplikasi ini menerapkan:

- Role-Based Access Control (RBAC)
- Approval workflow antara Admin dan User
- Pemisahan business logic menggunakan service layer
- Livewire class-based components untuk interaktivitas

---

## Features

- **Role-Based Access Control (RBAC)** menggunakan Laravel Policy & `RoleMiddleware` (`Admin / Suami`, `User / Istri`, `User / Anak`)
- **Approval Workflow Aman (Anti Race Condition)** dengan `DB::transaction()` + `lockForUpdate()` untuk mencegah double-approval
- **Otomatisasi Pemasukan** saat pengajuan dana disetujui Admin
- **Private Receipt Storage** untuk bukti transaksi (JPG, PNG, PDF) yang dilindungi `ExpensePolicy` via `ExpenseEvidenceController`
- **Laporan Keuangan Berbasis Tab Panel** (`Ringkasan`, `Laporan Pemasukan`, `Laporan Pengeluaran`, `Laporan Pengajuan Dana`)
- **Export Laporan Modern**:
  - **Excel Pivot Multi-Sheet**: Sheet `Ringkasan Pivot` (Bulan × Jenis Transaksi, Anggota Keluarga, & Kategori dengan formula Excel `=SUM(...)`, Arus Kas Bersih, dan Rasio `%`) + sheet detail per kategori dengan AutoFilter
  - **PDF + Live Modal Preview** (DomPDF)
- **DataTables 2 (Bootstrap 5)** di seluruh halaman bertabel (sorting angka/tanggal akurat, pencarian cepat, dan integrasi Livewire 3)
- **Menu User Guide Interaktif + Download PDF** khusus per role (`Admin / Suami`, `User / Istri`, `User / Anak`) dan versi lengkap semua role
- **Dynamic Browser Tab Title & Custom Favicon** (`.ico` multi-resolusi + `.svg`) yang berubah otomatis sesuai halaman dan tab aktif
- **Optimasi Performa Database**: Query agregasi `GROUP BY` + `Cache::remember()` pada grafik 12 bulan, `withCount`/`withSum` pada Top Users, dan composite database indexes

---

## Preview

### Welcome Page

<p align="center">
  <img src="docs/images/Welcome-Page.png" width="800">
</p>

### Dashboard

<p align="center">
  <img src="docs/images/Dashboard-Page.png" width="800">
</p>

### PDF Preview (Modal)

<p align="center">
  <img src="docs/images/Modal-Preview-PDF.png" width="800">
</p>

---

## Tech Stack

| Category       | Technology                                  |
| -------------- | ------------------------------------------- |
| Framework      | Laravel 13                                  |
| Language       | PHP 8.3 (Backed Enums, Strict Services)     |
| Database       | MySQL (Composite Indexes) / SQLite (Test)   |
| Frontend       | Blade + Bootstrap 5 + Bootstrap Icons       |
| Interactivity  | Livewire 3 + DataTables 2 + Chart.js        |
| Authentication | Laravel Breeze                              |
| Export         | DomPDF (`barryvdh/laravel-dompdf`), Excel (`maatwebsite/excel`) |
| Testing        | PHPUnit 12                                  |

---

## Architecture

```mermaid
flowchart TD
    A[User / Browser] --> B[Livewire Components]
    B --> C[Service Layer]
    C --> D[Eloquent Models]
    D --> E[(Database MySQL)]
```

Aplikasi ini menggunakan arsitektur berbasis layer untuk menjaga kode tetap terstruktur dan mudah dikembangkan:

- **Livewire Components** untuk tampilan dan interaksi user
- **Service Layer** untuk logika bisnis
- **Models (Eloquent)** untuk pengolahan data
- **Database** sebagai penyimpanan

---

## 🧩 ERD (Entity Relationship Diagram)

```mermaid
erDiagram

    USERS {
        bigint id
        uuid uuid
        string name
        string email
        string password
        string role
        string position
    }

    INCOMES {
        bigint id
        uuid uuid
        bigint user_id
        integer amount
        string description
        date date
        string category
    }

    EXPENSES {
        bigint id
        uuid uuid
        bigint user_id
        integer amount
        string description
        date date
        string evidence_path
        string status
    }

    FUND_REQUESTS {
        bigint id
        uuid uuid
        bigint user_id
        integer amount
        string reason
        date date
        string month
        string status
    }

    NOTIFICATIONS {
        bigint id
        bigint user_id
        bigint notifiable_id
        string notifiable_type
        json data
        datetime read_at
    }

    USERS ||--o{ INCOMES : has
    USERS ||--o{ EXPENSES : has
    USERS ||--o{ FUND_REQUESTS : has
    USERS ||--o{ NOTIFICATIONS : has

    EXPENSES ||--o{ NOTIFICATIONS : morph
    FUND_REQUESTS ||--o{ NOTIFICATIONS : morph
```

---

### 🔗 Relasi Antar Tabel

- 1 User bisa punya banyak:
    - Income (Pemasukan)
    - Expense (Pengeluaran)
    - Fund Request (Pengajuan Dana)
    - Notification

- Notification menggunakan **polymorphic relation**, artinya:
    - Bisa berasal dari Expense
    - Bisa juga dari Fund Request

Contoh:

- Saat expense di-approve → buat notification
- Saat fund request di-reject → buat notification

---

### 💡 Design Notes

- Menggunakan UUID (`uuid_users`, `uuid_incomes`, `uuid_expenses`, `uuid_fund_requests`) sebagai route key untuk keamanan URL
- Menggunakan PHP 8.3 Backed Enums (`TransactionStatus`, `UserRole`, `IncomeCategory`) agar status dan badge terpusat
- Menggunakan polymorphic relationship pada `notifications` untuk fleksibilitas notifikasi
- Menggunakan composite indexes (`(status, date)`, `(user_id, status, date)`, dll.) dan query `whereBetween` yang sargable
- Menyimpan bukti struk pengeluaran di **private storage** (`local` disk) dan menyajikannya melalui controller berotorisasi Policy

---

## Why This Approach

Pendekatan ini digunakan agar kode tetap rapi dan mudah dikembangkan.

### Service Layer

- Memisahkan logika bisnis dari tampilan
- Menghindari duplikasi kode
- Mempermudah maintenance

### Livewire

- Mengurangi kebutuhan JavaScript
- Lebih cepat dikembangkan dalam ekosistem Laravel
- Cocok untuk dashboard dan form

### Laravel Policy (RBAC)

- Mengatur hak akses secara terpusat
- Membuat sistem lebih aman dan terstruktur

### Separation of Concerns

- UI → Livewire
- Logic → Service
- Data → Model

Dengan pemisahan ini, aplikasi lebih mudah dipahami dan dikembangkan.

---

## Application Flow

1. User membuat pengajuan dana atau mencatat pengeluaran
2. Status transaksi menjadi `pending`
3. Admin melakukan approval atau penolakan
4. Data yang disetujui masuk ke pemasukan
5. Semua transaksi tersimpan dengan bukti

---

## Installation

### Clone Repository

```bash
git clone [repository-url]
cd sistem-keuangan-keluarga
```

### Install Dependencies

```bash
composer install
npm install && npm run build
```

### Setup Environment

```bash
cp .env.example .env
```

Edit konfigurasi database:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sistem_keuangan_keluarga
DB_USERNAME=root
DB_PASSWORD=
```

### Generate Key

```bash
php artisan key:generate
```

### Migration and Seeder

```bash
php artisan migrate --seed
```

### Storage Link

```bash
php artisan storage:link
```

### Run Application

```bash
php artisan serve
```

### Run Automated Tests

```bash
php artisan config:clear
php artisan test
```

Test suite mencakup verifikasi approval idempotency (`lockForUpdate`), optimasi query & cache dashboard, agregasi laporan, otorisasi private receipt storage, multi-sheet Excel Pivot, PDF export, User Guide, dan dynamic browser tab title.

---

## Demo Accounts

| Role  | Position | Email            | Password    |
| ----- | -------- | ---------------- | ----------- |
| Admin | Husband  | admin@gmail.com  | password123 |
| User  | Wife     | wif@gmail.com    | password123 |
| User  | Child    | child1@gmail.com | password123 |
| User  | Child    | child2@gmail.com | password123 |

---

## Access Control

**Admin**

- Full system access
- Approval pengajuan dana
- Akses laporan

**User**

- Membuat pengajuan dana
- Mencatat pengeluaran
- Menunggu approval

---

## Project Structure

```bash
app/
├── Enums/
│   ├── IncomeCategory.php
│   ├── TransactionStatus.php
│   └── UserRole.php
├── Exports/
│   ├── Sheets/
│   │   ├── PivotSummarySheet.php
│   │   └── TransactionDetailSheet.php
│   └── ReportExport.php
├── Http/
│   ├── Controllers/
│   │   ├── ExpenseEvidenceController.php
│   │   ├── ReportExportController.php
│   │   └── UserGuidePdfController.php
│   └── Middleware/
├── Livewire/
│   ├── Auth/
│   ├── Dashboard/
│   ├── Expenses/
│   ├── FundRequests/
│   ├── Income/
│   ├── Layout/
│   ├── Profile/
│   ├── Reports/
│   ├── UserGuide/
│   └── Users/
├── Models/
├── Policies/
├── Providers/
└── Services/
    ├── ActivityService.php
    ├── DashboardService.php
    ├── ExpenseService.php
    ├── FundRequestService.php
    ├── IncomeService.php
    ├── NotificationService.php
    ├── ProfileService.php
    ├── ReportExportService.php
    ├── ReportService.php
    ├── UserGuideService.php
    └── UserService.php

public/
├── build/
├── css/
├── favicon.ico
├── favicon.svg
└── index.php

resources/
├── views/
│   ├── exports/
│   │   ├── report-pdf-preview.blade.php
│   │   ├── report-pdf.blade.php
│   │   └── user-guide-pdf.blade.php
│   ├── livewire/
│   │   ├── auth/
│   │   ├── dashboard/
│   │   ├── expenses/
│   │   ├── fund-requests/
│   │   ├── income/
│   │   ├── layout/
│   │   ├── profile/
│   │   ├── reports/
│   │   ├── user-guide/
│   │   ├── users/
│   │   └── welcome/
│   └── welcome.blade.php
└── css/

routes/
└── web.php

storage/
└── app/private/evidence/   # Private receipt storage (authorized via ExpensePolicy)

tests/
└── Feature/
    ├── LaravelDbFixesTest.php
    └── ReportsAndUserGuideTest.php
```

---

## Notes

- Bukti transaksi baru disimpan secara aman di **private storage** (`local` disk) dan hanya dapat diakses oleh pemilik atau Admin melalui `ExpenseEvidenceController` (dengan fallback untuk file lama di `public` disk)
- Export laporan tersedia dalam format **PDF (dengan Preview Modal)** dan **Excel Pivot Multi-Sheet**
- Menu **User Guide** tersedia untuk seluruh role beserta tombol download PDF per role atau lengkap
- Livewire 3 (`wire:navigate`) digunakan untuk navigasi cepat tanpa reload penuh dengan judul tab browser dinamis

---

## Future Improvements

- Notifikasi real-time (WebSocket)
- Multi-family support (multi tenant)
- Audit log untuk tracking aktivitas pengguna
- REST API untuk integrasi mobile apps
- Peningkatan UI/UX dan mobile responsiveness

---

## Documentation

Dokumentasi lengkap dapat diakses pada:

- [Lihat Dokumentasi](https://docs.google.com/document/d/11gR_FC7OXHbdOK9MwvOHtbLB0f3B0ATUUw0gLRUDOWE/edit?usp=sharing)

---

## Disclaimer

Project ini dikembangkan dengan bantuan AI sebagai alat pendukung untuk eksplorasi solusi, perbaikan kode, dan penyusunan dokumentasi.  
Seluruh implementasi dan keputusan teknis tetap dilakukan secara mandiri.

---

## License

Project ini dibuat untuk kebutuhan technical test dan pembelajaran.
