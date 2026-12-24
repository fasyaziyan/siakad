# SIAKAD — School Academic Information System

A web-based academic information system for a school, built with **Laravel 13**. It replaces manual grade sheets and printed report cards with one system shared by administrators, teachers, homeroom teachers and students.

Built as my Diploma (D3) final project at Politeknik Negeri Malang and tested with the school's real data: **92 students, 14 teachers and 90 subjects**.

## Features

**Many schools, one app**
- One database for many client schools. Every table carries a `sekolah_id`, and every query is scoped to the school opened from the address (`{slug}.SIAKAD_DOMAIN`, the school's own domain, or a default school). Tests try every route with another school's IDs to prove nothing leaks.
- Per-school identity (name, level, Kemendikdasmen or Kemenag, report-card letterhead and principal) set by the school's admin. See [docs/multi-sekolah.md](docs/multi-sekolah.md).
- Operator area at `/pengelola` (super admin): all schools with usage, add, edit, stop or reactivate a school, reset a school admin's password, and log in as a school admin to help, with every action logged.
- Personal data (UU PDP): access log of student data for the school's admin, encrypted NIK, export and deletion of all data of one school from the operator page, and template agreements. See [docs/data-pribadi.md](docs/data-pribadi.md).
- Operations: daily backup of the database and of each school's data with retention, an encrypted copy uploaded to S3-compatible storage off the server, application errors listed on the operator page, and a version number with release notes for school admins. See [docs/operasional.md](docs/operasional.md).
- Subscriptions with manual invoices: each school has a paid-until date, a 14-day grace period, then read-only mode (everything visible and printable, nothing editable). The operator creates invoices and marks them paid, which extends the subscription. See [docs/langganan.md](docs/langganan.md).
- Student finance module: school fee types (monthly SPP, one-off fees), invoices per class or student, cash or transfer payments with installments and numbered PDF receipts, discounts, arrears per class and an income report; teachers can be named treasurer, and parents and students see their own fees and receipts. A separate savings module (tabungan) records deposits and withdrawals with numbered slips. See [docs/keuangan-siswa.md](docs/keuangan-siswa.md).
- Parent notifications module: parents are told when a report card is published, when their child is marked absent without leave, and about new, due and overdue fees, in an inbox on their page, as phone notifications (free web push, also on iPhone from the home screen) and, once they confirm an email address, by email, all sent through the existing every-minute scheduler (no queue worker, any SMTP account). See [docs/notifikasi-ortu.md](docs/notifikasi-ortu.md).
- Demo school for sales presentations, filled with realistic sample data and reset every night (`php artisan siakad:demo`). See [docs/demo.md](docs/demo.md).
- Product page for prospective schools on the main domain (`SIAKAD_HOST_PRODUK`), with screenshots from the demo school and a WhatsApp or email contact button, no prices. See [docs/halaman-produk.md](docs/halaman-produk.md).

**Roles and access**
- Separate logins and dashboards for **admin**, **teachers**, **students** and, when the school turns the module on, **parents** (multi-guard authentication with role-based access).
- One login form: students sign in with their NISN, teachers with NIP or email, admins with email, parents with their phone number; failed attempts are rate-limited. Everyone can change their own password, admins can issue a new one-time password, and accounts with an admin-issued password must change it on first login.
- Teachers, classes and subjects that are no longer used are deactivated instead of deleted, so old grades and report cards stay intact.
- Homeroom teachers (wali kelas) get an extra view for their own class.

**Master data (admin)**
- Students, teachers, admins, classes, grade levels, subjects and curricula (academic year / semester).
- Class detail pages with student lists and attendance sheets.
- Teaching schedule per class and subject.

**Grades and report cards**
- Teachers enter grades per subject for their classes.
- Mastery criteria (kriteria ketercapaian) per subject with a school default, and grade bands (A to D) set per school. See [docs/rapor.md](docs/rapor.md).
- Fills the grade import sheet downloaded from e-Rapor, not yet tested with a real e-Rapor file. See [docs/e-rapor.md](docs/e-rapor.md).
- Learning objectives (tujuan pembelajaran), end-of-semester summative scores, final grades weighted per school, and achievement descriptions generated from the highest and lowest objectives.
- Co-curricular projects (kokurikuler) per semester with the graduate-profile dimensions (plus Panca Cinta for madrasahs) and generated descriptions.
- Report card publishing per class (students see a semester's report card only after the admin publishes it, with the report date), a completeness check per student, one PDF for a whole class, and a class grade ledger in Excel.
- Report card settings per school: which sections appear (co-curricular, extracurricular, attendance, homeroom notes, parent signature), optional criteria and grade columns, A4 or F4 paper, and the signing place.
- Extracurricular activities with advisors, members per semester and grades on the report card.
- Homeroom teachers review each student's report card and add notes.
- Report cards generated automatically and exported to **PDF**.
- Dashboard list of students who need attention: grades below the subject's criteria or many unexcused absences.

**Students**
- Students view their profile and report cards per semester, and can print them.

## Tech stack

- **Backend:** PHP 8.3+, Laravel 13, Eloquent ORM
- **Database:** MySQL
- **Frontend:** Blade components, **Tailwind CSS 4** + **daisyUI 5**, Lucide icons, jQuery, DataTables (server-side via `yajra/laravel-datatables`), bundled with **Vite**
- **PDF:** `barryvdh/laravel-dompdf`

## Running locally

```bash
git clone https://github.com/fasyaziyan/siakad.git
cd siakad
composer install
cp .env.example .env   # then fill in DB_DATABASE, DB_USERNAME and DB_PASSWORD
php artisan key:generate
php artisan migrate
php artisan siakad:sekolah-baru   # creates the first school and its admin account
php artisan serve
```

Then open `http://localhost:8000` and log in with the admin email and the password printed by `siakad:sekolah-baru`.

Deploying to a real server (PHP 8.3, nginx, cron, HTTPS, upgrading the 2022 version): see [docs/deploy.md](docs/deploy.md).

## Frontend assets

JavaScript and CSS live in `resources/js` and `resources/css` and are bundled by Vite into `public/build`. The built files are committed, so the server only needs PHP; Node is needed only when you change the assets:

```bash
npm ci
npm run build   # or `npm run dev` while working on the assets
```

Commit `public/build` together with the change. CI fails if `public/build` doesn't match a fresh build.

Tailwind only generates the classes it finds in `resources/views` and `resources/js`, so **run `npm run build` after changing a Blade view too**, not just after changing JS or CSS. Icons are CSS classes such as `icon-[lucide--users]`; write the full class name in the view (not built from a variable) so the build can find it. The theme colours (green primary, etc.) are set in `resources/css/app.css`. Shared pieces of the UI are Blade components in `resources/views/components` (`x-card`, `x-input`, `x-select`, `x-page-header`, `x-stat`, ...).

## Author

**Ziyan Al Khakim Fasya** — Fullstack Developer (Laravel, Vue.js)
[GitHub](https://github.com/fasyaziyan) · [LinkedIn](https://www.linkedin.com/in/ziyanfasya/)
