# SchoolSaaS — School Management Platform

Modern, multi-tenant-ready school management SaaS built with **Laravel 13**, **PostgreSQL**, **Livewire**, **Tailwind CSS**, and **Spatie Laravel Permission**.

## Quick start

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm install && npm run build
php artisan serve
```

Login URL: **http://127.0.0.1:8000/login**

### CBT Learning Portal (separate database)

The **CBT Learning Portal** is an independent module for JAMB/Post-UTME prep, mock CBT exams, student community, and study groups. It uses its **own PostgreSQL database** and **own login** — the school SMS at `/login` is unchanged.

```bash
# 1. Create PostgreSQL database (example)
# psql -U postgres -c "CREATE DATABASE cbt_learning_portal;"

# 2. Set CBT_PORTAL_DB_* in .env (see .env.example)

# 3. Migrate & seed portal database only
php artisan portal:migrate --seed
```

| URL | Purpose |
|-----|---------|
| `/learn` | Portal home (marketing) |
| `/learn/register` | Create learner account |
| `/learn/login` | Portal sign-in |
| `/learn/dashboard` | Student dashboard |
| `/learn/support` | Student Support dashboard (payments & moderation) |
| `/learn/admin` | Staff admin dashboard |
| `/learn/profile` | My profile (all users) |
| `/learn/admin/users` | Portal users CRUD (Super Admin) |
| `/learn/admin/settings` | Portal system settings (Super Admin) |

**Portal roles (Phase 2)**

| Role | Capabilities |
|------|----------------|
| **Super Admin** | Full access — all permissions including portal user management and system settings |
| **CBT Administrator** | Manage exams, subjects, questions, payments, past questions, study groups; moderate community |
| **Student Support** | Review payment transactions, moderate community, preview student view; managed by Super Admin only |
| **Student** | Pay for exams, take exams, view results, join groups, download materials, participate in community |

**Demo portal users** (after `portal:migrate --seed`):

| Email | Password | Role |
|-------|----------|------|
| `super@cbtportal.test` | `password` | Super Admin |
| `admin@cbtportal.test` | `password` | Super Admin (legacy alias) |
| `cbtadmin@cbtportal.test` | `password` | CBT Administrator |
| `support@cbtportal.test` | `password` | Student Support |
| `student@cbtportal.test` | `password` | Student |

Student Support signs in at `/learn/login` and lands on `/learn/support` (payments queue and moderation — no aggregate revenue totals on the dashboard).

**Phase 3 — CBT mock exam engine**

| URL | Purpose |
|-----|---------|
| `/learn/admin/categories` | Exam categories CRUD (JAMB, WAEC, NECO, Post-UTME, Scholarship mocks) |
| `/learn/admin/subjects` | Subject CRUD (Mathematics, English, Physics, …) |
| `/learn/admin/exams` | Mock exam packs — scheduling, duration, attempts, pass mark, anti-cheat |
| `/learn/admin/questions` | Question bank + bulk import (`.json`, `.xlsx`) |
| `/learn/mock-exams` | Student — browse and start mock exams |
| `/learn/exam/{uuid}/take` | Timed CBT session (randomized Q/options, AJAX autosave, MathJax) |
| `/learn/results` | Student — exam scores and pass/fail |

Features: countdown timer with auto-submit, instant answer save via AJAX, tab/fullscreen anti-cheat with configurable warning limit, question & option randomization per student.

**Phase 4 — Payments (Paystack & Flutterwave)**

| URL | Purpose |
|-----|---------|
| `/learn/billing` | Student — pay for category access |
| `/learn/admin/categories` | Admin — set access fee per category (e.g. JAMB Mock ₦1,000) |
| `/learn/admin/payments` | Admin — transaction log (reference, amount, student, status, gateway) |

Configure in `.env`:

```env
PAYSTACK_ENABLED=true
PAYSTACK_PUBLIC_KEY=pk_test_...
PAYSTACK_SECRET_KEY=sk_test_...
FLUTTERWAVE_ENABLED=true
FLUTTERWAVE_PUBLIC_KEY=FLWPUBK-...
FLUTTERWAVE_SECRET_KEY=FLWSECK-...
```

Portal webhooks (register in gateway dashboards):

- Paystack: `POST /learn/webhooks/paystack`
- Flutterwave: `POST /learn/webhooks/flutterwave`

Exam access is granted only when `payment.status = paid` and an active entitlement exists. Enable **Requires payment** on exam packs in `/learn/admin/exams`.

**Phase 5 — Result management**

| URL | Purpose |
|-----|---------|
| `/learn/results` | Result list — score, grade, position |
| `/learn/results/{uuid}` | Result summary — analytics, Chart.js, weak/strong areas |
| `/learn/results/{uuid}/pdf` | Download result slip (PDF + QR verification) |
| `/learn/results/verify/{uuid}` | Public QR verification page |

Auto-grading runs on exam submit. Grades: A (≥75%), B (≥65%), C (≥55%), D (≥45%), E (≥40%), F (&lt;40%). Position is ranked among all attempts for the same exam pack.

**Phase 6 — JAMB past question portal**

| URL | Purpose |
|-----|---------|
| `/learn/admin/past-questions` | Admin CRUD — year, subject, question, options, answer, explanation (+ bulk import) |
| `/learn/jamb` | Student — browse JAMB 2015–latest by year & subject |
| `/learn/jamb/practice/{uuid}` | Free practice — instant answers & explanations |
| Timed mode | Uses `/learn/exam/{uuid}/take` — 120 min JAMB simulation, scoring, ranking |

**Practice modes**

- **Free** — no timer; select an option to see the correct answer and explanation immediately
- **Timed** — full CBT timer, auto-submit, scored results with leaderboard per year/subject

**Phase 7 — Post-UTME portal**

| URL | Purpose |
|-----|---------|
| `/learn/admin/post-utme` | Admin CRUD — universities, faculties, departments, questions (+ bulk import) |
| `/learn/post-utme` | Student — filter by university, faculty, department, year & subject |
| `/learn/post-utme/practice/{uuid}` | Free practice — instant answers & explanations |
| Timed mode | Uses `/learn/exam/{uuid}/take` — 60 min simulation, scoring, ranking |

**Smart recommendations**

When filters are set, the portal suggests likely question packs based on recency, question volume, department match, your weak subjects (from past results), and packs you have not attempted yet.

**Seeded universities:** UNILAG, UNN, FUTO, LASU, UNIPORT, RSUST — each with sample faculties, departments, and 2023/2024 questions.

**Phase 8 — Community platform**

| URL | Purpose |
|-----|---------|
| `/learn/community` | Student feed — post questions, ideas, study tips, experiences |
| `/learn/community/{uuid}` | Post detail — comments, replies, like, share, report |
| `/learn/admin/community` | Admin moderation — reports, delete posts, suspend users |

**Post types:** Question · Idea · Study tip · Experience

**Social features:** Like posts & comments · Comment · Reply · Share (copy link) · Report content

**Real-time notifications** (Laravel Reverb + WebSockets):

- Likes, comments, replies, shares
- Moderation alerts for admins
- Suspension / post removal notices
- Notification bell in the portal header

Start Reverb alongside the app:

```bash
php artisan reverb:start
```

Configure in `.env`:

```env
BROADCAST_CONNECTION=reverb
REVERB_APP_ID=local
REVERB_APP_KEY=local-key
REVERB_APP_SECRET=local-secret
REVERB_HOST=localhost
REVERB_PORT=8080
REVERB_SCHEME=http
```

Run `npm run build` (or `npm run dev`) so Vite picks up `VITE_REVERB_*` variables.

**Phase 9 — Study group system**

| URL | Purpose |
|-----|---------|
| `/learn/study-groups` | Browse public groups, create a group, view my groups |
| `/learn/study-groups/{uuid}` | Group hub — members, invite, resource library |
| `/learn/study-groups/resources/{uuid}/download` | Download shared files (members only) |
| `/learn/admin/study-groups` | Admin — activate/deactivate or delete groups |

**Group features**

- Create groups (public, private, or invite-only)
- **Join** public groups · **Leave** · **Invite** members by email
- **Resource library** inside each group:
  - **Notes** — shared text study notes
  - **Files** — PDF, DOCX, PPT, images (JPG/PNG/GIF/WebP), videos (MP4/WebM/MOV)

**Seeded groups:** JAMB 2027 Aspirants, Medical Students, Engineering Group, UNILAG Aspirants — each with a welcome note.

**Phase 10 — Local device chat storage**

Group chat lives on the **Group chat** tab inside `/learn/study-groups/{uuid}`.

| Storage | Purpose |
|---------|---------|
| **IndexedDB** | Primary message store — fast retrieval, offline access, up to 5,000 messages per group (configurable) |
| **localStorage** | Draft messages, pending offline queue, read/metadata cache |

**Server stores ONLY:**

- Group metadata (name, description, visibility)
- Member list and roles
- Permissions / membership checks

**Server does NOT store chat messages.** The relay endpoint (`POST /learn/study-groups/{uuid}/chat/relay`) validates membership and broadcasts to online members via Reverb — ephemeral only, no database write.

**Features:**

- Device-local history survives page refresh
- **Offline support** — compose and queue messages; auto-relay when back online
- **Live relay** — online members receive messages via WebSocket and save locally on their device
- Clear local chat per group (device only)

Requires Reverb for live relay between online members: `php artisan reverb:start`

**Phase 11 — Admin dashboard analytics**

| URL | Purpose |
|-----|---------|
| `/learn/admin` | Staff dashboard — KPI cards and Chart.js analytics |

**Summary metrics**

- Total students
- Paid students (students with at least one paid transaction)
- Total revenue (sum of paid payments)
- Exams created
- Questions created
- Study groups created
- Community posts

**Charts** (Chart.js via portal `app.js`)

- **Daily revenue** — last 30 days
- **Monthly revenue** — last 12 months
- **Exam participation** — exam attempts per day, last 30 days

**Phase 12 — REST API (Laravel Sanctum)**

Base URL: `http://127.0.0.1:8000/api/v1`

Authentication: `Authorization: Bearer {token}` (from login or register)

```bash
# Login
curl -X POST http://127.0.0.1:8000/api/v1/auth/login \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"email":"student@cbtportal.test","password":"password","device_name":"mobile"}'

# Authenticated request
curl http://127.0.0.1:8000/api/v1/exams \
  -H "Accept: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

Run portal migration after pulling (creates `personal_access_tokens` on `cbt_portal`):

```bash
php artisan portal:migrate
```

| Prefix | Endpoints |
|--------|-----------|
| **auth** | `POST /auth/register`, `POST /auth/login`, `GET /auth/me`, `POST /auth/logout` |
| **exams** | `GET /exams`, `GET /exams/{uuid}`, `POST /exams/{uuid}/start` |
| **questions** | `GET /questions?pack_uuid=`, `GET /questions/{uuid}` (answers hidden for students) |
| **results** | `GET /results`, `GET /results/{uuid}` |
| **payments** | `GET /payments`, `GET /payments/{uuid}` |
| **community** | `GET/POST /community/posts`, `GET /community/posts/{uuid}`, `POST .../comments`, `POST .../like` |
| **groups** | `GET/POST /groups`, `GET /groups/{uuid}`, `POST .../join`, `POST .../leave` |

Responses use `{ "success": true, "data": ... }` with role-based access (same portal permissions as the web app).

**Phase 13 — Security**

| Layer | Implementation |
|-------|----------------|
| **Policies** | `PortalExamPackPolicy`, `PortalQuestionPolicy`, `PortalPaymentPolicy`, `PortalCommunityPostPolicy`, `PortalStudyGroupPolicy`, `PortalExamAttemptPolicy`, `PortalUserPolicy` |
| **Gates** | `portal.{permission}` for every `PortalPermission`; Super Admin bypass via `Gate::before` |
| **CSRF** | All `/learn/*` web routes use `web` middleware + CSRF tokens; webhooks exempt; API uses Sanctum (no CSRF) |
| **Rate limiting** | `portal-auth`, `portal-register`, `portal-api`, `portal-community`, login throttle on web |
| **SQL injection** | Eloquent query builder only; analytics uses parameterized `selectRaw` |
| **XSS** | Blade `{{ }}` escaping; `PortalSanitizer` strips HTML/scripts on community content |
| **File uploads** | `PortalFileUploadValidator` — MIME/extension allowlists, size caps for images, imports, study-group files |
| **Activity logs** | Staff actions logged to `activity_log` on `cbt_portal` — model observers + admin route middleware |

View audit log (Super Admin): `/learn/admin/activity-logs`

```bash
php artisan portal:migrate   # includes activity_log table
```

**Phase 14 — Realistic bulk seeders (factories)**

Demo accounts + core catalog (fast):

```bash
php artisan portal:migrate --seed
```

Full dataset (100+ exams, 20+ subjects, 10,000+ questions, 500+ students, 50+ groups, 1000+ posts):

```bash
php artisan portal:migrate --seed --bulk
# or after core seed:
php artisan portal:seed-bulk
```

Override counts via `.env`:

```env
PORTAL_SEED_SUBJECTS=25
PORTAL_SEED_EXAMS=120
PORTAL_SEED_QUESTIONS=10000
PORTAL_SEED_STUDENTS=500
PORTAL_SEED_GROUPS=55
PORTAL_SEED_COMMUNITY_POSTS=1000
```

Factories live in `database/factories/Portal/`. Questions are bulk-inserted in chunks for speed.

**Phase 15 — UI/UX (modern, responsive, dark mode)**

| Stack | Usage |
|-------|--------|
| **Livewire 4** | Portal pages (`app/Portal/Livewire`) |
| **Volt** | `livewire/portal/theme-toggle` — dark/light toggle |
| **Tailwind CSS v4** | `resources/css/app.css` + `portal-ui.css` |
| **Alpine.js** | Mobile sidebar, theme store, community & exam UX |
| **Heroicons** | `blade-ui-kit/blade-heroicons` via `<x-portal.icon>` & sidebar |
| **Chart.js** | Admin dashboard & result analytics (lazy-loaded) |
| **SweetAlert2** | Confirm dialogs (`wire:confirm`) + toast notifications |
| **DataTables** | Admin tables (payments, activity log, subjects, categories, exams) |

**Performance**

- Portal shell uses `resources/js/portal.js` (not the school `app.js`) — Echo/Reverb only when authenticated.
- Chart.js loads only on pages with `[data-portal-chart]`.
- Auth/marketing use slim `portal-auth.js` (no Pusher).

**Dark mode**

Toggle in the portal header (persisted as `portal-theme` in `localStorage`). Auth and exam layouts respect the same preference.

```bash
npm install && npm run build
```

---

## Default users & roles

Demo accounts are created by `AdminUserSeeder` (`php artisan db:seed --class=AdminUserSeeder`) and per-school staff backfill via `php artisan school:ensure-staff`. **All accounts below use verified emails** and can sign in immediately at **http://127.0.0.1:8000/login**.

**Default password for all users:** `password`

### Demo Academy (`demo-academy`)

| Name | Email | Role | Dashboard after login |
|------|-------|------|------------------------|
| Super Admin | `super@schoolsaas.test` | Super Admin (`super-admin`) | `/platform/dashboard` |
| School Admin | `admin@demoacademy.edu` | School Admin (`school-admin`) | `/admin/dashboard` |
| John Teacher | `teacher@demoacademy.edu` | Teacher (`teacher`) | `/teacher/dashboard` |
| Mary Parent | `parent@demoacademy.edu` | Parent (`parent`) | `/parent/dashboard` |
| Alex Student | `student@demoacademy.edu` | Student (`student`) | `/student/dashboard` |
| Jane Accountant | `accountant@demoacademy.edu` | Accountant (`accountant`) | `/accountant/dashboard` |

### Sp Demo Academy (`sp-demo-academy`)

| Name | Email | Role | Dashboard after login |
|------|-------|------|------------------------|
| School Admin | `admin@spdemoacademy.edu` | School Admin (`school-admin`) | `/admin/dashboard` |
| School Teacher | `teacher2@demoacademy.edu` | Teacher (`teacher`) | `/teacher/dashboard` |
| School Accountant | `accountant@spdemoacademy.edu` | Accountant (`accountant`) | `/accountant/dashboard` |

> Sp Demo Academy staff are created by `php artisan school:ensure-staff` when missing. Each school is isolated — staff only see their own school after login.

### Login credentials (copy-paste)

```
Super Admin (platform-wide)
  Email:    super@schoolsaas.test
  Password: password
  Role:     super-admin

── Demo Academy ──
School Admin
  Email:    admin@demoacademy.edu
  Password: password

Teacher
  Email:    teacher@demoacademy.edu
  Password: password

Parent
  Email:    parent@demoacademy.edu
  Password: password

Student
  Email:    student@demoacademy.edu
  Password: password

Accountant
  Email:    accountant@demoacademy.edu
  Password: password

── Sp Demo Academy ──
School Admin
  Email:    admin@spdemoacademy.edu
  Password: password

Teacher
  Email:    teacher2@demoacademy.edu
  Password: password

Accountant
  Email:    accountant@spdemoacademy.edu
  Password: password
```

> All default users have **verified emails** and can sign in immediately.  
> Re-seed demo users: `php artisan db:seed --class=AdminUserSeeder`  
> Backfill missing per-school admin/teacher/accountant: `php artisan school:ensure-staff` (also re-verifies existing staff emails)

### Role permissions summary

| Role | Key access |
|------|------------|
| **Super Admin** | Full platform access, all schools, all permissions |
| **School Admin** | School dashboard, users, admissions, portal settings, fees, attendance |
| **Teacher** | Teacher dashboard, view assigned students, manage attendance |
| **Parent** | Parent dashboard, view students |
| **Student** | Student dashboard |
| **Accountant** | Finance dashboard, fees, payments, expenses, salaries, reports |

---

## Finance management

**School Admin → Finance** (`/admin/finance`) · **Accountant → Finance** (`/accountant/finance`)

| Tab | Features |
|-----|----------|
| **Overview** | Collected revenue, outstanding balances, debtor count, expenses MTD |
| **Fee setup** | Fee structures (amount, class, term, frequency) |
| **Student fees** | Assign fees, invoices, debtors filter, payment reminders |
| **Payments** | Record cash/bank payments, partial payments, receipt PDFs |
| **Discounts** | Scholarships (% or fixed amount) |
| **Expenses** | School expense tracking by category |
| **Salaries** | Teacher salary payments |
| **Transaction logs** | Audit trail for finance actions |

**Parent portal → Fees** (`/parent/fees`):
- View balances, download **invoice PDF**
- **Pay online** via Paystack or Flutterwave (when configured)
- Partial payments supported

**PDF routes:** `finance.invoice`, `finance.receipt`

**Payment gateways** (`.env`):

```env
PAYSTACK_ENABLED=true
PAYSTACK_PUBLIC_KEY=pk_test_...
PAYSTACK_SECRET_KEY=sk_test_...
FLUTTERWAVE_ENABLED=true
FLUTTERWAVE_PUBLIC_KEY=FLWPUBK-...
FLUTTERWAVE_SECRET_KEY=FLWSECK-...
```

Webhooks (configure in gateway dashboards):
- Paystack: `POST /webhooks/paystack`
- Flutterwave: `POST /webhooks/flutterwave`
- Callback: `/payments/callback/{gateway}`

Seed demo finance data: `php artisan db:seed --class=FinanceSeeder`

---

## Smart Timetable

**Admin → Academic Menu → Timetable Builder** (`/admin/timetable`)

| Feature | Description |
|---------|-------------|
| **Automatic scheduling** | Distributes subjects across the week using `weekly_periods` per subject |
| **Clash prevention** | No double-booking of teachers, classrooms, or class slots |
| **Teacher availability** | Mark unavailable periods; generator & drag-drop respect them |
| **Classroom allocation** | Assigns from registered classrooms pool |
| **Export PDF** | Landscape PDF per class arm |
| **Drag-and-drop** | Move lessons between cells with live clash validation |

**Student:** `/student/timetable` · **Teacher:** `/teacher/timetable`

```bash
php artisan db:seed --class=TimetableSeeder
```

Set **weekly periods** per subject on the section’s subject assignments (Academic Management → Assignments), then run **Smart generate**.

---

## Hostel Management

**Admin → Hostel → Hostel Management** (`/admin/hostel`)

| Feature | Description |
|---------|-------------|
| **Hostels** | Register boys/girls/mixed hostel buildings with warden details |
| **Room management** | Rooms per hostel with type, floor, and bed capacity |
| **Bed assignment** | Beds auto-created per room; mark available or maintenance |
| **Hostel allocation** | Assign, edit, vacate, or delete student bed allocations |
| **Overview** | Occupancy stats: total/available/occupied beds, allocated students |

Permissions: `hostel.view`, `hostel.manage` (school admin).

```bash
php artisan migrate
php artisan db:seed --class=RolePermissionSeeder
php artisan db:seed --class=HostelSeeder
```

---

## CBT & E-Learning

**Admin / Teacher → CBT & E-Learning** (`/admin/learning` or `/teacher/learning`)

| Feature | Description |
|---------|-------------|
| **Question banks** | MCQ, True/False, short answer; marks per question |
| **Online exams** | Timed tests, scheduled start/end, auto-grading |
| **Randomized questions** | Per-student question & option shuffle |
| **Anti-cheat** | Tab-switch detection, max switches, auto-flag & submit |
| **Study materials** | Documents, video lessons (URL), external links |
| **Assignments** | E-learning submissions with text answers |
| **Quiz analytics** | Avg/highest/lowest scores, pass count, flagged attempts |

**Student → Dashboard** (`/student/dashboard`): class info, attendance summary, academic performance, today’s timetable, and quick links.

**Student → Homework** (`/student/homework`): view teacher assignments and submit written answers.

**Student → E-Learning** (`/student/learning`):
- Start timed CBT exams (sidebar: **E-Learning**)
- View materials & video lessons
- Submit assignments

For an exam to appear for a student, all of the following must be true:
1. **Published** is checked when the exam is saved (draft exams are hidden)
2. **Class arm** on the exam matches the student’s current section
3. **Schedule** is open (now is after start time and before end time, or those fields are left empty)
4. Exam was created for the **same school** as the student (super admins: use the **school switcher** in the top bar before creating exams)

Permissions: `cbt.view`, `cbt.manage` (admin/teacher), `cbt.take` (student)

```bash
php artisan db:seed --class=RolePermissionSeeder
php artisan db:seed --class=CbtSeeder
```

**Content “missing” in the UI?** All CBT items are scoped to the **active school**. Super admins must pick **Demo Academy** in the top-bar school switcher. If banks/materials were created under another school (e.g. Sp Demo Academy), merge them into Demo Academy:

```bash
php artisan school:consolidate-demo-content
```

Demo exam: **Mid-Term CBT — Science** (after seed, login as `student@demoacademy.edu`).

---

## Teacher management (admin CRUD)

**Admin → Teachers** (`/admin/teachers`):

| Action | Route |
|--------|-------|
| List & search | `/admin/teachers` |
| Create | `/admin/teachers/create` — creates login + teacher profile |
| Edit | `/admin/teachers/{uuid}/edit` — account, professional details, **assign subjects & class arms** |
| Delete | List → Delete — removes teacher record, clears class/subject assignments, soft-deletes user |

On the **edit teacher** screen you can:
- Add **subject assignments** (class arm + subject per row)
- Set **class teacher** arms (checkboxes — teaches all subjects in that arm)

You can also bulk-assign per arm in **Academic Management → Assignments**.

Permissions: `teachers.view`, `teachers.create`, `teachers.edit`, `teachers.delete` (school admin).

After adding permissions, run: `php artisan db:seed --class=RolePermissionSeeder`

---

## Student management

**Admin → Students** (`/admin/students`) — full student lifecycle:

| Feature | Location |
|---------|----------|
| List, search, filters | Students index |
| Add / edit student | Create form + profile tabs |
| Public registration toggle | **Portal Settings** → **Enable Student Registration** |
| Approve/reject public registrations | Students list (pending) or profile |
| Bulk approve, reject, mark under review | Admissions index (select applications) |
| Passport photo, documents | Edit form + profile → Documents |
| Medical info, emergency contacts | Profile tabs |
| Parent linking | Edit form + profile → Parents |
| Class / section allocation | Edit form |
| Promote, transfer, suspend, graduate, archive, delete | Profile → Academic / Actions + list quick actions (delete: admin only) |
| Teacher student list | **Teacher → Students** — only arms/classes assigned via class teacher or subject teacher |
| Bulk CSV import / export | Students index |
| Bulk suspend, graduate, delete | Students index (admin, select rows) |
| ID card (printable) | Profile or list → ID Card |
| Admission → student | **Admissions** → Approve & enroll |

Public registration: `/school/demo-academy/register` (blocked when registration is OFF).

---

## Online admission management

**Portal on/off:** **Admin → Portal Settings** → **Enable Admission Portal**. When disabled, `/school/{slug}/admission` returns 403. Tracking (`/admission/track`) stays available.

**Public portal:** `/school/demo-academy/admission` — 5-step application (class, applicant, guardian, documents, review).

**Track status:** `/school/demo-academy/admission/track` — application number + email.

**Admin:**

| Feature | Location |
|---------|----------|
| Application list | **Admissions** |
| Review, workflow, comments, exam score | Admissions → **Review** |
| Quotas, deadlines, portal copy | **Admission Settings** |
| PDF offer letter | Review (approved) → Download letter |
| Approve → enroll student | Review → status **Approved** |

Workflow statuses: Submitted → Under Review → Exam Scheduled → Interview Scheduled → Waitlisted → Approved / Rejected.

Email notifications on submit and status change. Class quotas and deadlines enforced on submit.

---

## Academic management

**Admin → Academic Menu → Academic Management** (`/admin/academic`)

| Tab | Features |
|-----|----------|
| Classes | CRUD, search, bulk delete (fixed levels e.g. Basic 1–9, SS1–SS3; not tied to academic year) |
| Arms / Sections | CRUD, class teacher, room, filters by class |
| Subjects | CRUD, linked to one or more **classes** (checkboxes), department/class filters, search |
| Departments | CRUD, active/inactive filter |
| Academic Years | CRUD, current year flag |
| Day Sessions | Morning/afternoon shifts (start/end time) |
| Terms / Semesters | CRUD per academic year |
| Assignments | Subject-to-section + teacher per subject |
| Timetable | Auto-generate weekly grid from assignments |

Permissions: `academic.view`, `academic.manage` (school admin). Teachers get read-only `academic.view`.

---

## Result management

**Admin → Results Menu** (`/admin/results`) or **Teacher → Results** (`/teacher/results`).

### Core features

| Feature | Route / UI |
|--------|------------|
| CA score entry | Score grid — CA column per subject |
| Exam score entry | Score grid — Exam column per subject |
| Automatic grading | Totals, letter grades from **School Settings → Grading** |
| GPA calculation | Per-student summary (`result_summaries.gpa`) |
| Position / ranking | Class position from average (ties share rank) |
| Broadsheet | `/results/{batch}/broadsheet` — full class matrix + print |
| Result approval workflow | Draft → Submitted → Approved → Published |
| Teacher submission | **Submit for approval** on score entry |
| Principal approval | Review page — approval toggle (`results.approve`) |
| Result comments | Teacher/principal comments per student + workflow log |
| PDF result printing | Per-student report card (`/results/{batch}/{student}/report.pdf`) |

### Parent & student

| Feature | Route |
|--------|-------|
| Parent result access | `/parent/results` — published sheets only; child picker when multiple children share a class |
| Student result checker | `/student/results` — own published results |

### Advanced

| Feature | Description |
|--------|-------------|
| Result locking | Lock approved sheets; publish clears lock |
| Result publishing | `is_published` controls parent/student visibility |
| Result analytics | `/results/{batch}/analytics` — class stats |
| Subject performance charts | Grade distribution (doughnut) + subject averages (bar, Chart.js) |

### UI

| Feature | Description |
|--------|-------------|
| Spreadsheet-like score entry | Sticky student column, horizontal scroll, CA/Exam pairs |
| Auto-save on blur | Each cell saves and recalculates grades/GPA/rank |
| Fast loading | Paginated index; grid loads one section per sheet |
| Responsive tables | `overflow-x-auto`, compact cells on mobile |

### Workflow & permissions

Create a result sheet per **section + term**. **Teachers** only see sheets for assigned sections; **subject teachers** enter scores for their subjects; **class teachers** see all subjects for the arm. Teachers submit; principals approve (`results.approve`, optional **lock**); admins **publish** for portals. **Review**: Principal approval toggle, Publish / Revoke publish, Lock when published. **Index** bulk actions: publish, lock, unlock, approve, return to draft.

Permissions: `results.view`, `results.enter`, `results.manage`, `results.approve`.

---

## Attendance management

**Admin → Attendance Management** (`/admin/attendance`)

| Feature | Description |
|---------|-------------|
| **Student attendance** | Daily roll call by class arm (present, absent, late, excused) |
| **Teacher attendance** | Staff check-in log per day |
| **QR code attendance** | Generate session QR; students scan and enter admission number |
| **Attendance reports** | Date-range log, per-class summary, CSV export |
| **Parent alerts** | Database notifications when absent/late (configurable) |
| **Attendance analytics** | Overall rate, by method/status, chronic absentees |
| **Biometric-ready** | Register devices + REST punch API for hardware integration |

**Teacher:** `/teacher/attendance` — manual marking + QR session for assigned classes.

**Public QR scan:** `/attendance/scan/{token}` (no login).

**Biometric API:** `POST /api/attendance/biometric/punch` with header `X-Attendance-Device-Secret` and JSON body (`device_uid`, `identifier`, `person_type`, optional `status`).

```bash
php artisan db:seed --class=AttendanceSeeder
```

Permissions: `attendance.view`, `attendance.manage` (admin/teacher); parents have `attendance.view` on portal.

---

## Communications & notifications

**Admin → Communications** (`/admin/communications`)

| Feature | Description |
|---------|-------------|
| **In-app notifications** | Always on — bell in top bar, unread badge, dropdown preview, full notifications page per role |
| **Email notifications** | Mail channel on campaigns & alerts |
| **SMS notifications** | Twilio or Termii via `SmsGatewayService` |
| **Broadcast messaging** | School-wide campaigns to chosen audiences |
| **PTA announcements** | Dedicated PTA message type |
| **Event notifications** | Events with date, time & location in email/SMS |
| **Delivery logs** | Per-user/channel status (sent, failed, skipped) |
| **WhatsApp-ready** | `WhatsAppGatewayInterface` + log or HTTP driver |

**Audiences:** all parents, all teachers, all students, everyone, or parents in one class arm.

```bash
php artisan db:seed --class=RolePermissionSeeder
php artisan db:seed --class=CommunicationSeeder
```

**SMS (.env):** set `TERMII_ENABLED=true` + `TERMII_API_KEY`, or `TWILIO_ENABLED=true` + Twilio credentials. Enable SMS in **Communications → Settings**.

**WhatsApp:** set `WHATSAPP_ENABLED=true` and Cloud API URL/token when ready; until then uses log driver.

**In-app:** Bell icon in the header (all logged-in users). Pages: `/admin/notifications`, `/parent/notifications`, `/teacher/notifications`, `/student/notifications`.

Permissions: `communications.view`, `communications.manage` (admin); parents/teachers/students receive in-app + optional email/SMS/WhatsApp.

---

## Parent portal

**Login:** `parent@demoacademy.edu` / `password` → `/parent/dashboard`

| Feature | Route | Description |
|--------|-------|-------------|
| Dashboard | `/parent/dashboard` | Overview cards, child performance, quick links |
| Attendance | `/parent/attendance` | Monthly/yearly attendance by child |
| Results | `/parent/results` | Published report cards + PDF download |
| Fees | `/parent/fees` | Invoices, paid amounts, balances |
| Homework | `/parent/homework` | Class assignments and due dates |
| Notifications | `/parent/notifications` | School alerts including attendance (absent/late) |

**Multi-child:** Use the child picker (All children / per child) on each page; selection persists in session.

**Demo data:** `ParentPortalSeeder` (run with `php artisan db:seed --class=ParentPortalSeeder`).

Permissions: `students.view`, `results.view`, `attendance.view`, `fees.view`.

---

## Teacher portal

**Login:** `teacher@demoacademy.edu` / `password` → `/teacher/dashboard`

| Feature | Route | Description |
|--------|-------|-------------|
| Dashboard | `/teacher/dashboard` | Stats, assigned subjects/classes, today's schedule |
| Attendance | `/teacher/attendance` | Manual roll call + QR check-in for assigned arms |
| Results | `/teacher/results` | Enter scores and submit result sheets |
| Assignments | `/teacher/homework` | Create/edit homework; view submissions, auto-save scores, export CSV |
| Timetable | `/teacher/timetable` | Weekly teaching grid |
| Students | `/teacher/students` | Students in assigned sections only |
| Notifications | `/teacher/notifications` | School alerts |
| My Profile | `/teacher/profile` | Account + professional details |

**Demo data:** Run after migrations and user seeders:

```bash
php artisan db:seed --class=TeacherPortalSeeder
```

You should see step-by-step messages (school, teacher link, class arm). Works with any school slug (`demo-academy` or `sp-demo-academy`) and uses the first available class arm if Section A is missing.

Permissions: `students.view`, `academic.view`, `results.view`, `results.enter`, `attendance.view`, `attendance.manage`.

---

## Landing page SEO

The public home page (`/`) uses the **Landing Page** tab under **Admin → School Settings** (`/admin/school-settings`):

- **Page title** — browser tab title
- **Meta description** — search engine / social preview text

By default, Demo Academy (`demo-academy`) powers `/`. Override with `LANDING_SCHOOL_SLUG=demo-academy` in `.env`, or preview another school at `/?school=your-slug`.

---

## Multi-tenant SaaS

SchoolSaaS runs as **single-database multi-tenancy** (`school_id` + `SchoolScope`) with optional **dedicated database** readiness per tenant.

### Architecture

| Layer | Description |
|--------|-------------|
| **Central admin** | `/platform/*` — super-admin only: schools, plans, platform billing |
| **Tenant admin** | `/admin/*` — school operations for school-admin (and super-admin with school context) |
| **Isolation** | `BelongsToSchool` trait + `SetCurrentSchool` middleware |
| **Subscriptions** | `subscription_plans`, `subscriptions`, trial & usage limits |
| **Billing** | `platform_invoices` — SaaS invoices (separate from parent fee Paystack/Flutterwave) |

### URLs

| URL | Role |
|-----|------|
| `/platform/dashboard` | Super Admin — platform overview |
| `/platform/schools` | Super Admin — tenant list & suspend |
| `/platform/plans` | Super Admin — create/edit plans (title, currency, prices, limits) |
| `/platform/billing` | Super Admin — SaaS invoices across tenants |
| `/admin/billing` | School Admin: usage + upgrade request · Super Admin (school switcher): activate plan |
| `/start-trial` | Public — self-serve tenant onboarding |

### Roles

- **Super admin** — full plan setup (`billing.manage`), assign plans to schools, platform billing.
- **School admin** — read-only plan catalog (`billing.view`), select a plan and submit an upgrade request (pending invoice).

### Plans (seeded)

| Code | Students | Teachers | Price/mo |
|------|----------|----------|----------|
| `trial` | 50 | 5 | Free (14 days) |
| `starter` | 200 | 20 | $49 |
| `professional` | 1000 | 80 | $149 |
| `enterprise` | Unlimited | Unlimited | $399 (+ dedicated DB) |

### Setup

```bash
php artisan migrate
php artisan db:seed --class=SaaSPlanSeeder
```

### Config (`.env`)

```env
SAAS_DEFAULT_PLAN=trial
SAAS_TRIAL_DAYS=14
SAAS_CURRENCY=USD
```

### Dedicated databases

Set a school to **Dedicated** in **Platform → Schools → Manage**. `TenantDatabaseManager` registers a per-tenant connection template — wire `provisionDedicatedDatabase()` to your DB automation (CREATE DATABASE + tenant migrations).

---

## Stack

- Laravel 13 · PHP 8.3+
- PostgreSQL
- Livewire 4 · Alpine.js · Tailwind CSS 4
- Spatie Laravel Permission · Spatie Activity Log
- Database sessions, cache & queues

## Environment

Set PostgreSQL in `.env`:

```env
DB_CONNECTION=pgsql
DB_DATABASE=schooldb
```

## License

MIT
