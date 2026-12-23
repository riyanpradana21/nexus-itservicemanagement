# NEXUS Enterprise Ticketing, Project Management & Service Performance System

Platform ticketing terpusat, manajemen proyek, Kanban board, SLA monitoring, dan KPI kinerja layanan multi-organisasi berbasis **Laravel 13**, **Livewire 4**, **Blade**, **Tailwind CSS 4**, **Chart.js**, **SortableJS**, dan **Lucide Icons**.

## Fitur Utama

- **Multi-Organization & Isolasi Data**: Dukungan Enterprise, Pemerintah Pusat/Provinsi/Kab/Kota, Kecamatan, Desa, Sekolah, Universitas, dan Institusi Lainnya dengan unit kerja (`DEPARTMENT`, `DIVISION`, `UNIT`, `BRANCH`, `WORK_TEAM`).
- **RBAC & Keamanan Backend**: `super_admin`, `org_admin`, `dispatcher`, `pic`, `technician`, `executive` (read-only) dengan Policies, Middleware, CSRF, rate limiting, private storage, dan audit log.
- **Public Landing Page, Submit Tiket & Tracking Token**: Pelapor dapat mengirim tiket tanpa login, menerima `ticket_number` unik + private `tracking_token` berentropi tinggi (SHA-256 hashed di database), memantau SLA & progres, menyetujui atau mengajukan keberatan dalam 24 jam, dan memberikan Customer Satisfaction Rating (1–5) setelah `DONE`.
- **Ticket Workflow & Auto-Completion Scheduler**: `OPEN` → `IN_PROGRESS` → `IN_REVIEW` → `DONE`, verifikasi, penolakan beralasan, reassignment dengan histori lengkap, serta perintah `nexus:auto-complete-tickets` (idempotent, setiap 15 menit, tidak memproses tiket yang memiliki keberatan aktif atau belum melewati `review_deadline_at`).
- **Technician Portal**: Dashboard tugas (`My Tasks`, `Active`, `Pending Review`, `Completed`), `Start Work`, update progres, upload dokumentasi `BEFORE/DURING/AFTER` dengan klasifikasi `PUBLIC/INTERNAL` pada private disk.
- **Project Management & Kanban Board**: Halaman `/admin/project-management`, drag-and-drop Kanban 6 kolom (`BACKLOG`, `TO_DO`, `IN_PROGRESS`, `IN_REVIEW`, `DONE`, `BLOCKED`), validasi backend (`BLOCKED` wajib alasan, sinkronisasi otomatis status tiket), serta export laporan proyek CSV/PDF print.
- **KPI & Service Performance + Executive Dashboard**: Formula akurat dengan sampel (`Completion Rate`, `SLA Compliance`, `Avg Response Time`, `Avg Resolution Time`, `Overdue Rate`, `Reopen Rate`, `Customer Satisfaction`), atribusi teknisi berbasis histori assignment, dan kalkulasi SLA *business hours* (zona waktu `Asia/Makassar`).

## Instalasi & Menjalankan Secara Lokal

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve
```

## Konfigurasi Database MySQL / MariaDB (Opsional Production)

Default pengembangan menggunakan SQLite (`database/database.sqlite`). Untuk MySQL/MariaDB, ubah `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nexus_itsm
DB_USERNAME=root
DB_PASSWORD=
```

Lalu jalankan `php artisan migrate --seed`.

## Scheduler Auto-Completion (24 Jam `IN_REVIEW`)

Perintah sudah terdaftar di `routes/console.php` (berjalan setiap 15 menit dengan `withoutOverlapping()`):

```bash
# Eksekusi manual
php artisan nexus:auto-complete-tickets

# Jalankan scheduler lokal
php artisan schedule:work
```

Pada server Linux/production, tambahkan cron job:
```cron
* * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
```

## Akun Demo (Khusus Environment Development)

Seeder **tidak** membuat akun demo saat `APP_ENV=production`.
Password seluruh akun demo: `Nexus123!`

| Role | Email | Organisasi |
|------|-------|------------|
| Super Admin | `superadmin@nexus.test` | Global |
| Organization Admin | `admin@nexus.test` | PT Nusantara Digital Enterprise |
| Dispatcher / Operator | `dispatcher@nexus.test` | PT Nusantara Digital Enterprise |
| PIC / Coordinator | `pic@nexus.test` | PT Nusantara Digital Enterprise |
| Technician 1 | `tech@nexus.test` | PT Nusantara Digital Enterprise |
| Technician 2 | `tech2@nexus.test` | PT Nusantara Digital Enterprise |
| Executive (Read-Only) | `executive@nexus.test` | PT Nusantara Digital Enterprise |
| Org Admin (Pemkot) | `admin.gov@nexus.test` | Pemkot Makassar — Diskominfo |
| Technician (Pemkot) | `tech.gov@nexus.test` | Pemkot Makassar — Diskominfo |

## Menjalankan Automated Tests

```bash
php artisan test
```
