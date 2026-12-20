# Student Portal — Learning Management System (LMS)

A complete, professional university LMS built with **HTML, CSS, JavaScript, PHP (PDO) and MySQL**.
It has three role-based dashboards (Student, Teacher/Faculty, Administrator), secure authentication,
online assignment submission, attendance management, examinations & results, a student performance
tracker, a smart course-recommendation engine and a full admin panel with reports.

No frameworks and no Composer/NPM packages are needed — charts are drawn with a small built-in SVG library,
so the site works fully **offline** (only the optional Inter web-font is loaded from Google Fonts).

---

## 1. Requirements

| Item | Version |
|------|---------|
| PHP  | 8.0 or newer (extensions: `pdo_mysql`, `mbstring`, `fileinfo`, `session` — all enabled by default in XAMPP) |
| MySQL / MariaDB | MySQL 5.7+ / 8.x or MariaDB 10.4+ |
| Web server | Apache (XAMPP, WAMP, Laragon, MAMP) **or** PHP's built-in server |

---

## 2. Quick start with XAMPP (recommended)

1. **Install & start XAMPP** → start **Apache** and **MySQL** in the XAMPP Control Panel.
2. **Extract** the ZIP and copy the `student-portal` folder into XAMPP's web root:
   * Windows: `C:\xampp\htdocs\student-portal`
   * macOS/Linux: `/opt/lampp/htdocs/student-portal` (or `/Applications/XAMPP/htdocs/…`)
3. **Create the database** — open <http://localhost/phpmyadmin>
   * click **Import** → choose `student-portal/database/student_portal.sql` → **Go**.
   * (The file creates the `student_portal` database, all tables, relationships and sample data.)
4. **Check the configuration** — open `config/config.php`. With default XAMPP no change is needed
   (`root` user, empty password, host `127.0.0.1`, database `student_portal`).
   If your MySQL has a password, edit `DB_PASS`.
5. **Open the website:** <http://localhost/student-portal/>

That's it — you can sign in right away with the accounts below.

### Command-line import (alternative to phpMyAdmin)
```bash
mysql -u root -p < database/student_portal.sql
```

---

## 3. Alternative: PHP built-in server (no Apache needed)

```bash
cd student-portal
php -S localhost:8000 router.php
```
Then open <http://localhost:8000/>. (`router.php` blocks private folders, like `.htaccess` does on Apache.)
You still need MySQL running and the SQL file imported.

Visual Studio Code tip: open the `student-portal` folder, install the *PHP Server* or *PHP Intelephense*
extension, and run the command above in the integrated terminal.

---

## 4. Sample login credentials

| Role | E-mail | Password |
|------|--------|----------|
| **Administrator** | `admin@studentportal.edu` | `Admin@123` |
| **Teacher / Faculty** | `teacher@studentportal.edu` (Dr. Sarah Mitchell) | `Teacher@123` |
| **Student** | `student@studentportal.edu` (Alex Johnson) | `Student@123` |

More sample accounts (same passwords per role):

* Teachers: `james.carter@`, `priya.sharma@`, `olivia.bennett@`, `michael.chen@`, `emily.watson@` `studentportal.edu` → `Teacher@123`
* Students: `emma.davis@`, `liam.wilson@`, `sophia.martinez@`, `noah.brown@`, `olivia.taylor@`, `ethan.anderson@`, `ava.thomas@`, `mason.lee@`, `isabella.garcia@` `studentportal.edu` → `Student@123`

Use the **role tabs** (Student / Faculty / Admin) on the sign-in page. New students and faculty can also
register themselves from **Register** on the home page (admin accounts are created by an administrator).

> Before going live: delete the demo accounts (or change their passwords) and set `SHOW_DEMO_HINTS` to `false`
> in `config/config.php`.

---

## 5. Feature overview

### Public website
Modern home page (hero, university introduction, portal login choices, quick-access services, programs,
featured courses, announcements, important dates), public course catalogue with search, professional footer.

### Authentication & security
* Student / Faculty registration, Student / Faculty / Admin login, logout
* `password_hash()` / `password_verify()` (bcrypt), password-strength rules, automatic re-hash
* Forgot-password with one-time, expiring, hashed reset tokens (see "Password reset e-mails" below)
* **Role-based access control** on every page, session fixation protection, idle session timeout
* CSRF tokens on every form, prepared statements (PDO) everywhere, output escaping, login throttling
  (5 failed attempts → 15 min lock), secure file uploads (extension + MIME checks, random file names,
  files stored outside direct web access and served by `download.php` after a permission check)
* Activity log of important actions (viewable by the administrator)

### Student dashboard
Profile & photo, enrolled courses (enrol / drop), course pages, study materials (view/download PDFs),
assignments with deadlines and **online file submission**, grades & teacher feedback, **attendance** history
with automatic percentage, exam schedule, results & GPA transcript (printable), announcements,
notifications, semester & degree progress, **Performance Tracker** (course-wise grades, GPA trend,
attendance, assignment completion charts) and **Smart Course Recommendations**.

### Teacher / Faculty dashboard
Profile, create/edit/archive courses, upload lecture notes & materials, create assignments with deadlines and
attachments, view enrolled students (with attendance / assignment / exam stats), review & **grade submissions with
feedback**, **mark attendance** per course and date, schedule exams, **upload results** (manual grid or CSV import,
grades calculated automatically), publish course announcements, message students, notifications.

### Administrator panel
Dashboard with live charts, manage **students, teachers, user accounts** (activate / deactivate / approve /
reset password), **departments, courses & subjects, semesters, enrolments, assignments, attendance records,
examinations, results, announcements**, **reports & academic statistics** (department/course analytics, top
students, attendance-risk list, CSV exports) and a **system activity** monitor.

### Unique features
* **Student Performance Tracker** — `student/performance.php`. Course grade = assignments 40 % + exams 60 %.
* **Smart Course Recommendations** — `includes/academic.php → recommend_courses()`. Scores open courses using
  the student's interests, keywords of enrolled courses, department and popularity, and explains *why* a course is
  recommended. `recommend_materials()` suggests files for weak subjects and interests.
* **Online Assignment Submission** — PDF / DOC / DOCX / PPT / XLS / ZIP / images, submission timestamps,
  late flag, re-submission until graded, teacher grading + feedback + notifications.
* **Attendance Management** — present / absent / late / excused; percentage = (present + late) ÷ (sessions − excused);
  75 % eligibility warnings.

### Grading scale
A ≥ 90 (4.0) · A- ≥ 85 (3.7) · B+ ≥ 80 (3.3) · B ≥ 75 (3.0) · B- ≥ 70 (2.7) · C+ ≥ 65 (2.3) · C ≥ 60 (2.0) · D ≥ 50 (1.0) · F < 50 (0.0)

---

## 6. Project structure

```
student-portal/
├── index.php  courses.php  login.php  register.php  forgot_password.php  reset_password.php  logout.php
├── download.php            ← permission-checked file downloads
├── router.php              ← router for `php -S`
├── .htaccess               ← Apache hardening
├── config/config.php       ← database + application settings
├── includes/               ← functions, academic logic, UI/layout helpers, shared pages
├── student/                ← 14 student pages
├── teacher/                ← 12 teacher pages
├── admin/                  ← 17 admin pages
├── assets/                 ← css/style.css, js/app.js, js/charts.js, img/
├── uploads/                ← uploaded files (materials, assignments, submissions, avatars, samples)
└── database/student_portal.sql   ← schema + sample data (import this)
```

### Database tables
`users`, `students`, `teachers`, `departments`, `semesters`, `courses`, `enrollments`, `course_materials`,
`assignments`, `assignment_submissions`, `attendance`, `exams`, `results`, `announcements`, `notifications`,
plus `password_resets`, `login_attempts` and `activity_logs` — all with primary keys, foreign keys
(cascade / set-null rules) and indexes.

---

## 7. Configuration (`config/config.php`)

| Setting | Purpose |
|---------|---------|
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` | Database connection |
| `APP_TIMEZONE` | PHP + MySQL time zone (e.g. `Asia/Karachi`) |
| `DEBUG_MODE` | `true` shows PHP errors (development only) |
| `TEACHER_REQUIRES_APPROVAL` | `true` → new faculty accounts must be approved by an admin |
| `ALLOW_LATE_SUBMISSIONS` | Accept (and flag) submissions after the deadline |
| `MAX_UPLOAD_MB` | Upload limit (also check `upload_max_filesize` / `post_max_size` in `php.ini`) |
| `RESET_DEMO_MODE` | Show password-reset link on screen when no mail server exists |
| `SHOW_DEMO_HINTS` | Show demo credentials on the sign-in page |

The base URL is detected automatically, so the project works in `htdocs/student-portal`, in a virtual host, or
at the web root.

### Password reset e-mails
Local XAMPP normally has no mail server. With `RESET_DEMO_MODE = true` the reset link is displayed on the page
so you can test the full flow. On a real server set it to `false` and configure PHP's `mail()` (or replace the
`@mail(...)` call in `forgot_password.php` with PHPMailer/SMTP).

---

## 8. Troubleshooting

| Problem | Solution |
|---------|----------|
| "Cannot connect to the database" | Start MySQL, import `database/student_portal.sql`, verify `config/config.php` credentials |
| Blank page / HTTP 500 | Set `DEBUG_MODE` to `true` temporarily to see the error |
| Uploads fail | Make sure the `uploads/` folder is writable; raise `upload_max_filesize` and `post_max_size` in `php.ini` |
| Wrong dates / deadlines | Set `APP_TIMEZONE` in `config/config.php` |
| Locked out after failed logins | Wait 15 minutes, or reset via another admin, or run `DELETE FROM login_attempts;` |
| Sample dates look old | The sample data is generated relative to the day you import the SQL — re-import to refresh |

To **reset the demo data** at any time, simply import `database/student_portal.sql` again
(it drops and re-creates all tables).

---

## 9. Security notes for production
* Serve over HTTPS (session cookies automatically become `Secure`).
* Change all demo passwords, set `SHOW_DEMO_HINTS = false`, `DEBUG_MODE = false`, `RESET_DEMO_MODE = false`.
* Use a dedicated MySQL user with limited privileges instead of `root`.
* Keep `uploads/` blocked from direct access (the included `.htaccess` does this on Apache).

Enjoy your Student Portal! 🎓
