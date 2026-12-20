<div align="center">

<img src="assets/img/logo.svg" width="72" alt="Student Portal logo">

# Student Portal — Learning Management System

**One portal for learning, teaching & campus life.**

A role-based university LMS for **students, faculty and administrators**, built from scratch with
HTML, CSS, JavaScript, PHP 8 (PDO) and MySQL. No frameworks, no packages to install.

[**🔗 Live demo**](https://abubakar-studentportal.infinityfreeapp.com/) ·
[Setup guide](docs/SETUP-GUIDE.md) ·
[Screenshots](#-screenshots)

![PHP](https://img.shields.io/badge/PHP-8.0+-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8%20%2F%20MariaDB-00758F?logo=mysql&logoColor=white)
![HTML5](https://img.shields.io/badge/HTML5-E34F26?logo=html5&logoColor=white)
![CSS3](https://img.shields.io/badge/CSS3-1572B6?logo=css3&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-F7DF1E?logo=javascript&logoColor=black)
![License: MIT](https://img.shields.io/badge/License-MIT-green.svg)

<img src="docs/screenshots/student-dashboard.jpg" width="860" alt="Student dashboard">

</div>

---

## 📌 About

In many universities, notes live in WhatsApp groups, assignments arrive by e-mail, attendance is kept in
paper registers and results come as printed lists. **Student Portal** brings all of it into one secure web app
with three dedicated dashboards.

| | |
|---|---|
| **Live demo** | https://abubakar-studentportal.infinityfreeapp.com/ |
| **Course** | Web Technologies — Semester Project (BS Computer Science, 5th semester) |
| **Team** | [Team Member 1] ([Roll No.]), [Team Member 2] ([Roll No.]) |

### Demo accounts

| Role | E-mail | Password |
|------|--------|----------|
| Administrator | `admin@studentportal.edu` | `Admin@123` |
| Faculty | `teacher@studentportal.edu` | `Teacher@123` |
| Student | `student@studentportal.edu` | `Student@123` |

---

## ✨ Features

**Student** — dashboard, course enrolment, study materials, **online assignment submission** (late flag,
re-submit until graded), attendance with automatic %, exam schedule, results & printable GPA transcript,
announcements, notifications, **Performance Tracker** and **Smart Course Recommendations**.

**Faculty** — manage courses, upload materials, create assignments, **grade with feedback**, **mark attendance**
(present / absent / late / excused), schedule exams, **upload results** manually or by CSV, announcements.

**Administrator** — live analytics dashboard; manage students, teachers, user accounts, departments,
semesters, courses, enrolments, exams and results; **reports with CSV export**; system activity log.

**Security** — bcrypt password hashing, CSRF tokens on every form, PDO prepared statements, output escaping,
role-based access control, session hardening, 5-attempt login lock, hashed one-time reset tokens,
validated uploads served through a permission-checked `download.php`.

---

## 🛠 Tech stack

| Layer | Technology |
|-------|------------|
| Front end | HTML5, CSS3 (custom design system), vanilla JavaScript, built-in SVG chart library |
| Back end | PHP 8 (procedural, PDO) |
| Database | MySQL 8 / MariaDB 10.4+ — 18 tables with foreign keys |
| Server / hosting | Apache (`.htaccess`) · InfinityFree |

---

## 🚀 Installation

### XAMPP (recommended)
1. Start **Apache** and **MySQL** in XAMPP.
2. Copy this folder to `C:\xampp\htdocs\student-portal`.
3. Open `http://localhost/phpmyadmin` → **Import** → `database/student_portal.sql` → **Go**.
4. Open `http://localhost/student-portal/` and sign in with a demo account.

### PHP built-in server
```bash
mysql -u root -p < database/student_portal.sql
php -S localhost:8000 router.php
```

### Configuration
Settings are in `config/config.php`. Database values can also come from environment variables
(`SP_DB_HOST`, `SP_DB_PORT`, `SP_DB_NAME`, `SP_DB_USER`, `SP_DB_PASS`) — see [`.env.example`](.env.example).
Before going live set `DEBUG_MODE`, `SHOW_DEMO_HINTS` and `RESET_DEMO_MODE` to `false` and change the demo passwords.

Full instructions and troubleshooting: [docs/SETUP-GUIDE.md](docs/SETUP-GUIDE.md).

---

## 📁 Project structure

```
student-portal/
├── index.php, courses.php, login.php, register.php, ...   public pages
├── student/      14 student pages          ┐
├── teacher/      12 faculty pages          ├─ role dashboards (server-rendered views)
├── admin/        17 administrator pages    ┘
├── assets/       css/, js/, img/           ← front-end assets
├── includes/     db, auth, CSRF, uploads, academic engine   ← back-end logic
├── config/       config.php                ← settings
├── database/     student_portal.sql        ← schema + sample data
├── uploads/      user files (blocked from direct access)
└── docs/         setup guide, screenshots
```

---

## 📸 Screenshots

| Home | Sign in |
|---|---|
| ![](docs/screenshots/home.jpg) | ![](docs/screenshots/login.jpg) |
| **Performance Tracker** | **Smart Recommendations** |
| ![](docs/screenshots/performance-tracker.jpg) | ![](docs/screenshots/recommendations.jpg) |
| **Assignment submission** | **Faculty attendance** |
| ![](docs/screenshots/assignment-submission.jpg) | ![](docs/screenshots/attendance.jpg) |
| **Faculty dashboard** | **Admin dashboard** |
| ![](docs/screenshots/faculty-dashboard.jpg) | ![](docs/screenshots/admin-dashboard.jpg) |

---

## ✅ Testing

23 functional and security test cases (logins, role access, SQL injection, CSRF, login lock, blocked
private folders, registration validation, CSV export, logout) — **23 / 23 passed**. Details are in the
project documentation.

## 🗺 Roadmap
Online fee payment · mobile app (REST API) · SMS/WhatsApp parent alerts · quizzes · AI study assistant.

## 📄 License
Released under the [MIT License](LICENSE).
