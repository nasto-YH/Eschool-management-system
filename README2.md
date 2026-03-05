## Scratch E‑School – Technical Overview

This document is an alternative GitHub README focused more on **architecture**, **folder structure**, and **how the system is organized**.  
It is meant to complement the main `README.md` you already have.

---

### 1. High‑level Architecture

- **Type**: Monolithic PHP web application (no external framework)
- **Entry points**:
  - Public landing page: `index.php`
  - Authentication: `login.php`, `logout.php`
  - Admin panel: `admin/`
  - Teacher portal: `teacher/`
  - Student portal: `student/`
  - TV / kiosk interface: `tv_login/`
- **Backend**: PHP 7.4+ with PDO (MySQL)
- **Database**: MySQL (`database.sql` and `database_grade_scales.sql`)
- **Frontend**: Bootstrap 5, Font Awesome, DataTables, SweetAlert2

Core concepts modeled in the database:

- Users & roles (`users`, `user_roles`, `user_role_assignments`)
- Academic structure (`academic_sessions`, `academic_subsessions`, `classes`, `salles`, `subjects`, `class_subjects`)
- Operational data (schedules, exams, grades, attendance, payments, tickets, chat, notifications)

---

### 2. Project Structure

```text
Scratch_Eschoo/
├─ admin/                      # Admin panel (school management)
│  ├─ api/                     # Admin-side AJAX/JSON endpoints
│  ├─ includes/                # Shared layout (header, footer, styles, scripts)
│  ├─ academic_sessions.php    # Manage academic years
│  ├─ academic_subsessions.php # Manage semesters / trimesters
│  ├─ classes.php              # Class definitions (levels / sections)
│  ├─ salles.php               # Physical classrooms
│  ├─ subjects.php             # Subjects / courses
│  ├─ schedules.php            # Class schedules
│  ├─ teachers.php             # Teacher management
│  ├─ students.php             # Student management
│  ├─ exams.php                # Exam scheduling
│  ├─ grades.php               # Grade management
│  ├─ attendance.php           # Attendance overview
│  ├─ payments.php             # Payments & fees
│  ├─ events.php               # School events
│  ├─ tickets.php              # Support ticket system
│  ├─ settings.php             # Platform settings (colors, logo, texts)
│  ├─ profile.php              # Admin profile
│  ├─ role_management.php      # Role → navigation mapping
│  └─ index.php                # Admin dashboard
│
├─ student/                    # Student portal
│  ├─ includes/                # Student layout (header/footer)
│  ├─ pages/                   # Student pages rendered inside layout
│  │  ├─ dashboard.php
│  │  ├─ schedule.php
│  │  ├─ exams.php
│  │  ├─ grades.php
│  │  ├─ courses.php
│  │  ├─ attendance.php
│  │  ├─ payments.php
│  │  ├─ events.php
│  │  ├─ profile.php
│  │  └─ chat.php
│  └─ index.php                # Router that loads the right page
│
├─ teacher/                    # Teacher portal
│  ├─ api/                     # Teacher-side JSON/AJAX endpoints
│  ├─ includes/                # Teacher layout (header/footer)
│  ├─ js/                      # Teacher-specific JavaScript (chat, chapters, courses)
│  ├─ attendance.php
│  ├─ attendance_history.php
│  ├─ classes.php / class_details.php
│  ├─ courses.php / view_material.php
│  ├─ exams.php
│  ├─ grades.php
│  ├─ schedule.php             # Current schedule view
│  ├─ tickets.php / ticket_view.php
│  ├─ parent_chat.php          # Chat with parents
│  ├─ profile.php
│  └─ index.php                # Teacher dashboard (summary cards, stats)
│
├─ tv_login/                   # TV / kiosk attendance & login flows
│  ├─ api/                     # REST‑style endpoints used by TV clients
│  ├─ login.php                # TV login UI
│  ├─ check_token.php          # Token validation
│  ├─ serve_material.php       # Material streaming / download
│  └─ README.md                # TV login documentation
│
├─ assets/                     # Static assets (CSS, JS, images)
│  ├─ images/                  # Logos and branding
│  └─ .htaccess                # Protection / caching rules (if any)
│
├─ uploads/                    # User‑uploaded files (not for production Git)
│  ├─ chat_files/              # Attachments from chat
│  └─ course_materials/        # Uploaded course material (by year/month)
│
├─ config/
│  └─ database.php             # PDO connection + helper functions
│
├─ api/                        # Global API endpoints (non‑role specific)
│  └─ ...                      # e.g. tickets, shared utilities
│
├─ logs/
│  └─ php_errors.log           # PHP error log (local dev only)
│
├─ root PHP files
│  ├─ index.php                # Public landing page (marketing + CTA to login)
│  ├─ login.php                # Login form and role routing
│  ├─ logout.php               # Destroy session and redirect
│  ├─ check_file.php           # Utility for checking uploaded files
│  ├─ serve_logo.php           # Serves/redirects school logo from DB config
│  └─ php_info.php             # PHP info (dev only; remove in production)
│
├─ database.sql                # Main schema and base data
├─ database_grade_scales.sql   # Supplemental schema for grade scales
├─ database_fixed.sql          # Alternative / fixed schema (migration snapshot)
├─ setup_database.php          # Helper script to initialize DB (local)
├─ setup_demo_users.php        # Creates demo/super admin + sample users
├─ setup_demo_data.php         # Seeds sample data (classes, etc.)
├─ README.md                   # User‑level README (features, usage)
└─ README2.md                  # This file (technical/architectural view)
```

---

### 3. Request Flow (Overview)

1. **User hits `index.php`**  
   - Landing page is rendered with platform settings from `platform_settings` (colors, logo, text).
   - Calls to `config/database.php` establish a PDO connection (`$pdo`) and helper `Database` instance.

2. **User authenticates via `login.php`**  
   - Looks up the user by `username` and loads all associated roles.
   - Verifies `password_hash` via `password_verify`.
   - Sets session values (`user_id`, `username`, `role`, `first_name`, `last_name`).
   - Logs the login in `user_logs` and updates `last_login`.
   - Redirects based on role:
     - Admin / Super Admin → `admin/`
     - Teacher → `teacher/`
     - Student / Parent → `student/`
     - Custom roles → `admin/custom_dashboard.php`

3. **Admin / Teacher / Student panels**  
   - Each panel has a **shared header/footer** inside its own `includes/` directory.
   - Layout pulls theme colors / logo / school name from `platform_settings`.
   - Page‑specific scripts & markup live in individual PHP files or `pages/` subfolders.

---

### 4. Database & Configuration

- **DB config** is in `config/database.php`:
  - Defines constants: `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, `DB_CHARSET`.
  - Creates a shared PDO instance (`$pdo`) and a light `Database` helper class.
- **Schema** comes from:
  - `database.sql` – core tables (users, roles, academic, operations, communications).
  - `database_grade_scales.sql` – grade scale tables.

> **Production note:** for a public GitHub project, real credentials should be moved to environment variables or a local, ignored config file instead of committing secrets to `config/database.php`.

---

### 5. Running the Project (Summary)

1. Clone or download the project into your web server root (e.g. `htdocs/Scratch_Eschoo`).
2. Create a MySQL database (e.g. `scratch_eschool`).
3. Import `database.sql` (and optionally `database_grade_scales.sql`).
4. Update `config/database.php` with your local DB credentials.
5. Visit:
   - `http://localhost/Scratch_Eschoo/` – public landing page
   - `http://localhost/Scratch_Eschoo/login.php` – login
   - Run `setup_demo_users.php` to create demo users if provided.

For end‑user usage details (roles, flows, troubleshooting), see the main `README.md`.  
For **code review and technical presentations**, this `README2.md` gives a quick picture of how everything is wired together.

