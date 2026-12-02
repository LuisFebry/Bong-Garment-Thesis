# Bong Garment - CMT Production & Inventory Management System

A full-stack, enterprise-grade production and inventory management web application engineered for **Cut, Make, Trim (CMT)** apparel manufacturing. The system features physical fabric roll tracking (`Detail_Roll_Bahan`), an **Earliest Deadline First (EDF)** dynamic priority cutting schedule (`Pesanan`), an 11-metric garment dimension matrix (`Spesifikasi_Ukuran`), multi-stage Quality Control (`QC`) with rework workflows, perpetual finished goods inventory (`Stok_Barang_Jadi`) with configurable global low-stock thresholds, a reversible finished goods transaction ledger with client tracking and Owner-validated damaged-goods (`Barang Rusak`) approval (`Riwayat_Stok_Barang_Jadi`), and a dedicated **Owner Analytics Dashboard** featuring interactive daily/monthly Chart.js graphs and top-popular rankings.

This repository contains the software implementation for an undergraduate thesis at **Universitas Tarumanagara (UNTAR)**, Faculty of Information Technology, Department of Information Systems.

- **Live App Demo:** [https://thesis.megumin.me](https://thesis.megumin.me) / [https://thesis1.megumin.me](https://thesis1.megumin.me) / [https://thesis2.megumin.me](https://thesis2.megumin.me)
- **Static Prototype Preview (GitHub Pages — `prototype` branch):** [https://luisfebry.github.io/Bong-Garment-Thesis](https://luisfebry.github.io/Bong-Garment-Thesis)
- **Author & Project Lead:** Luis Febry (NIM: 825220088)
- **Institution:** Universitas Tarumanagara, Jakarta (2026)

---

## System Architecture & Tech Stack

The application is engineered as a multi-tier, enterprise-grade production platform. It decouples presentation, route protection, business domain logic, and relational persistence into a high-throughput, maintainable architecture.

```mermaid
flowchart TB
    subgraph ClientLayer["1. Presentation & Client Layer"]
        direction TB
        subgraph UIComponents["User Interface & Templates"]
            Blade["Laravel Blade 11 Engine<br/>(Component-Driven Views & Slots)"]
            Tailwind["Tailwind CSS 3.4 CDN<br/>(Responsive Garment UI Palette)"]
            ChartJS["Chart.js 4.4 CDN<br/>(Owner Analytics Graphs)"]
            Lucide["Lucide Icons CDN<br/>(Dynamic SVG Indicators)"]
            Fonts["Google Fonts<br/>(Inter & JetBrains Mono)"]
        end
        subgraph DynamicInteractivity["Client-Side Interactivity"]
            ModalDOM["Modal & Form Controllers<br/>(Multi-Roll Intake, Rework Dispatch, Deadline Revision)"]
            CalcEngine["Real-Time Calculators<br/>(Spreading Ply, Fabric Yield & Consumption)"]
            ExportEngine["Reporting Exporter<br/>(Word .doc, CSV & @media print PDF)"]
        end
        UIComponents --- DynamicInteractivity
    end

    subgraph SecurityLayer["2. Security & Middleware Pipeline"]
        direction LR
        CSRF["VerifyCsrfToken<br/>(Cross-Site Request Forgery Protection)"]
        SessionGuard["Session Auth Guard<br/>(Stateful Secure Session Cookies)"]
        RBAC["RoleMiddleware<br/>(5-Role Access Control Guard)"]
        AutoMigrate["EnsureDatabaseMigrated<br/>(Zero-Downtime Auto-Init Middleware)"]
        CSRF --> SessionGuard --> RBAC --> AutoMigrate
    end

    subgraph AppLayer["3. Application & Controller Layer (Laravel 11 / PHP 8.2–8.5)"]
        direction TB
        Router["HTTP Routing Engine (routes/web.php)"]
        
        subgraph DomainControllers["Operational Domain Controllers"]
            AuthC["AuthController<br/>(User Session & Auth)"]
            DashC["DashboardController<br/>(Ops KPIs & Owner Analytics)"]
            PesananC["PesananController<br/>(Order Intake & Audit Revisions)"]
            PolaC["PolaController<br/>(11-Metric Pattern Matrix)"]
            PenerimaanC["PenerimaanBahanController<br/>(Multi-Roll Physical Intake)"]
            PotongC["PemotonganSeriController<br/>(Spreading, Ply & Consumption)"]
            QcC["QcController<br/>(3-Stage QC & Rework Dispatch)"]
            StokC["StokBarangJadiController<br/>(Perpetual Stock & Owner Validation)"]
            AccC["AksesorisController<br/>(Trims Stock & BOM Mapping)"]
            LaporanC["LaporanEksekutifController<br/>(5 Formal Rekapan & Exports)"]
            SettingC["PengaturanController<br/>(Staff RBAC & Database Modes)"]
        end
        Router --> DomainControllers
    end

    subgraph DataLayer["4. Persistence & Database Layer (MySQL 8.0 InnoDB)"]
        direction TB
        ORM["Eloquent ORM & Schema Builder<br/>(ACID Transactions via DB::transaction)"]
        
        subgraph CanonicalTables["18 Canonical Relational Tables"]
            direction LR
            T_Users["User<br/>(5 RBAC Roles)"]
            T_Pola["Pola & Kategori<br/>(11-Metric Dimensi)"]
            T_Pesanan["Pesanan & Sumber<br/>(EDF Priority Sorting)"]
            T_Roll["Penerimaan & Roll Fisik<br/>(Kg / Yard / Meter)"]
            T_Potong["Pemotongan & Gelaran<br/>(Ply & Yield Tracking)"]
            T_QC["Inspeksi QC & Rework<br/>(3-Stage Defect Logs)"]
            T_Stok["Stok Barang Jadi<br/>(Perpetual Warehousing)"]
            T_Riwayat["Riwayat Stok & Validasi<br/>(Outbound, Inbound & Barang Rusak)"]
            T_Acc["Aksesoris & BOM<br/>(Per-Pattern Trim Usage)"]
        end
        ORM --> CanonicalTables
    end

    subgraph InfraLayer["5. Infrastructure, DevOps & Cloud Deployment"]
        direction LR
        Docker["Docker & Docker Compose<br/>(PHP 8.4-FPM + Internal Nginx)"]
        Baremetal["Baremetal Linux / VPS<br/>(PHP 8.4/8.5 + OpenResty/Nginx)"]
        Heroku["Heroku Cloud PaaS<br/>(heroku-php-apache2 Procfile)"]
        ArtisanCLI["Artisan CLI Suite<br/>(Production vs Sample Seeders)"]
        PHPUnitTest["PHPUnit 11 Test Suite<br/>(19 Unit/Integration + 29 Black-Box)"]
    end

    ClientLayer ==> SecurityLayer
    SecurityLayer ==> AppLayer
    AppLayer ==> DataLayer
    DataLayer -.-> InfraLayer
```

### In-Depth Technology Breakdown

| Category | Component / Tool | Version / Spec | Architecture & Operational Role |
|---|---|---|---|
| **Backend Framework** | Laravel | `^11.0` | MVC architecture, dependency injection service container, Eloquent ORM, database migrations, seeders, and atomic transaction handling |
| **Runtime Engine** | PHP | `^8.2 / 8.3 / 8.4 / 8.5` | High-performance modern PHP with strict typing, constructor promotion, enums, match expressions, and JIT compilation |
| **Relational Database** | MySQL (InnoDB) | `8.0+` | Normalized 18-table relational schema, strict foreign keys (`ON DELETE RESTRICT ON UPDATE CASCADE`), decimal precision (`DECIMAL(10,2)` for physical units) |
| **Security & Authorization** | Laravel Middleware | Custom RBAC | Role-Based Access Control (`RoleMiddleware`) guarding endpoints per division (full access for `Admin` & `Pemilik`, strict Owner-only guard for `Barang Rusak` validation); CSRF verification; secure HTTP-only cookies; database bootstrap guard (`EnsureDatabaseMigrated`) |
| **Frontend Templating** | Laravel Blade | Engine 11 | Component-driven server-side rendering, layout inheritance (`layouts/app.blade.php`), slot injection, and modular view stack pushes (`@push('scripts')`) |
| **Styling & Design System** | Tailwind CSS CDN | `3.4+` | Utility-first responsive design system, custom manufacturing color palette (`brand-50` to `brand-900`, `emerald`, `amber`, `rose`), flexbox and CSS grid layouts |
| **Data Visualization** | Chart.js CDN | `4.4.7` | Interactive Owner Analytics Dashboard (`dashboard_pemilik.blade.php`) with daily/monthly period toggles (`Harian 14H/30H`, `Bulanan 6B/12B`), order & cutting trends, QC pass vs. defect charts, stock flow, initiation source doughnut, and defect breakdowns |
| **Typography** | Google Fonts | Web | `Inter` (high-readability UI typography) & `JetBrains Mono` (tabular numbers, batch roll IDs, and physical measurement metrics) |
| **Iconography** | Lucide Icons | Latest CDN | Scalable SVG operational icons embedded across sidebar navigation, status badges, and action buttons |
| **Frontend Interactivity** | Pure JavaScript | ECMAScript 2023 | Interactive modal management (multi-roll intake, rework assignment, deadline revisions), real-time cutting yield calculators, dynamic unit switchers, and live search filters |
| **Document & Data Export** | Word (`.doc`), CSV & PDF Print | Multi-Format | Downloadable Word (`.doc`) documents with company letterhead (*Kop Surat*), 2-column operational *Rekapan* table, and signature block, alongside UTF-8 CSV exports and `@media print` A4 PDF layouts across 5 report modes |
| **Containerization** | Docker & Compose | Multi-Stage | Portable containerized execution (`Dockerfile`, `docker-compose.yml`) bundling PHP 8.4-FPM, internal Nginx web server, and MySQL 8.0 database container |
| **Cloud Deployment** | Heroku Cloud PaaS | Linux 64-bit | Live production hosting with `heroku-php-apache2` web server routing, automatic Procfile release migrations (`php artisan migrate --force`), and JawsDB MySQL integration |
| **Database Initialization** | Laravel Seeders | Dual Mode | Dedicated production seeder (`ProductionBootstrapSeeder` for factory go-live with zero sample data) and evaluation seeder (`DatabaseSeeder` with realistic 18-table sample data) |
| **Quality Assurance & Testing** | PHPUnit & Laravel Test Suite | `^11.0` | Isolated MySQL testing harness (`bong_garment_testing`, `tests/TestCase.php`) running **19 Unit & Integration tests** (`UI-01`–`UI-19`) and **29 Black-Box system tests** (`BB-01`–`BB-29`) |

---

## CMT Production & Inventory Lifecycle Flow

The application coordinates the entire garment factory operational pipeline across 5 specialized divisions:

```mermaid
flowchart LR
    A["1. Penerimaan Bahan<br/>(Gudang)"] -->|"Nota & Roll Fisik<br/>(Kg / Yard / Meter)"| B["2. Inisiasi Pesanan<br/>(Admin)"]
    B -->|"EDF Scheduling<br/>(Earliest Deadline First)"| C["3. Pemotongan Seri<br/>(Pemotong)"]
    C -->|"Gelaran Roll (Ply)<br/>& Lembar Potong"| D["4. Quality Control<br/>(QC)"]
    D -->|"Need Rework"| E["Disposisi PIC<br/>(Cutting / Sewing)"]
    E -->|"Rework Selesai"| D
    D -->|"Lolos QC (Jahit Akhir)"| F["5. Stok Barang Jadi<br/>(Gudang & Mitra)"]
    F -->|"Outbound / Pengeluaran"| G["Serah Terima Mitra<br/>/ Penjualan Abadi"]
```

1. **Inbound Fabric Intake (`Penerimaan_Bahan`):** Individual physical fabric rolls (`Detail_Roll_Bahan`) are registered with initial weight/length (`ukuran_awal`) in `Kg`, `Yard`, or `Meter`.
2. **Order Planning & EDF Queue (`Pesanan`):** Orders are mapped to master patterns (`Pola`), garment size dimensions (`Spesifikasi_Ukuran`), and fabric notes, then queued using the **Earliest Deadline First (EDF)** algorithm.
3. **Spreading & Series Cutting (`Pemotongan_Seri`):** Fabric rolls are spread on cutting tables (`panjang_gelar`, `jumlah_tumpuk`), deducting roll balances (`kain_terpakai`) and updating roll statuses (`Tersedia`, `Dipotong`, `Habis`).
4. **Multi-Stage QC & Rework (`QC`):** Batches are inspected across 3 checkpoints (`Prototipe`, `Potong`, `Jahit Akhir`) with defect classification (`Cacat Potong`, `Cacat Jahit`, `Cacat Bahan`), PIC assignment, and target completion dates.
5. **Perpetual Finished Stock, Transaction Ledger & Owner Validation (`Stok_Barang_Jadi` & `Riwayat_Stok_Barang_Jadi`):** Units from **`Produk Abadi`** orders passing final sewing QC (`Jahit Akhir`) automatically credit finished goods warehouse balances (`Request Mitra` and `Inisiatif Tren Pasar` orders remain separate and do not add to warehouse stock). Configurable global low-stock alert thresholds monitor both finished stock and trims, while outbound/inbound ledger entries capture the recipient Mitra, quantity, and timestamp with deletion and balance-reversal support. Stock removal requests marked **`Barang Rusak / Cacat Gudang`** enter with `status_validasi = 'Menunggu Validasi'` without deducting stock until explicitly approved (`Disetujui`) or rejected (`Ditolak`) by **`Pemilik`** (deleting pending/rejected rows leaves stock untouched).

---

## Relational Database Schema (18 Canonical Tables)

The database enforces ACID transactions, strict data integrity, and normalized foreign key constraints:

```mermaid
erDiagram
    Sumber_Inisiasi ||--o{ Pesanan : "menginisiasi"
    Kategori_Pola ||--o{ Pola : "mengelompokkan"
    Pola ||--o{ Spesifikasi_Ukuran : "memiliki dimensi"
    Pola ||--o{ Detail_Aksesoris_Pola : "membutuhkan"
    Aksesoris ||--o{ Detail_Aksesoris_Pola : "digunakan pada"
    Supplier ||--o{ Aksesoris : "memasok"
    Supplier ||--o{ Penerimaan_Bahan : "mengirim"
    Penerimaan_Bahan ||--o{ Detail_Bahan_Warna : "memuat lot warna"
    Detail_Bahan_Warna ||--o{ Detail_Roll_Bahan : "memiliki gulungan fisik"
    Penerimaan_Bahan ||--o{ Pesanan : "dialokasikan ke"
    Pola ||--o{ Pesanan : "diterapkan pada"
    User ||--o{ Pesanan : "didaftarkan oleh"
    Pesanan ||--o{ Pemotongan_Seri : "dieksekusi menjadi"
    User ||--o{ Pemotongan_Seri : "dipotong oleh"
    Pemotongan_Seri ||--o{ Detail_Pemotongan_Warna : "merinci warna"
    Detail_Bahan_Warna ||--o{ Detail_Pemotongan_Warna : "diambil dari"
    Detail_Pemotongan_Warna ||--o{ Detail_Gelaran_Kain : "memiliki bentangan"
    Detail_Roll_Bahan ||--o{ Detail_Gelaran_Kain : "digelar dari roll"
    Pesanan ||--o{ QC : "diinspeksi pada"
    User ||--o{ QC : "diperiksa oleh"
    Pola ||--o{ Stok_Barang_Jadi : "menghasilkan"
    Spesifikasi_Ukuran ||--o{ Stok_Barang_Jadi : "ukuran produk"
    Stok_Barang_Jadi ||--o{ Riwayat_Stok_Barang_Jadi : "mencatat transaksi"
    User ||--o{ Riwayat_Stok_Barang_Jadi : "dicatat oleh"

    User {
        int id_user PK
        string nama_user
        string username
        string password
        enum role "Admin, Pemilik, Pemotong, QC, Gudang"
    }
    Pola {
        int id_pola PK
        int id_kategori FK
        string kode_pola
        string nama_pola
    }
    Spesifikasi_Ukuran {
        int id_spesifikasi PK
        int id_pola FK
        string nama_ukuran "All, S, M, L, XL"
        decimal lingkar_dada
        decimal panjang_baju_celana
        decimal lingkar_pinggang
    }
    Pesanan {
        int id_pesanan PK
        int id_pola FK
        int id_sumber FK
        int id_penerimaan FK
        int id_user_admin FK
        date tgl_order
        date deadline_awal
        date deadline_terbaru
        string status_pesanan
    }
    Detail_Roll_Bahan {
        int id_roll PK
        int id_detail_warna FK
        int no_roll_ke
        decimal ukuran_awal
        decimal ukuran_sisa
        string satuan "Kg, Yard, Meter"
        enum status_roll "Tersedia, Dipotong, Habis"
    }
    Pemotongan_Seri {
        int id_potong PK
        int id_pesanan FK
        int id_user_pemotong FK
        string kode_seri
        int total_lembar_hasil
        datetime tgl_potong
    }
    QC {
        int id_qc PK
        int id_pesanan FK
        int id_user_qc FK
        enum tahap_qc "Prototipe, Potong, Jahit Akhir"
        int jumlah_diperiksa
        int jumlah_lolos
        int jumlah_cacat
        enum jenis_cacat
        enum status_qc "Lolos QC, Need Rework, Rework Selesai, Scrapped"
    }
    Stok_Barang_Jadi {
        int id_stok PK
        int id_pola FK
        int id_spesifikasi FK
        string nama_warna
        int jumlah_stok_pcs
        datetime tgl_update_terakhir
    }
    Riwayat_Stok_Barang_Jadi {
        int id_riwayat_stok PK
        int id_stok FK
        int id_pola FK
        int id_spesifikasi FK
        string nama_warna
        enum jenis_transaksi "MASUK, KELUAR"
        int jumlah_pcs
        int stok_sebelum
        int stok_sesudah
        string kategori_alasan
        string nama_mitra "Mitra pengambil barang"
        string keterangan "No. surat jalan / catatan"
        int id_user FK
        datetime tgl_transaksi
        string status_validasi "Disetujui, Menunggu Validasi, Ditolak"
        int id_user_validator FK
        datetime tgl_validasi
    }
```

> **Schema Upgrade Note:** The Owner validation columns (`status_validasi`, `id_user_validator`, `tgl_validasi`) are added to `Riwayat_Stok_Barang_Jadi` via additive migration `2026_12_02_000001_add_validation_columns_to_riwayat_stok_barang_jadi.php` (and idempotently guarded in `EnsureDatabaseMigrated`), preserving the **18 canonical tables** and allowing live MySQL databases to upgrade safely via `php artisan migrate --force` without losing operational data.

---

## Earliest Deadline First (EDF) Scheduling Algorithm

In garment manufacturing, late delivery penalties and bottlenecked cutting tables require dynamic priority scheduling. The system implements an **Earliest Deadline First (EDF)** queue:

$$
\text{Effective Deadline} = \min(\text{deadline-terbaru}, \text{deadline-awal})
$$

```sql
-- Query Algoritma Antrean Meja Potong EDF
SELECT id_pesanan, id_pola, nama_mitra, deadline_awal, deadline_terbaru,
       COALESCE(deadline_terbaru, deadline_awal) AS deadline_prioritas_edf
FROM Pesanan
WHERE status_pesanan IN ('Antrean', 'Pemotongan')
ORDER BY COALESCE(deadline_terbaru, deadline_awal) ASC;
```

- **Dynamic Priority Sorting:** The cutting floor antrean (`/pemotongan`) automatically excludes completed/cancelled orders (`Selesai`, `Dibatalkan`) and sorts all active orders by `COALESCE(deadline_terbaru, deadline_awal) ASC` (while the operational `/dashboard` displays the top 5 active `Antrean` / `Pemotongan` orders).
- **Revision Audit Logging:** When an order's delivery deadline is accelerated or delayed by a client, the system records `deadline_terbaru`, timestamp `tgl_perubahan_deadline`, and audit reason `alasan_perubahan_deadline`.
- **One-Click Cutting Setup:** Selecting an order from the EDF queue automatically populates the cutting workstation form with the target pattern, color lot, and associated fabric roll.

---

## Authentication & Role-Based Access Control (RBAC)

The system enforces strict route protection via `RoleMiddleware`. On fresh installation, 5 pre-configured division accounts are provided:

| Role | Default Username | Default Password | Default Display Name | Scope of Permissions |
|---|---|---|---|---|
| **Admin** | `admin` | `admin123` | `Administrator` | **Full Access:** CRUD across all modules, record revisions, and system settings (`/pengaturan`) |
| **Pemilik** | `pemilik` | `pemilik123` | `Pemilik Konveksi` | **Full Access + Owner Analytics & Exclusive Validation:** Full CRUD across all tabs (same privileges as Admin), dedicated **Owner Analytics Dashboard** (daily/monthly Chart.js graphs & top-popular rankings), and **exclusive authority** to validate or reject `Barang Rusak` stock deductions |
| **Pemotong** | `pemotong` | `potong123` | `Kepala Pemotong` | Dashboard, EDF Queue, Roll Spreading, and Cutting Series logs |
| **QC** | `qc` | `qc123` | `Petugas Quality Control` | Dashboard, 3-Stage Inspections (`Prototipe`, `Potong`, `Jahit Akhir`), and Rework Completion |
| **Gudang** | `gudang` | `gudang123` | `Kepala Gudang & Inventori` | Dashboard, Fabric Inbound Receipts, Roll Registration, Finished Goods, and Accessory Trims |

### User Management & Password Updates
Administrators and Owners (`Admin`, `Pemilik`) can add new staff accounts, modify usernames/roles, and update passwords directly from the web interface at **Pengaturan & Pengguna (`/pengaturan`)**.

### Admin Role View Simulator (`Mode Tampilan`)
When logged in as an **Admin**, a **Mode Tampilan** selector appears in the top navigation header. This allows the administrator to preview navigation visibility and module access from the perspective of other roles without switching accounts or overwriting their logged-in identity.

---

## Database Management: Production Mode vs. Sample Data

The application provides two database initialization modes accessible via the web interface (`/pengaturan`) or the Artisan CLI:

```mermaid
flowchart TD
    Init["Database Initialization"] --> ModeA["Clean Production Mode<br/>(Factory Deployment)"]
    Init --> ModeB["Sample Data Mode<br/>(Demonstration & Training)"]

    ModeA --> CleanDB["Wipe all operational sample records<br/>Keep User accounts & Master Lookup tables<br/>Start from Zero Factory Input"]
    ModeB --> SeedDB["Seed canonical 18 tables with<br/>realistic sample orders, rolls, cutting,<br/>QC, and stock audit records"]
```

### 1. Web UI Control (`/pengaturan`)
- **Kosongkan Data Operasional Sekarang:** Clears all transactional data (`Pesanan`, `Penerimaan_Bahan`, `Detail_Roll_Bahan`, `Pemotongan_Seri`, `QC`, `Stok_Barang_Jadi`, `Riwayat_Stok_Barang_Jadi`, and optionally Master `Pola`/`Aksesoris`/`Supplier`) while preserving user accounts.
- **Muat Data Contoh:** Re-populates realistic CMT sample data for training or testing without altering custom user credentials.

### 2. Artisan CLI Setup
- **Clean Production Setup (Zero Sample Orders):**
  ```bash
  php artisan migrate:fresh --force
  php artisan db:seed --class=Database\\Seeders\\ProductionBootstrapSeeder --force
  ```
- **Full Sample Dataset (18 Tables Seeded):**
  ```bash
  php artisan migrate:fresh --seed --force
  ```

---

## Local Installation & Deployment

### Option 1: Standard Laravel + Composer (Recommended)
```bash
# 1. Clone repository
git clone https://github.com/LuisFebry/Bong-Garment-Thesis.git
cd Bong-Garment-Thesis

# 2. Install dependencies
composer install

# 3. Environment configuration
cp .env.example .env
php artisan key:generate

# 4. Configure database & file drivers in .env
# DB_HOST=127.0.0.1
# DB_DATABASE=bong_garment_db
# DB_USERNAME=megumin
# DB_PASSWORD=megumin
# SESSION_DRIVER=file
# CACHE_STORE=file

# 5. Run migrations & bootstrap default accounts
php artisan migrate --force
php artisan db:seed --class=Database\\Seeders\\ProductionBootstrapSeeder --force

# 6. Start local development server
php artisan serve
```

### Option 2: Docker Setup
The repository includes a containerized stack bundling the `app` service (Ubuntu 24.04 + PHP 8.4-FPM + internal Nginx on port `8000:80`) and the `mysql` service (MySQL 8.0 on port `3306:3306`, pre-initialized with the canonical 18-table schema from `database/sql/bong_garment_18_tables.sql`).

On startup, `docker/entrypoint.sh` automatically initializes writable `storage` and `bootstrap/cache` directories with `www-data` permissions, copies `.env.example` to `.env` if missing, installs Composer dependencies when `vendor/` is empty, generates `APP_KEY` if unset, and runs `php artisan optimize:clear`:

```bash
# 1. Build and boot containers (entrypoint handles .env, APP_KEY, vendor, and permissions)
docker compose up -d --build

# 2. Seed initial lookup data & default accounts (choose clean production OR full 18-table sample data)
docker compose exec app php artisan db:seed --class=Database\\Seeders\\ProductionBootstrapSeeder --force
# OR for the full 18-table sample dataset:
# docker compose exec app php artisan db:seed --class=Database\\Seeders\\BongGarment18TableSeeder --force

# 3. Optional: build production Laravel caches
docker compose exec app php artisan config:cache
docker compose exec app php artisan route:cache
docker compose exec app php artisan view:cache
```
Application is immediately accessible at `http://localhost:8000` (or proxied via host OpenResty/Nginx).

### Option 3: Cloud / Heroku Deployment

The repository includes complete production cloud configuration for **Heroku PaaS** with **JawsDB MySQL**:

```procfile
web: vendor/bin/heroku-php-apache2 public/
release: php artisan migrate --force
```

#### Required Heroku Config Vars
Environment variables are managed in the cloud provider console (**Heroku Dashboard &rarr; Settings &rarr; Config Vars**):
- `APP_ENV`: `production`
- `APP_DEBUG`: `false` (or `true` during thesis evaluation)
- `APP_KEY`: Application encryption key generated via `php artisan key:generate`
- `APP_NAME`: `Bong Garment CMT`
- `DB_CONNECTION`: `mysql`
- `JAWSDB_URL`: Provisioned automatically by attaching the JawsDB MySQL add-on
- `LOG_CHANNEL`: `errorlog`
- `SESSION_DRIVER`: `cookie`

#### Automated Release Phase & Self-Healing Database
- Heroku's **Release Phase** executes `php artisan migrate --force` immediately following container builds, applying schema updates without downtime or data destruction.
- The `EnsureDatabaseMigrated` application middleware provides automatic self-healing: if an empty database is connected, it provisions the canonical 18-table relational schema and registers default administrative credentials automatically on first launch.

### Option 4: Baremetal Linux / VPS Deployment (PHP 8.4/8.5 + OpenResty/Nginx)
For dedicated Linux servers (Ubuntu, Debian, Oracle Cloud Infrastructure) without global Composer or Redis dependencies:

```bash
# 1. Download localized Composer binary directly into project root
php -r "copy('https://getcomposer.org/composer.phar', 'composer.phar');"
php composer.phar install --no-dev --optimize-autoloader --ignore-platform-req=php

# 2. Setup environment (.env)
cp .env.example .env
php artisan key:generate --force

# Ensure .env contains:
# DB_CONNECTION=mysql
# DB_HOST=<your-mysql-ip>
# SESSION_PATH=/
# QUEUE_CONNECTION=sync
# CACHE_STORE=file

# 3. Configure storage permissions
sudo chown -R $USER:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache

# 4. Run database migrations & seed admin
php artisan migrate --force
php artisan db:seed --class=Database\\Seeders\\ProductionBootstrapSeeder --force

# 5. Build production caches
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

In your OpenResty/Nginx server block, point `root` to `/path/to/project/public`, configure `try_files $uri $uri/ /index.php?$query_string;`, and route PHP to your PHP-FPM FastCGI socket (`fastcgi_pass unix:/run/php/php8.5-fpm.sock;`).

---

## Automated Testing & V-Model Validation Suite

Following the **V-Model** verification-validation methodology, the repository includes an automated **48-case PHPUnit test suite** (`phpunit.xml`, `.env.testing`, `tests/`) designed to verify business logic, ACID transactions, RBAC security, and end-to-end HTTP workflows against an isolated MySQL 8.0 InnoDB database without modifying operational data.

### 1. Isolated Test Environment & Safety Harness (`tests/TestCase.php`)
- **Strict Database Guard:** `phpunit.xml` and `.env.testing` route connections to the dedicated `bong_garment_testing` database; `TestCase::setUp()` asserts `DB::connection()->getDatabaseName() === 'bong_garment_testing'` before running `migrate:fresh --force` and seeding deterministic fixtures via `BongGarment18TableSeeder`.
- **Storage State Snapshot:** Automatically backs up and restores `storage/app/stock_thresholds.json` and `storage/app/company_profile.json` across every test case.

### 2. Test Suites Overview

| Suite File | Level | Cases | Coverage Scope |
|---|---|---|---|
| `tests/Feature/UnitAndIntegrationTest.php` | Unit & Integration | **19 tests** (`UI-01`–`UI-19`) | EDF priority sorting (`COALESCE(deadline_terbaru, deadline_awal) ASC`, excluding `Selesai`/`Dibatalkan`), deadline revision, atomic fabric roll deduction & IEEE-754 `round(..., 2)` boundary (`<= 0.05` &rarr; `Habis`), reverse-roll deletion, QC balance validation & `Produk Abadi`-only warehouse stock crediting, outbound Mitra guards & ledger reversal, `RoleMiddleware` `401`/`403`, `Pemilik` full access & exclusive Owner-only `Barang Rusak` validation/rejection, and InnoDB `ON DELETE RESTRICT` integrity checks |
| `tests/Feature/BlackBoxSystemTest.php` | System (*Black-Box*) | **29 tests** (`BB-01`–`BB-29`) | End-to-end positive (`valid`) and negative (`invalid`, validation `422`, RBAC `403`, auth `302`/`401`) HTTP checks across `/login`, `/logout`, `/dashboard` (operational KPI view + Owner Analytics Dashboard), `/pesanan`, `/penerimaan`, `/pemotongan`, `/qc`, `/stok` (including `Barang Rusak` Owner-only validation flow), `/laporan` (including CSV & Word `.doc` export checks and Kop Surat profile updates), and `/pengaturan` |

### 3. Executing Tests
Make sure `dev` dependencies (`phpunit/phpunit` in `composer.json`) are installed (`composer install`, without `--no-dev`) and your `bong_garment_testing` MySQL database exists with grants for `DB_USERNAME`:

```bash
# Run the complete 48-test automated validation suite
php artisan test

# Run suites individually
php artisan test --filter=UnitAndIntegrationTest
php artisan test --filter=BlackBoxSystemTest

# Run inside Docker container
docker compose exec app php artisan test
```

---

## Complete Route & Endpoint Reference

| HTTP Method | URI Path | Controller & Action | Allowed Roles | Purpose |
|---|---|---|---|---|
| **Authentication & Dashboard** | | | | |
| `GET` / `POST` | `/login`, `/logout` | `AuthController` | Public | Session authentication & credential verification |
| `GET` | `/`, `/dashboard` | `DashboardController@index` | All Authenticated | Operational KPIs, EDF cutting priority queue, & recent QC feed (`Admin`/staff), or **Owner Analytics Dashboard** with daily/monthly Chart.js graphs, Top-5 popular leaderboards, & pending `Barang Rusak` validation queue (`Pemilik`) |
| **Pola & 11-Metric Specifications** | | | | |
| `GET` | `/pola` | `PolaController@index` | Admin, Pemilik, Pemotong, Gudang | Garment pattern catalogue with 11-metric size tables |
| `POST` | `/pola` | `PolaController@store` | Admin, Pemilik, Pemotong, Gudang | Register new garment master pattern & size matrix |
| `GET` | `/pola/{id}` | `PolaController@show` | Admin, Pemilik, Pemotong, Gudang | View pattern details and associated size specifications |
| `POST` | `/pola/{id}/update` | `PolaController@update` | Admin, Pemilik, Pemotong, Gudang | Update pattern code, category, and size metric values |
| `POST` | `/pola/{id}/delete` | `PolaController@destroy` | Admin, Pemilik, Pemotong, Gudang | Delete master pattern and its size/accessory links (guarded against active orders or stock) |
| **Pesanan & EDF Deadline Management** | | | | |
| `GET` | `/pesanan` | `PesananController@index` | Admin, Pemilik | Production order list and intake form |
| `POST` | `/pesanan` | `PesananController@store` | Admin, Pemilik | Register new production order with initial EDF deadline |
| `POST` | `/pesanan/{id}/update` | `PesananController@update` | Admin, Pemilik | Edit order parameters, assign fabric receipt note, or change status |
| `POST` | `/pesanan/{id}/revise-deadline` | `PesananController@reviseDeadline` | Admin, Pemilik | Revise order delivery deadline with audit reason logging |
| `POST` | `/pesanan/{id}/status` | `PesananController@updateStatus` | Admin, Pemilik | Update order manufacturing lifecycle status |
| `POST` | `/pesanan/{id}/delete` | `PesananController@destroy` | Admin, Pemilik | Delete production order (guarded against active cutting series or QC logs) |
| **Penerimaan Bahan & Roll Tracking** | | | | |
| `GET` | `/penerimaan` | `PenerimaanBahanController@index` | Admin, Pemilik, Gudang | Fabric receipt notes, color batches, and individual roll inventory |
| `POST` | `/penerimaan` | `PenerimaanBahanController@store` | Admin, Pemilik, Gudang | Record supplier delivery note, color groups, and roll metrics |
| `POST` | `/penerimaan/{id}/update` | `PenerimaanBahanController@update` | Admin, Pemilik, Gudang | Edit receipt note details (supplier, delivery date, fabric name) |
| `POST` | `/penerimaan/{id}/delete` | `PenerimaanBahanController@destroy` | Admin, Pemilik, Gudang | Delete receipt note and cascade-delete its color lots and rolls (guarded against active orders/cuts) |
| `POST` | `/penerimaan/warna/{id}/update` | `PenerimaanBahanController@updateWarna` | Admin, Pemilik, Gudang | Edit color lot name, code, or unit (`Kg`/`Yard`/`Meter`) |
| `POST` | `/penerimaan/warna/{id}/delete` | `PenerimaanBahanController@destroyWarna` | Admin, Pemilik, Gudang | Delete color lot and its rolls (guarded against active cutting series) |
| `POST` | `/penerimaan/warna/{id}/add-roll` | `PenerimaanBahanController@addRollToWarna` | Admin, Pemilik, Gudang | Add new physical rolls to an existing color lot |
| `POST` | `/penerimaan/roll/{id}/update` | `PenerimaanBahanController@updateRoll` | Admin, Pemilik, Gudang | Edit roll initial/remaining size, unit, or status (`Tersedia`/`Dipotong`/`Habis`) |
| `POST` | `/penerimaan/roll/{id}/delete` | `PenerimaanBahanController@destroyRoll` | Admin, Pemilik, Gudang | Delete physical roll and recalculate parent color lot totals |
| **Master Lookups (Operational Direct Access)** | | | | |
| `POST` | `/supplier` | `PenerimaanBahanController@storeSupplier` | Admin, Pemilik, Gudang, Pemotong | Register new fabric or trims supplier directly from input forms |
| `POST` | `/supplier/{id}/update` | `PengaturanController@updateSupplier` | Admin, Pemilik, Gudang, Pemotong | Edit supplier business name, contact info, and address |
| `POST` | `/supplier/{id}/delete` | `PengaturanController@destroySupplier` | Admin, Pemilik, Gudang, Pemotong | Delete supplier record (guarded against active foreign keys) |
| `POST` | `/kategori` | `PengaturanController@storeKategori` | Admin, Pemilik, Gudang, Pemotong | Register garment pattern category directly from pattern modal |
| `POST` | `/kategori/{id}/update` | `PengaturanController@updateKategori` | Admin, Pemilik, Gudang, Pemotong | Edit pattern category name |
| `POST` | `/kategori/{id}/delete` | `PengaturanController@destroyKategori` | Admin, Pemilik, Gudang, Pemotong | Delete pattern category |
| `POST` | `/sumber` | `PengaturanController@storeSumber` | Admin, Pemilik, Gudang, Pemotong | Register client order source directly from order intake form |
| `POST` | `/sumber/{id}/update` | `PengaturanController@updateSumber` | Admin, Pemilik, Gudang, Pemotong | Edit order source name |
| `POST` | `/sumber/{id}/delete` | `PengaturanController@destroySumber` | Admin, Pemilik, Gudang, Pemotong | Delete order source |
| **Pemotongan Seri & Gelaran Kain** | | | | |
| `GET` | `/pemotongan` | `PemotonganSeriController@index` | Admin, Pemilik, Pemotong | Cutting queue sorted by EDF deadline (excluding `Selesai`/`Dibatalkan`) and cutting series records |
| `POST` | `/pemotongan` | `PemotonganSeriController@store` | Admin, Pemilik, Pemotong | Execute cutting series, spread rolls, and deduct roll balances |
| `POST` | `/pemotongan/{id}/update` | `PemotonganSeriController@update` | Admin, Pemilik, Pemotong | Revise cutting series data and recalculate roll balance deductions |
| `POST` | `/pemotongan/{id}/delete` | `PemotonganSeriController@destroy` | Admin, Pemilik, Pemotong | Delete cutting series with option to reverse or keep roll `"Habis"` status/stock |
| **Quality Control Multi-Stage & Rework** | | | | |
| `GET` | `/qc` | `QcController@index` | Admin, Pemilik, QC | Multi-stage inspection queue (`Prototipe`, `Potong`, `Jahit Akhir`) |
| `POST` | `/qc` | `QcController@store` | Admin, Pemilik, QC | Record QC inspection batch (auto-adds `Stok_Barang_Jadi` only for `Produk Abadi` at `Jahit Akhir`) |
| `POST` | `/qc/{id}/update` | `QcController@update` | Admin, Pemilik, QC | Edit QC log quantities, defect type, and status |
| `POST` | `/qc/{id}/delete` | `QcController@destroy` | Admin, Pemilik, QC | Delete QC inspection log and revert `Produk Abadi` finished-stock credit if applicable |
| `POST` | `/qc/{id}/complete-rework` | `QcController@completeRework` | Admin, Pemilik, QC | Mark rework as completed with actual completion timestamp |
| **Stok Barang Jadi & Riwayat Transaksi Mitra** | | | | |
| `GET` | `/stok` | `StokBarangJadiController@index` | Admin, Pemilik, Gudang | Monitor perpetual finished stock, global low-stock thresholds, transaction history, and pending `Barang Rusak` validations |
| `POST` | `/stok/adjust` | `StokBarangJadiController@adjustStock` | Admin, Pemilik, Gudang | Process outbound shipment with `nama_mitra` tracking, or queue `Barang Rusak / Cacat Gudang` deduction (`Menunggu Validasi`) |
| `POST` | `/stok/thresholds` | `StokBarangJadiController@updateThresholds` | Admin, Pemilik, Gudang | Save global low-stock alert thresholds (`min_stok_jadi`, `min_stok_aksesoris`) |
| `POST` | `/stok/riwayat/{id}/validate` | `StokBarangJadiController@validateRiwayat` | **Pemilik (Owner-Only)** | Approve pending `Barang Rusak` deduction and atomically deduct `Stok_Barang_Jadi` |
| `POST` | `/stok/riwayat/{id}/reject` | `StokBarangJadiController@rejectRiwayat` | **Pemilik (Owner-Only)** | Reject pending `Barang Rusak` request with optional note without altering stock |
| `POST` | `/stok/riwayat/{id}/delete` | `StokBarangJadiController@destroyRiwayat` | Admin, Pemilik, Gudang | Delete transaction ledger entry (reverses stock balance only for `Disetujui` rows; pending/rejected rows do not alter stock) |
| `POST` | `/stok/{id}/update` | `StokBarangJadiController@update` | Admin, Pemilik, Gudang | Direct revision of finished stock balance |
| `POST` | `/stok/{id}/delete` | `StokBarangJadiController@destroy` | Admin, Pemilik, Gudang | Delete finished goods stock row and associated ledger entries |
| **Aksesoris & Bill of Materials (BOM)** | | | | |
| `GET` | `/aksesoris` | `AksesorisController@index` | Admin, Pemilik, Gudang | Manage trims inventory and BOM pattern accessory allocations |
| `POST` | `/aksesoris` | `AksesorisController@store` | Admin, Pemilik, Gudang | Register new trims or accessory stock item |
| `POST` | `/aksesoris/{id}/stock` | `AksesorisController@updateStock` | Admin, Pemilik, Gudang | Quick stock addition/deduction for trims inventory |
| `POST` | `/aksesoris/{id}/update` | `AksesorisController@update` | Admin, Pemilik, Gudang | Edit accessory name, supplier, or unit |
| `POST` | `/aksesoris/{id}/delete` | `AksesorisController@destroy` | Admin, Pemilik, Gudang | Delete accessory item |
| `POST` | `/aksesoris/pola-mapping` | `AksesorisController@storePolaMapping` | Admin, Pemilik, Gudang | Map accessory requirement per garment piece (BOM) |
| `POST` | `/aksesoris/pola-mapping/delete` | `AksesorisController@destroyPolaMapping` | Admin, Pemilik, Gudang | Remove BOM pattern accessory requirement |
| **Executive Reports & Formal Rekapan Export** | | | | |
| `GET` | `/laporan` | `LaporanEksekutifController@index` | Admin, Pemilik | 5 formal report modes (`KONSOLIDASI`, `STOK`, `BAHAN_MASUK`, `MUTASI_KELUAR`, `QC`) with company letterhead, 2-column *Rekapan* table, signature block, and `.doc` / `.csv` / PDF exports |
| `POST` | `/laporan/profile` | `LaporanEksekutifController@updateProfile` | Admin, Pemilik | Update company letterhead (*Kop Surat*) name, tagline, address, phone number, and signature city |
| **Pengaturan Sistem & User Administration** | | | | |
| `GET` | `/pengaturan` | `PengaturanController@index` | Admin, Pemilik | User account administration, master lookups, and DB reset |
| `POST` | `/pengaturan/user` | `PengaturanController@storeUser` | Admin, Pemilik | Register new staff account with assigned role |
| `POST` | `/pengaturan/user/{id}/update` | `PengaturanController@updateUser` | Admin, Pemilik | Update user display names, usernames, roles, and passwords |
| `POST` | `/pengaturan/user/{id}/delete` | `PengaturanController@destroyUser` | Admin, Pemilik | Delete user account (guarded against self-deletion) |
| `POST` | `/pengaturan/reset-operational` | `PengaturanController@resetOperationalData` | Admin, Pemilik | Clear operational data for clean factory production |
| `POST` | `/pengaturan/seed-sample` | `PengaturanController@seedSampleData` | Admin, Pemilik | Re-populate realistic 18-table CMT sample dataset |

---

## License

Copyright &copy; 2026 Luis Febry.  
This project is open-sourced software licensed under the [MIT License](LICENSE).
