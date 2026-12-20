-- ====================================================================
--  STUDENT PORTAL - Learning Management System
--  MySQL / MariaDB database: schema + sample data
--
--  Import with phpMyAdmin (Import tab) or:   mysql -u root -p < student_portal.sql
--  Sample dates are generated relative to the day of import so the
--  demo always shows current deadlines, exams and attendance.
--
--  Sample passwords:  admin -> Admin@123 | teachers -> Teacher@123 | students -> Student@123
-- ====================================================================

CREATE DATABASE IF NOT EXISTS `student_portal` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `student_portal`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `activity_logs`, `login_attempts`, `password_resets`, `notifications`, `announcements`, `results`, `exams`,
  `attendance`, `assignment_submissions`, `assignments`, `course_materials`, `enrollments`, `courses`, `teachers`, `students`,
  `semesters`, `departments`, `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- --------------------------------------------------------------------
--  TABLES
-- --------------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role` ENUM('admin','teacher','student') NOT NULL,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(30) DEFAULT NULL,
  `avatar` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('active','inactive','pending') NOT NULL DEFAULT 'active',
  `last_login` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `departments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `code` VARCHAR(10) NOT NULL,
  `description` TEXT,
  `head_name` VARCHAR(120) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_dept_name` (`name`),
  UNIQUE KEY `uq_dept_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `semesters` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(80) NOT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `is_current` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `students` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `student_no` VARCHAR(30) NOT NULL,
  `department_id` INT UNSIGNED DEFAULT NULL,
  `semester_no` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `program` VARCHAR(120) DEFAULT NULL,
  `admission_year` SMALLINT UNSIGNED DEFAULT NULL,
  `dob` DATE DEFAULT NULL,
  `gender` ENUM('male','female','other') DEFAULT NULL,
  `address` VARCHAR(255) DEFAULT NULL,
  `interests` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_students_user` (`user_id`),
  UNIQUE KEY `uq_students_no` (`student_no`),
  CONSTRAINT `fk_students_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_students_dept` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `teachers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `employee_no` VARCHAR(30) NOT NULL,
  `department_id` INT UNSIGNED DEFAULT NULL,
  `designation` VARCHAR(80) DEFAULT 'Lecturer',
  `qualification` VARCHAR(150) DEFAULT NULL,
  `specialization` VARCHAR(150) DEFAULT NULL,
  `office_location` VARCHAR(80) DEFAULT NULL,
  `bio` TEXT,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_teachers_user` (`user_id`),
  UNIQUE KEY `uq_teachers_no` (`employee_no`),
  CONSTRAINT `fk_teachers_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_teachers_dept` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `courses` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(20) NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `description` TEXT,
  `department_id` INT UNSIGNED NOT NULL,
  `teacher_id` INT UNSIGNED DEFAULT NULL,
  `semester_id` INT UNSIGNED NOT NULL,
  `credits` TINYINT UNSIGNED NOT NULL DEFAULT 3,
  `tags` VARCHAR(255) DEFAULT NULL,
  `capacity` SMALLINT UNSIGNED NOT NULL DEFAULT 40,
  `schedule` VARCHAR(100) DEFAULT NULL,
  `room` VARCHAR(50) DEFAULT NULL,
  `status` ENUM('active','archived') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_courses_code` (`code`),
  KEY `idx_courses_teacher` (`teacher_id`),
  CONSTRAINT `fk_courses_dept` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_courses_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_courses_sem` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `enrollments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` INT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED NOT NULL,
  `status` ENUM('enrolled','completed','dropped') NOT NULL DEFAULT 'enrolled',
  `enrolled_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_enroll` (`student_id`,`course_id`),
  KEY `idx_enroll_course` (`course_id`),
  CONSTRAINT `fk_enroll_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_enroll_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `course_materials` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `course_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(180) NOT NULL,
  `description` VARCHAR(500) DEFAULT NULL,
  `file_path` VARCHAR(255) NOT NULL,
  `original_name` VARCHAR(200) NOT NULL,
  `file_type` VARCHAR(10) NOT NULL,
  `file_size` INT UNSIGNED NOT NULL DEFAULT 0,
  `uploaded_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_materials_course` (`course_id`),
  CONSTRAINT `fk_materials_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_materials_user` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `assignments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `course_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(180) NOT NULL,
  `description` TEXT,
  `max_marks` DECIMAL(6,2) NOT NULL DEFAULT 100,
  `due_date` DATETIME NOT NULL,
  `attachment_path` VARCHAR(255) DEFAULT NULL,
  `attachment_name` VARCHAR(200) DEFAULT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_assign_course` (`course_id`),
  KEY `idx_assign_due` (`due_date`),
  CONSTRAINT `fk_assign_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_assign_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `assignment_submissions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `assignment_id` INT UNSIGNED NOT NULL,
  `student_id` INT UNSIGNED NOT NULL,
  `file_path` VARCHAR(255) NOT NULL,
  `original_name` VARCHAR(200) NOT NULL,
  `comments` TEXT,
  `submitted_at` DATETIME NOT NULL,
  `is_late` TINYINT(1) NOT NULL DEFAULT 0,
  `marks` DECIMAL(6,2) DEFAULT NULL,
  `feedback` TEXT,
  `graded_at` DATETIME DEFAULT NULL,
  `graded_by` INT UNSIGNED DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_submission` (`assignment_id`,`student_id`),
  KEY `idx_sub_student` (`student_id`),
  CONSTRAINT `fk_sub_assignment` FOREIGN KEY (`assignment_id`) REFERENCES `assignments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sub_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sub_grader` FOREIGN KEY (`graded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `attendance` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `course_id` INT UNSIGNED NOT NULL,
  `student_id` INT UNSIGNED NOT NULL,
  `attendance_date` DATE NOT NULL,
  `status` ENUM('present','absent','late','excused') NOT NULL DEFAULT 'present',
  `remarks` VARCHAR(200) DEFAULT NULL,
  `marked_by` INT UNSIGNED DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_attendance` (`course_id`,`student_id`,`attendance_date`),
  KEY `idx_att_student` (`student_id`),
  CONSTRAINT `fk_att_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_att_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_att_user` FOREIGN KEY (`marked_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `exams` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `course_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `exam_type` ENUM('quiz','midterm','final','practical') NOT NULL DEFAULT 'midterm',
  `exam_date` DATE NOT NULL,
  `start_time` TIME NOT NULL DEFAULT '09:00:00',
  `duration_minutes` SMALLINT UNSIGNED NOT NULL DEFAULT 60,
  `room` VARCHAR(60) DEFAULT NULL,
  `total_marks` DECIMAL(6,2) NOT NULL DEFAULT 100,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_exams_course` (`course_id`),
  KEY `idx_exams_date` (`exam_date`),
  CONSTRAINT `fk_exams_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `results` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `exam_id` INT UNSIGNED NOT NULL,
  `student_id` INT UNSIGNED NOT NULL,
  `marks_obtained` DECIMAL(6,2) NOT NULL,
  `grade` VARCHAR(3) NOT NULL,
  `grade_point` DECIMAL(3,2) NOT NULL DEFAULT 0,
  `remarks` VARCHAR(200) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_result` (`exam_id`,`student_id`),
  KEY `idx_result_student` (`student_id`),
  CONSTRAINT `fk_result_exam` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_result_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `announcements` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(180) NOT NULL,
  `body` TEXT NOT NULL,
  `course_id` INT UNSIGNED DEFAULT NULL,
  `audience` ENUM('all','students','teachers') NOT NULL DEFAULT 'all',
  `priority` ENUM('normal','important','urgent') NOT NULL DEFAULT 'normal',
  `author_id` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ann_created` (`created_at`),
  CONSTRAINT `fk_ann_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ann_author` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `notifications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `message` VARCHAR(500) NOT NULL,
  `link` VARCHAR(255) DEFAULT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notif_user` (`user_id`,`is_read`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `password_resets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `token_hash` CHAR(64) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `used_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_reset_token` (`token_hash`),
  CONSTRAINT `fk_reset_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `login_attempts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(150) NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `attempted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_attempt_email` (`email`,`attempted_at`),
  KEY `idx_attempt_ip` (`ip_address`,`attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `activity_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `action` VARCHAR(60) NOT NULL,
  `details` VARCHAR(255) DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_log_created` (`created_at`),
  CONSTRAINT `fk_log_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------------------
--  SAMPLE DATA
-- --------------------------------------------------------------------
-- Users (1 admin, 6 teachers, 10 students)
INSERT INTO `users` (`id`,`role`,`full_name`,`email`,`password_hash`,`phone`,`status`,`last_login`,`created_at`) VALUES
(1,'admin','System Administrator','admin@studentportal.edu','$2y$10$eFyGHFidVL7jH04Kt4ADCeNp8r/BZr0cumMwEnLPziSU0VvBgWVLe','+1 555 010 0001','active',NOW(),DATE_SUB(NOW(),INTERVAL 400 DAY)),
(2,'teacher','Dr. Sarah Mitchell','teacher@studentportal.edu','$2y$10$EUMgkht4EPz6fbmsSvUpU.wzPEpS/aH9cn9rgsEszemxWRp9SGnbi','+1 555 010 0102','active',NOW(),DATE_SUB(NOW(),INTERVAL 380 DAY)),
(3,'teacher','Prof. James Carter','james.carter@studentportal.edu','$2y$10$EUMgkht4EPz6fbmsSvUpU.wzPEpS/aH9cn9rgsEszemxWRp9SGnbi','+1 555 010 0103','active',NULL,DATE_SUB(NOW(),INTERVAL 380 DAY)),
(4,'teacher','Dr. Priya Sharma','priya.sharma@studentportal.edu','$2y$10$EUMgkht4EPz6fbmsSvUpU.wzPEpS/aH9cn9rgsEszemxWRp9SGnbi','+1 555 010 0104','active',NULL,DATE_SUB(NOW(),INTERVAL 370 DAY)),
(5,'teacher','Prof. Olivia Bennett','olivia.bennett@studentportal.edu','$2y$10$EUMgkht4EPz6fbmsSvUpU.wzPEpS/aH9cn9rgsEszemxWRp9SGnbi','+1 555 010 0105','active',NULL,DATE_SUB(NOW(),INTERVAL 360 DAY)),
(6,'teacher','Dr. Michael Chen','michael.chen@studentportal.edu','$2y$10$EUMgkht4EPz6fbmsSvUpU.wzPEpS/aH9cn9rgsEszemxWRp9SGnbi','+1 555 010 0106','active',NULL,DATE_SUB(NOW(),INTERVAL 350 DAY)),
(7,'teacher','Dr. Emily Watson','emily.watson@studentportal.edu','$2y$10$EUMgkht4EPz6fbmsSvUpU.wzPEpS/aH9cn9rgsEszemxWRp9SGnbi','+1 555 010 0107','active',NULL,DATE_SUB(NOW(),INTERVAL 340 DAY)),
(8,'student','Alex Johnson','student@studentportal.edu','$2y$10$NhrO4kLSv/kaP5H23eXF2eAYJwTrMqSQ/onjar1eLBFIvyHOULUiW','+1 555 020 0201','active',NOW(),DATE_SUB(NOW(),INTERVAL 300 DAY)),
(9,'student','Emma Davis','emma.davis@studentportal.edu','$2y$10$NhrO4kLSv/kaP5H23eXF2eAYJwTrMqSQ/onjar1eLBFIvyHOULUiW','+1 555 020 0202','active',NULL,DATE_SUB(NOW(),INTERVAL 300 DAY)),
(10,'student','Liam Wilson','liam.wilson@studentportal.edu','$2y$10$NhrO4kLSv/kaP5H23eXF2eAYJwTrMqSQ/onjar1eLBFIvyHOULUiW','+1 555 020 0203','active',NULL,DATE_SUB(NOW(),INTERVAL 290 DAY)),
(11,'student','Sophia Martinez','sophia.martinez@studentportal.edu','$2y$10$NhrO4kLSv/kaP5H23eXF2eAYJwTrMqSQ/onjar1eLBFIvyHOULUiW','+1 555 020 0204','active',NULL,DATE_SUB(NOW(),INTERVAL 290 DAY)),
(12,'student','Noah Brown','noah.brown@studentportal.edu','$2y$10$NhrO4kLSv/kaP5H23eXF2eAYJwTrMqSQ/onjar1eLBFIvyHOULUiW','+1 555 020 0205','active',NULL,DATE_SUB(NOW(),INTERVAL 280 DAY)),
(13,'student','Olivia Taylor','olivia.taylor@studentportal.edu','$2y$10$NhrO4kLSv/kaP5H23eXF2eAYJwTrMqSQ/onjar1eLBFIvyHOULUiW','+1 555 020 0206','active',NULL,DATE_SUB(NOW(),INTERVAL 280 DAY)),
(14,'student','Ethan Anderson','ethan.anderson@studentportal.edu','$2y$10$NhrO4kLSv/kaP5H23eXF2eAYJwTrMqSQ/onjar1eLBFIvyHOULUiW','+1 555 020 0207','active',NULL,DATE_SUB(NOW(),INTERVAL 270 DAY)),
(15,'student','Ava Thomas','ava.thomas@studentportal.edu','$2y$10$NhrO4kLSv/kaP5H23eXF2eAYJwTrMqSQ/onjar1eLBFIvyHOULUiW','+1 555 020 0208','active',NULL,DATE_SUB(NOW(),INTERVAL 270 DAY)),
(16,'student','Mason Lee','mason.lee@studentportal.edu','$2y$10$NhrO4kLSv/kaP5H23eXF2eAYJwTrMqSQ/onjar1eLBFIvyHOULUiW','+1 555 020 0209','active',NULL,DATE_SUB(NOW(),INTERVAL 260 DAY)),
(17,'student','Isabella Garcia','isabella.garcia@studentportal.edu','$2y$10$NhrO4kLSv/kaP5H23eXF2eAYJwTrMqSQ/onjar1eLBFIvyHOULUiW','+1 555 020 0210','active',NULL,DATE_SUB(NOW(),INTERVAL 260 DAY));

INSERT INTO `departments` (`id`,`name`,`code`,`description`,`head_name`) VALUES
(1,'Computer Science','CS','Software engineering, data science, artificial intelligence, databases, networks and cybersecurity.','Prof. James Carter'),
(2,'Business Administration','BBA','Management, marketing, finance, entrepreneurship and organisational leadership.','Prof. Olivia Bennett'),
(3,'Electrical Engineering','EE','Electronics, digital systems, embedded hardware, power and robotics.','Dr. Michael Chen'),
(4,'Mathematics & Statistics','MATH','Pure and applied mathematics, probability, statistics and numerical computing.','Dr. Priya Sharma'),
(5,'Psychology','PSY','Cognitive, behavioural and social psychology with research methods.','Dr. Emily Watson');

INSERT INTO `semesters` (`id`,`name`,`start_date`,`end_date`,`is_current`) VALUES
(1,'Previous Semester',DATE_SUB(CURDATE(),INTERVAL 270 DAY),DATE_SUB(CURDATE(),INTERVAL 100 DAY),0),
(2,'Current Semester',DATE_SUB(CURDATE(),INTERVAL 60 DAY),DATE_ADD(CURDATE(),INTERVAL 90 DAY),1),
(3,'Next Semester',DATE_ADD(CURDATE(),INTERVAL 120 DAY),DATE_ADD(CURDATE(),INTERVAL 270 DAY),0);

INSERT INTO `teachers` (`id`,`user_id`,`employee_no`,`department_id`,`designation`,`qualification`,`specialization`,`office_location`,`bio`) VALUES
(1,2,'EMP-0001',1,'Associate Professor','PhD Computer Science, MIT','Artificial Intelligence, Algorithms','Block A - Room 204','Dr. Mitchell has 12 years of teaching experience and leads the AI research group.'),
(2,3,'EMP-0002',1,'Professor','PhD Information Systems, Stanford','Databases, Web Technologies, Security','Block A - Room 210','Prof. Carter is the head of the Computer Science department.'),
(3,4,'EMP-0003',4,'Assistant Professor','PhD Applied Mathematics, Oxford','Linear Algebra, Statistics','Block C - Room 105','Dr. Sharma researches statistical learning methods.'),
(4,5,'EMP-0004',2,'Professor','MBA, PhD Management, Wharton','Marketing, Leadership','Block B - Room 301','Prof. Bennett teaches management and marketing courses.'),
(5,6,'EMP-0005',3,'Associate Professor','PhD Electrical Engineering, Caltech','Digital Systems, Robotics','Block D - Room 12','Dr. Chen runs the digital electronics laboratory.'),
(6,7,'EMP-0006',5,'Lecturer','PhD Psychology, UCL','Cognitive Psychology','Block B - Room 118','Dr. Watson studies learning and memory.');

INSERT INTO `students` (`id`,`user_id`,`student_no`,`department_id`,`semester_no`,`program`,`admission_year`,`dob`,`gender`,`address`,`interests`) VALUES
(1,8,'STU-2024-0001',1,3,'BSc Computer Science',2024,'2004-03-14','male','12 Maple Street, Northbridge','artificial intelligence, python, web development'),
(2,9,'STU-2024-0002',1,3,'BSc Computer Science',2024,'2004-07-21','female','48 Oak Avenue, Northbridge','cybersecurity, databases, networking'),
(3,10,'STU-2024-0003',2,3,'BBA Business Administration',2024,'2003-11-02','male','5 River Road, Northbridge','marketing, entrepreneurship, finance'),
(4,11,'STU-2024-0004',1,3,'BSc Computer Science',2024,'2004-01-30','female','77 Pine Lane, Northbridge','machine learning, data science, python'),
(5,12,'STU-2024-0005',4,3,'BSc Mathematics',2024,'2004-05-09','male','9 Cedar Court, Northbridge','statistics, data science, algorithms'),
(6,13,'STU-2024-0006',3,3,'BEng Electrical Engineering',2024,'2004-09-17','female','31 Birch Street, Northbridge','electronics, robotics, programming'),
(7,14,'STU-2024-0007',2,3,'BBA Business Administration',2024,'2003-12-25','male','64 Elm Drive, Northbridge','management, marketing, leadership'),
(8,15,'STU-2024-0008',5,3,'BSc Psychology',2024,'2004-02-11','female','23 Willow Way, Northbridge','psychology, behavior, research'),
(9,16,'STU-2025-0009',1,1,'BSc Computer Science',2025,'2005-06-06','male','88 Aspen Road, Northbridge','programming, games, web development'),
(10,17,'STU-2024-0010',4,3,'BSc Mathematics',2024,'2004-08-19','female','102 Spruce Street, Northbridge','algebra, statistics, machine learning');

INSERT INTO `courses` (`id`,`code`,`title`,`description`,`department_id`,`teacher_id`,`semester_id`,`credits`,`tags`,`capacity`,`schedule`,`room`) VALUES
(1,'CS101','Introduction to Programming','Learn the fundamentals of programming with Python: variables, control flow, functions, files and basic problem solving.',1,1,2,3,'programming,python,software,coding',40,'Mon/Wed 09:00-10:30','Lab 1'),
(2,'CS201','Data Structures & Algorithms','Arrays, linked lists, stacks, queues, trees, graphs, sorting, searching and algorithm complexity analysis.',1,1,2,4,'algorithms,programming,datastructures,software',35,'Tue/Thu 11:00-12:30','Room A-12'),
(3,'CS305','Database Management Systems','Relational model, SQL, normalisation, transactions, indexing and an introduction to NoSQL databases.',1,2,2,3,'databases,sql,data,software',35,'Mon/Wed 13:00-14:30','Room A-14'),
(4,'CS330','Web Application Development','Build modern dynamic websites with HTML, CSS, JavaScript, PHP and MySQL including authentication and REST APIs.',1,2,2,3,'web,development,html,javascript,php,software',35,'Tue/Thu 14:00-15:30','Lab 3'),
(5,'MATH210','Linear Algebra','Vectors, matrices, determinants, eigenvalues and vector spaces with applications in computing and data analysis.',4,3,2,3,'algebra,matrices,mathematics,vectors',45,'Mon/Wed 11:00-12:30','Room C-05'),
(6,'MATH220','Probability & Statistics','Probability theory, distributions, hypothesis testing, regression and statistical inference for data analysis.',4,3,2,3,'statistics,probability,data,mathematics',50,'Tue/Thu 09:00-10:30','Room C-07'),
(7,'BBA110','Principles of Management','Core management functions: planning, organising, leading and controlling in modern organisations.',2,4,2,3,'management,leadership,business',60,'Fri 09:00-12:00','Room B-20'),
(8,'BBA240','Marketing Fundamentals','Marketing strategy, consumer behaviour, branding, digital marketing and market research.',2,4,2,3,'marketing,business,branding,entrepreneurship',50,'Mon/Wed 15:00-16:30','Room B-22'),
(9,'EE150','Digital Logic Design','Number systems, Boolean algebra, combinational and sequential circuits, FPGA basics.',3,5,2,4,'electronics,logic,hardware,robotics',30,'Tue/Thu 10:00-11:30','Lab D-2'),
(10,'PSY101','Introduction to Psychology','Overview of psychology: perception, learning, memory, development, personality and social behaviour.',5,6,2,3,'psychology,behavior,research',60,'Wed/Fri 13:00-14:30','Room B-11'),
(11,'CS410','Artificial Intelligence','Search, knowledge representation, planning, intelligent agents and an introduction to learning systems.',1,1,2,3,'artificial,intelligence,ai,python,algorithms',30,'Tue/Thu 15:30-17:00','Room A-20'),
(12,'CS420','Machine Learning Fundamentals','Supervised and unsupervised learning, model evaluation, neural network basics with Python.',1,2,2,3,'machine,learning,ai,python,data,science',30,'Mon/Wed 16:00-17:30','Lab 2'),
(13,'CS340','Cybersecurity Essentials','Threats, cryptography, secure coding, network security and ethical hacking basics.',1,2,2,3,'cybersecurity,security,networking,software',30,'Fri 13:00-16:00','Lab 4'),
(14,'BBA320','Entrepreneurship & Innovation','From idea to start-up: opportunity recognition, business models, funding and innovation management.',2,4,2,3,'entrepreneurship,startups,innovation,finance,business',40,'Thu 13:00-16:00','Room B-30'),
(15,'CS100','Computer Fundamentals','Computer architecture, operating systems, networks and productivity software.',1,1,1,3,'computing,software,hardware',60,'Mon/Wed 09:00-10:30','Lab 1'),
(16,'MATH101','Calculus I','Limits, derivatives, integrals and their applications.',4,3,1,4,'calculus,mathematics,algebra',60,'Daily 08:00-09:00','Room C-01'),
(17,'BBA101','Business Communication','Professional writing, presentations and negotiation skills.',2,4,1,2,'communication,business,management',60,'Fri 10:00-12:00','Room B-10'),
(18,'CS150','Discrete Mathematics','Logic, sets, relations, graphs and combinatorics for computer science.',1,2,1,3,'mathematics,logic,algorithms',50,'Tue/Thu 09:00-10:30','Room A-05'),
(19,'CS450','Cloud Computing','Virtualisation, containers, cloud platforms, scalability and DevOps practices.',1,1,3,3,'cloud,networking,devops,software',30,'Mon/Wed 10:00-11:30','Lab 3'),
(20,'MATH310','Numerical Methods','Root finding, interpolation, numerical integration and differential equations with programming.',4,3,3,3,'mathematics,algorithms,programming,data',40,'Tue/Thu 13:00-14:30','Room C-09');

-- Enrolments: current-semester courses = enrolled, previous-semester courses = completed
INSERT INTO `enrollments` (`student_id`,`course_id`,`status`,`enrolled_at`) VALUES
(1,2,'enrolled',DATE_SUB(NOW(),INTERVAL 58 DAY)),(1,3,'enrolled',DATE_SUB(NOW(),INTERVAL 58 DAY)),(1,4,'enrolled',DATE_SUB(NOW(),INTERVAL 57 DAY)),(1,5,'enrolled',DATE_SUB(NOW(),INTERVAL 57 DAY)),(1,6,'enrolled',DATE_SUB(NOW(),INTERVAL 56 DAY)),
(1,15,'completed',DATE_SUB(NOW(),INTERVAL 265 DAY)),(1,16,'completed',DATE_SUB(NOW(),INTERVAL 265 DAY)),(1,18,'completed',DATE_SUB(NOW(),INTERVAL 264 DAY)),
(2,2,'enrolled',DATE_SUB(NOW(),INTERVAL 58 DAY)),(2,3,'enrolled',DATE_SUB(NOW(),INTERVAL 58 DAY)),(2,4,'enrolled',DATE_SUB(NOW(),INTERVAL 57 DAY)),(2,13,'enrolled',DATE_SUB(NOW(),INTERVAL 57 DAY)),(2,6,'enrolled',DATE_SUB(NOW(),INTERVAL 56 DAY)),
(2,15,'completed',DATE_SUB(NOW(),INTERVAL 265 DAY)),(2,18,'completed',DATE_SUB(NOW(),INTERVAL 264 DAY)),
(3,7,'enrolled',DATE_SUB(NOW(),INTERVAL 58 DAY)),(3,8,'enrolled',DATE_SUB(NOW(),INTERVAL 58 DAY)),(3,1,'enrolled',DATE_SUB(NOW(),INTERVAL 57 DAY)),(3,6,'enrolled',DATE_SUB(NOW(),INTERVAL 56 DAY)),
(3,17,'completed',DATE_SUB(NOW(),INTERVAL 265 DAY)),
(4,1,'enrolled',DATE_SUB(NOW(),INTERVAL 58 DAY)),(4,2,'enrolled',DATE_SUB(NOW(),INTERVAL 58 DAY)),(4,5,'enrolled',DATE_SUB(NOW(),INTERVAL 57 DAY)),(4,6,'enrolled',DATE_SUB(NOW(),INTERVAL 57 DAY)),(4,10,'enrolled',DATE_SUB(NOW(),INTERVAL 56 DAY)),
(4,15,'completed',DATE_SUB(NOW(),INTERVAL 265 DAY)),(4,16,'completed',DATE_SUB(NOW(),INTERVAL 265 DAY)),
(5,5,'enrolled',DATE_SUB(NOW(),INTERVAL 58 DAY)),(5,6,'enrolled',DATE_SUB(NOW(),INTERVAL 58 DAY)),(5,1,'enrolled',DATE_SUB(NOW(),INTERVAL 57 DAY)),(5,3,'enrolled',DATE_SUB(NOW(),INTERVAL 57 DAY)),
(5,16,'completed',DATE_SUB(NOW(),INTERVAL 265 DAY)),(5,18,'completed',DATE_SUB(NOW(),INTERVAL 264 DAY)),
(6,9,'enrolled',DATE_SUB(NOW(),INTERVAL 58 DAY)),(6,1,'enrolled',DATE_SUB(NOW(),INTERVAL 58 DAY)),(6,5,'enrolled',DATE_SUB(NOW(),INTERVAL 57 DAY)),(6,6,'enrolled',DATE_SUB(NOW(),INTERVAL 56 DAY)),
(6,16,'completed',DATE_SUB(NOW(),INTERVAL 265 DAY)),
(7,7,'enrolled',DATE_SUB(NOW(),INTERVAL 58 DAY)),(7,8,'enrolled',DATE_SUB(NOW(),INTERVAL 58 DAY)),(7,14,'enrolled',DATE_SUB(NOW(),INTERVAL 57 DAY)),(7,6,'enrolled',DATE_SUB(NOW(),INTERVAL 56 DAY)),
(7,17,'completed',DATE_SUB(NOW(),INTERVAL 265 DAY)),
(8,10,'enrolled',DATE_SUB(NOW(),INTERVAL 58 DAY)),(8,6,'enrolled',DATE_SUB(NOW(),INTERVAL 58 DAY)),(8,7,'enrolled',DATE_SUB(NOW(),INTERVAL 57 DAY)),(8,1,'enrolled',DATE_SUB(NOW(),INTERVAL 57 DAY)),
(8,17,'completed',DATE_SUB(NOW(),INTERVAL 265 DAY)),
(9,1,'enrolled',DATE_SUB(NOW(),INTERVAL 58 DAY)),(9,4,'enrolled',DATE_SUB(NOW(),INTERVAL 58 DAY)),(9,5,'enrolled',DATE_SUB(NOW(),INTERVAL 57 DAY)),(9,7,'enrolled',DATE_SUB(NOW(),INTERVAL 57 DAY)),
(9,15,'completed',DATE_SUB(NOW(),INTERVAL 265 DAY)),
(10,5,'enrolled',DATE_SUB(NOW(),INTERVAL 58 DAY)),(10,6,'enrolled',DATE_SUB(NOW(),INTERVAL 58 DAY)),(10,2,'enrolled',DATE_SUB(NOW(),INTERVAL 57 DAY)),(10,3,'enrolled',DATE_SUB(NOW(),INTERVAL 57 DAY)),
(10,16,'completed',DATE_SUB(NOW(),INTERVAL 265 DAY)),(10,18,'completed',DATE_SUB(NOW(),INTERVAL 264 DAY));

-- Course materials (bundled sample PDFs live in /uploads/samples)
INSERT INTO `course_materials` (`course_id`,`title`,`description`,`file_path`,`original_name`,`file_type`,`file_size`,`uploaded_by`,`created_at`)
SELECT c.id, 'Course Syllabus', 'Overview, learning outcomes, weekly schedule and grading policy.', 'samples/sample_syllabus.pdf', CONCAT(LOWER(c.code),'_syllabus.pdf'), 'pdf', 1214, t.user_id, DATE_SUB(NOW(), INTERVAL (60 + c.id) DAY)
FROM courses c JOIN teachers t ON t.id = c.teacher_id WHERE c.semester_id IN (1,2)
UNION ALL
SELECT c.id, 'Lecture Notes - Weeks 1 to 4', 'Foundations and key concepts covered in the first month of the course.', 'samples/sample_lecture_notes.pdf', CONCAT(LOWER(c.code),'_lecture_notes_w1-4.pdf'), 'pdf', 1095, t.user_id, DATE_SUB(NOW(), INTERVAL (40 + c.id) DAY)
FROM courses c JOIN teachers t ON t.id = c.teacher_id WHERE c.semester_id IN (1,2)
UNION ALL
SELECT c.id, 'Lecture Notes - Weeks 5 to 8', 'Intermediate topics, worked examples and practice questions.', 'samples/sample_lecture_notes.pdf', CONCAT(LOWER(c.code),'_lecture_notes_w5-8.pdf'), 'pdf', 1095, t.user_id, DATE_SUB(NOW(), INTERVAL (MOD(c.id,6) * 4 + 1) DAY)
FROM courses c JOIN teachers t ON t.id = c.teacher_id WHERE c.semester_id = 2
UNION ALL
SELECT c.id, 'Practice Problem Set', 'Extra exercises to prepare for quizzes and the midterm examination.', 'samples/sample_assignment_brief.pdf', CONCAT(LOWER(c.code),'_practice_set.pdf'), 'pdf', 1025, t.user_id, DATE_SUB(NOW(), INTERVAL (MOD(c.id,5) * 3 + 2) DAY)
FROM courses c JOIN teachers t ON t.id = c.teacher_id WHERE c.semester_id = 2;

-- Assignments
INSERT INTO `assignments` (`course_id`,`title`,`description`,`max_marks`,`due_date`,`attachment_path`,`attachment_name`,`created_by`,`created_at`)
SELECT c.id, 'Assignment 1', CONCAT('First graded assignment for ', c.title, '. Complete all tasks described in the attached brief and upload your solution as a PDF or DOCX file.'), 20, DATE_SUB(NOW(), INTERVAL 14 DAY), 'samples/sample_assignment_brief.pdf', 'assignment_1_brief.pdf', t.user_id, DATE_SUB(NOW(), INTERVAL 28 DAY)
FROM courses c JOIN teachers t ON t.id = c.teacher_id WHERE c.semester_id = 2
UNION ALL
SELECT c.id, 'Assignment 2', CONCAT('Second assignment for ', c.title, '. Apply the concepts from the recent lectures to the case problems and document your reasoning.'), 20, DATE_SUB(NOW(), INTERVAL 2 DAY), 'samples/sample_assignment_brief.pdf', 'assignment_2_brief.pdf', t.user_id, DATE_SUB(NOW(), INTERVAL 16 DAY)
FROM courses c JOIN teachers t ON t.id = c.teacher_id WHERE c.semester_id = 2
UNION ALL
SELECT c.id, 'Assignment 3', CONCAT('Project-style assignment for ', c.title, '. Submit a short report (max 5 pages) together with any supporting files.'), 25, DATE_ADD(NOW(), INTERVAL (4 + MOD(c.id,6)) DAY), 'samples/sample_assignment_brief.pdf', 'assignment_3_brief.pdf', t.user_id, DATE_SUB(NOW(), INTERVAL 3 DAY)
FROM courses c JOIN teachers t ON t.id = c.teacher_id WHERE c.semester_id = 2
UNION ALL
SELECT c.id, 'Assignment 1', CONCAT('Coursework for ', c.title, ' (previous semester).'), 20, DATE_SUB(NOW(), INTERVAL 180 DAY), 'samples/sample_assignment_brief.pdf', 'assignment_1_brief.pdf', t.user_id, DATE_SUB(NOW(), INTERVAL 200 DAY)
FROM courses c JOIN teachers t ON t.id = c.teacher_id WHERE c.semester_id = 1;

-- Submissions: Assignment 1 (graded), Assignment 2 (partly graded), Assignment 3 (a few submitted), previous semester (graded)
INSERT INTO `assignment_submissions` (`assignment_id`,`student_id`,`file_path`,`original_name`,`comments`,`submitted_at`,`is_late`,`marks`,`feedback`,`graded_at`,`graded_by`)
SELECT a.id, e.student_id, 'samples/sample_submission.pdf', 'assignment_1_solution.pdf', 'Please find my solution attached.',
       DATE_SUB(a.due_date, INTERVAL (MOD(e.student_id + a.course_id, 5) + 1) DAY), 0,
       ROUND(a.max_marks * (0.58 + MOD(e.student_id * 7 + a.course_id * 3, 38) / 100 + CASE e.student_id WHEN 1 THEN 0.05 WHEN 3 THEN -0.06 WHEN 9 THEN -0.1 ELSE 0 END), 1),
       'Auto', DATE_SUB(a.due_date, INTERVAL -2 DAY), c.teacher_user
FROM assignments a
JOIN (SELECT c.id, c.semester_id, t.user_id AS teacher_user FROM courses c JOIN teachers t ON t.id = c.teacher_id) c ON c.id = a.course_id
JOIN enrollments e ON e.course_id = a.course_id AND e.status IN ('enrolled','completed')
WHERE a.title = 'Assignment 1' AND c.semester_id = 2 AND MOD(e.student_id * 3 + a.course_id, 9) <> 0;

INSERT INTO `assignment_submissions` (`assignment_id`,`student_id`,`file_path`,`original_name`,`comments`,`submitted_at`,`is_late`,`marks`,`feedback`,`graded_at`,`graded_by`)
SELECT a.id, e.student_id, 'samples/sample_submission.pdf', 'assignment_2_solution.pdf', 'Submitted for review.',
       IF(MOD(e.student_id * a.course_id, 11) = 0, DATE_ADD(a.due_date, INTERVAL 5 HOUR), DATE_SUB(a.due_date, INTERVAL (MOD(e.student_id + a.course_id, 3) + 1) DAY)),
       IF(MOD(e.student_id * a.course_id, 11) = 0, 1, 0),
       IF(MOD(e.student_id + a.course_id, 2) = 0, ROUND(a.max_marks * (0.62 + MOD(e.student_id * 5 + a.course_id * 7, 33) / 100), 1), NULL),
       IF(MOD(e.student_id + a.course_id, 2) = 0, 'Auto', NULL),
       IF(MOD(e.student_id + a.course_id, 2) = 0, DATE_SUB(NOW(), INTERVAL 1 DAY), NULL),
       IF(MOD(e.student_id + a.course_id, 2) = 0, c.teacher_user, NULL)
FROM assignments a
JOIN (SELECT c.id, t.user_id AS teacher_user FROM courses c JOIN teachers t ON t.id = c.teacher_id) c ON c.id = a.course_id
JOIN enrollments e ON e.course_id = a.course_id AND e.status = 'enrolled'
WHERE a.title = 'Assignment 2' AND MOD(e.student_id + a.course_id * 2, 7) <> 0;

INSERT INTO `assignment_submissions` (`assignment_id`,`student_id`,`file_path`,`original_name`,`comments`,`submitted_at`)
SELECT a.id, e.student_id, 'samples/sample_submission.pdf', 'assignment_3_draft.pdf', 'Early submission.', DATE_SUB(NOW(), INTERVAL (MOD(e.student_id, 3) + 1) HOUR)
FROM assignments a JOIN enrollments e ON e.course_id = a.course_id AND e.status = 'enrolled'
WHERE a.title = 'Assignment 3' AND MOD(e.student_id + a.course_id, 6) = 0;

INSERT INTO `assignment_submissions` (`assignment_id`,`student_id`,`file_path`,`original_name`,`comments`,`submitted_at`,`is_late`,`marks`,`feedback`,`graded_at`,`graded_by`)
SELECT a.id, e.student_id, 'samples/sample_submission.pdf', 'coursework.pdf', NULL, DATE_SUB(a.due_date, INTERVAL 1 DAY), 0,
       ROUND(a.max_marks * (0.62 + MOD(e.student_id * 9 + a.course_id, 33) / 100), 1), 'Auto', DATE_ADD(a.due_date, INTERVAL 3 DAY), c.teacher_user
FROM assignments a
JOIN (SELECT c.id, c.semester_id, t.user_id AS teacher_user FROM courses c JOIN teachers t ON t.id = c.teacher_id) c ON c.id = a.course_id
JOIN enrollments e ON e.course_id = a.course_id AND e.status = 'completed'
WHERE c.semester_id = 1;

-- teacher feedback text based on the awarded marks
UPDATE `assignment_submissions` s JOIN `assignments` a ON a.id = s.assignment_id
SET s.feedback = CASE
    WHEN s.marks / a.max_marks >= 0.85 THEN 'Excellent work! Clear structure, accurate solutions and well-presented reasoning.'
    WHEN s.marks / a.max_marks >= 0.70 THEN 'Good effort. Review the highlighted sections to improve accuracy and completeness.'
    ELSE 'Needs improvement. Please revisit the lecture notes and visit me during office hours.' END
WHERE s.feedback = 'Auto';

-- Attendance: 12 class sessions for each current enrolment (deterministic pseudo-random pattern)
INSERT INTO `attendance` (`course_id`,`student_id`,`attendance_date`,`status`,`marked_by`)
SELECT e.course_id, e.student_id, DATE_SUB(CURDATE(), INTERVAL n.n * 2 DAY),
       CASE
         WHEN MOD(e.student_id * 7 + e.course_id * 5 + n.n * 3, 17) = 0 THEN 'absent'
         WHEN e.student_id IN (3, 9) AND MOD(n.n + e.course_id, 4) = 0 THEN 'absent'
         WHEN MOD(e.student_id * 3 + e.course_id * 11 + n.n * 5, 13) = 0 THEN 'late'
         WHEN MOD(e.student_id + e.course_id + n.n, 29) = 0 THEN 'excused'
         ELSE 'present' END,
       t.user_id
FROM enrollments e
JOIN courses c ON c.id = e.course_id
JOIN teachers t ON t.id = c.teacher_id
JOIN (SELECT 1 AS n UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6
      UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10 UNION ALL SELECT 11 UNION ALL SELECT 12) n
WHERE e.status = 'enrolled';

-- Examinations
INSERT INTO `exams` (`course_id`,`title`,`exam_type`,`exam_date`,`start_time`,`duration_minutes`,`room`,`total_marks`)
SELECT id, 'Quiz 1', 'quiz', DATE_SUB(CURDATE(), INTERVAL 28 DAY), '10:00:00', 30, CONCAT('Room ', 100 + id), 20 FROM courses WHERE semester_id = 2
UNION ALL
SELECT id, 'Midterm Examination', 'midterm', DATE_SUB(CURDATE(), INTERVAL 12 DAY), '09:00:00', 90, CONCAT('Hall ', CHAR(64 + id)), 50 FROM courses WHERE semester_id = 2
UNION ALL
SELECT id, 'Final Examination', 'final', DATE_ADD(CURDATE(), INTERVAL (30 + id) DAY), '09:00:00', 120, CONCAT('Main Hall ', 1 + MOD(id, 3)), 100 FROM courses WHERE semester_id = 2
UNION ALL
SELECT id, 'Midterm Examination', 'midterm', DATE_SUB(CURDATE(), INTERVAL 150 DAY), '09:00:00', 90, CONCAT('Hall ', CHAR(64 + id - 14)), 50 FROM courses WHERE semester_id = 1
UNION ALL
SELECT id, 'Final Examination', 'final', DATE_SUB(CURDATE(), INTERVAL 105 DAY), '09:00:00', 120, CONCAT('Main Hall ', 1 + MOD(id, 3)), 100 FROM courses WHERE semester_id = 1;

-- Results for every examination that already took place
INSERT INTO `results` (`exam_id`,`student_id`,`marks_obtained`,`grade`,`grade_point`,`remarks`)
SELECT x.id, e.student_id,
       ROUND(x.total_marks * GREATEST(38, LEAST(99, 55 + MOD(e.student_id * 13 + x.id * 7 + e.student_id * x.id, 41)
            + CASE e.student_id WHEN 1 THEN 7 WHEN 2 THEN 4 WHEN 4 THEN 8 WHEN 3 THEN -7 WHEN 9 THEN -14 ELSE 0 END)) / 100, 1),
       'F', 0, NULL
FROM exams x JOIN enrollments e ON e.course_id = x.course_id AND e.status IN ('enrolled','completed')
WHERE x.exam_date < CURDATE();

UPDATE `results` r JOIN `exams` x ON x.id = r.exam_id
SET r.grade = CASE
      WHEN r.marks_obtained / x.total_marks * 100 >= 90 THEN 'A'
      WHEN r.marks_obtained / x.total_marks * 100 >= 85 THEN 'A-'
      WHEN r.marks_obtained / x.total_marks * 100 >= 80 THEN 'B+'
      WHEN r.marks_obtained / x.total_marks * 100 >= 75 THEN 'B'
      WHEN r.marks_obtained / x.total_marks * 100 >= 70 THEN 'B-'
      WHEN r.marks_obtained / x.total_marks * 100 >= 65 THEN 'C+'
      WHEN r.marks_obtained / x.total_marks * 100 >= 60 THEN 'C'
      WHEN r.marks_obtained / x.total_marks * 100 >= 50 THEN 'D'
      ELSE 'F' END,
    r.grade_point = CASE
      WHEN r.marks_obtained / x.total_marks * 100 >= 90 THEN 4.0
      WHEN r.marks_obtained / x.total_marks * 100 >= 85 THEN 3.7
      WHEN r.marks_obtained / x.total_marks * 100 >= 80 THEN 3.3
      WHEN r.marks_obtained / x.total_marks * 100 >= 75 THEN 3.0
      WHEN r.marks_obtained / x.total_marks * 100 >= 70 THEN 2.7
      WHEN r.marks_obtained / x.total_marks * 100 >= 65 THEN 2.3
      WHEN r.marks_obtained / x.total_marks * 100 >= 60 THEN 2.0
      WHEN r.marks_obtained / x.total_marks * 100 >= 50 THEN 1.0
      ELSE 0 END;

-- Announcements
INSERT INTO `announcements` (`title`,`body`,`course_id`,`audience`,`priority`,`author_id`,`created_at`) VALUES
('Welcome to the New Semester','Welcome back to Northbridge University! Classes are now in session. Please check your timetable, enrol in your courses and download the syllabus for each subject from the Student Portal.',NULL,'all','normal',1,DATE_SUB(NOW(),INTERVAL 20 DAY)),
('Library Extended Hours During Exams','The central library will stay open until midnight from Monday to Friday during the examination period. Study rooms can be reserved at the front desk.',NULL,'students','normal',1,DATE_SUB(NOW(),INTERVAL 10 DAY)),
('Midterm Results Published','Midterm examination results are now available. Log in to the portal and open Results & Grades to view your marks and grades. Contact your instructor within 7 days for any re-check requests.',NULL,'students','important',1,DATE_SUB(NOW(),INTERVAL 8 DAY)),
('Faculty Meeting - Curriculum Review','All faculty members are invited to the curriculum review meeting on Friday at 14:00 in the Senate Hall. Please upload updated syllabi before the meeting.',NULL,'teachers','important',1,DATE_SUB(NOW(),INTERVAL 5 DAY)),
('Final Examination Schedule Released','The final examination timetable has been published. Students can view their personal schedule under Exam Schedule. Attendance below 75% may result in exam ineligibility.',NULL,'all','urgent',1,DATE_SUB(NOW(),INTERVAL 3 DAY)),
('Scholarship Applications Open','Merit and need-based scholarship applications for the next semester are now open. Visit the Student Affairs office or email support@studentportal.edu for details.',NULL,'students','normal',1,DATE_SUB(NOW(),INTERVAL 2 DAY)),
('CS201: Assignment 3 Clarification','For Assignment 3 you may use either Python or Java. Please include a short complexity analysis for every algorithm you implement.',2,'students','important',2,DATE_SUB(NOW(),INTERVAL 1 DAY)),
('CS305: Guest Lecture on NoSQL','Next week we host an industry guest speaker on NoSQL databases and scaling. Attendance is encouraged and the material will be examinable.',3,'students','normal',3,DATE_SUB(NOW(),INTERVAL 4 DAY)),
('MATH210: Revision Session','A revision session for eigenvalues and eigenvectors will be held on Saturday at 10:00 in Room C-05. Bring your questions.',5,'students','normal',4,DATE_SUB(NOW(),INTERVAL 6 DAY)),
('BBA240: Case Study Teams','Case study teams have been finalised. Please check the course materials for your team members and the presentation schedule.',8,'students','normal',5,DATE_SUB(NOW(),INTERVAL 7 DAY));

-- Notifications
INSERT INTO `notifications` (`user_id`,`title`,`message`,`link`,`is_read`,`created_at`) VALUES
(8,'Assignment due soon','CS201 Assignment 3 is due in a few days. Submit your work before the deadline.','student/assignments.php',0,DATE_SUB(NOW(),INTERVAL 2 HOUR)),
(8,'Result published: Midterm Examination','Your CS305 midterm result is now available.','student/results.php',0,DATE_SUB(NOW(),INTERVAL 1 DAY)),
(8,'New study material','New lecture notes were added to CS330 Web Application Development.','student/materials.php',0,DATE_SUB(NOW(),INTERVAL 2 DAY)),
(8,'Attendance reminder','Keep your attendance above 75% in every course to remain eligible for final exams.','student/attendance.php',1,DATE_SUB(NOW(),INTERVAL 6 DAY)),
(8,'Welcome to Student Portal','Complete your profile and add your interests to receive smarter course recommendations.','student/profile.php',1,DATE_SUB(NOW(),INTERVAL 20 DAY)),
(2,'New submissions to review','Students submitted Assignment 2 for CS201. Review and grade them.','teacher/submissions.php',0,DATE_SUB(NOW(),INTERVAL 3 HOUR)),
(2,'Faculty meeting','Curriculum review meeting on Friday at 14:00 in the Senate Hall.','teacher/announcements.php',0,DATE_SUB(NOW(),INTERVAL 5 DAY)),
(1,'System ready','Student Portal database has been installed successfully.','admin/dashboard.php',0,DATE_SUB(NOW(),INTERVAL 1 DAY)),
(1,'Monthly report','Review enrolment and attendance statistics in Reports & Statistics.','admin/reports.php',0,DATE_SUB(NOW(),INTERVAL 2 DAY));

-- Activity log
INSERT INTO `activity_logs` (`user_id`,`action`,`details`,`ip_address`,`created_at`) VALUES
(1,'login','Administrator signed in','127.0.0.1',DATE_SUB(NOW(),INTERVAL 5 DAY)),
(1,'announcement','Published: Final Examination Schedule Released','127.0.0.1',DATE_SUB(NOW(),INTERVAL 3 DAY)),
(2,'login','Teacher signed in','127.0.0.1',DATE_SUB(NOW(),INTERVAL 2 DAY)),
(2,'assignment','Created assignment: Assignment 3 (CS201)','127.0.0.1',DATE_SUB(NOW(),INTERVAL 3 DAY)),
(8,'login','Student signed in','127.0.0.1',DATE_SUB(NOW(),INTERVAL 1 DAY)),
(8,'submission','Submitted Assignment 2 (CS201)','127.0.0.1',DATE_SUB(NOW(),INTERVAL 3 DAY)),
(3,'attendance','Marked attendance for CS305','127.0.0.1',DATE_SUB(NOW(),INTERVAL 4 DAY)),
(4,'results','Uploaded midterm results for MATH210','127.0.0.1',DATE_SUB(NOW(),INTERVAL 8 DAY));
