# Al Noor School — نظام إدارة مدرسة (School Management System)

> تطبيق ويب متكامل لإدارة مدرسة واحدة (Single-School) — مبني وفق تصميم
> «نظام إدارة مدرسة» (Laravel 13 + React 18 + Inertia + TypeScript).
> نظام قابل للتوسعة لاحقًا إلى SaaS متعدد المدارس (Multi-Tenant).
>
> A complete single-school management system built to the attached design
> document: students, guardians, classes, attendance, grades & report cards,
> fees & online payments (mada / Apple Pay / cards), messaging, notifications,
> exams, quizzes, course materials — with RBAC, 2FA, encrypted national IDs,
> PDPL controls and a full audit trail.

---

## 1. نظرة عامة (Overview)

The system covers the full school operations loop for a small team:

| Area | What it does |
|---|---|
| **Students & Guardians** | Enrollment, student records, guardian (parent) linking, transfer/status lifecycle, national-ID handling |
| **Academic setup** | Academic years & semesters, classes, subjects, class–subject–teacher assignments, timetables |
| **Attendance** | Per-class registers (whole-day or per timetable period), bulk save, per-student summaries and rates for students/parents |
| **Grades & exams** | Grade books per course, exams with results & reminders, printed report cards (mPDF) |
| **Finance** | Fee plans, invoices, offline & online payments, invoice PDFs, ledger export |
| **Communication** | Staff messaging (channels + direct), announcements, in-app notification bell, SMS parent alerts (Unifonic/Taqnyat) with a delivery log, public-site contact leads |
| **Learning** | Course materials library, quizzes with attempts and auto/teacher grading |
| **Public site** | Fully bilingual marketing site (EN / عربي, RTL), enrollment leads, theme & content manager |
| **Compliance** | Role-based access, 2FA, encrypted national IDs, PDPL toggle + stored-ID banner, server-side audit log |

---

## 2. المعمارية (Architecture)

**Modular monolith** — exactly what the design document recommends over
microservices for a single school: one Laravel app, one deployable, modules
split by feature (auth/RBAC, students, academic, finance, communication,
learning). Any module can be extracted into a service later if a multi-tenant
SaaS is pursued.

```
Browser (React SPA via Inertia)
        │ HTTPS, session auth (Laravel web)
        ▼
Laravel 13 (PHP 8.3) — Modular monolith
  ├─ Auth & RBAC (Spatie Permission)   ├─ Students / Guardians
  ├─ Academic (years, classes, subjects, timetable, attendance, grades, exams)
  ├─ Finance (fees, invoices, payments, gateways, webhooks)
  ├─ Communication (messages, announcements, notifications)
  └─ Learning (materials, quizzes) · Public site (bilingual) · Compliance
        │
        ▼
MySQL (prod) · SQLite (tests) · Queue (mail / notifications) · mPDF (PDFs)
```

The app is **Inertia**, not a separate REST API: pages and mutations go
through normal web routes with Form Requests and server-side validation,
which keeps the security model (session + CSRF + policies) simple. Gateway
webhooks are deliberately public routes with their own signature/secret
verification (see §5).

---

## 3. التقنيات (Tech Stack)

| Layer | In use |
|---|---|
| Backend | PHP 8.3 · Laravel 13 |
| Frontend | React 18 + TypeScript + Vite 8 + Tailwind CSS 3 + Inertia 2 |
| Database | MySQL 8 (default in `.env.example`) · SQLite for tests |
| Auth / RBAC | Laravel session auth + Sanctum · `spatie/laravel-permission` |
| 2FA | `pragmarx/google2fa` + QR codes (`bacon/bacon-qr-code`) |
| PDF | `mpdf/mpdf` (invoices, attendance, grades, report cards, audit log) |
| Routing (front) | `tightenco/ziggy` typed route helper |
| Payments | PayTabs · Moyasar · Stripe (server-to-server + webhooks) |
| Notifications | In-app database notifications + bell · SMS via Unifonic/Taqnyat (log provider by default, delivery log in `sms_deliveries`) · automatic parent alerts |
| Quality | PHPUnit feature/unit suite · Laravel Pint · TypeScript/Vite production build · GitHub Actions |

---

## 4. الأدوار والصلاحيات (Roles & Permissions)

Roles (`database/seeders/PermissionSeeder.php`), granted via Spatie:

| Role | Scope |
|---|---|
| **admin** (Super Admin) | Everything, including users, theme, gateway, privacy, releases, audit log |
| **accountant** | Finance view, exports, messaging |
| **teacher** | Their classes only: attendance, grades, materials, quizzes, exams, timetable, messaging |
| **student** | Own grades/attendance/timetable/exams, pay invoices, view materials, take quizzes |
| **parent** | Linked children's grades/attendance/timetable/exams, pay invoices, messaging |

Policies and per-role queries enforce entity-level scoping (a teacher only
sees classes they teach; a student only sees their own records).

---

## 5. الأمان والامتثال (Security & Compliance)

- **Encrypted national IDs** — students' and guardians' `national_id` use
  Laravel castable encryption, with a migration that backfilled existing rows.
- **PDPL controls** — an admin Privacy screen toggles national-ID collection
  (server-side enforcement in the form requests: create stores NULL, update
  preserves), plus a dashboard banner showing how many IDs are stored.
- **Audit trail** — every create/update/delete on students, grades and
  invoices (plus invoice-paid events) is recorded server-side with the actor,
  IP and before/after values (national IDs redacted). Browsable, filterable
  (event / type / date range / search) and exportable as CSV or PDF.
- **2FA (TOTP)** — optional for admin and accountant accounts.
- **Payment webhooks** — PayTabs IPN verifies a raw-body **HMAC-SHA256**
  signature (server key); the Moyasar webhook verifies the in-body
  `secret_token` constant-time (Moyasar's documented scheme). Both settle
  idempotently, only for the exact invoice/amount they were created for, and
  every hit is recorded in the Gateway screen's **Webhook deliveries** panel.
- **Rate limiting & validation** — Form Requests everywhere; Laravel's
  throttle on auth.

---

## 6. الدفع الإلكتروني (Online Payments)

- **Moyasar** — credit/debit cards (mada, Visa, Mastercard, Amex) on the
  hosted invoice page. Configurable region-independent; secret key + webhook
  secret encrypted at rest.
- **PayTabs** — **Apple Pay** (plus mada/cards) with a **configurable
  region** (KSA, UAE, Egypt, Global, and more) so one gateway serves multiple
  accounts.
- **Stripe** — Checkout, available as an alternative.
- **Method routing** — when multiple providers are configured, the payer
  chooses "Pay by card" (Moyasar) or "Apple Pay" (PayTabs); the recorded
  `payment_method` drives return-flow confirmation.
- **Browser-closed payments** — server-to-server webhooks (PayTabs IPN +
  Moyasar webhook) settle invoices even when the payer never returns.

---

## 7. اللغتان (Arabic / English)

- The **public site** is fully bilingual: EN / عربي switcher, dynamic
  `dir="rtl"` + fonts, every marketing field stored in both languages and
  edited from the dashboard.
- **Cinematic design system** (see `resources/css/tokens/`, `resources/js/Components/ui/`
  and the tokens layer in `resources/css/app.css`): a warm-black stage with a
  warm-gold "Noor" accent, Manrope + IBM Plex Sans Arabic on one font stack,
  a viewport-locked `--u/--h` unit engine, a sticky pill navbar that pins
  to the top of the viewport without pushing the hero, pill CTAs, and shared
  primitives (`Pill`, `GhostLink`, `BrandMark`, `NavHeader`,
  `VideoPlate`, `DataCard`, `EntranceAnim`, `LocaleSwitcher`). RTL is handled
  at the primitive level with logical properties and `rtl:` variants so every
  page mirrors without per-page flips.
- The **dashboard shell** follows the same design system: a 240u sidebar
  (icon-only rail on tablet), a 64u top bar, warm-black canvas, Manrope
  headings, and DataCard KPI surfaces with hairline borders and functional
  tones (`--ok`/`--warn`/`--danger`).  Every role home inherits it: the admin
  gets KPI cards plus audit/webhook panels, the teacher a live “Today’s
  classes” strip from the timetable, student/parent per-child DataCards with
  an upcoming-exams list, and the accountant the finance KPI row. The auth
  pages (§7.2) use the same shell: BrandMark + wordmark on the warm stage,
  centered glass card, and white-pill CTAs.
- The **admin UI** is English; Arabic-facing documents (invoices, report
  cards) render Arabic correctly through mPDF's OTL support.
- **Hijri calendar** (Umm al-Qura) shows alongside Gregorian dates on the
  dashboard, the invoice document (web + PDF) and attendance screens,
  computed server-side through PHP intl (`App\Support\Hijri`).

---

## 8. الإشعارات والتواصل (Notifications & Communication)

- In-app notification center with a live bell count for finance alerts,
  enrollment changes, new messages and broadcasts.
- Staff messaging: direct conversations and channels, with message
  notifications.
- Announcements and a public contact/lead form (lead notifications to the
  admissions team).
- **SMS delivery** via Unifonic or Taqnyat behind a provider interface
  (`config/sms.php`, `SMS_PROVIDER=log` by default so nothing is sent until
  credentials are configured); every attempt is recorded in the
  `sms_deliveries` delivery log with delivered/failed status.
- **Automatic parent alerts** — absence, grade posted, invoice issued and
  published announcements reach the parent's bell **and** their linked
  guardian phone by SMS (`App\Services\ParentAlerts`).

---

## 9. الحالة مقابل التصميم (Status vs the design doc)

**Implemented:** phases 1–5 of the roadmap (auth/RBAC, students/classes,
attendance/timetable, grades/exams/report cards, fees/payments, communication
& dashboards) plus compliance extras (2FA, PDPL, audit, webhooks).

**Implemented since:** SMS notifications (Unifonic/Taqnyat, delivery log),
automatic parent alerts (absence / grade / invoice / announcement),
per-period attendance (whole-day or per timetable period) and a Hijri
(Umm al-Qura) calendar alongside Gregorian dates, plus ZATCA-compliant
e-invoicing QR codes on invoices.

**Open gaps / optional per the design:**
1. Optional modules: **library, school transport, HR/payroll**.
2. ZATCA **Phase 2** (signed XML e-invoices for larger suppliers) — Phase 1
   QR codes are built.

**Design decisions made:** single-school (multi-tenant deferred); responsive
web only (no mobile app yet); e-payment included from the start; ZATCA
Phase 1 QR e-invoicing included; SMS defaults to a logging provider until
real Unifonic/Taqnyat credentials are configured.

---

## 10. الإعداد والتطوير (Setup & Development)

```bash
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed
npm install && npm run dev        # Vite dev server
php artisan serve                 # app at http://localhost:8000
```

Manual self-payment is disabled by default. For a local demo only, set
`PAYMENTS_ALLOW_MANUAL_SELF_SERVICE=true`; the application still rejects this
flow in production. Staff can record legitimate cash/offline payments from the
invoice ledger without enabling the demo flag.

Testing & checks:

```bash
php artisan test                  # feature/unit suite
./vendor/bin/pint --test          # code style
npx tsc --noEmit                  # TypeScript
npm run test:e2e                  # self-contained Playwright suite: builds assets, spins up a
                                  # dedicated server on :8017 with a fresh SQLite database, runs
                                  # the dark-theme / public-site / school-operations specs
                                  # (`npx playwright install chromium` once). The server is
                                  # spawned via `php -S` directly (not `artisan serve`), because
                                  # on Windows Laravel strips non-allowlisted env vars from the
                                  # serve child — the direct spawn keeps DB_CONNECTION=sqlite,
                                  # DB_DATABASE and VITE_HOT_FILE intact so the app never reads
                                  # or writes the developer's MySQL database.
```

GitHub Actions runs the formatting check, PHP suite, and production frontend
build on every push and pull request.

Demo login: `admin@school.test` / `password` (seeded).

---

## License

MIT.
