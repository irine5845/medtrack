# MedTrack — Patient Management Platform for Clinics

A comprehensive web-based patient management system for clinics and small healthcare
facilities: patient registration, appointment scheduling, electronic medical records (EMR),
billing & payments, staff management, and a role-based dashboard.

Built with **PHP 8 + MySQL/MariaDB + Bootstrap 5**, matching the classic XAMPP/LAMP stack.

## Features

- **Patient Registration & Management** — unique patient IDs, demographics, insurance,
  emergency contacts, searchable directory, full patient profile/history view.
- **Appointment Scheduling** — calendar-style day view, automatic double-booking
  conflict detection (client-side live check + server-side enforcement), status tracking
  (scheduled / confirmed / completed / cancelled / no-show).
- **Electronic Medical Records** — consultation notes, diagnoses, vital signs,
  prescriptions, lab/imaging results, full visit history per patient.
- **Billing & Payments** — itemized invoices, discounts/tax, partial payments,
  outstanding balance tracking, printable receipts, revenue dashboard.
- **Doctor & Staff Management** — admin-only staff directory with role assignment
  (Admin / Doctor / Receptionist) and departments.
- **Dashboard & Reporting** — today's appointments, revenue summaries, doctor workload,
  visit trends, appointments-by-status (role-aware widgets).
- **Secure Authentication** — bcrypt password hashing, session timeout, CSRF protection
  on every form, role-based access control on every page, audit log of key actions.

## Requirements

- PHP 8.1+ with the `pdo_mysql` extension
- MySQL 5.7+ / MariaDB 10.4+
- Apache (or any server) with `mod_rewrite` — this ships as a plain PHP app, no framework
  or Composer dependencies required

## Setup (XAMPP / LAMP)

1. Copy the `medtrack/` folder into your web root (e.g. `htdocs/medtrack` for XAMPP).
2. Create the database and seed data:
   ```bash
   mysql -u root -p < database/schema.sql
   ```
   This creates the `medtrack` database, all tables, and three demo accounts
   (password for all: `Passw0rd!`):
   - `admin@medtrack.local` — Administrator
   - `doctor@medtrack.local` — Doctor
   - `reception@medtrack.local` — Receptionist
3. Edit `config/db.php` (or set environment variables) with your database credentials:
   - `MEDTRACK_DB_HOST` (default `localhost`)
   - `MEDTRACK_DB_NAME` (default `medtrack`)
   - `MEDTRACK_DB_USER` (default `root`)
   - `MEDTRACK_DB_PASS` (default empty)
4. Visit `http://localhost/medtrack/` in your browser and sign in with one of the demo
   accounts above.
5. **Change the demo passwords** (or delete/replace the seed users) before using this in
   a real clinic — see Security notes below.

## Project Structure

```
medtrack/
├── api/                  AJAX endpoints (appointment conflict check)
├── assets/                css/js
├── config/                 db.php, config.php (app bootstrap)
├── database/               schema.sql (tables + seed data)
├── includes/               auth.php, functions.php, header.php, footer.php
├── pages/
│   ├── auth/                login.php, logout.php
│   ├── dashboard/            index.php, reports.php
│   ├── patients/              index / create / edit / view
│   ├── appointments/           index / create / edit
│   ├── emr/                     index / create / view
│   ├── billing/                  index / create / view (+ payment recording)
│   └── staff/                     index / create / edit
└── index.php               entry point
```

## Roles & Permissions

| Area                | Admin | Doctor | Receptionist |
|---------------------|:-----:|:------:|:------------:|
| Dashboard           | ✅    | ✅     | ✅           |
| Patients            | ✅    | View   | ✅           |
| Appointments        | ✅    | ✅     | ✅           |
| Medical Records     | ✅    | ✅     | —            |
| Billing             | ✅    | View   | ✅           |
| Staff Management    | ✅    | —      | —            |
| Reports             | ✅    | —      | —            |

## Security Notes

- Passwords are hashed with PHP's `password_hash()` (bcrypt).
- All forms are protected with CSRF tokens.
- All database queries use prepared statements (PDO) — no raw string interpolation.
- Sessions expire after 30 minutes of inactivity (`SESSION_TIMEOUT` in `config/config.php`).
- Key actions (logins, patient registration, record creation, payments) are written to
  the `audit_log` table.
- For production: serve over HTTPS, set stronger DB credentials, and rotate the demo
  account passwords immediately.

## Future Enhancements (from the original brief)

Patient self-service portal, SMS/email reminders, e-prescription and LIS integrations,
pharmacy/inventory module, insurance claims processing, telemedicine, native mobile apps,
and multi-clinic support are natural next steps on top of this foundation.
